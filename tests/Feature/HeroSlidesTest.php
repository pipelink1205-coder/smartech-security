<?php

namespace Tests\Feature;

use App\Models\HomeCover;
use App\Models\Post;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use App\Support\HeroSlides;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HeroSlidesTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_DIR = 'test-hero-slides';

    protected function setUp(): void
    {
        parent::setUp();
        File::ensureDirectoryExists(public_path(self::TEST_DIR));
        Cache::forget(HomeCover::CACHE_KEY);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path(self::TEST_DIR));
        parent::tearDown();
    }

    private function photo(string $name): string
    {
        $relative = self::TEST_DIR.'/'.$name;
        File::put(public_path($relative), 'x');

        return $relative;
    }

    private function services(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Service::query()->create([
                'name' => "Servicio {$i}", 'slug' => "servicio-{$i}", 'description' => 'Texto.',
                'icon' => 'camera', 'is_active' => true, 'show_on_home' => true, 'order' => $i,
            ]);
        }
    }

    private function offer(string $title): Post
    {
        return Post::query()->create([
            'type' => Post::TYPE_OFERTA, 'title' => $title, 'excerpt' => 'Resumen.',
            'image' => $this->photo(\Illuminate\Support\Str::slug($title).'.jpg'), 'is_published' => true,
        ]);
    }

    private function kinds(HomeCover $cover): array
    {
        return HeroSlides::for($cover)->pluck('kind')->all();
    }

    public function test_offers_win_over_services_and_cover_always_comes_first(): void
    {
        $this->services(3);
        $this->offer('Oferta uno');
        $this->offer('Oferta dos');

        $this->assertSame(['cover', 'post', 'post'], $this->kinds(HomeCover::fromSiteConfig()));
    }

    public function test_services_rotate_when_there_are_no_offers_limited_to_max(): void
    {
        $this->services(7);
        Post::query()->create(['type' => Post::TYPE_OFERTA, 'title' => 'Vencida', 'excerpt' => 'x',
            'is_published' => true, 'ends_at' => now()->subDay()]);

        $slides = HeroSlides::for(HomeCover::fromSiteConfig());

        $this->assertCount(6, $slides); // portada + 5 servicios (máximo por defecto)
        $this->assertSame('Servicio 1', $slides[1]['title']);
        $this->assertSame(route('servicios.show', 'servicio-1'), $slides[1]['href']);
    }

    public function test_project_photos_are_used_when_there_are_no_offers_or_services(): void
    {
        $project = Project::query()->create(['title' => 'Hotel Centro', 'slug' => 'hotel-centro', 'category' => 'IPTV', 'location' => 'Medellín']);
        ProjectImage::query()->create(['project_id' => $project->id, 'path' => $this->photo('hotel.jpg'), 'sort_order' => 1]);
        ProjectImage::query()->create(['project_id' => $project->id, 'path' => self::TEST_DIR.'/borrada.jpg', 'sort_order' => 2]);

        $slides = HeroSlides::for(HomeCover::fromSiteConfig());

        $this->assertSame(['cover', 'photo'], $slides->pluck('kind')->all());
        $this->assertSame('Hotel Centro · Medellín', $slides[1]['title']);
    }

    public function test_admin_settings_disable_rotation_limit_and_choose_sources(): void
    {
        $this->services(4);
        $this->offer('Oferta');

        $off = HomeCover::fromSiteConfig()->fill(['rotate_enabled' => false]);
        $this->assertSame(['cover'], $this->kinds($off));

        $onlyServices = HomeCover::fromSiteConfig()->fill(['rotate_sources' => [HeroSlides::SOURCE_SERVICES], 'rotate_max' => 2]);
        $this->assertSame(['cover', 'service', 'service'], $this->kinds($onlyServices));

        $clamped = HomeCover::fromSiteConfig()->fill(['rotate_interval' => 1, 'rotate_max' => 99]);
        $this->assertSame(HeroSlides::MIN_INTERVAL, $clamped->rotationInterval());
        $this->assertSame(HeroSlides::MAX_SLIDES, $clamped->rotationMax());
    }

    public function test_home_renders_slider_only_when_there_is_something_to_rotate(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-hero-slider', false)
            ->assertDontSee('js/hero-slider.js', false);

        $this->services(2);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-hero-slider', false)
            ->assertSee('data-interval="6000"', false)
            ->assertSee('aria-label="Pausar imágenes"', false)
            ->assertSee('Servicio 2')
            ->assertSee('js/hero-slider.js', false);
    }
}
