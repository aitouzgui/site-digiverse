@php
    use App\Support\SeoPages;
    $featured = SeoPages::featured();
    $others = SeoPages::featured(false);
@endphp
    <!-- ============================================ -->
    <!-- PRODUITS -->
    <!-- ============================================ -->
    <section id="produits" class="border-t border-line bg-paper-2 py-16 sm:py-24 lg:py-32" aria-labelledby="produits-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="eyebrow reveal">02 · {{ __('Nos produits') }}</p>
                    <h2 id="produits-title" class="h-section reveal mt-5 text-text" style="--d:1">{{ __('Des outils pensés, construits, tenus.') }}</h2>
                    <p class="lead reveal mt-6 text-muted" style="--d:2">{{ __('Conçus au Maroc, pour les organisations marocaines et africaines. Chaque produit a son métier, tous partagent la même exigence.') }}</p>
                </div>
                <a href="#demo" class="reveal link-quiet tap inline-flex items-center gap-2" style="--d:3">{{ __('Un besoin qui n’est pas listé ? Parlons-en') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4 rtl:-scale-x-100', 'stroke' => 2])</a>
            </div>

            <div class="mt-14 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($featured as $i => $key)
                    @php $p = SeoPages::content($key); $flagship = $i === 0; @endphp
                    <a href="{{ SeoPages::url($key) }}" data-tilt
                       class="reveal group relative flex flex-col overflow-hidden {{ $flagship ? 'card-ink on-ink text-white md:col-span-2 lg:row-span-2 lg:col-span-1' : 'card' }} p-7 transition duration-300 hover:-translate-y-1 {{ $flagship ? '' : 'hover:shadow-soft' }}"
                       style="--d:{{ $i % 3 }}">
                        @if ($flagship)
                            <div class="pointer-events-none absolute -end-24 -top-24 h-64 w-64 rounded-full bg-signal/25 blur-3xl" aria-hidden="true"></div>
                        @endif
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex h-12 w-12 items-center justify-center rounded-xl {{ $flagship ? 'bg-signal text-ink-950' : 'bg-text text-white transition-colors group-hover:bg-action' }}">
                                @include('partials.icon', ['name' => SeoPages::PAGES[$key]['icon'], 'class' => 'w-6 h-6'])
                            </span>
                            <span class="mono text-xs {{ $flagship ? 'text-signal' : 'text-muted' }}" dir="ltr">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <p class="mono mt-6 text-xs uppercase tracking-[.08em] {{ $flagship ? 'text-ink-400' : 'text-action' }}">{{ $p['badge'] }}</p>
                        <h3 class="mt-2 font-display text-2xl font-bold">{{ $p['menu'] }}</h3>
                        <p class="mt-3 leading-relaxed {{ $flagship ? 'text-ink-300' : 'text-muted' }}">{{ $p['tagline'] }}</p>

                        @if ($flagship)
                            {{-- Aperçu d'un dossier : illustration, valeurs d'exemple --}}
                            <div class="mt-8 overflow-hidden rounded-xl border border-ink-700 bg-ink-950 text-xs" aria-hidden="true">
                                <div class="flex items-center justify-between border-b border-ink-800 px-4 py-2.5">
                                    <span class="font-semibold text-white">{{ __('Dossier') }} <span class="mono text-ink-400" dir="ltr">2026/0412</span></span>
                                    <span class="status status-go">{{ __('En cours') }}</span>
                                </div>
                                <ul class="space-y-2 p-4">
                                    @foreach ([[__('Audience fixée'), 'J-3', 'status-warn'], [__('Conclusions déposées'), __('Fait'), 'status-ok'], [__('Facture d’honoraires'), __('Émise'), 'status-ok']] as [$label, $state, $cls])
                                    <li class="flex items-center justify-between rounded-lg bg-ink-900 px-3 py-2.5"><span class="text-ink-300">{{ $label }}</span><span class="status {{ $cls }}">{{ $state }}</span></li>
                                    @endforeach
                                </ul>
                                <p class="perforation mx-4 py-3 text-[11px] text-ink-400">{{ __('Illustration · valeurs d’exemple') }}</p>
                            </div>
                        @endif

                        <ul class="mt-6 flex flex-wrap gap-2">
                            @foreach ($p['points'] as $point)
                            <li class="rounded-full border px-3 py-1 text-xs font-medium {{ $flagship ? 'border-ink-700 text-ink-300' : 'border-line text-muted' }}">{{ $point }}</li>
                            @endforeach
                        </ul>
                        <span class="mt-auto inline-flex items-center gap-1.5 pt-7 text-sm font-semibold {{ $flagship ? 'text-signal' : 'text-action' }}">
                            {{ __('Explorer') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4 transition-transform group-hover:translate-x-1 rtl:-scale-x-100', 'stroke' => 2])
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Produits complémentaires --}}
            <div class="reveal mt-10 grid gap-4 rounded-[20px] border border-dashed border-line bg-paper p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
                @foreach ($others as $key)
                    @php $p = SeoPages::content($key); @endphp
                    <a href="{{ SeoPages::url($key) }}" class="group flex items-center gap-4 rounded-xl p-2 transition hover:bg-white">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-paper-2 text-action">@include('partials.icon', ['name' => SeoPages::PAGES[$key]['icon'], 'class' => 'w-5 h-5'])</span>
                        <span>
                            <span class="block font-semibold text-text group-hover:text-action">{{ $p['menu'] }}</span>
                            <span class="block text-sm text-muted">{{ $p['tagline'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
