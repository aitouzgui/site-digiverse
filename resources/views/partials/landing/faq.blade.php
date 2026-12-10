    <!-- ============================================ -->
    <!-- FAQ -->
    <!-- ============================================ -->
    <section id="faq" class="border-t border-line bg-paper-2 py-16 sm:py-24 lg:py-32" aria-labelledby="faq-title">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-8 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
            <div class="lg:sticky lg:top-32 lg:self-start">
                <p class="eyebrow reveal">10 · FAQ</p>
                <h2 id="faq-title" class="h-section reveal mt-5 text-text" style="--d:1">{{ __('Questions fréquentes') }}</h2>
                <p class="reveal mt-6 text-muted" style="--d:2">{{ __('Une autre question ?') }} <a href="#contact" class="tap link-quiet">{{ __('Écrivez-nous') }}</a></p>
            </div>
            <div>
            @php
                // Une seule source pour l'affichage et les données structurées FAQPage (Google).
                $faqs = [
                    ['q' => __('Avocatique X fonctionne-t-il avec Mahakim.ma ?'),
                     'a' => __('Oui. Avocatique X remonte les audiences et les délais actifs depuis Mahakim.ma, avec des alertes à J-3 pour ne rien laisser passer.')],
                    ['q' => __('Pouvez-vous reprendre les données de notre ancien logiciel ?'),
                     'a' => __('Oui. Nous importons vos données depuis votre ancienne base ou depuis des fichiers Excel, puis nous vérifions la reprise avec vous avant la mise en service.')],
                    ['q' => __('Le vote électronique respecte-t-il le secret du vote ?'),
                     'a' => __('Chaque bulletin est chiffré dès son dépôt. L’électeur peut vérifier que son vote a été compté sans que son choix soit révélé, et nos systèmes sont conçus pour être audités par un tiers.')],
                    ['q' => __('Peut-on organiser une assemblée générale à distance ?'),
                     'a' => __('Oui : vote à distance, procurations et suivi du quorum en temps réel, pour les associations, fédérations, ordres et entreprises.')],
                    ['q' => __('Vos produits sont-ils disponibles en arabe ?'),
                     'a' => __('Nos produits juridiques proposent une interface bilingue arabe / français.')],
                    ['q' => __('Peut-on activer Hotel OS progressivement ?'),
                     'a' => __('Oui. Trois niveaux se succèdent (Essential, Smart Hotel puis AI Hotel) et vous activez les modules à votre rythme.')],
                    ['q' => __('Comment se passe l’assistance après la mise en service ?'),
                     'a' => __('Par téléphone, par prise en main à distance ou par intervention sur site, selon la situation. Vos équipes sont formées à la mise en service.')],
                    ['q' => __('Développez-vous des applications sur-mesure ?'),
                     'a' => __('Oui. De l’étude des besoins à la maintenance, nous construisons des applications adaptées aux procédures de chaque organisme, et nous y intégrons l’IA lorsque c’est utile.')],
                    ['q' => __('Comment sont fixés vos tarifs ?'),
                     'a' => __('Sur devis, selon le produit, la taille de votre organisation et les modules retenus. Décrivez votre besoin dans le formulaire : nous revenons vers vous sous 48 heures ouvrées.')],
                ];
            @endphp
            <div class="divide-y divide-line border-y border-line">
                @foreach ($faqs as $faq)
                <details class="faq-item group">
                    <summary class="flex cursor-pointer items-start justify-between gap-6 py-6 text-start">
                        <span class="font-display text-lg font-semibold text-text group-hover:text-action">{{ $faq['q'] }}</span>
                        <span class="faq-icon mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-line bg-paper text-text">@include('partials.icon', ['name' => 'plus', 'class' => 'w-4 h-4', 'stroke' => 2])</span>
                    </summary>
                    <div class="max-w-2xl pb-7 pe-14 leading-relaxed text-muted">
                        {{ $faq['a'] }}
                    </div>
                </details>
                @endforeach
            </div>
            </div>
        </div>
        <script type="application/ld+json">
        {!! json_encode([
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'inLanguage' => app()->getLocale(),
            'mainEntity' => array_map(fn ($faq) => [
                '@type' => 'Question',
                'name'  => $faq['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
            ], $faqs),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
    </section>
