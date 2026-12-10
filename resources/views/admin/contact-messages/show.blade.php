@extends('admin.layout')

@section('title', $message->subject)

@section('content')
    <a href="{{ route('admin.contact-messages.index', $message->archived_at ? ['box' => 'archived'] : []) }}" class="text-sm text-gray-500 hover:text-gray-900">← Messages</a>

    <div class="mt-4 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <article class="rounded-xl border border-gray-200 bg-white xl:col-span-2">
            <header class="border-b border-gray-100 px-6 py-4">
                <h2 class="text-lg font-semibold text-gray-900">{{ $message->subject }}</h2>
                <p class="mt-1 text-sm text-gray-500">
                    De <span class="font-medium text-gray-700">{{ $message->name }}</span>
                    &lt;<a href="mailto:{{ $message->email }}" class="text-primary-700 hover:underline">{{ $message->email }}</a>&gt;
                    · {{ $message->created_at->translatedFormat('d F Y à H:i') }}
                    @if ($message->locale) · <span class="uppercase">{{ $message->locale }}</span> @endif
                </p>
                @if ($message->phone)
                    <p class="mt-1 text-sm text-gray-500">
                        Tél. <a href="tel:{{ \App\Support\Phone::tel($message->phone) }}" class="text-primary-700 hover:underline">{{ $message->phone }}</a>
                        @if ($whatsapp = \App\Support\Phone::whatsapp($message->phone))
                            <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="ms-2 text-xs text-emerald-700 hover:underline">WhatsApp</a>
                        @endif
                    </p>
                @endif
            </header>
            <div class="whitespace-pre-line px-6 py-5 leading-relaxed text-gray-700" @if ($message->locale === 'ar') dir="rtl" @endif>{{ $message->message }}</div>
        </article>

        <div class="space-y-3">
            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}"
               class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">
                Répondre par email
            </a>

            <form method="POST" action="{{ route('admin.contact-messages.update', $message) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="unread">
                <button type="submit" class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Marquer comme non lu</button>
            </form>

            <form method="POST" action="{{ route('admin.contact-messages.update', $message) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="{{ $message->archived_at ? 'unarchive' : 'archive' }}">
                <button type="submit" class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    {{ $message->archived_at ? 'Restaurer dans la boîte de réception' : 'Archiver' }}
                </button>
            </form>

            <form method="POST" action="{{ route('admin.contact-messages.destroy', $message) }}" data-confirm="Supprimer définitivement ce message ?">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">Supprimer</button>
            </form>
        </div>
    </div>
@endsection
