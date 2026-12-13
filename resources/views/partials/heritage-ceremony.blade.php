{{--
    Mémoire du Barreau — scène « cérémonie » : carrousel plein écran des anciens Bâtonniers.

    Rendu côté serveur (contenu lisible sans JavaScript), animé en CSS ; le script ne fait que
    changer de diapositive. Ouverture → portraits (cadre doré ou double porte, selon le réglage),
    carton à chaque nouvelle décennie → clôture en mosaïque → reprise en boucle.
    Commandes : précédent / lecture-pause / suivant, son, plein écran, frise de vignettes,
    flèches du clavier, espace, F, glissé au doigt. ?autostart=1 saute le carton d'ouverture
    (poste de projection autonome).

    $presidents : fiches publiées, dans l'ordre de la galerie.
--}}
@use('App\Support\HeritageShow')

@php
    $locale = Locales::current();
    $seconds = HeritageShow::seconds();
    $style = HeritageShow::style();
    $showNumber = HeritageShow::showNumber();
    $soundtrack = HeritageShow::soundtrackUrl();
    $rtl = Locales::isRtl();
    $previousDecade = null;
    // Particules dorées : positions déterministes (pas de hasard, rendu stable d'un chargement à l'autre).
    $particles = collect(range(1, 22))->map(fn ($i) => [
        'x' => ($i * 37) % 100, 'size' => 2 + ($i * 7) % 5, 'delay' => -(($i * 13) % 19), 'dur' => 14 + ($i * 11) % 12, 'drift' => (($i * 29) % 60) - 30,
    ]);
@endphp

<style>
    .mb-stage{--gold:#E8C77E;--gold-2:#B8862B;--gold-3:#F7E7B4;--dur:{{ $seconds }}s;position:relative;isolation:isolate;overflow:hidden;background:#07060C;color:#fff;height:100svh;min-height:640px;max-height:1100px}
    .mb-stage:fullscreen{max-height:none;height:100vh}
    .mb-bg{position:absolute;inset:-40px;z-index:-3;background-size:cover;background-position:center 20%;filter:blur(38px) saturate(.6) brightness(.32);transform:scale(1.15);opacity:0;transition:opacity 1.6s ease}
    .mb-bg.is-on{opacity:1}
    .mb-stage::before{content:"";position:absolute;inset:0;z-index:-2;background:radial-gradient(ellipse 55% 70% at 32% 42%,rgba(232,199,126,.16),transparent 70%),radial-gradient(ellipse at center,transparent 35%,rgba(0,0,0,.75) 100%)}
    [dir=rtl] .mb-stage::before{background:radial-gradient(ellipse 55% 70% at 68% 42%,rgba(232,199,126,.16),transparent 70%),radial-gradient(ellipse at center,transparent 35%,rgba(0,0,0,.75) 100%)}
    .mb-stage::after{content:"";position:absolute;inset:auto 0 0;height:38%;z-index:-1;background:linear-gradient(to top,rgba(7,6,12,.95),transparent)}
    .mb-particles{position:absolute;inset:0;z-index:-1;pointer-events:none}
    .mb-particles i{position:absolute;bottom:-10px;left:var(--x);width:var(--s);height:var(--s);border-radius:50%;background:var(--gold-3);box-shadow:0 0 10px 2px rgba(232,199,126,.6);opacity:0;animation:mb-float var(--t) linear var(--dl) infinite}
    @keyframes mb-float{0%{transform:translate(0,0);opacity:0}12%{opacity:.75}85%{opacity:.4}100%{transform:translate(var(--dx),-105svh);opacity:0}}

    /* Diapositives */
    .mb-slides{position:absolute;inset:0}
    .mb-slide{position:absolute;inset:0;display:grid;align-items:center;gap:clamp(1.5rem,4vw,4.5rem);grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);padding:6.5rem clamp(1.25rem,6vw,7rem) 9.5rem;opacity:0;visibility:hidden;transition:opacity 1.1s ease,visibility 0s linear 1.1s}
    .mb-slide.is-active{opacity:1;visibility:visible;transition:opacity 1.1s ease .15s,visibility 0s}
    /* Mobile : colonne ; le portrait prend la hauteur laissée par le texte, rien ne passe sous le menu ni sous les commandes. */
    @media (max-width:767px){
        .mb-stage .mb-slide{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1rem;padding:5rem 1.25rem 6.75rem;text-align:center}
        .mb-stage .mb-portrait{flex:1 1 0;min-height:110px;max-height:46svh;width:100%;min-width:0;display:flex;flex-direction:column;align-items:center}
        .mb-stage .mb-frame{height:100%;width:auto;max-width:64vw}
        .mb-stage .mb-reflect{display:none}
        .mb-stage .mb-text{flex:none;width:100%}
        .mb-stage .mb-term{margin-top:0;font-size:1.45rem}
        .mb-stage .mb-name{margin-top:.6rem;font-size:clamp(1.4rem,6.4vw,1.9rem)}
        .mb-stage .mb-other{margin-top:.35rem;font-size:.95rem}
        .mb-stage .mb-rule{margin-top:.8rem}
        .mb-stage .mb-bio{margin-top:.75rem;font-size:.92rem;line-height:1.55}
    }
    @media (max-width:767px) and (max-height:700px){
        .mb-stage .mb-rule{display:none}
        .mb-stage .mb-bio{-webkit-line-clamp:2}
    }

    /* Cadre doré en volume, lente caméra */
    .mb-portrait{justify-self:center;perspective:1400px;width:min(100%,30vw,430px,calc((min(100svh,1100px) - 18rem) * .8));min-width:180px}
    .mb-stage:fullscreen .mb-portrait{width:min(100%,32vw,560px,calc((100vh - 18rem) * .8))}
        .mb-frame{position:relative;aspect-ratio:4/5;padding:clamp(8px,1vw,14px);border-radius:6px;background:linear-gradient(135deg,var(--gold-3),var(--gold-2) 28%,var(--gold) 52%,#8A5E17 78%,var(--gold-3));box-shadow:0 50px 90px -30px rgba(0,0,0,.95),0 0 0 1px rgba(255,255,255,.12) inset,0 0 70px rgba(232,199,126,.18);transform:rotateY(-14deg) rotateX(4deg) scale(.92);transform-style:preserve-3d}
    [dir=rtl] .mb-frame{transform:rotateY(14deg) rotateX(4deg) scale(.92)}
    .mb-slide.is-active .mb-frame{animation:mb-camera calc(var(--dur) + 1.5s) cubic-bezier(.25,.6,.3,1) forwards}
    [dir=rtl] .mb-slide.is-active .mb-frame{animation-name:mb-camera-rtl}
    @keyframes mb-camera{0%{transform:rotateY(-16deg) rotateX(5deg) scale(.88)}100%{transform:rotateY(7deg) rotateX(-1deg) scale(1)}}
    @keyframes mb-camera-rtl{0%{transform:rotateY(16deg) rotateX(5deg) scale(.88)}100%{transform:rotateY(-7deg) rotateX(-1deg) scale(1)}}
    .mb-canvas{position:relative;height:100%;overflow:hidden;border-radius:2px;background:#0d0c14;box-shadow:0 0 0 3px rgba(60,38,6,.65),0 0 25px rgba(0,0,0,.8) inset}
    .mb-canvas img{width:100%;height:100%;object-fit:cover;object-position:center 18%;transform:scale(1.02)}
    .mb-slide.is-active .mb-canvas img{animation:mb-kenburns calc(var(--dur) + 2s) ease-out forwards}
    @keyframes mb-kenburns{to{transform:scale(1.14) translateY(-2%)}}
    .mb-initials{display:flex;height:100%;align-items:center;justify-content:center;font:700 clamp(3rem,7vw,6rem)/1 var(--font-display);color:var(--gold)}
    .mb-canvas::after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,transparent 35%,rgba(255,255,255,.22) 48%,transparent 60%);transform:translateX(-120%)}
    .mb-slide.is-active .mb-canvas::after{animation:mb-shine 2.2s ease .9s}
    @keyframes mb-shine{to{transform:translateX(120%)}}
    .mb-reflect{height:60px;margin-top:10px;border-radius:6px;background:radial-gradient(ellipse 50% 100% at 50% 0,rgba(232,199,126,.22),transparent 70%);filter:blur(4px)}

    /* Double porte */
    .mb-doors{position:absolute;inset:0;display:flex;perspective:1200px;pointer-events:none}
    .mb-doors span{flex:1;background:repeating-linear-gradient(90deg,rgba(0,0,0,.18) 0 2px,transparent 2px 22px),linear-gradient(160deg,#4a2c12,#2a170a 60%,#3b220e);box-shadow:inset 0 0 0 6px rgba(184,134,43,.55),inset 0 0 0 9px rgba(0,0,0,.4);transition:transform 1.6s cubic-bezier(.6,0,.2,1) .5s}
    .mb-doors span:first-child{transform-origin:left center}
    .mb-doors span:last-child{transform-origin:right center}
    .mb-slide.is-active .mb-doors span:first-child{transform:rotateY(-108deg)}
    .mb-slide.is-active .mb-doors span:last-child{transform:rotateY(108deg)}

    /* Texte */
    .mb-text{position:relative;max-width:40rem}
    @media (max-width:767px){.mb-text{margin-inline:auto}}
    .mb-reveal{opacity:0;transform:translateY(22px);filter:blur(6px);transition:opacity .9s ease,transform 1s cubic-bezier(.2,.7,.2,1),filter .9s ease;transition-delay:0s}
    .mb-slide.is-active .mb-reveal{opacity:1;transform:none;filter:none;transition-delay:calc(var(--d,0s) + .55s)}
    .mb-stage.is-chapter .mb-slide.is-active .mb-reveal{transition-delay:calc(var(--d,0s) + 2.1s)}
    .mb-number{display:inline-flex;align-items:center;gap:.6rem;font:500 .8rem/1 var(--font-mono);letter-spacing:.2em;text-transform:uppercase;color:var(--gold)}
    .mb-number::before{content:"";width:2.5rem;height:1px;background:currentColor}
    .mb-term{margin-top:.9rem;font:600 clamp(1.6rem,3.4vw,3rem)/1 var(--font-mono);letter-spacing:-.02em;background:linear-gradient(90deg,var(--gold-3),var(--gold) 50%,var(--gold-2));-webkit-background-clip:text;background-clip:text;color:transparent}
    .mb-name{margin-top:1rem;font:750 clamp(1.9rem,4.4vw,4rem)/1.05 var(--font-display);letter-spacing:-.03em;text-wrap:balance}
    .mb-other{margin-top:.7rem;font-size:clamp(1rem,1.8vw,1.4rem);color:rgba(255,255,255,.62)}
    .mb-rule{width:5rem;height:2px;margin-top:1.4rem;background:linear-gradient(90deg,var(--gold),transparent);transform-origin:left}
    [dir=rtl] .mb-rule{background:linear-gradient(-90deg,var(--gold),transparent);transform-origin:right}
    @media (max-width:767px){.mb-rule{margin-inline:auto}}
    .mb-bio{margin-top:1.2rem;font-size:clamp(.95rem,1.4vw,1.15rem);line-height:1.7;color:rgba(255,255,255,.75)}
    @media (max-width:767px){.mb-bio{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}}

    /* Année fantôme en arrière-plan */
    .mb-ghost{position:absolute;inset-inline-end:-2vw;top:50%;z-index:-1;font:800 clamp(8rem,26vw,24rem)/1 var(--font-display);letter-spacing:-.05em;color:transparent;-webkit-text-stroke:1px rgba(232,199,126,.13);transform:translateY(-50%);opacity:0;transition:opacity 1.2s ease;pointer-events:none;white-space:nowrap}
    .mb-slide.is-active .mb-ghost{opacity:1;animation:mb-ghost calc(var(--dur) + 2s) linear forwards}
    @keyframes mb-ghost{from{transform:translate(4%,-50%)}to{transform:translate(-4%,-50%)}}
    @media (max-width:767px){.mb-ghost{top:30%;font-size:clamp(6rem,34vw,9rem)}}

    /* Carton de décennie */
    .mb-chapter{position:absolute;inset:0;z-index:5;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1rem;pointer-events:none;opacity:0;background:radial-gradient(ellipse at center,rgba(7,6,12,.55),rgba(7,6,12,.92))}
    .mb-stage.is-chapter .mb-chapter{animation:mb-chapter 2.3s ease forwards}
    .mb-chapter strong{font:750 clamp(3rem,9vw,7.5rem)/1 var(--font-display);letter-spacing:-.04em;background:linear-gradient(90deg,var(--gold-3),var(--gold),var(--gold-2));-webkit-background-clip:text;background-clip:text;color:transparent}
    .mb-chapter span{width:0;height:1px;background:var(--gold)}
    .mb-stage.is-chapter .mb-chapter span{animation:mb-line 1.6s ease .2s forwards}
    @keyframes mb-chapter{0%{opacity:0}18%{opacity:1}72%{opacity:1}100%{opacity:0}}
    @keyframes mb-line{to{width:min(40vw,22rem)}}

    /* Ouverture et clôture */
    .mb-cover{position:absolute;inset:0;z-index:8;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:6rem 1.5rem 3rem;text-align:center;background:radial-gradient(ellipse at 50% 40%,rgba(40,26,8,.55),rgba(7,6,12,.96) 70%);transition:opacity 1.2s ease,visibility 0s linear 1.2s}
    .mb-stage.is-playing .mb-cover--intro{opacity:0;visibility:hidden}
    .mb-cover h1{margin-top:1.2rem;font:750 clamp(2.6rem,7vw,6rem)/1 var(--font-display);letter-spacing:-.04em;background:linear-gradient(180deg,#fff 30%,var(--gold-3) 60%,var(--gold));-webkit-background-clip:text;background-clip:text;color:transparent;text-wrap:balance}
    .mb-cover p.mb-lead{max-width:42rem;margin-top:1.2rem;font-size:clamp(1rem,1.8vw,1.35rem);line-height:1.6;color:rgba(255,255,255,.75)}
    .mb-crest{display:flex;align-items:center;gap:.9rem;font:500 .75rem/1 var(--font-mono);letter-spacing:.25em;text-transform:uppercase;color:var(--gold)}
    .mb-crest::before,.mb-crest::after{content:"";width:3rem;height:1px;background:linear-gradient(90deg,transparent,var(--gold))}
    .mb-crest::after{transform:scaleX(-1)}
    @media (max-width:639px){.mb-crest{gap:.6rem;letter-spacing:.14em;font-size:.68rem}.mb-crest::before,.mb-crest::after{width:1.25rem;flex:none}}
    .mb-start{margin-top:2.2rem;display:inline-flex;align-items:center;gap:.8rem;border-radius:999px;padding:1rem 1.9rem;font-weight:600;color:#1a1206;background:linear-gradient(135deg,var(--gold-3),var(--gold) 45%,var(--gold-2));box-shadow:0 12px 40px -10px rgba(232,199,126,.65);transition:transform .25s ease,box-shadow .25s ease}
    .mb-start:hover{transform:translateY(-2px) scale(1.02);box-shadow:0 18px 50px -10px rgba(232,199,126,.85)}
    .mb-start:focus-visible,.mb-btn:focus-visible,.mb-thumb:focus-visible{outline:3px solid var(--gold);outline-offset:3px}
    .mb-start svg{animation:mb-pulse 1.8s ease infinite}
    @keyframes mb-pulse{50%{transform:scale(1.18)}}
    .mb-cover .mb-intro-meta{margin-top:1.4rem;font:500 .8rem/1 var(--font-mono);color:rgba(255,255,255,.5)}
    .mb-slide--outro{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;grid-template-columns:none}
    .mb-mosaic{display:flex;flex-wrap:wrap;justify-content:center;gap:.5rem;max-width:min(64rem,92vw)}
    .mb-mosaic img,.mb-mosaic b{width:clamp(38px,5vw,62px);aspect-ratio:4/5;border-radius:4px;object-fit:cover;box-shadow:0 0 0 1px rgba(232,199,126,.45);opacity:0;transform:translateY(16px) scale(.85);transition:opacity .6s ease,transform .7s cubic-bezier(.2,.7,.2,1);transition-delay:calc(var(--i) * 45ms + .3s);filter:grayscale(.35)}
    .mb-mosaic b{display:flex;align-items:center;justify-content:center;background:#16131f;font:700 .75rem/1 var(--font-display);color:var(--gold)}
    .mb-slide--outro.is-active .mb-mosaic img,.mb-slide--outro.is-active .mb-mosaic b{opacity:1;transform:none}
    .mb-outro-text{max-width:46rem;margin-top:2.2rem;font:600 clamp(1.3rem,2.8vw,2.3rem)/1.35 var(--font-display);letter-spacing:-.02em;text-wrap:balance}

    /* Barre de commandes */
    .mb-bar{position:absolute;inset:auto 0 0;z-index:9;padding:0 clamp(1rem,4vw,3rem) 1.1rem;transition:opacity .5s ease}
    .mb-stage.is-idle .mb-bar{opacity:0}
    .mb-stage:not(.is-playing):not(.has-started) .mb-bar{opacity:0;pointer-events:none}
    .mb-progress{height:2px;background:rgba(255,255,255,.14);border-radius:2px;overflow:hidden}
    .mb-progress span{display:block;height:100%;width:100%;background:linear-gradient(90deg,var(--gold-2),var(--gold-3));transform:scaleX(0);transform-origin:left}
    [dir=rtl] .mb-progress span{transform-origin:right}
    .mb-progress span.is-running{animation:mb-progress var(--slide-dur,var(--dur)) linear forwards}
    .mb-stage.is-paused .mb-progress span{animation-play-state:paused}
    @keyframes mb-progress{to{transform:scaleX(1)}}
    .mb-row{display:flex;align-items:center;gap:.75rem;margin-top:.8rem}
    .mb-btn{display:inline-flex;height:2.6rem;width:2.6rem;flex:none;align-items:center;justify-content:center;border-radius:999px;border:1px solid rgba(232,199,126,.35);background:rgba(7,6,12,.55);color:#fff;backdrop-filter:blur(8px);transition:background .2s,border-color .2s}
    .mb-btn:hover{background:rgba(232,199,126,.18);border-color:var(--gold)}
    .mb-btn svg{width:1.1rem;height:1.1rem}
    [dir=rtl] .mb-flip{transform:scaleX(-1)}
    .mb-strip{display:flex;flex:1;gap:.45rem;overflow-x:auto;scrollbar-width:none;padding:.3rem .2rem;mask-image:linear-gradient(90deg,transparent,#000 4%,#000 96%,transparent)}
    .mb-strip::-webkit-scrollbar{display:none}
    .mb-thumb{position:relative;flex:none;width:2.6rem;aspect-ratio:4/5;border-radius:4px;overflow:hidden;opacity:.45;filter:grayscale(1);transition:opacity .3s,filter .3s,transform .3s,box-shadow .3s}
    .mb-thumb img{width:100%;height:100%;object-fit:cover}
    .mb-thumb b{display:flex;height:100%;align-items:center;justify-content:center;background:#16131f;font:700 .6rem/1 var(--font-display);color:var(--gold)}
    .mb-thumb:hover{opacity:.85;filter:none}
    .mb-thumb.is-active{opacity:1;filter:none;transform:translateY(-3px);box-shadow:0 0 0 2px var(--gold),0 8px 20px -6px rgba(232,199,126,.6)}
    .mb-count{flex:none;font:500 .75rem/1 var(--font-mono);color:rgba(255,255,255,.6);min-width:4.2rem;text-align:center}
    @media (max-width:639px){.mb-strip{display:none}.mb-row{justify-content:center}}
    .mb-skip{position:absolute;inset-inline-end:1.2rem;bottom:1.2rem;z-index:9;font-size:.85rem;color:rgba(255,255,255,.65)}
    .mb-skip:hover{color:#fff}
    .mb-stage.is-playing .mb-skip{display:none}

    /* Téléphone à l'horizontale (écran bas) : tout tient dans la hauteur, portrait à côté du texte. */
    @media (max-height:520px) and (orientation:landscape){
        .mb-stage{min-height:0}
        .mb-stage .mb-slide{display:grid;grid-template-columns:auto minmax(0,1fr);align-content:center;gap:1.5rem;padding:4.4rem clamp(1.25rem,5vw,3rem) 4.75rem;text-align:start}
        .mb-stage .mb-slide--outro{display:flex;text-align:center}
        .mb-stage .mb-portrait{flex:none;display:block;width:calc((100svh - 9.75rem) * .8);min-width:0;max-height:none}
        .mb-stage .mb-frame{height:auto;width:100%;max-width:none}
        .mb-stage .mb-reflect,.mb-stage .mb-rule{display:none}
        .mb-stage .mb-text{width:auto;margin-inline:0}
        .mb-stage .mb-term{margin-top:0;font-size:1.3rem}
        .mb-stage .mb-name{margin-top:.4rem;font-size:1.5rem}
        .mb-stage .mb-other{margin-top:.25rem;font-size:.9rem}
        .mb-stage .mb-bio{margin-top:.5rem;font-size:.88rem;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .mb-stage .mb-ghost{top:50%;font-size:9rem}
        .mb-stage .mb-cover{padding:4rem 1.5rem 1.25rem}
        .mb-stage .mb-cover h1{margin-top:.5rem;font-size:2.3rem}
        .mb-stage .mb-cover p.mb-lead{margin-top:.5rem;font-size:.95rem}
        .mb-stage .mb-start{margin-top:.9rem;padding:.7rem 1.4rem}
        .mb-stage .mb-cover .mb-intro-meta{margin-top:.7rem}
        .mb-stage .mb-bar{padding-bottom:.55rem}
        .mb-stage .mb-row{margin-top:.45rem}
        .mb-stage .mb-btn{height:2.25rem;width:2.25rem}
        .mb-stage .mb-mosaic img,.mb-stage .mb-mosaic b{width:32px}
        .mb-stage .mb-outro-text{margin-top:.9rem;font-size:1.15rem}
        .mb-stage .mb-slide--outro .mb-crest{display:none}
    }

    @media (prefers-reduced-motion:reduce){
        .mb-particles,.mb-canvas::after{display:none}
        .mb-slide.is-active .mb-frame,.mb-slide.is-active .mb-canvas img,.mb-slide.is-active .mb-ghost{animation:none}
        .mb-frame,[dir=rtl] .mb-frame{transform:none}
        .mb-reveal{transform:none;filter:none}
        .mb-doors{display:none}
    }
</style>

<section class="mb-stage" data-ceremony data-mb-seconds="{{ $seconds }}" data-mb-rtl="{{ $rtl ? '1' : '0' }}"
         aria-roledescription="carrousel" aria-label="{{ __('Cérémonie des anciens Bâtonniers') }}">
    <div class="mb-bg" data-mb-bg-a aria-hidden="true"></div>
    <div class="mb-bg" data-mb-bg-b aria-hidden="true"></div>
    <div class="mb-particles" aria-hidden="true">
        @foreach ($particles as $p)
            <i style="--x:{{ $p['x'] }}%;--s:{{ $p['size'] }}px;--dl:{{ $p['delay'] }}s;--t:{{ $p['dur'] }}s;--dx:{{ $p['drift'] }}px"></i>
        @endforeach
    </div>

    <div class="mb-slides" aria-live="polite">
        @foreach ($presidents->values() as $i => $president)
            @php
                $decade = intdiv($president->term_start, 10) * 10;
                $chapter = $decade !== $previousDecade ? __('Années :decade', ['decade' => $decade]) : null;
                $previousDecade = $decade;
                $name = $president->nameFor($locale);
                $other = $locale === 'ar' ? $president->name_fr : $president->name_ar;
                $other = ($other && trim($other) !== $name) ? trim($other) : null;
            @endphp
            <article class="mb-slide" data-mb-slide data-mb-photo="{{ $president->photoUrl() }}" @if ($chapter) data-mb-chapter="{{ $chapter }}" @endif
                     aria-roledescription="diapositive" aria-label="{{ ($i + 1).' / '.$presidents->count() }}">
                <div class="mb-portrait">
                    <div class="mb-frame">
                        <div class="mb-canvas">
                            @if ($photo = $president->photoUrl())
                                <img src="{{ $photo }}" alt="{{ $name }}" @if ($i > 0) loading="lazy" @endif decoding="async">
                            @else
                                <span class="mb-initials" aria-hidden="true">{{ $president->initials() }}</span>
                            @endif
                            @if (HeritageShow::opensWithDoors($style, $i))
                                <div class="mb-doors" aria-hidden="true"><span></span><span></span></div>
                            @endif
                        </div>
                    </div>
                    <div class="mb-reflect" aria-hidden="true"></div>
                </div>
                <div class="mb-text">
                    <span class="mb-ghost" aria-hidden="true" dir="ltr">{{ $president->term_start }}</span>
                    @if ($showNumber)
                        <p class="mb-number mb-reveal" style="--d:0s">{{ __('N° :number', ['number' => $i + 1]) }}</p>
                    @endif
                    <p class="mb-term mb-reveal" style="--d:.1s" dir="ltr">{{ $president->termLabel() }}</p>
                    <h2 class="mb-name mb-reveal" style="--d:.3s">{{ $name }}</h2>
                    @if ($other)
                        <p class="mb-other mb-reveal" style="--d:.5s" dir="{{ $locale === 'ar' ? 'ltr' : 'rtl' }}">{{ $other }}</p>
                    @endif
                    <div class="mb-rule mb-reveal" style="--d:.65s" aria-hidden="true"></div>
                    @if ($bio = $president->biographyFor($locale))
                        <p class="mb-bio mb-reveal" style="--d:.8s">{{ $bio }}</p>
                    @endif
                </div>
            </article>
        @endforeach

        <article class="mb-slide mb-slide--outro" data-mb-slide data-mb-outro aria-roledescription="diapositive" aria-label="{{ __('Clôture') }}">
            <div class="mb-mosaic" aria-hidden="true">
                @foreach ($presidents->values() as $i => $president)
                    @if ($thumb = $president->thumbUrl())
                        <img src="{{ $thumb }}" alt="" loading="lazy" style="--i:{{ $i }}">
                    @else
                        <b style="--i:{{ $i }}">{{ $president->initials() }}</b>
                    @endif
                @endforeach
            </div>
            <p class="mb-outro-text mb-reveal" style="--d:.9s">{{ HeritageShow::outroText($locale) }}</p>
            <p class="mb-crest mb-reveal" style="--d:1.2s;margin-top:1.6rem">{{ __('Barreau des avocats de Casablanca') }}</p>
        </article>
    </div>

    <div class="mb-chapter" aria-hidden="true"><strong data-mb-chapter-label></strong><span></span></div>

    {{-- Carton d'ouverture --}}
    <div class="mb-cover mb-cover--intro">
        <p class="mb-crest">{{ __('Barreau des avocats de Casablanca') }}</p>
        <h1>{{ HeritageShow::introTitle($locale) }}</h1>
        <p class="mb-lead">{{ HeritageShow::introText($locale) }}</p>
        <button type="button" class="mb-start" data-mb-start>
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z"/></svg>
            {{ __('Lancer la cérémonie') }}
        </button>
        <p class="mb-intro-meta">{{ __(':count mandats', ['count' => $presidents->count()]) }} · <bdi dir="ltr">{{ $presidents->min('term_start') }} – {{ $presidents->max(fn ($p) => $p->term_end ?? $p->term_start) }}</bdi></p>
    </div>
    <a href="#galerie" class="mb-skip">{{ __('Voir la galerie') }} ↓</a>

    @if ($soundtrack)
        <audio data-mb-audio src="{{ $soundtrack }}" preload="none" loop></audio>
    @endif

    {{-- Commandes --}}
    <div class="mb-bar">
        <div class="mb-progress" aria-hidden="true"><span data-mb-progress></span></div>
        <div class="mb-row">
            <button type="button" class="mb-btn" data-mb-prev aria-label="{{ __('Précédent') }}">
                <svg class="mb-flip" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
            </button>
            <button type="button" class="mb-btn" data-mb-toggle aria-label="{{ __('Pause') }}" data-mb-label-pause="{{ __('Pause') }}" data-mb-label-play="{{ __('Lecture') }}">
                <svg data-mb-icon-pause fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
                <svg data-mb-icon-play hidden fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z"/></svg>
            </button>
            <button type="button" class="mb-btn" data-mb-next aria-label="{{ __('Suivant') }}">
                <svg class="mb-flip" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
            </button>
            <span class="mb-count" data-mb-count dir="ltr" aria-live="off"></span>
            <div class="mb-strip" data-mb-strip>
                @foreach ($presidents->values() as $i => $president)
                    <button type="button" class="mb-thumb" data-mb-goto="{{ $i }}" aria-label="{{ $president->nameFor($locale).' · '.$president->termLabel() }}">
                        @if ($thumb = $president->thumbUrl())
                            <img src="{{ $thumb }}" alt="" loading="lazy">
                        @else
                            <b>{{ $president->initials() }}</b>
                        @endif
                    </button>
                @endforeach
            </div>
            @if ($soundtrack)
                <button type="button" class="mb-btn" data-mb-sound aria-label="{{ __('Son') }}" aria-pressed="false">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H3v6h3l5 4V5z"/><path data-mb-sound-on hidden stroke-linecap="round" d="M15.5 8.5a5 5 0 010 7M18.5 5.5a9 9 0 010 13"/><path data-mb-sound-off stroke-linecap="round" d="M16 9l5 6M21 9l-5 6"/></svg>
                </button>
            @endif
            <button type="button" class="mb-btn" data-mb-fullscreen aria-label="{{ __('Plein écran') }}">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
            </button>
        </div>
    </div>
</section>

<script @nonce>
(() => {
    const stage = document.querySelector('[data-ceremony]');
    if (!stage) return;

    const slides = [...stage.querySelectorAll('[data-mb-slide]')];
    const thumbs = [...stage.querySelectorAll('[data-mb-goto]')];
    const progress = stage.querySelector('[data-mb-progress]');
    const strip = stage.querySelector('[data-mb-strip]');
    const count = stage.querySelector('[data-mb-count]');
    const toggle = stage.querySelector('[data-mb-toggle]');
    const audio = stage.querySelector('[data-mb-audio]');
    const soundBtn = stage.querySelector('[data-mb-sound]');
    const chapterLabel = stage.querySelector('[data-mb-chapter-label]');
    const bgs = [stage.querySelector('[data-mb-bg-a]'), stage.querySelector('[data-mb-bg-b]')];
    const rtl = stage.dataset.mbRtl === '1';
    const seconds = Number(stage.dataset.mbSeconds) || 10;
    const portraits = slides.length - 1;            // la dernière diapositive est la clôture

    let index = -1, playing = false, wantsPlay = false, bgTurn = 0, chapterTimer = null, idleTimer = null;

    const durationOf = (slide) => (slide.hasAttribute('data-mb-outro') ? seconds * 1.6 : seconds) + (slide.dataset.mbChapter ? 2 : 0);

    function setBackground(url) {
        const next = bgs[bgTurn = 1 - bgTurn], prev = bgs[1 - bgTurn];
        if (url) next.style.backgroundImage = `url("${url}")`;
        next.classList.toggle('is-on', !!url);
        prev.classList.remove('is-on');
    }

    function restartProgress(slide) {
        progress.classList.remove('is-running');
        void progress.offsetWidth;                  // relance l'animation CSS
        progress.style.setProperty('--slide-dur', durationOf(slide) + 's');
        progress.classList.add('is-running');
    }

    function show(i, { chapters = true } = {}) {
        i = (i + slides.length) % slides.length;
        if (i === index) return;
        const slide = slides[i];
        slides.forEach((s, n) => s.classList.toggle('is-active', n === i));
        thumbs.forEach((t, n) => { t.classList.toggle('is-active', n === i); t.toggleAttribute('aria-current', n === i); });
        index = i;

        clearTimeout(chapterTimer);
        stage.classList.remove('is-chapter');
        if (chapters && slide.dataset.mbChapter) {
            chapterLabel.textContent = slide.dataset.mbChapter;
            void stage.offsetWidth;
            stage.classList.add('is-chapter');
            chapterTimer = setTimeout(() => stage.classList.remove('is-chapter'), 2300);
        }

        setBackground(slide.dataset.mbPhoto || null);
        count.textContent = slide.hasAttribute('data-mb-outro') ? '—' : `${i + 1} / ${portraits}`;
        restartProgress(slide);

        // Vignette active centrée dans la frise, sans faire défiler la page.
        const thumb = thumbs[i];
        if (thumb && strip) {
            strip.scrollTo({ left: thumb.offsetLeft - strip.clientWidth / 2 + thumb.clientWidth / 2, behavior: 'smooth' });
        }
    }

    function setPlaying(on) {
        playing = on;
        stage.classList.toggle('is-paused', !on);
        toggle.setAttribute('aria-label', on ? toggle.dataset.mbLabelPause : toggle.dataset.mbLabelPlay);
        toggle.querySelector('[data-mb-icon-pause]').hidden = !on;
        toggle.querySelector('[data-mb-icon-play]').hidden = on;
        if (audio && soundBtn?.getAttribute('aria-pressed') === 'true') on ? audio.play().catch(() => {}) : audio.pause();
    }

    function setSound(on) {
        if (!audio) return;
        soundBtn.setAttribute('aria-pressed', String(on));
        soundBtn.querySelector('[data-mb-sound-on]').hidden = !on;
        soundBtn.querySelector('[data-mb-sound-off]').hidden = on;
        on && playing ? audio.play().catch(() => {}) : audio.pause();
    }

    function start({ sound = true } = {}) {
        stage.classList.add('is-playing', 'has-started');
        wantsPlay = true;
        if (index < 0) show(0);
        setPlaying(true);
        if (sound) setSound(true);
    }

    // L'animation de la barre de progression cadence le carrousel (pause = animation en pause).
    progress.addEventListener('animationend', () => { if (playing) show(index + 1); });

    stage.querySelector('[data-mb-start]').addEventListener('click', () => start());
    stage.querySelector('[data-mb-next]').addEventListener('click', () => show(index + 1));
    stage.querySelector('[data-mb-prev]').addEventListener('click', () => show(index - 1, { chapters: false }));
    toggle.addEventListener('click', () => { wantsPlay = !playing; setPlaying(!playing); });
    thumbs.forEach((t) => t.addEventListener('click', () => show(Number(t.dataset.mbGoto))));
    soundBtn?.addEventListener('click', () => setSound(soundBtn.getAttribute('aria-pressed') !== 'true'));

    stage.querySelector('[data-mb-fullscreen]').addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else stage.requestFullscreen?.().catch(() => {});
    });

    // Clavier : flèches (inversées en arabe), espace, F.
    document.addEventListener('keydown', (e) => {
        if (!stage.classList.contains('has-started') || e.target.closest('input, textarea, select')) return;
        const rect = stage.getBoundingClientRect();
        if (!document.fullscreenElement && (rect.bottom < 120 || rect.top > innerHeight - 120)) return;
        const forward = rtl ? 'ArrowLeft' : 'ArrowRight', back = rtl ? 'ArrowRight' : 'ArrowLeft';
        if (e.key === forward) { show(index + 1); e.preventDefault(); }
        else if (e.key === back) { show(index - 1, { chapters: false }); e.preventDefault(); }
        else if (e.key === ' ' && !e.target.closest('button, a')) { wantsPlay = !playing; setPlaying(!playing); e.preventDefault(); }
        else if (e.key.toLowerCase() === 'f') stage.querySelector('[data-mb-fullscreen]').click();
    });

    // Glissé au doigt.
    let touchX = null;
    stage.addEventListener('touchstart', (e) => { touchX = e.touches[0].clientX; }, { passive: true });
    stage.addEventListener('touchend', (e) => {
        if (touchX === null || !stage.classList.contains('has-started')) return;
        const dx = e.changedTouches[0].clientX - touchX;
        touchX = null;
        if (Math.abs(dx) > 50) (dx < 0) !== rtl ? show(index + 1) : show(index - 1, { chapters: false });
    }, { passive: true });

    // Commandes effacées après 3 s sans mouvement (projection), revenues au moindre geste.
    const wake = () => {
        stage.classList.remove('is-idle');
        clearTimeout(idleTimer);
        idleTimer = setTimeout(() => playing && stage.classList.add('is-idle'), 3000);
    };
    ['mousemove', 'touchstart', 'keydown', 'focusin'].forEach((ev) => stage.addEventListener(ev, wake, { passive: true }));

    // Hors de l'écran : pause, reprise au retour (sauf pause demandée).
    new IntersectionObserver(([entry]) => {
        if (!stage.classList.contains('has-started') || document.fullscreenElement) return;
        setPlaying(entry.isIntersecting && wantsPlay);
    }, { threshold: 0.35 }).observe(stage);
    document.addEventListener('visibilitychange', () => {
        if (stage.classList.contains('has-started')) setPlaying(!document.hidden && wantsPlay);
    });

    // Fond flou du premier portrait derrière le carton d'ouverture.
    setBackground(slides[0]?.dataset.mbPhoto || null);

    // Poste de projection autonome : ?autostart=1 (sans son, les navigateurs l'interdisent sans geste).
    if (new URLSearchParams(location.search).get('autostart') === '1') start({ sound: false });
})();
</script>
