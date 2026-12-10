<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BlogController;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $locale = Locales::isSupported($request->query('locale')) ? $request->query('locale') : null;

        $posts = Post::query()
            ->when($locale, fn ($q) => $q->where('locale', $locale))
            ->orderByRaw('published_at is null desc')   // brouillons d'abord
            ->latest('published_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.posts.index', compact('posts', 'locale'));
    }

    public function create()
    {
        return view('admin.posts.form', ['post' => new Post(['locale' => Locales::DEFAULT])]);
    }

    public function store(Request $request)
    {
        $post = new Post;
        $post->user_id = $request->user()->id;
        $this->save($request, $post);

        return redirect()->route('admin.posts.edit', $post)->with('status', 'Article créé.');
    }

    public function edit(Post $post)
    {
        return view('admin.posts.form', compact('post'));
    }

    public function update(Request $request, Post $post)
    {
        $this->save($request, $post);

        return back()->with('status', 'Article enregistré.');
    }

    public function destroy(Post $post)
    {
        $post->delete();

        return redirect()->route('admin.posts.index')->with('status', 'Article supprimé.');
    }

    /** Aperçu dans la mise en page publique, même pour un brouillon. */
    public function preview(Post $post)
    {
        app()->setLocale($post->locale);

        return BlogController::render($post, preview: true);
    }

    private function save(Request $request, Post $post): void
    {
        // Slug déduit du titre s'il est laissé vide (un titre arabe est translittéré en lettres latines).
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title'))]);

        $validated = $request->validate([
            'locale'           => ['required', Rule::in(array_keys(Locales::SUPPORTED))],
            'title'            => 'required|string|max:255',
            'slug'             => [
                'required', 'string', 'max:255',
                Rule::unique('posts')->where('locale', $request->input('locale'))->ignore($post->id),
            ],
            'excerpt'          => 'nullable|string|max:300',
            'meta_description' => 'nullable|string|max:160',
            'body'             => 'required|string',
            'status'           => 'required|in:draft,published',
            'published_at'     => 'nullable|date',
        ], [
            'slug.required' => 'Indiquez l’adresse de l’article (lettres latines, chiffres et tirets), par exemple « reduire-les-retours ».',
            'slug.unique'   => 'Un article de cette langue utilise déjà cette adresse.',
        ]);

        $post->fill($validated);
        $post->published_at = $validated['status'] === 'draft'
            ? null
            : ($validated['published_at'] ?? null) ?? $post->published_at ?? now();
        $post->save();
    }
}
