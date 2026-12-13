<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Post;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PostsTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(array $overrides = []): Post
    {
        return Post::query()->create(array_merge([
            'type' => Post::TYPE_NOTICIA,
            'title' => 'Nueva línea de cámaras con IA',
            'excerpt' => 'Ya instalamos cámaras con detección de personas y vehículos.',
            'body' => "Primer párrafo de la noticia.\n\nSegundo párrafo.",
            'is_published' => true,
        ], $overrides));
    }

    private function service(): Service
    {
        return Service::query()->create([
            'name' => 'Cámaras de Seguridad 4K',
            'slug' => 'camaras-4k',
            'description' => 'Videovigilancia profesional.',
            'icon' => 'camera',
            'is_active' => true,
            'show_on_home' => true,
            'order' => 1,
        ]);
    }

    public function test_slug_is_generated_from_title_and_kept_unique(): void
    {
        $first = $this->makePost();
        $second = $this->makePost();

        $this->assertSame('nueva-linea-de-camaras-con-ia', $first->slug);
        $this->assertSame('nueva-linea-de-camaras-con-ia-2', $second->slug);
    }

    public function test_visible_scope_respects_draft_and_date_window(): void
    {
        $live = $this->makePost(['title' => 'En vivo']);
        $this->makePost(['title' => 'Borrador', 'is_published' => false]);
        $this->makePost(['title' => 'Programada', 'starts_at' => now()->addDay()]);
        $this->makePost(['title' => 'Vencida', 'ends_at' => now()->subDay()]);

        $this->assertSame([$live->id], Post::query()->visible()->pluck('id')->all());
        $this->assertSame('en_vivo', $live->lifecycle());
    }

    public function test_news_page_lists_visible_posts_and_detail_has_seo_and_paragraphs(): void
    {
        $post = $this->makePost(['starts_at' => '2026-12-03 09:00:00']);
        $this->makePost(['title' => 'Oferta escondida', 'is_published' => false]);

        $this->get('/novedades')
            ->assertOk()
            ->assertSee('Novedades y ofertas')
            ->assertSee('Nueva línea de cámaras con IA')
            ->assertDontSee('Oferta escondida');

        $this->get('/novedades/'.$post->slug)
            ->assertOk()
            ->assertSee('<h1 class="news-hero-title">Nueva línea de cámaras con IA</h1>', false)
            ->assertSee('3 de diciembre de 2026')
            ->assertSee('<p>Primer párrafo de la noticia.</p>', false)
            ->assertSee('<p>Segundo párrafo.</p>', false)
            ->assertSee('"NewsArticle"', false)
            ->assertSee('rel="canonical" href="'.\App\Support\Seo::url('/novedades/'.$post->slug).'"', false)
            ->assertSee('/ir/whatsapp?from=post_detail', false);
    }

    public function test_hidden_or_expired_post_detail_returns_404(): void
    {
        $draft = $this->makePost(['is_published' => false]);
        $expired = $this->makePost(['ends_at' => now()->subMinute()]);

        $this->get('/novedades/'.$draft->slug)->assertNotFound();
        $this->get('/novedades/'.$expired->slug)->assertNotFound();
    }

    public function test_body_html_is_escaped(): void
    {
        $post = $this->makePost(['body' => '<script>alert(1)</script>']);

        $this->get('/novedades/'.$post->slug)
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_cta_only_allows_internal_or_https_links(): void
    {
        $service = $this->service();

        $this->assertSame('/contacto?intent=visit', $this->makePost(['cta_url' => '/contacto?intent=visit'])->ctaHref());
        $this->assertSame('https://wa.me/573000000000', $this->makePost(['cta_url' => 'https://wa.me/573000000000'])->ctaHref());
        $this->assertSame(route('contacto'), $this->makePost(['cta_url' => 'javascript:alert(1)'])->ctaHref());
        $this->assertSame(route('contacto'), $this->makePost(['cta_url' => '//evil.example'])->ctaHref());
        $this->assertSame(
            route('servicios.show', 'camaras-4k'),
            $this->makePost(['cta_url' => null, 'service_id' => $service->id])->fresh()->ctaHref()
        );
    }

    public function test_home_strip_and_service_promo_show_visible_posts(): void
    {
        $service = $this->service();
        $this->makePost([
            'type' => Post::TYPE_OFERTA,
            'title' => 'Kit de 4 cámaras con instalación',
            'excerpt' => 'Oferta de diciembre.',
            'service_id' => $service->id,
            'ends_at' => now()->addWeek(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Noticias y ofertas vigentes')
            ->assertSee('Kit de 4 cámaras con instalación')
            ->assertSee('Válida hasta el', false);

        $this->get('/servicios/camaras-4k')
            ->assertOk()
            ->assertSee('class="sd-block service-promo', false)
            ->assertSee('Kit de 4 cámaras con instalación');
    }

    public function test_home_strip_is_hidden_without_posts_and_sitemap_lists_visible_posts(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Noticias y ofertas vigentes');

        $post = $this->makePost();
        $this->makePost(['title' => 'Borrador sitemap', 'is_published' => false]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/novedades/'.$post->slug, false)
            ->assertDontSee('borrador-sitemap', false);
    }

    public function test_admin_can_list_and_create_posts(): void
    {
        $this->actingAs(User::factory()->create());
        $this->makePost(['title' => 'Publicación existente']);

        Livewire::test(ListPosts::class)
            ->assertOk()
            ->assertSee('Publicación existente');

        Livewire::test(CreatePost::class)
            ->assertSee('Foto y video')
            ->assertSee('Foto principal')
            ->assertSee('Video corto (opcional)');

        Livewire::test(CreatePost::class)
            ->fillForm([
                'type' => Post::TYPE_PROMOCION,
                'title' => 'Promoción de temporada',
                'excerpt' => 'Resumen corto.',
                'cta_url' => 'javascript:alert(1)',
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['cta_url']);

        Livewire::test(CreatePost::class)
            ->fillForm([
                'type' => Post::TYPE_PROMOCION,
                'title' => 'Promoción de temporada',
                'excerpt' => 'Resumen corto.',
                'cta_url' => '/contacto',
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('posts', ['slug' => 'promocion-de-temporada', 'type' => Post::TYPE_PROMOCION]);
    }
}
