<?php

namespace Tests\Feature;

use App\Models\HomeCover;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use App\Support\PublicMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ServiceMediaShowcaseTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_DIR = 'test-media-showcase';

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

    private function fakeFile(string $name): string
    {
        $relative = self::TEST_DIR.'/'.$name;
        File::put(public_path($relative), 'x');

        return $relative;
    }

    private function createService(array $overrides = []): Service
    {
        return Service::query()->create(array_merge([
            'name' => 'Cámaras de Seguridad 4K',
            'slug' => 'camaras-4k',
            'description' => 'Videovigilancia profesional para hogares y empresas.',
            'icon' => 'camera',
            'is_active' => true,
            'show_on_home' => true,
            'order' => 1,
        ], $overrides));
    }

    public function test_gallery_shows_service_photos_then_project_photos_and_skips_missing_files(): void
    {
        $own = $this->fakeFile('cctv-hotel.jpg');
        $projectPhoto = $this->fakeFile('cctv-bodega.jpg');

        $service = $this->createService([
            'gallery' => [
                ['path' => $own, 'caption' => 'Hotel en El Poblado · 32 cámaras'],
                ['path' => self::TEST_DIR.'/no-existe.jpg', 'caption' => 'Foto borrada'],
            ],
        ]);

        $project = Project::query()->create([
            'service_id' => $service->id,
            'title' => 'Bodega industrial',
            'slug' => 'bodega-industrial',
            'category' => 'CCTV',
            'location' => 'Itagüí',
        ]);
        ProjectImage::query()->create(['project_id' => $project->id, 'path' => $projectPhoto, 'sort_order' => 1]);

        $items = $service->galleryItems();

        $this->assertCount(2, $items);
        $this->assertStringStartsWith('/'.$own.'?v=', $items[0]['url']);
        $this->assertSame('Hotel en El Poblado · 32 cámaras', $items[0]['caption']);
        $this->assertSame('Bodega industrial · Itagüí', $items[1]['caption']);

        $this->get('/servicios/camaras-4k')
            ->assertOk()
            ->assertSee('Así se ve instalado')
            ->assertSee('Hotel en El Poblado · 32 cámaras')
            ->assertSee('Bodega industrial · Itagüí')
            ->assertDontSee('Foto borrada')
            ->assertSee('data-gallery-dialog', false)
            ->assertSee('js/media.js', false);
    }

    public function test_gallery_is_hidden_when_service_has_no_real_photos(): void
    {
        $this->createService(['slug' => 'iptv-hoteles', 'name' => 'IPTV para hoteles']);

        $this->get('/servicios/iptv-hoteles')
            ->assertOk()
            ->assertDontSee('Así se ve instalado')
            ->assertDontSee('data-gallery-dialog', false);
    }

    public function test_service_video_is_lazy_loaded_over_the_photo_with_a_pause_button(): void
    {
        $video = $this->fakeFile('domotica.mp4');
        $this->createService(['slug' => 'domotica', 'name' => 'Smart Home', 'video' => $video]);

        $response = $this->get('/servicios/domotica')->assertOk();

        $response->assertSee('data-ambient-video', false)
            ->assertSee('data-src="/'.$video.'?v=', false)
            ->assertSee('preload="none"', false)
            ->assertSee('aria-label="Pausar video"', false)
            ->assertSee('type="video/mp4"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'js/media.js'));
    }

    public function test_home_cover_shows_video_only_when_the_file_exists(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-ambient-video', false);

        $video = $this->fakeFile('portada.webm');
        $cover = HomeCover::fromSiteConfig();
        HomeCover::query()->create(array_merge($cover->only([
            'name', 'slug', 'kind', 'title', 'image', 'image_alt',
            'cta_primary_label', 'cta_primary_url', 'cta_secondary_label', 'cta_secondary_url',
        ]), ['video' => $video, 'is_published' => true, 'is_fallback' => true]));

        $this->get('/')
            ->assertOk()
            ->assertSee('hero-img-wrap--video', false)
            ->assertSee('data-src="/'.$video.'?v=', false)
            ->assertSee('type="video/webm"', false);
    }

    public function test_public_media_rejects_traversal_wrong_types_and_missing_files(): void
    {
        $image = $this->fakeFile('foto.png');

        $this->assertNull(PublicMedia::videoUrl('../.env'));
        $this->assertNull(PublicMedia::videoUrl($image));
        $this->assertNull(PublicMedia::imageUrl(self::TEST_DIR.'/falta.jpg'));
        $this->assertNull(PublicMedia::imageUrl(null));
        $this->assertStringStartsWith('/'.$image.'?v=', PublicMedia::imageUrl($image));
    }
}
