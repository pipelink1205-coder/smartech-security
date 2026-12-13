<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Contracts\View\View;

class PostController extends Controller
{
    private const PER_PAGE = 12;

    public function index(): View
    {
        $posts = Post::query()
            ->visible()
            ->with('service:id,name,slug,image')
            ->featuredOrder()
            ->paginate(self::PER_PAGE);

        return view('pages.novedades.index', compact('posts'));
    }

    public function show(Post $post): View
    {
        abort_unless($post->isVisible(), 404);

        $post->loadMissing('service:id,name,slug,image');

        $related = Post::query()
            ->visible()
            ->whereKeyNot($post->id)
            ->with('service:id,name,slug,image')
            ->featuredOrder()
            ->limit(3)
            ->get();

        return view('pages.novedades.show', compact('post', 'related'));
    }
}
