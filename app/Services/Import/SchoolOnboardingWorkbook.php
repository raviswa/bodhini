<?php

namespace App\Services\Import;

use App\Exceptions\InvalidValueException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Read and write the multi-sheet school onboarding Excel workbook.
 */
class SchoolOnboardingWorkbook
{
    public function __construct(private ImportRegistry $registry) {}

    /**
     * @return array<string, list<array<string, mixed>>>
     *
     * @throws InvalidValueException
     */
    public function read(string $path): array
    {
        if (!is_readable($path)) {
            throw new InvalidValueException('The workbook could not be read.');
        }

        $reader = new XlsxReader;
        $reader->open($path);

        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            $title = trim((string) $sheet->getName());

            if ($title === '' || $title === SchoolOnboardingSheets::INSTRUCTIONS) {
                continue;
            }

            if (!SchoolOnboardingSheets::isKnownSheet($title)) {
                $reader->close();

                throw new InvalidValueException("Unknown sheet \"{$title}\". Use the school onboarding template.");
            }

            $headers = null;
            $rows = [];

            foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                $values = array_map(
                    fn (mixed $value): mixed => $this->normalizeCell($value),
                    $row->toArray(),
                );

                if ($headers === null) {
                    $headers = array_map(
                        static fn (mixed $header): string => strtolower(trim((string) $header)),
                        $values,
                    );

                    continue;
                }

                if ($this->rowIsEmpty($values)) {
                    continue;
                }

                $mapped = [];

                foreach ($headers as $index => $header) {
                    if ($header === '') {
                        continue;
                    }

                    $mapped[$header] = $values[$index] ?? null;
                }

                $rows[] = $mapped;
            }

            $sheets[$title] = $rows;
        }

        $reader->close();

        return $sheets;
    }

    /**
     * Write the downloadable template to a temporary path and return that path.
     */
    public function writeTemplate(): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bodhini-onboarding-'.uniqid('', true).'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);

        $this->writeInstructionsSheet($writer);

        foreach (SchoolOnboardingSheets::SHEETS as $title => $importerKey) {
            $importer = $this->registry->get($importerKey);
            $writer->addNewSheetAndMakeItCurrent();
            $writer->getCurrentSheet()->setName($title);
            $columns = [...$importer->requiredColumns(), ...$importer->optionalColumns()];
            $writer->addRow(Row::fromValues($columns));
            $example = $importer->exampleRow();
            $writer->addRow(Row::fromValues(array_map(
                static fn (string $column): string => (string) ($example[$column] ?? ''),
                $columns,
            )));
        }

        $writer->close();

        return $path;
    }

    public function templateFilename(): string
    {
        return 'bodhini-school-onboarding-template.xlsx';
    }

    private function writeInstructionsSheet(XlsxWriter $writer): void
    {
        $writer->getCurrentSheet()->setName(SchoolOnboardingSheets::INSTRUCTIONS);
        $lines = [
            ['Bodhini school onboarding workbook'],
            ['Fill the other sheets. Empty sheets are skipped.'],
            ['Apply order: Calendar → Terms → Classes → Sections → Subjects → Offerings → Staff → Students → Guardians → FeeCategories → Fees.'],
            ['Names must match across sheets (level, section, subject, term, category).'],
            ['Dates use YYYY-MM-DD.'],
            ['Students need Classes and Sections filled first. Guardians need Students (match by student_email or admission_number).'],
            ['Fees are catalogue only (no invoice amounts).'],
            ['Upload this file from Imports → School onboarding.'],
        ];

        foreach ($lines as $line) {
            $writer->addRow(Row::fromValues($line));
        }
    }

    /**
     * @param  list<mixed>  $values
     */
    private function rowIsEmpty(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeCell(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_string($value)) {
            return trim($value);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return $value;
    }
}
