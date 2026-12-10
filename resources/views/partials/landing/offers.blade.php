@php
    $tiers = [
        ['name' => 'Essential', 'desc' => __('Le socle pour exploiter l’hôtel au quotidien.'), 'featured' => false,
         'features' => [__('Réservation & channel manager'), __('PMS : réception, chambres'), __('Facturation'), __('Reporting de base')]],
        ['name' => 'Smart Hotel', 'desc' => __('Les équipes et le client connectés en temps réel.'), 'featured' => true,
         'features' => [__('Tout Essential, plus :'), __('Housekeeping & maintenance'), __('POS et facture de séjour unifiée'), __('QR chambre & WhatsApp'), __('CRM & services additionnels')]],
        ['name' => 'AI Hotel', 'desc' => __('L’intelligence artificielle au service de la direction.'), 'featured' => false,
         'features' => [__('Tout Smart Hotel, plus :'), __('Assistant de direction'), __('Concierge IA'), __('Analyse des avis clients'), __('Recommandations de prix & alertes')]],
    ];
@endphp
    <!-- ============================================ -->
    <!-- OFFRES HOTEL OS -->
    <!-- ============================================ -->
    <section id="offres" class="bg-paper py-16 sm:py-24 lg:py-32" aria-labelledby="offres-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <p class="eyebrow reveal justify-center">07 · {{ __('Digiverse Hotel OS') }}</p>
                <h2 id="offres-title" class="h-section reveal mt-5 text-text" style="--d:1">{{ __('Activez les modules à votre rythme.') }}</h2>
                <p class="lead reveal mt-6 text-muted" style="--d:2">{{ __('Trois niveaux qui s’empilent : commencez par le socle opérationnel, ajoutez l’expérience client, puis le pilotage par l’IA.') }}</p>
            </div>

            <div class="mt-14 grid gap-5 lg:grid-cols-3 lg:items-stretch">
                @foreach ($tiers as $i => $tier)
                <div class="reveal relative flex flex-col p-7 sm:p-8 {{ $tier['featured'] ? 'card-ink on-ink text-white lg:-my-4 lg:py-12' : 'card shadow-soft' }}" style="--d:{{ $i }}">
                    @if ($tier['featured'])
                    <span class="mono absolute -top-3 start-7 rounded-full bg-gradient-to-r from-signal to-rose px-3 py-1 text-[11px] uppercase tracking-[.08em] text-white">{{ __('Le plus choisi') }}</span>
                    @endif
                    <p class="mono text-xs uppercase tracking-[.08em] {{ $tier['featured'] ? 'text-signal' : 'text-action' }}" dir="ltr">0{{ $i + 1 }}</p>
                    <h3 class="mt-3 font-display text-3xl font-bold">{{ $tier['name'] }}</h3>
                    <p class="mt-2 text-sm {{ $tier['featured'] ? 'text-ink-300' : 'text-muted' }}">{{ $tier['desc'] }}</p>
                    <ul class="perforation mt-6 flex-1 space-y-3 pt-6">
                        @foreach ($tier['features'] as $feature)
                        <li class="flex items-start gap-3 text-sm"><span class="mt-0.5 {{ $tier['featured'] ? 'text-signal' : 'text-ok' }}">@include('partials.icon', ['name' => 'check', 'class' => 'w-4 h-4', 'stroke' => 2.5])</span>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a href="#demo" data-product="hotel-os" class="btn mt-8 w-full {{ $tier['featured'] ? 'btn-signal' : 'btn-ghost' }}">{{ __('Demander un devis') }}</a>
                </div>
                @endforeach
            </div>
            <p class="reveal mt-10 text-center text-sm text-muted">{{ __('Tarification sur devis, selon la taille de l’établissement et les modules activés.') }} <a href="{{ \App\Support\SeoPages::url('hotel-os') }}" class="tap link-quiet">{{ __('Tout savoir sur Hotel OS') }}</a></p>
        </div>
    </section>
