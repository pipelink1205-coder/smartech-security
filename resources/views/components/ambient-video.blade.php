@props(['src', 'poster' => null])

{{--
    Video decorativo en bucle, sin sonido, encima de la foto (que sigue siendo la imagen principal
    para SEO y para quien no ve el video). Lo carga public/js/media.js solo si el visitante no pidió
    menos animación ni tiene ahorro de datos, y solo cuando está en pantalla.
--}}
<div {{ $attributes->class('ambient-video') }} data-ambient-video>
    <video
        muted
        loop
        playsinline
        disablepictureinpicture
        preload="none"
        @if($poster) poster="{{ $poster }}" @endif
        aria-hidden="true"
        tabindex="-1"
    >
        <source data-src="{{ $src }}" type="{{ \App\Support\PublicMedia::videoMime($src) }}">
    </video>
    <button type="button" class="ambient-video__toggle" data-ambient-video-toggle aria-label="Pausar video" hidden>
        <svg class="ambient-video__icon-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
        <svg class="ambient-video__icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg>
    </button>
</div>

@once('media-js')
    @push('scripts')
        <script src="{{ asset('js/media.js') }}?v={{ @filemtime(public_path('js/media.js')) ?: '1' }}" defer></script>
    @endpush
@endonce
