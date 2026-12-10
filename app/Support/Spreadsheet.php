<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;

/**
 * Lecture des fichiers Excel (.xlsx) et CSV importés dans le back-office (voix, candidats).
 */
class Spreadsheet
{
    /**
     * Renvoie les lignes indexées par nom de colonne normalisé (via $column) + « line »
     * (n° de ligne dans le fichier). L'en-tête est la première ligne qui contient $required ;
     * la feuille lue est la première qui en a un. Les lignes vides sont ignorées.
     *
     * @param  callable(string): string  $column  « Date d'enregistrement » → « date » ; inconnue → ''
     * @return Collection<int, array<string, mixed>>
     */
    public static function read(string $path, string $extension, callable $column, string $required, string $requiredLabel): Collection
    {
        $reader = match (strtolower($extension)) {
            'xlsx' => new XlsxReader,
            // Excel en français enregistre ses CSV en Windows-1252, pas en UTF-8.
            'csv', 'txt' => new CsvReader(new CsvOptions(
                FIELD_DELIMITER: self::csvDelimiter($path),
                ENCODING: mb_check_encoding((string) file_get_contents($path), 'UTF-8') ? 'UTF-8' : 'Windows-1252',
            )),
            default => throw new RuntimeException('Format non pris en charge : utilisez un fichier Excel (.xlsx) ou CSV.'),
        };

        $rows = collect();
        $columns = null;
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                $line = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    // Formule : on prend le résultat qu'Excel, LibreOffice ou Google Sheets enregistrent avec
                    // elle (somme des bureaux…). NB : OpenSpout renvoie 0 pour une formule enregistrée sans
                    // résultat (fichier produit par un autre outil) ; un texte « =… » est signalé à l'import.
                    $values = array_map(fn ($cell) => $cell instanceof FormulaCell && $cell->getComputedValue() !== null
                        ? $cell->getComputedValue() : $cell->getValue(), $row->cells);
                    if ($columns === null) {
                        $normalized = array_map(fn ($v) => $column(self::key(is_scalar($v) ? (string) $v : '')), $values);
                        if (in_array($required, $normalized, true)) {
                            $columns = $normalized;
                        }

                        continue;
                    }
                    if (collect($values)->every(fn ($v) => ! $v instanceof \DateTimeInterface && trim((string) $v) === '')) {
                        continue;
                    }
                    $rows->push(['line' => $line] + array_filter(array_combine(
                        $columns,
                        array_pad(array_slice($values, 0, count($columns)), count($columns), null),
                    ), fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH));
                }
                if ($columns !== null) {
                    break;
                }
            }
        } catch (\Throwable $e) {
            throw new RuntimeException('Ce fichier n’a pas pu être lu. Enregistrez-le au format Excel (.xlsx) puis réessayez.', previous: $e);
        } finally {
            $reader->close();
        }

        if ($columns === null) {
            throw new RuntimeException("Aucune colonne « {$requiredLabel} » trouvée : partez du modèle à télécharger sur cette page.");
        }

        return $rows;
    }

    /** « Date d’enregistrement » → « date d enregistrement » (sans accents, minuscules). */
    public static function key(string $text): string
    {
        return Str::of($text)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->value();
    }

    /** Excel en français enregistre les CSV avec « ; ». */
    private static function csvDelimiter(string $path): string
    {
        $first = (string) fgets(fopen($path, 'r'));

        return substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
    }
}
