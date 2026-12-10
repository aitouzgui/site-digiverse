{{-- Classement en barres horizontales : $title, $unit, $rows (label, value, mono?), $class --}}
@php $top = max(1, $rows->max('value') ?? 0); @endphp
<section class="rounded-xl border border-gray-200 bg-white p-5 {{ $class ?? '' }}">
    <div class="flex items-baseline justify-between gap-3">
        <h2 class="font-semibold text-gray-900">{{ $title }}</h2>
        <span class="text-xs text-gray-500">{{ $unit }}</span>
    </div>
    @if ($rows->isEmpty())
        <p class="py-8 text-center text-sm text-gray-500">Pas encore de données sur cette période.</p>
    @else
        <ul class="mt-4 space-y-2.5">
            @foreach ($rows as $row)
                <li class="group" title="{{ $row['label'] }} : {{ number_format($row['value'], 0, ',', ' ') }} {{ $unit }}">
                    <div class="flex items-baseline justify-between gap-4 text-sm">
                        <span class="truncate text-gray-700 {{ ! empty($row['mono']) ? 'font-mono text-xs' : '' }}" dir="auto">{{ $row['label'] }}</span>
                        <span class="shrink-0 tabular-nums font-medium text-gray-900">{{ number_format($row['value'], 0, ',', ' ') }}</span>
                    </div>
                    <div class="mt-1 h-1.5 rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-primary-400 transition group-hover:bg-primary-800" style="width: {{ max(1, $row['value'] / $top * 100) }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
