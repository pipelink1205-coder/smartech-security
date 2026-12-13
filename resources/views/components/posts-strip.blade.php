@php
    try {
        $stripPosts = \App\Models\Post::query()
            ->visible()
            ->with('service:id,name,slug,image')
            ->featuredOrder()
            ->limit(8)
            ->get();
    } catch (\Throwable) {
        $stripPosts = collect();
    }
@endphp

@if($stripPosts->isNotEmpty())
    <section class="svc-carousel posts-strip" aria-labelledby="posts-strip-title" data-carousel data-carousel-interval="6000">
        <div class="container">
            <div class="svc-carousel-head">
                <div>
                    <span class="svc-carousel-tag">Novedades</span>
                    <h2 class="svc-carousel-title" id="posts-strip-title">Noticias y ofertas vigentes</h2>
                </div>
                <div class="carousel-controls">
                    @if($stripPosts->count() > 1)
                        <button type="button" class="carousel-btn" data-carousel-prev aria-controls="posts-strip-track" aria-label="Publicación anterior">&#8249;</button>
                        <button type="button" class="carousel-btn" data-carousel-pause aria-controls="posts-strip-track" aria-label="Pausar carrusel">
                            <svg class="carousel-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
                            <svg class="carousel-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg>
                        </button>
                        <button type="button" class="carousel-btn" data-carousel-next aria-controls="posts-strip-track" aria-label="Publicación siguiente">&#8250;</button>
                    @endif
                </div>
            </div>
        </div>

        <div class="carousel" aria-roledescription="carrusel" aria-label="Novedades y ofertas">
            <ul class="carousel-track" id="posts-strip-track" data-carousel-track>
                @foreach($stripPosts as $index => $post)
                    <li class="carousel-slide posts-strip-slide" aria-roledescription="diapositiva" aria-label="{{ $index + 1 }} de {{ $stripPosts->count() }}: {{ $post->title }}">
                        <x-post-card :post="$post" />
                    </li>
                @endforeach
            </ul>
            @if($stripPosts->count() > 1)
                <div class="carousel-dots" data-carousel-dots aria-hidden="true"></div>
            @endif
        </div>

        <div class="container">
            <p class="posts-strip-more"><a href="{{ route('novedades') }}" class="service-link">Ver todas las novedades →</a></p>
        </div>
    </section>

    @once('carousel-js')
        @push('scripts')
            <script src="{{ asset('js/carousel.js') }}?v={{ @filemtime(public_path('js/carousel.js')) ?: '1' }}" defer></script>
        @endpush
    @endonce
@endif
