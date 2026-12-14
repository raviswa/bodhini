<?php

namespace App\Services\Import;

use App\Contracts\Importer;
use App\Exceptions\InvalidValueException;

/**
 * Build a CSV people can fill and upload without guessing column names.
 */
class ImportCsvTemplate
{
    /**
     * Get the CSV body, with a UTF-8 BOM so Excel keeps the headings.
     *
     * @throws InvalidValueException when the sample row does not match the columns
     */
    public function csv(Importer $importer): string
    {
        $columns = [...$importer->requiredColumns(), ...$importer->optionalColumns()];
        $example = $importer->exampleRow();

        foreach ($columns as $column) {
            if (!array_key_exists($column, $example)) {
                throw new InvalidValueException("The {$importer->key()} template is missing a sample for {$column}.");
            }
        }

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $columns, escape: '\\');
        fputcsv($stream, array_map(fn (string $column): string => $example[$column], $columns), escape: '\\');
        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return "\u{FEFF}".$csv;
    }

    /**
     * Get the download file name.
     */
    public function filename(Importer $importer): string
    {
        return 'bodhini-'.$importer->key().'-template.csv';
    }
}
