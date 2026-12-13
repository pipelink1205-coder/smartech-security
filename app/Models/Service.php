<?php

namespace App\Models;

use App\Support\PublicMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Service extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'long_description', 'features', 'highlight', 'icon', 'image',
        'video', 'gallery',
        'includes', 'process_steps', 'brands', 'standards', 'tools', 'faqs',
        'price_from', 'is_active', 'show_on_home', 'order', 'color',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'show_on_home'   => 'boolean',
        'features'       => 'array',
        'includes'       => 'array',
        'process_steps'  => 'array',
        'brands'         => 'array',
        'standards'      => 'array',
        'tools'          => 'array',
        'faqs'           => 'array',
        'gallery'        => 'array',
    ];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function scopeActive($q)   { return $q->where('is_active', true); }
    public function scopeOnHome($q)   { return $q->where('show_on_home', true); }
    public function scopeOrdered($q)  { return $q->orderBy('order'); }

    /**
     * Servicios activos que no tienen botón propio en el menú superior.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function extraForNavMenu()
    {
        $exclude = array_values(array_filter(config('site.nav_featured_slugs', [])));

        try {
            return static::query()
                ->active()
                ->ordered()
                ->when($exclude !== [], fn ($query) => $query->whereNotIn('slug', $exclude))
                ->get(['id', 'name', 'slug', 'icon']);
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * Servicios activos agrupados para el menú "Servicios" (config/site.php → nav_service_groups).
     *
     * @return array<string, \Illuminate\Support\Collection<int, self>>
     */
    public static function navGroups(): array
    {
        try {
            $all = static::query()->active()->ordered()->get(['id', 'name', 'slug', 'icon'])->keyBy('slug')->toBase();
        } catch (\Throwable) {
            return [];
        }

        $groups = [];
        $used = [];
        foreach (config('site.nav_service_groups', []) as $label => $slugs) {
            $items = collect($slugs)->map(fn ($slug) => $all->get($slug))->filter()->values();
            if ($items->isNotEmpty()) {
                $groups[$label] = $items;
                $used = array_merge($used, $slugs);
            }
        }

        $rest = $all->except($used)->values();
        if ($rest->isNotEmpty()) {
            $groups['Más servicios'] = $rest;
        }

        return $groups;
    }

    public function getImageUrlAttribute(): string
    {
        $url = null;

        if ($this->image) {
            if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
                $url = $this->image;
            } elseif (file_exists(public_path($this->image))) {
                $url = asset($this->image);
            }
        }

        $url ??= config("images.services.{$this->slug}")
            ?? config('images.services.camaras-4k');

        if (is_string($url) && ! str_starts_with($url, 'http') && ! str_starts_with($url, '/')) {
            return asset($url);
        }

        return $url;
    }

    /** Video corto del servicio (mp4/webm en /public), o null. */
    public function getVideoUrlAttribute(): ?string
    {
        return PublicMedia::videoUrl($this->video);
    }

    /**
     * Fotos para la galería "Así se ve instalado": primero las cargadas en el servicio,
     * después las de sus proyectos. Solo archivos que existen; sin duplicados.
     *
     * @return Collection<int, array{url: string, caption: string|null}>
     */
    public function galleryItems(int $limit = 12): Collection
    {
        $own = collect($this->gallery ?? [])
            ->map(fn ($item) => [
                'url' => PublicMedia::imageUrl(is_array($item) ? ($item['path'] ?? null) : (string) $item),
                'caption' => is_array($item) ? (filled($item['caption'] ?? null) ? trim((string) $item['caption']) : null) : null,
            ]);

        $fromProjects = ProjectImage::query()
            ->whereIn('project_id', $this->projects()->select('id'))
            ->with('project:id,title,location')
            ->orderByDesc('is_cover')
            ->orderBy('sort_order')
            ->limit($limit)
            ->get()
            ->map(fn (ProjectImage $image) => [
                'url' => PublicMedia::imageUrl($image->path),
                'caption' => $image->caption
                    ?: collect([$image->project?->title, $image->project?->location])->filter()->implode(' · ')
                    ?: null,
            ]);

        return $own->concat($fromProjects)
            ->filter(fn (array $item) => $item['url'] !== null)
            ->unique(fn (array $item) => strtok($item['url'], '?'))
            ->take($limit)
            ->values();
    }

    /**
     * Normaliza brands: separa entradas tipo "Grupo: a, b, c" en grupos con etiqueta.
     *
     * @return array<int, array{label: string|null, brands: array<int, string>}>
     */
    public function getBrandGroupsAttribute(): array
    {
        $general = [];
        $grouped = [];

        foreach ($this->brands ?? [] as $entry) {
            $entry = trim((string) $entry);
            if ($entry === '') {
                continue;
            }

            if (preg_match('/^([^:]{2,40}):\s*(.+)$/u', $entry, $m)) {
                $grouped[] = [
                    'label'  => trim($m[1]),
                    'brands' => array_values(array_filter(array_map('trim', explode(',', $m[2])))),
                ];
            } else {
                $general[] = $entry;
            }
        }

        $result = $general ? [['label' => null, 'brands' => $general]] : [];

        return array_merge($result, $grouped);
    }
}
