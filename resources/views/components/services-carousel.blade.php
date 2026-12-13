@props(['services'])

@if($services->isNotEmpty())
    <section class="svc-carousel" aria-labelledby="svc-carousel-title" data-carousel data-carousel-interval="5000">
        <div class="container">
            <div class="svc-carousel-head">
                <div>
                    <span class="svc-carousel-tag">Lo que hacemos</span>
                    <h2 class="svc-carousel-title" id="svc-carousel-title">Conozca nuestros servicios</h2>
                </div>
                <div class="carousel-controls">
                    <button type="button" class="carousel-btn" data-carousel-prev aria-controls="svc-carousel-track" aria-label="Servicio anterior">&#8249;</button>
                    <button type="button" class="carousel-btn" data-carousel-pause aria-controls="svc-carousel-track" aria-label="Pausar carrusel">
                        <svg class="carousel-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
                        <svg class="carousel-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg>
                    </button>
                    <button type="button" class="carousel-btn" data-carousel-next aria-controls="svc-carousel-track" aria-label="Servicio siguiente">&#8250;</button>
                </div>
            </div>
        </div>

        <div class="carousel" aria-roledescription="carrusel" aria-label="Servicios de Smart Tech Security">
            <ul class="carousel-track" id="svc-carousel-track" data-carousel-track>
                @foreach($services as $index => $service)
                    <li class="carousel-slide svc-slide" aria-roledescription="diapositiva" aria-label="{{ $index + 1 }} de {{ $services->count() }}: {{ $service->name }}">
                        <a href="{{ route('servicios.show', $service->slug) }}" class="svc-slide-card">
                            <img src="{{ $service->image_url }}" alt="" loading="lazy" decoding="async" width="640" height="420" />
                            <span class="svc-slide-shade" aria-hidden="true"></span>
                            <span class="svc-slide-body">
                                <span class="svc-slide-icon"><x-service-icon :icon="$service->icon" :name="$service->name" size="sm" /></span>
                                <span class="svc-slide-name">{{ $service->name }}</span>
                                <span class="svc-slide-text">{{ \Illuminate\Support\Str::limit((string) ($service->highlight ?: $service->description), 90) }}</span>
                                <span class="svc-slide-link">Ver servicio →</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="carousel-dots" data-carousel-dots aria-hidden="true"></div>
        </div>
    </section>

    @once('carousel-js')
        @push('scripts')
            <script src="{{ asset('js/carousel.js') }}?v={{ @filemtime(public_path('js/carousel.js')) ?: '1' }}" defer></script>
        @endpush
    @endonce
@endif
