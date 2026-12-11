<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Locales;

class BlogController extends Controller
{
    public function index()
    {
        $posts = Post::published()
            ->where('locale', app()->getLocale())
            ->latest('published_at')
            ->paginate(9);

        return view('blog.index', compact('posts'));
    }

    public function show(string $slug)
    {
        $post = Post::published()
            ->where('locale', app()->getLocale())
            ->where('slug', $slug)
            ->first();

        // Article publié dans une autre langue (ancien lien d'avant le changement de langue
        // par défaut, ou mauvaise langue) : redirection permanente vers son adresse.
        if (! $post) {
            $other = Post::published()->where('slug', $slug)->first();
            abort_unless($other, 404);

            return redirect($other->url(), 301);
        }

        return $this->render($post);
    }

    /** Rendu commun à la page publique et à l'aperçu du back office. */
    public static function render(Post $post, bool $preview = false)
    {
        $more = Post::published()
            ->where('locale', $post->locale)
            ->whereKeyNot($post->id)
            ->latest('published_at')
            ->limit(3)
            ->get();

        // Un article n'existe que dans sa langue : le sélecteur renvoie au blog de l'autre langue.
        $alternates = [$post->locale => $post->url()];
        $switch = collect(Locales::SUPPORTED)->keys()
            ->mapWithKeys(fn ($code) => [$code => $code === $post->locale ? $post->url() : Locales::route('blog.index', [], $code)])
            ->all();

        return view('blog.show', compact('post', 'more', 'alternates', 'switch', 'preview'));
    }
}
