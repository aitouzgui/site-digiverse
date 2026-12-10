@extends('admin.layout')

@section('title', 'Messages')

@section('content')
    @php
        $tabs = ['inbox' => 'Boîte de réception', 'unread' => 'Non lus', 'archived' => 'Archivés'];
    @endphp

    <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
        <nav class="-mx-1 flex gap-1 overflow-x-auto pb-1" aria-label="Dossiers">
            @foreach ($tabs as $code => $label)
                @php $active = $box === $code; @endphp
                <a href="{{ route('admin.contact-messages.index', array_filter(['box' => $code === 'inbox' ? null : $code, 'q' => request('q')])) }}"
                   @class([
                       'whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium transition',
                       'bg-gray-900 text-white' => $active,
                       'text-gray-600 hover:bg-white hover:text-gray-900' => ! $active,
                   ])>
                    {{ $label }} <span class="ms-1 tabular-nums {{ $active ? 'text-gray-300' : 'text-gray-500' }}">{{ $counts[$code] }}</span>
                </a>
            @endforeach
        </nav>
        @include('admin.partials.search', ['placeholder' => 'Nom, email, sujet…', 'keep' => ['box']])
    </div>

    <div class="mt-4 overflow-hidden rounded-xl border border-gray-200 bg-white">
        <ul class="divide-y divide-gray-100">
            @forelse ($messages as $message)
                <li>
                    <a href="{{ route('admin.contact-messages.show', $message) }}" class="flex items-start gap-4 px-5 py-4 hover:bg-gray-50">
                        <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $message->isRead() ? 'bg-transparent' : 'bg-primary-700' }}" aria-hidden="true"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline justify-between gap-3">
                                <p class="truncate text-sm {{ $message->isRead() ? 'text-gray-700' : 'font-semibold text-gray-900' }}">
                                    {{ $message->name }}
                                    @unless ($message->isRead()) <span class="sr-only">(non lu)</span> @endunless
                                </p>
                                <time class="shrink-0 text-xs text-gray-500" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y H:i') }}</time>
                            </div>
                            <p class="truncate text-sm {{ $message->isRead() ? 'text-gray-600' : 'font-medium text-gray-900' }}">{{ $message->subject }}</p>
                            <p class="truncate text-sm text-gray-500">{{ \Illuminate\Support\Str::limit($message->message, 140) }}</p>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-gray-500">Aucun message dans ce dossier.</li>
            @endforelse
        </ul>
    </div>

    <div class="mt-4">{{ $messages->links() }}</div>
@endsection
