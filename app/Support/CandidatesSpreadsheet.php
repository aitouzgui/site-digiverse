<?php

namespace App\Support;

use App\Models\Candidate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Fichier Excel de la liste des candidats d'une élection (Bâtonnier ou Conseil).
 *
 * Colonnes : Matricule | Nom | Nom en arabe | Date d'enregistrement | Catégorie | Liste | N°.
 * Les en-têtes de l'export des candidats de digiveille-vote (matricule, nom_fr, nom_ar,
 * categorie, liste, position) sont reconnus aussi ; les autres colonnes (sexe…) sont ignorées.
 */
class CandidatesSpreadsheet
{
    public const HEADERS = ['Matricule', 'Nom', 'Nom en arabe', 'Date d’enregistrement', 'Catégorie', 'Liste', 'N°'];

    /**
     * Modèle pré-rempli avec les candidats déjà saisis de cette élection (restreint à une
     * catégorie du Conseil et/ou à une liste si elles sont données) ; renvoie le chemin.
     */
    public static function template(string $category, ?int $councilCategoryId = null, ?string $list = null): string
    {
        $base = tempnam(sys_get_temp_dir(), 'cand');
        $path = $base.'.xlsx';
        @unlink($base);

        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValuesWithStyle(self::HEADERS, (new Style)->withFontBold(true)->withBackgroundColor('EEEEEE')));
        $candidates = Candidate::where('category', $category)
            ->when($councilCategoryId, fn ($q) => $q->where('council_category_id', $councilCategoryId))
            ->when($list, fn ($q) => $q->where('list', $list))
            ->with('councilCategory')->get()
            ->sortBy(fn (Candidate $c) => [$c->councilCategory?->position ?? PHP_INT_MAX, $c->council_category_id, $c->list, $c->ballot_order]);
        foreach ($candidates as $candidate) {
            $writer->addRow(Row::fromValues([
                (string) $candidate->matricule,
                $candidate->name_fr,
                (string) $candidate->name_ar,
                (string) $candidate->registered_at?->format('d/m/Y'),
                $category === 'conseil' ? (string) $candidate->councilCategory?->name_fr : '',
                $candidate->list === 'women' ? 'Liste des femmes' : 'Liste générale',
                $candidate->ballot_order,
            ]));
        }
        $writer->close();

        return $path;
    }

    /** @return Collection<int, array<string, mixed>> */
    public static function read(string $path, string $extension): Collection
    {
        return Spreadsheet::read($path, $extension, self::column(...), 'matricule', 'Matricule');
    }

    /** Matricule tel qu'écrit, espaces retirés ; « 2007.0 » (cellule numérique) → « 2007 ». */
    public static function matricule(mixed $value): string
    {
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        return preg_replace('/\s+/u', '', (string) $value);
    }

    /**
     * Date d'enregistrement : cellule date d'Excel, « 12/03/2004 », « 12-03-2004 », « 2004-03-12 »
     * ou numéro de série Excel (cellule au format nombre). null si vide ; false si illisible.
     */
    public static function date(mixed $value): CarbonImmutable|false|null
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value)->startOfDay();
        }
        if (is_int($value) || is_float($value)) {
            return $value >= 1 && $value < 100000 ? CarbonImmutable::create(1899, 12, 30)->addDays((int) $value) : false;
        }
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }
        // « j/n/Y » accepte aussi « 01/03/2004 » ; le contrôle aller-retour refuse « 31/02/2004 ».
        foreach (['j/n/Y', 'j-n-Y', 'j.n.Y', 'Y-n-j', 'Y/n/j'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $text);
            if ($date && $date->format($format) === preg_replace('/(?<!\d)0(\d)/', '$1', $text)) {
                return CarbonImmutable::instance($date);
            }
        }

        return false;
    }

    private static function column(string $key): string
    {
        return match (true) {
            in_array($key, ['matricule', 'mat', 'n matricule', 'numero de matricule', 'registration number'], true) => 'matricule',
            in_array($key, ['nom', 'nom fr', 'nom francais', 'nom latin', 'candidat', 'name fr'], true) => 'nom',
            in_array($key, ['nom en arabe', 'nom ar', 'nom arabe', 'name ar'], true) => 'nom_ar',
            in_array($key, ['date d enregistrement', 'date enregistrement', 'date d inscription', 'date inscription', 'inscrit le', 'registered at'], true) => 'date',
            in_array($key, ['categorie', 'category'], true) => 'categorie',
            $key === 'liste' => 'liste',
            in_array($key, ['n', 'no', 'n o', 'numero', 'num', 'n d ordre', 'numero d ordre', 'ordre', 'position'], true) => 'numero',
            default => '',
        };
    }
}
