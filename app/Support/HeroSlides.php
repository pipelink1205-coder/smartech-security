<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HomeCover;
use App\Models\Post;
use App\Models\ProjectImage;
use App\Models\Service;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Diapositivas del recuadro de la portada.
 * Orden: la imagen de portada y después, por turnos, la primera fuente que tenga contenido:
 * ofertas/novedades vigentes → servicios del inicio → fotos reales de proyectos.
 */
final class HeroSlides
{
    public const SOURCE_POSTS = 'posts';
    public const SOURCE_SERVICES = 'services';
    public const SOURCE_PHOTOS = 'photos';

    public const SOURCES = [
        self::SOURCE_POSTS => 'Ofertas y novedades vigentes',
        self::SOURCE_SERVICES => 'Servicios marcados "Mostrar en el inicio"',
        self::SOURCE_PHOTOS => 'Fotos reales de proyectos',
    ];

    public const MAX_SLIDES = 8;
    public const MIN_INTERVAL = 4;
    public const MAX_INTERVAL = 20;

    /**
     * @return Collection<int, array{kind: string, image: string, alt: string, badge: ?string, title: ?string, href: ?string, fit: string}>
     */
    public static function for(HomeCover $cover): Collection
    {
        $first = collect([[
            'kind' => 'cover',
            'image' => $cover->image_url,
            'alt' => $cover->image_alt ?: (string) $cover->title,
            'badge' => null,
            'title' => null,
            'href' => null,
            'fit' => 'contain',
        ]]);

        if (! $cover->rotationEnabled()) {
            return $first;
        }

        $max = $cover->rotationMax();

        foreach ($cover->rotationSources() as $source) {
            try {
                $slides = match ($source) {
                    self::SOURCE_POSTS => self::posts($max),
                    self::SOURCE_SERVICES => self::services($max),
                    self::SOURCE_PHOTOS => self::photos($max),
                    default => collect(),
                };
            } catch (Throwable) {
                $slides = collect(); // tabla aún no migrada, etc.: se prueba la siguiente fuente
            }

            if ($slides->isNotEmpty()) {
                return $first->concat($slides)->values();
            }
        }

        return $first;
    }

    private static function posts(int $max): Collection
    {
        return Post::query()
            ->visible()
            ->with('service:id,name,slug,image')
            ->featuredOrder()
            ->limit($max)
            ->get()
            ->filter(fn (Post $post) => $post->image_url !== null)
            ->map(fn (Post $post) => [
                'kind' => 'post',
                'image' => $post->image_url,
                'alt' => $post->image_alt ?: $post->title,
                'badge' => $post->typeLabel(),
                'title' => $post->title,
                'href' => $post->url,
                'fit' => 'cover',
            ])
            ->values();
    }

    private static function services(int $max): Collection
    {
        return Service::query()
            ->active()
            ->onHome()
            ->ordered()
            ->limit($max)
            ->get()
            ->map(fn (Service $service) => [
                'kind' => 'service',
                'image' => $service->image_url,
                'alt' => $service->name,
                'badge' => 'Servicio',
                'title' => $service->name,
                'href' => route('servicios.show', $service->slug),
                'fit' => 'cover',
            ])
            ->values();
    }

    private static function photos(int $max): Collection
    {
        return ProjectImage::query()
            ->with('project:id,title,location')
            ->orderByDesc('is_cover')
            ->latest()
            ->limit($max * 3)
            ->get()
            ->map(fn (ProjectImage $image) => [
                'kind' => 'photo',
                'image' => PublicMedia::imageUrl($image->path),
                'alt' => $image->caption ?: (string) $image->project?->title,
                'badge' => 'Proyecto',
                'title' => collect([$image->project?->title, $image->project?->location])->filter()->implode(' · ') ?: null,
                'href' => route('proyectos'),
                'fit' => 'cover',
            ])
            ->filter(fn (array $slide) => $slide['image'] !== null)
            ->unique(fn (array $slide) => strtok($slide['image'], '?'))
            ->take($max)
            ->values();
    }
}
