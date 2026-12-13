@php
    $waMessage = 'Hola, vi en la web "'.$post->title.'" y quiero más información.';
@endphp
<x-app-layout
    :title="$post->title.' | Smart Tech Security'"
    :description="\Illuminate\Support\Str::limit($post->excerpt, 155, '')"
    :canonical="\App\Support\Seo::url('/novedades/'.$post->slug)"
    :og-image="$post->image_url"
    :extra-json-ld="[\App\Support\Seo::articleGraph($post)]"
    :whatsapp-service="$post->service?->name"
>
    <article class="news-article">
        <header class="news-hero news-hero--article">
            <div class="container news-article-head">
                <nav class="sd-breadcrumb" aria-label="Ruta de navegación">
                    <a href="{{ route('home') }}">Inicio</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('novedades') }}">Novedades</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">{{ \Illuminate\Support\Str::limit($post->title, 40) }}</span>
                </nav>
                <div class="news-article-meta">
                    <span class="post-badge post-badge--{{ $post->type }}">{{ $post->typeLabel() }}</span>
                    <time datetime="{{ $post->display_date->toDateString() }}">{{ $post->dateLabel($post->display_date) }}</time>
                    @if($post->service)
                        <a href="{{ route('servicios.show', $post->service->slug) }}">{{ $post->service->name }}</a>
                    @endif
                </div>
                <h1 class="news-hero-title">{{ $post->title }}</h1>
                <p class="news-hero-lead">{{ $post->excerpt }}</p>
                @if($post->ends_at && $post->type !== \App\Models\Post::TYPE_NOTICIA)
                    <p class="news-article-until">Válida hasta el {{ $post->dateLabel($post->ends_at) }}</p>
                @endif
            </div>
        </header>

        <div class="container news-article-layout">
            @if($post->image_url)
                <figure class="news-article-media sd-hero-media">
                    <img src="{{ $post->image_url }}" alt="{{ $post->image_alt ?: $post->title }}" width="1200" height="675" fetchpriority="high" />
                    @if($post->video_url)
                        <x-ambient-video :src="$post->video_url" :poster="$post->image_url" />
                    @endif
                </figure>
            @endif

            @if($post->paragraphs() !== [])
                <div class="sd-prose news-article-body">
                    @foreach($post->paragraphs() as $paragraph)
                        <p>{!! nl2br(e($paragraph)) !!}</p>
                    @endforeach
                </div>
            @endif

            <aside class="news-cta glass-card glass-card--pad">
                <p class="news-cta-title">{{ $post->type === \App\Models\Post::TYPE_NOTICIA ? '¿Le interesa para su hogar o empresa?' : '¿Quiere aprovechar esta oferta?' }}</p>
                <p class="news-cta-text">Visita técnica y diagnóstico gratuitos en Medellín y el Valle de Aburrá.</p>
                <div class="news-cta-actions">
                    <a href="{{ $post->ctaHref() }}" class="btn btn-primary">{{ $post->ctaLabel() }}</a>
                    <x-whatsapp-link from="post_detail" :message="$waMessage" class="btn btn-outline" target="_blank">WhatsApp</x-whatsapp-link>
                </div>
            </aside>
        </div>

        @if($related->isNotEmpty())
            <section class="news-related" aria-labelledby="news-related-title">
                <div class="container">
                    <h2 class="sd-block-title" id="news-related-title">Más novedades</h2>
                    <div class="news-grid news-grid--related">
                        @foreach($related as $item)
                            <x-post-card :post="$item" data-aos />
                        @endforeach
                    </div>
                    <p class="sd-projects-more"><a href="{{ route('novedades') }}" class="service-link">Ver todas las novedades →</a></p>
                </div>
            </section>
        @endif
    </article>
</x-app-layout>
