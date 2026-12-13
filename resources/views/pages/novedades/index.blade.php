<x-app-layout
    :title="\App\Support\Seo::page('novedades')['title']"
    :description="\App\Support\Seo::page('novedades')['description']"
    :canonical="\App\Support\Seo::url('/novedades'.($posts->currentPage() > 1 ? '?page='.$posts->currentPage() : ''))"
>
    <section class="news-hero">
        <div class="container">
            <nav class="sd-breadcrumb" aria-label="Ruta de navegación">
                <a href="{{ route('home') }}">Inicio</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Novedades</span>
            </nav>
            <span class="sd-hero-kicker">Noticias · Ofertas · Promociones</span>
            <h1 class="news-hero-title">Novedades y ofertas</h1>
            <p class="news-hero-lead">Lo nuevo en seguridad electrónica, IPTV, redes y tecnología, y las ofertas vigentes de Smart Tech Security.</p>
        </div>
    </section>

    <section class="news-list">
        <div class="container">
            @if($posts->isEmpty())
                <div class="news-empty glass-card glass-card--pad">
                    <h2>Pronto publicaremos novedades</h2>
                    <p>Mientras tanto, conozca nuestros servicios o escríbanos para una visita técnica gratuita.</p>
                    <a href="{{ route('servicios') }}" class="btn btn-primary">Ver servicios</a>
                </div>
            @else
                <div class="news-grid">
                    @foreach($posts as $post)
                        <x-post-card :post="$post" :heading-level="2" data-aos />
                    @endforeach
                </div>
                @if($posts->hasPages())
                    <nav class="news-pagination" aria-label="Paginación">
                        @if($posts->previousPageUrl())
                            <a href="{{ $posts->previousPageUrl() }}" class="btn btn-outline" rel="prev">← Más recientes</a>
                        @endif
                        <span>Página {{ $posts->currentPage() }} de {{ $posts->lastPage() }}</span>
                        @if($posts->nextPageUrl())
                            <a href="{{ $posts->nextPageUrl() }}" class="btn btn-outline" rel="next">Anteriores →</a>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>
</x-app-layout>
