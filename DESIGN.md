# DESIGN.md — Digiverse (repris du système « ink / paper » de Dicolia, palette magenta / violet du logo)

Direction : **« poste de contrôle logistique »**. Fonds encre profonds pour les moments
forts (hero, écosystème, plateforme), sections claires et chaleureuses pour la lecture.
Le langage visuel vient du métier : **étiquette d'expédition** (codes de suivi en
monospace, pointillés de découpe, codes-barres), **réseau de hubs** (Casablanca, Rabat,
Tanger, Fès, Marrakech, Agadir, Oujda) et **signal orange** pour ce qui bouge.

> Direction établie à partir du site existant et du logo, sans comparaison avec des
> sites réels via UXKIN (serveur non autorisé au moment de la rédaction).

## Couleur

| Token | Valeur | Rôle |
|---|---|---|
| `ink-950` | `#0B0C10` | Fond des sections sombres |
| `ink-900` | `#12141B` | Cartes sur fond sombre |
| `ink-800` | `#1C1F29` | Bordures / séparateurs sur fond sombre |
| `ink-400` | `#8A90A2` | Texte secondaire sur fond sombre (≥ 4,5:1 sur ink-950) |
| `paper` | `#FBF8F4` | Fond clair principal (blanc chaud) |
| `paper-2` | `#F3EEE7` | Sections claires alternées, champs |
| `line` | `#E6DFD5` | Bordures sur fond clair |
| `text` | `#16171D` | Texte principal (clair) |
| `muted` | `#5B5F6B` | Texte secondaire (clair, ≥ 4,5:1 sur paper) |
| `signal` | `#D9449F` | Marque sur fond sombre : accents, petits titres, focus (4,95:1 sur `ink-950`). Version claire de `action`. **Jamais** pour du texte blanc dessus |
| `action` | `#AD2184` | **Couleur principale** : boutons primaires sur fond clair (texte blanc 6,3:1), liens |
| `action-hover` | `#8E1A6C` | Survol bouton / lien |
| `rose` | `#DB2C55` | Seul accent : fin du dégradé du logo, badge « Nouveau » |
| `ok` | `#1F9D55` | Statut « Livrée » |
| `warn` | `#C98A00` | Statut « Retardée » |
| `error` | `#D12C2C` | Erreurs de formulaire, « Échec » |

Sur fond sombre, le bouton primaire est `signal` avec texte `ink-950` (≈ 4,95:1).
`#AD2184` pur n'est pas utilisé comme texte sur fond sombre : 3,1:1 seulement.
Le dégradé `signal → rose` est réservé au logo, à la ligne de parcours animée et au
badge de marque — pas au texte des titres.

Pas de mode sombre global : l'alternance clair / encre tient ce rôle.

## Typographie

- **Titres (latin)** : Bricolage Grotesque Variable, 600–800, interlettrage −0,02em.
- **Texte** : Inter Variable 400/500/600.
- **Arabe** : Cairo Variable pour titres et texte (pas d'interlettrage).
- **Données** : JetBrains Mono 500 — codes de suivi, montants MAD, statuts, étiquettes de section.

| Rôle | Taille / interligne |
|---|---|
| Display (hero) | clamp(2.75rem, 6vw, 5rem) / 1.02 |
| H2 | clamp(2rem, 4vw, 3.25rem) / 1.08 |
| H3 | 1.375rem / 1.25 |
| Lead | 1.1875rem / 1.6 |
| Body | 1rem / 1.65 (lignes ≤ 68ch) |
| Small | 0.875rem / 1.5 |
| Mono label | 0.75rem / 1, majuscules, +0,08em |

## Espacement

Échelle 4 px (Tailwind). Sections : `py-24` mobile, `py-32` desktop. Largeur de
contenu `max-w-7xl` (1280 px), texte courant `max-w-2xl`. Gouttière 16 px mobile, 32 px desktop.

## Forme et profondeur

- Rayons : `6px` (champs, badges), `14px` (cartes), `28px` (panneaux, mockups), `999px` (puces).
- Ombre claire : `0 1px 0 #fff inset, 0 18px 40px -18px rgb(22 23 29 / .25)`.
- Sur fond sombre : pas d'ombre, une bordure `ink-800` et un liseré lumineux en haut.
- Pointillé de découpe : `border-dashed` 1,5 px `line` (étiquettes, reçus COD).

## Composants

- **Bouton primaire** : `action`, texte blanc, rayon 999px, hauteur 48px ; survol `action-hover`
  + flèche qui glisse de 4px ; focus anneau 3px `signal` décalé de 2px ; désactivé opacité .5.
- **Bouton secondaire** : contour `line` (ou `ink-800` sur sombre), même gabarit.
- **Lien discret** : texte souligné au survol, flèche.
- **Étiquette de section** : mono, `signal`, précédée d'un numéro (`01 —`).
- **Champs** : fond `paper-2`, bordure `line`, rayon 6px, focus bordure `action` + anneau.
- **Carte** : `paper` bordure `line`, rayon 14px ; sur sombre `ink-900` bordure `ink-800`.
- **Puce de statut** : mono, point coloré (`ok` / `warn` / `signal` / `error`).
- **Navigation** : barre fixe translucide, se compacte au défilement ; menu mobile plein écran.
- **Pied de page** : encre, 4 colonnes, coordonnées complètes.

## Animation et 3D

- Apparition au défilement : translation 24px + opacité, 600ms `cubic-bezier(.2,.7,.2,1)`, décalage 60ms entre éléments.
- Méthode : ligne qui se dessine au défilement, nœud qui la suit (étapes de la méthode). Héros : constellation 3D des produits autour du cœur Digiverse.
- Hero 3D : réseau de hubs du Maroc en WebGL (Three.js chargé à la demande), arcs animés.
  Remplacé par un SVG statique si `prefers-reduced-motion`, `saveData`, `deviceMemory < 4`,
  absence de WebGL ou écran < 768px.
- Tout est désactivé sous `prefers-reduced-motion`.

## Images et icônes

- Icônes : un seul jeu, trait 1,75px, style Lucide (SVG inline).
- Pas de photos de banque d'images. Visuels = mockups d'interface construits en HTML
  (valeurs d'exemple, présentées comme telles) et carte du réseau.
- Aucun logo client, témoignage ou chiffre de résultat inventé.
