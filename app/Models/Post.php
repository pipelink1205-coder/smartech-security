<?php

namespace App\Models;

use App\Support\PublicMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Publicación del sitio: noticia, oferta o promoción.
 * Se muestra en la franja "Novedades y ofertas" del inicio, dentro del servicio
 * relacionado y en su propia página /novedades/{slug}.
 */
class Post extends Model
{
    public const TYPE_NOTICIA = 'noticia';
    public const TYPE_OFERTA = 'oferta';
    public const TYPE_PROMOCION = 'promocion';

    public const TYPES = [
        self::TYPE_NOTICIA => 'Noticia',
        self::TYPE_OFERTA => 'Oferta',
        self::TYPE_PROMOCION => 'Promoción',
    ];

    protected $fillable = [
        'type', 'title', 'slug', 'excerpt', 'body',
        'image', 'image_alt', 'video',
        'cta_label', 'cta_url', 'service_id',
        'is_published', 'starts_at', 'ends_at', 'priority',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'priority' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $post): void {
            if (blank($post->slug)) {
                $post->slug = static::uniqueSlug((string) $post->title, $post->id);
            }
        });
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'publicacion';
        $slug = $base;
        $n = 2;

        while (static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Publicadas y dentro de su ventana de fechas. */
    public function scopeVisible(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function scopeFeaturedOrder(Builder $query): Builder
    {
        return $query->orderByDesc('priority')->orderByDesc('starts_at')->orderByDesc('created_at');
    }

    public function isVisible(): bool
    {
        $now = now();

        return $this->is_published
            && ($this->starts_at === null || $this->starts_at->lte($now))
            && ($this->ends_at === null || $this->ends_at->gte($now));
    }

    /** Estado para el panel: borrador, programada, en vivo o finalizada. */
    public function lifecycle(): string
    {
        return match (true) {
            ! $this->is_published => 'borrador',
            $this->ends_at !== null && $this->ends_at->isPast() => 'finalizada',
            $this->starts_at !== null && $this->starts_at->isFuture() => 'programada',
            default => 'en_vivo',
        };
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? Str::ucfirst((string) $this->type);
    }

    public function getImageUrlAttribute(): ?string
    {
        return PublicMedia::imageUrl($this->image) ?? $this->service?->image_url;
    }

    public function getVideoUrlAttribute(): ?string
    {
        return PublicMedia::videoUrl($this->video);
    }

    public function getUrlAttribute(): string
    {
        return route('novedades.show', $this->slug);
    }

    /** Fecha que se muestra al visitante. */
    public function getDisplayDateAttribute(): \Illuminate\Support\Carbon
    {
        return $this->starts_at ?? $this->created_at ?? now();
    }

    /**
     * Destino del botón de acción. Solo enlaces internos (/...) o https, para evitar
     * javascript: y similares; si no hay, va al servicio o al contacto.
     */
    public function ctaHref(): string
    {
        $url = trim((string) $this->cta_url);

        if ($url !== '' && (str_starts_with($url, '/') && ! str_starts_with($url, '//') || str_starts_with($url, 'https://'))) {
            return $url;
        }

        if ($this->service) {
            return route('servicios.show', $this->service->slug);
        }

        return route('contacto');
    }

    public function ctaLabel(): string
    {
        return filled($this->cta_label)
            ? (string) $this->cta_label
            : ($this->type === self::TYPE_NOTICIA ? 'Hablar con un asesor' : 'Quiero esta oferta');
    }

    /** Fecha en español, sin depender del idioma configurado en el servidor ("3 de diciembre de 2026"). */
    public function dateLabel(\DateTimeInterface $date, bool $withYear = true): string
    {
        return \Illuminate\Support\Carbon::instance($date)
            ->locale('es')
            ->translatedFormat($withYear ? 'j \\d\\e F \\d\\e Y' : 'j \\d\\e F');
    }

    /** Párrafos del cuerpo (texto plano separado por líneas en blanco). */
    public function paragraphs(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\n\s*\n/', trim((string) $this->body)) ?: []),
            fn (string $p) => $p !== ''
        ));
    }
}
