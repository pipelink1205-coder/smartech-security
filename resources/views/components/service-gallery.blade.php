@props(['service'])

@php
    $items = $service->galleryItems();
    // Mosaico de 4 columnas con la primera foto 2×2: recortar para que la última fila quede completa.
    if ($items->count() > 5) {
        $items = $items->take($items->count() - (($items->count() + 3) % 4));
    }
@endphp

@if($items->isNotEmpty())
    <section class="sd-block sd-gallery" aria-labelledby="sd-gallery-title" data-gallery>
        <header class="sd-block-head">
            <span class="sd-block-tag">Galería</span>
            <h2 class="sd-block-title" id="sd-gallery-title">Así se ve instalado</h2>
            <p class="sd-gallery-lead">Trabajos reales de nuestro equipo en {{ $service->name }}.</p>
        </header>

        <ul class="sd-gallery-grid sd-gallery-grid--{{ min($items->count(), 5) }}">
            @foreach($items as $index => $item)
                <li class="sd-gallery-item" data-aos style="--i: {{ $index % 6 }}">
                    <button
                        type="button"
                        class="sd-gallery-thumb"
                        data-gallery-open="{{ $index }}"
                        data-src="{{ $item['url'] }}"
                        data-caption="{{ $item['caption'] }}"
                        aria-label="Ampliar foto {{ $index + 1 }} de {{ $items->count() }}{{ $item['caption'] ? ': '.$item['caption'] : '' }}"
                    >
                        <img
                            src="{{ $item['url'] }}"
                            alt="{{ $item['caption'] ?: $service->name.' instalado por Smart Tech Security' }}"
                            loading="lazy"
                            decoding="async"
                            width="800"
                            height="600"
                        />
                        @if($item['caption'])
                            <span class="sd-gallery-caption">{{ $item['caption'] }}</span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>

        <dialog class="sd-lightbox" data-gallery-dialog aria-label="Galería de {{ $service->name }}">
            <figure class="sd-lightbox-figure">
                <img src="" alt="" data-gallery-image />
                <figcaption data-gallery-caption></figcaption>
            </figure>
            <p class="sd-lightbox-count" data-gallery-count aria-live="polite"></p>
            <button type="button" class="sd-lightbox-btn sd-lightbox-close" data-gallery-close aria-label="Cerrar galería">&times;</button>
            @if($items->count() > 1)
                <button type="button" class="sd-lightbox-btn sd-lightbox-prev" data-gallery-prev aria-label="Foto anterior">&#8249;</button>
                <button type="button" class="sd-lightbox-btn sd-lightbox-next" data-gallery-next aria-label="Foto siguiente">&#8250;</button>
            @endif
        </dialog>
    </section>

    @once('media-js')
        @push('scripts')
            <script src="{{ asset('js/media.js') }}?v={{ @filemtime(public_path('js/media.js')) ?: '1' }}" defer></script>
        @endpush
    @endonce
@endif
