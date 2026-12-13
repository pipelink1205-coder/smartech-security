@php
    $cover ??= \App\Models\HomeCover::current();
    $primaryHref = $cover->primaryHref();
    $secondaryHref = $cover->secondaryHref();
    $primaryLink = $cover->pageLinkFor($primaryHref);
    $secondaryLink = $cover->pageLinkFor($secondaryHref);
    $secondaryIntent = $cover->secondaryQuoteIntent();
@endphp

<x-section tone="hero" class="hero-block">
    @if($cover->isPreview())
        <div class="cover-preview-banner" role="status">
            Vista previa · {{ $cover->name }}
            <span>{{ $cover->kindLabel() }}</span>
        </div>
    @endif
    <div class="hero-pattern" aria-hidden="true"></div>
    <div class="hero-grid">
        <div class="hero-content">
            @if(filled($cover->badge))
                <div class="hero-badge">{{ $cover->badge }}</div>
            @endif
            <h1 class="hero-h1">{{ $cover->title }}</h1>
            @if(filled($cover->subtitle))
                <p class="hero-p">{{ $cover->subtitle }}</p>
            @endif
            <div class="hero-btns">
                <a href="{{ $primaryHref }}" class="btn btn-primary"{{ $primaryLink ? ' data-page-link="'.$primaryLink.'"' : '' }}>{{ $cover->cta_primary_label }}</a>
                <a href="{{ $secondaryHref }}" class="btn btn-outline"{{ $secondaryLink ? ' data-page-link="'.$secondaryLink.'"' : '' }}{{ $secondaryIntent ? ' data-quote-intent="'.$secondaryIntent.'"' : '' }}>{{ $cover->cta_secondary_label }}</a>
            </div>
            @if($cover->displayStats() !== [])
                <div class="hero-stats">
                    @foreach($cover->displayStats() as $stat)
                        <div>
                            <div class="hero-stat-num">{{ $stat['num'] ?? '' }}</div>
                            <div class="hero-stat-label">{{ $stat['label'] ?? '' }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="hero-image">
            @php
                $slides = \App\Support\HeroSlides::for($cover);
                $rotating = $slides->count() > 1;
            @endphp
            <div
                class="hero-img-wrap glass-card{{ $cover->video_url ? ' hero-img-wrap--video' : '' }}{{ $rotating ? ' hero-img-wrap--slider' : '' }}"
                @if($rotating)
                    data-hero-slider
                    data-interval="{{ $cover->rotationInterval() * 1000 }}"
                    aria-roledescription="carrusel"
                    aria-label="Portada: servicios y novedades"
                @endif
            >
                @foreach($slides as $index => $slide)
                    <figure
                        class="hero-slide hero-slide--{{ $slide['kind'] }} hero-slide--{{ $slide['fit'] }}{{ $index === 0 ? ' is-active' : '' }}"
                        data-hero-slide
                        @if($rotating) aria-roledescription="diapositiva" aria-label="{{ $index + 1 }} de {{ $slides->count() }}" @endif
                        @if($index > 0) inert @endif
                    >
                        <img
                            src="{{ $slide['image'] }}"
                            alt="{{ $slide['alt'] }}"
                            @if($index === 0) loading="eager" fetchpriority="high" @else loading="lazy" decoding="async" @endif
                        />
                        @if($index === 0 && $cover->video_url)
                            <x-ambient-video :src="$cover->video_url" :poster="$cover->image_url" class="hero-video" />
                        @endif
                        @if($slide['title'])
                            <figcaption class="hero-slide-caption">
                                @if($slide['badge'])
                                    <span class="hero-slide-badge">{{ $slide['badge'] }}</span>
                                @endif
                                <a href="{{ $slide['href'] }}" class="hero-slide-link">{{ $slide['title'] }} <span aria-hidden="true">→</span></a>
                            </figcaption>
                        @endif
                    </figure>
                @endforeach

                @if($rotating)
                    <div class="hero-slider-ui">
                        <div class="hero-slider-dots">
                            @foreach($slides as $index => $slide)
                                <button type="button" class="hero-slider-dot{{ $index === 0 ? ' is-active' : '' }}" data-hero-dot="{{ $index }}" aria-label="Ver imagen {{ $index + 1 }}"></button>
                            @endforeach
                        </div>
                        <button type="button" class="hero-slider-pause" data-hero-pause aria-label="Pausar imágenes">
                            <svg class="carousel-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
                            <svg class="carousel-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg>
                        </button>
                    </div>
                    @once('hero-slider-js')
                        @push('scripts')
                            <script src="{{ asset('js/hero-slider.js') }}?v={{ @filemtime(public_path('js/hero-slider.js')) ?: '1' }}" defer></script>
                        @endpush
                    @endonce
                @endif
            </div>
        </div>
    </div>
</x-section>
