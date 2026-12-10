@extends('admin.layout')

@section('title', 'Blog')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <nav class="flex gap-1" aria-label="Langue">
            @foreach (['' => 'Toutes'] + collect(Locales::SUPPORTED)->map(fn ($l) => $l['label'])->all() as $code => $label)
                @php $active = (string) $locale === (string) $code; @endphp
                <a href="{{ route('admin.posts.index', array_filter(['locale' => $code])) }}"
                   @class([
                       'whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium transition',
                       'bg-gray-900 text-white' => $active,
                       'text-gray-600 hover:bg-white hover:text-gray-900' => ! $active,
                   ])>{{ $label }}</a>
            @endforeach
        </nav>
        <a href="{{ route('admin.posts.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16m8-8H4"/></svg>
            Nouvel article
        </a>
    </div>

    <div class="mt-4 overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-start font-medium">Titre</th>
                        <th class="px-5 py-3 text-start font-medium">Langue</th>
                        <th class="px-5 py-3 text-start font-medium">État</th>
                        <th class="hidden px-5 py-3 text-start font-medium sm:table-cell">Modifié</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($posts as $post)
                        <tr class="relative hover:bg-gray-50">
                            <td class="px-5 py-3">
                                <a href="{{ route('admin.posts.edit', $post) }}" class="font-medium text-gray-900 after:absolute after:inset-0" dir="auto">{{ $post->title }}</a>
                                <p class="font-mono text-xs text-gray-500">/{{ $post->slug }}</p>
                            </td>
                            <td class="px-5 py-3 uppercase text-gray-600">{{ $post->locale }}</td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @if ($post->isPublished())
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">Publié le {{ $post->published_at->format('d/m/Y') }}</span>
                                @elseif ($post->isScheduled())
                                    <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-200">Programmé · {{ $post->published_at->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-200">Brouillon</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-5 py-3 text-gray-500 sm:table-cell">{{ $post->updated_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-14 text-center text-gray-500">Aucun article pour le moment. Commencez par « Nouvel article ».</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
