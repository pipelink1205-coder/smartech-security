@props(['service'])

{{-- Franja de publicidad dentro del servicio: la oferta/promoción/noticia vigente más prioritaria del servicio. --}}
@php
    try {
        $promo = \App\Models\Post::query()
            ->visible()
            ->where('service_id', $service->id)
            ->featuredOrder()
            ->first();
    } catch (\Throwable) {
        $promo = null;
    }
@endphp

@if($promo)
    <section class="sd-block service-promo post-card--{{ $promo->type }}" aria-label="{{ $promo->typeLabel() }}: {{ $promo->title }}" data-aos>
        <div class="service-promo-media">
            @if($promo->image_url)
                <img src="{{ $promo->image_url }}" alt="" loading="lazy" decoding="async" width="560" height="360" />
            @endif
            @if($promo->video_url)
                <x-ambient-video :src="$promo->video_url" :poster="$promo->image_url" />
            @endif
        </div>
        <div class="service-promo-body">
            <span class="post-badge post-badge--{{ $promo->type }}">{{ $promo->typeLabel() }}</span>
            <h2 class="service-promo-title">{{ $promo->title }}</h2>
            <p class="service-promo-text">{{ $promo->excerpt }}</p>
            @if($promo->ends_at && $promo->type !== \App\Models\Post::TYPE_NOTICIA)
                <p class="post-card-until">Válida hasta el {{ $promo->dateLabel($promo->ends_at, withYear: false) }}</p>
            @endif
            <div class="service-promo-actions">
                <a href="{{ $promo->url }}" class="btn btn-primary">{{ $promo->type === \App\Models\Post::TYPE_NOTICIA ? 'Leer más' : 'Ver detalles' }}</a>
                <a href="#contacto-servicio" data-lead-intent="info" class="btn btn-ghost">Solicitar información</a>
            </div>
        </div>
    </section>
@endif
