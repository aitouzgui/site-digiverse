<?php

namespace App\Support;

use App\Models\Candidate;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Fichier Excel des voix : modèle pré-rempli à télécharger, puis lecture du fichier rempli.
 *
 * Colonnes : Matricule | Réf. | Catégorie | Liste | N° | Nom | Nom en arabe | Voix.
 * Un candidat est reconnu par son matricule ; à défaut par sa Réf. (identifiant interne) ;
 * à défaut par Catégorie + Liste + N° (le n° d'ordre est unique dans une liste).
 * Un fichier ne contenant que « Matricule » et « Voix » suffit donc.
 */
class ResultsSpreadsheet
{
    public const HEADERS = ['Matricule', 'Réf.', 'Catégorie', 'Liste', 'N°', 'Nom', 'Nom en arabe', 'Voix'];

    /** Écrit le modèle (candidats publiés de la catégorie affichée, voix déjà saisies) ; renvoie le chemin. */
    public static function template(): string
    {
        // tempnam() crée un fichier vide : on écrit à côté, avec l'extension, et on le retire.
        $base = tempnam(sys_get_temp_dir(), 'voix');
        $path = $base.'.xlsx';
        @unlink($base);
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValuesWithStyle(self::HEADERS, (new Style)->withFontBold(true)->withBackgroundColor('EEEEEE')));
        foreach (Candidate::results() as $deck) {
            foreach ($deck['lists'] as $list => $candidates) {
                foreach ($candidates->sortBy('ballot_order') as $candidate) {
                    $writer->addRow(Row::fromValues([
                        (string) $candidate->matricule, $candidate->id, $deck['label'], Candidate::LISTS[$list], $candidate->ballot_order,
                        $candidate->name_fr, (string) $candidate->name_ar, $candidate->votes,
                    ]));
                }
            }
        }
        $writer->close();

        return $path;
    }

    /**
     * Lit un fichier .xlsx ou .csv et renvoie ses lignes, indexées par nom de colonne normalisé
     * (matricule, ref, categorie, liste, numero, nom, voix) + « line » (n° de ligne dans le fichier).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function read(string $path, string $extension): Collection
    {
        return Spreadsheet::read($path, $extension, self::column(...), 'voix', 'Voix');
    }

    /** « N° » → numero, « Réf. » → ref, « Catégorie » → categorie… ; colonne inconnue → ''. */
    private static function column(string $key): string
    {
        return match (true) {
            in_array($key, ['ref', 'reference', 'id'], true) => 'ref',
            in_array($key, ['matricule', 'mat', 'n matricule', 'numero de matricule', 'registration number'], true) => 'matricule',
            in_array($key, ['categorie', 'category'], true) => 'categorie',
            $key === 'liste' => 'liste',
            in_array($key, ['n', 'no', 'n o', 'numero', 'num', 'n d ordre', 'numero d ordre', 'ordre'], true) => 'numero',
            in_array($key, ['nom', 'candidat'], true) => 'nom',
            in_array($key, ['voix', 'votes', 'suffrages'], true) => 'voix',
            default => '',
        };
    }

}
