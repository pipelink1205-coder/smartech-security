@props(['post', 'headingLevel' => 3])

@php
    $tag = 'h'.max(2, min(4, (int) $headingLevel));
@endphp

<article {{ $attributes->class(['post-card', 'post-card--'.$post->type]) }}>
    <a href="{{ $post->url }}" class="post-card-link">
        <span class="post-card-media">
            @if($post->image_url)
                <img src="{{ $post->image_url }}" alt="{{ $post->image_alt ?: $post->title }}" loading="lazy" decoding="async" width="640" height="400" />
            @else
                <span class="post-card-placeholder" aria-hidden="true"><img src="/images/logo-transparent.png" alt="" width="96" height="110" loading="lazy" /></span>
            @endif
            <span class="post-badge post-badge--{{ $post->type }}">{{ $post->typeLabel() }}</span>
        </span>
        <span class="post-card-body">
            <time class="post-card-date" datetime="{{ $post->display_date->toDateString() }}">{{ $post->dateLabel($post->display_date) }}</time>
            <{{ $tag }} class="post-card-title">{{ $post->title }}</{{ $tag }}>
            <span class="post-card-excerpt">{{ $post->excerpt }}</span>
            @if($post->ends_at && $post->type !== \App\Models\Post::TYPE_NOTICIA)
                <span class="post-card-until">Válida hasta el {{ $post->dateLabel($post->ends_at, withYear: false) }}</span>
            @endif
            <span class="post-card-more">{{ $post->type === \App\Models\Post::TYPE_NOTICIA ? 'Leer noticia' : 'Ver detalles' }} →</span>
        </span>
    </a>
</article>
