<?php

namespace App\Actions\Finance;

use App\Exceptions\InvalidValueException;
use App\Models\BankStatementLine;
use App\Models\BankStatementUpload;
use App\Models\School;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Import a campus bank statement CSV (date, amount, utr, narration).
 */
class ImportBankStatementCsv
{
    /**
     * @throws InvalidValueException
     */
    public function import(
        School $school,
        string $absoluteOrDiskPath,
        Carbon $periodStart,
        Carbon $periodEnd,
        ?User $actor = null,
        ?string $originalName = null,
        string $disk = 'local',
    ): BankStatementUpload {
        $contents = Storage::disk($disk)->exists($absoluteOrDiskPath)
            ? (string) Storage::disk($disk)->get($absoluteOrDiskPath)
            : (is_file($absoluteOrDiskPath) ? (string) file_get_contents($absoluteOrDiskPath) : '');

        if ($contents === '') {
            throw new InvalidValueException('The bank statement file is empty or missing.');
        }

        $rows = $this->parse($contents);

        if ($rows === []) {
            throw new InvalidValueException('No statement lines were found in the CSV.');
        }

        return DB::transaction(function () use ($school, $absoluteOrDiskPath, $periodStart, $periodEnd, $actor, $originalName, $rows): BankStatementUpload {
            $upload = BankStatementUpload::query()->create([
                'school_id' => $school->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'file_path' => $absoluteOrDiskPath,
                'original_name' => $originalName,
                'uploaded_by' => $actor?->id,
                'status' => 'uploaded',
                'line_count' => count($rows),
            ]);

            foreach ($rows as $row) {
                BankStatementLine::query()->create([
                    'school_id' => $school->id,
                    'bank_statement_upload_id' => $upload->id,
                    'txn_date' => $row['txn_date'],
                    'amount_paise' => $row['amount_paise'],
                    'utr' => $row['utr'],
                    'narration' => $row['narration'],
                    'raw' => $row['raw'],
                ]);
            }

            return $upload->refresh();
        });
    }

    /**
     * @return list<array{txn_date: ?string, amount_paise: int, utr: ?string, narration: ?string, raw: array<string, string>}>
     */
    private function parse(string $contents): array
    {
        $lines = preg_split("/\r\n|\n|\r/", trim($contents)) ?: [];
        $lines = array_values(array_filter($lines, fn (string $line): bool => trim($line) !== ''));

        if ($lines === []) {
            return [];
        }

        $header = str_getcsv(array_shift($lines));
        $map = [];

        foreach ($header as $index => $column) {
            $key = strtolower(trim((string) $column));
            $map[$key] = $index;
        }

        $dateIdx = $map['date'] ?? $map['txn_date'] ?? $map['transaction date'] ?? null;
        $amountIdx = $map['amount'] ?? $map['credit'] ?? $map['amount_inr'] ?? null;
        $utrIdx = $map['utr'] ?? $map['reference'] ?? $map['upi_ref'] ?? $map['rrn'] ?? null;
        $narrationIdx = $map['narration'] ?? $map['description'] ?? $map['remarks'] ?? null;

        if ($amountIdx === null || $utrIdx === null) {
            throw new InvalidValueException('CSV must include amount and utr (or reference) columns.');
        }

        $rows = [];

        foreach ($lines as $line) {
            $cols = str_getcsv($line);
            $amountRaw = trim((string) ($cols[$amountIdx] ?? ''));
            $utr = strtoupper(trim((string) ($cols[$utrIdx] ?? '')));

            if ($amountRaw === '' && $utr === '') {
                continue;
            }

            $amountPaise = (int) round(((float) preg_replace('/[^0-9.\-]/', '', $amountRaw)) * 100);
            $dateRaw = $dateIdx !== null ? trim((string) ($cols[$dateIdx] ?? '')) : '';

            $rows[] = [
                'txn_date' => $dateRaw !== '' ? Carbon::parse($dateRaw)->toDateString() : null,
                'amount_paise' => max(0, $amountPaise),
                'utr' => $utr !== '' ? $utr : null,
                'narration' => $narrationIdx !== null ? trim((string) ($cols[$narrationIdx] ?? '')) : null,
                'raw' => array_combine($header, array_pad($cols, count($header), '')) ?: [],
            ];
        }

        return $rows;
    }
}
