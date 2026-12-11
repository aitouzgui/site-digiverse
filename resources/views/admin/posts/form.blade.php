@extends('admin.layout')

@section('title', $post->exists ? 'Modifier l’article' : 'Nouvel article')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $status = old('status', $post->published_at ? 'published' : 'draft');
    @endphp

    <a href="{{ route('admin.posts.index') }}" class="text-sm text-gray-500 hover:text-gray-900">← Blog</a>

    <form method="POST" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="mt-4 grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        <div class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 xl:col-span-2">
            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium text-gray-700">Titre</label>
                <input id="title" name="title" value="{{ old('title', $post->title) }}" required maxlength="255" dir="auto" class="{{ $input }} text-base font-semibold">
                @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-gray-500">Formulez la question que se pose votre lecteur, avec le mot-clé visé (ex. « Comment organiser une élection électronique vérifiable ? »).</p>
            </div>

            <div>
                <label for="excerpt" class="mb-1.5 block text-sm font-medium text-gray-700">Chapô <span class="font-normal text-gray-500">(facultatif, 300 caractères max.)</span></label>
                <textarea id="excerpt" name="excerpt" rows="2" maxlength="300" dir="auto" class="{{ $input }}">{{ old('excerpt', $post->excerpt) }}</textarea>
                @error('excerpt') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="mb-1.5 flex items-baseline justify-between gap-3">
                    <label for="body" class="text-sm font-medium text-gray-700">Contenu</label>
                    <details class="relative text-xs text-gray-500">
                        <summary class="cursor-pointer hover:text-gray-700">Aide Markdown</summary>
                        <div class="absolute end-0 z-10 mt-2 w-72 rounded-lg border border-gray-200 bg-white p-3 font-mono leading-6 text-gray-700 shadow-lg">
                            ## Intertitre<br>### Sous-titre<br>**gras** · *italique*<br>- élément de liste<br>1. liste numérotée<br>[texte du lien](https://…)<br>> citation
                        </div>
                    </details>
                </div>
                <textarea id="body" name="body" rows="22" required dir="auto" class="{{ $input }} font-mono leading-6">{{ old('body', $post->body) }}</textarea>
                @error('body') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-gray-500">Rédigé en Markdown. Pour le référencement : des intertitres « ## », des liens vers les pages Digiverse concernées, et 600 mots ou plus.</p>
            </div>
        </div>

        <div class="space-y-6">
            <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="font-semibold text-gray-900">Publication</h2>
                <fieldset>
                    <legend class="sr-only">État</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['draft' => 'Brouillon', 'published' => 'Publié'] as $value => $label)
                            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium has-checked:border-primary-500 has-checked:bg-primary-50 has-checked:text-primary-800 border-gray-200 text-gray-600">
                                <input type="radio" name="status" value="{{ $value }}" @checked($status === $value) class="sr-only">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label for="published_at" class="mb-1.5 block text-sm font-medium text-gray-700">Date de publication</label>
                    <input id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
                    <p class="mt-1 text-xs text-gray-500">Vide = maintenant. Une date future programme la publication.</p>
                    @error('published_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-full rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer</button>
                @if ($post->exists)
                    <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener" class="block w-full rounded-lg border border-gray-200 px-4 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">Aperçu ↗</a>
                    @if ($post->isPublished())
                        <a href="{{ $post->url() }}" target="_blank" rel="noopener" class="block text-center text-xs text-primary-700 hover:underline">Voir l’article en ligne ↗</a>
                    @endif
                @endif
            </section>

            <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="font-semibold text-gray-900">Référencement</h2>
                <div>
                    <label for="locale" class="mb-1.5 block text-sm font-medium text-gray-700">Langue</label>
                    <select id="locale" name="locale" class="{{ $input }}">
                        @foreach (Locales::SUPPORTED as $code => $lang)
                            <option value="{{ $code }}" @selected(old('locale', $post->locale) === $code)>{{ $lang['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="slug" class="mb-1.5 block text-sm font-medium text-gray-700">Adresse (slug)</label>
                    <input id="slug" name="slug" value="{{ old('slug', $post->slug) }}" maxlength="255" dir="ltr" placeholder="déduite du titre" class="{{ $input }} font-mono">
                    <p class="mt-1 text-xs text-gray-500">Lettres latines, chiffres et tirets. Un titre arabe est translittéré automatiquement (ex. « kyf-nkll-almrtgaaat ») : remplacez-la de préférence par des mots-clés lisibles. Évitez de la changer après publication.</p>
                    @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="meta_description" class="mb-1.5 flex justify-between text-sm font-medium text-gray-700">
                        <span>Description Google</span>
                        <span class="font-normal text-gray-500 tabular-nums" id="meta-count"></span>
                    </label>
                    <textarea id="meta_description" name="meta_description" rows="3" maxlength="160" dir="auto" class="{{ $input }}">{{ old('meta_description', $post->meta_description) }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">Affichée sous le titre dans Google. Vide : le chapô est utilisé.</p>
                    @error('meta_description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>
    </form>

    @if ($post->exists)
        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" data-confirm="Supprimer définitivement cet article ?" class="mt-6">
            @csrf @method('DELETE')
            <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Supprimer l’article</button>
        </form>
    @endif

    @push('scripts')
        <script @nonce>
            // Compteur de caractères de la description Google
            (() => {
                const field = document.getElementById('meta_description');
                const count = document.getElementById('meta-count');
                const update = () => { count.textContent = field.value.length + ' / 160'; };
                field.addEventListener('input', update);
                update();
            })();
        </script>
    @endpush
@endsection
