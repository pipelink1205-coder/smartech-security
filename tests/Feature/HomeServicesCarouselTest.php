<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeServicesCarouselTest extends TestCase
{
    use RefreshDatabase;

    private function service(string $slug, string $name, int $order, bool $onHome = true): Service
    {
        return Service::query()->create([
            'name' => $name,
            'slug' => $slug,
            'description' => "Descripción de {$name}.",
            'icon' => 'camera',
            'is_active' => true,
            'show_on_home' => $onHome,
            'order' => $order,
        ]);
    }

    public function test_home_shows_carousel_of_home_services_in_order_next_to_the_grid(): void
    {
        $this->service('iptv-hoteles', 'IPTV para hoteles', 2);
        $this->service('camaras-4k', 'Cámaras de Seguridad 4K', 1);
        $this->service('ciberseguridad-empresas', 'Ciberseguridad Empresarial', 3, onHome: false);

        $response = $this->get('/')->assertOk();

        $response->assertSee('Conozca nuestros servicios')
            ->assertSee('data-carousel', false)
            ->assertSee('aria-label="Pausar carrusel"', false)
            ->assertSee('js/carousel.js', false)
            ->assertSeeInOrder(['1 de 2: Cámaras de Seguridad 4K', '2 de 2: IPTV para hoteles'])
            ->assertSee('class="services-grid"', false)
            ->assertDontSee('de 2: Ciberseguridad Empresarial');
    }

    public function test_carousel_is_hidden_when_no_services_are_on_home(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Conozca nuestros servicios');
    }
}
