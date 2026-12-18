<?php

namespace App\Console\Commands;

use App\Actions\Finance\MatchStaticUpaClaimsToStatement;
use App\Models\BankStatementUpload;
use App\Models\School;
use Illuminate\Console\Command;

class MatchStaticUpaBankStatements extends Command
{
    protected $signature = 'fees:match-static-upa-statements {--school= : Limit to one school id}';

    protected $description = 'Match pending static UPA payment claims against uploaded bank statement lines.';

    public function handle(MatchStaticUpaClaimsToStatement $matcher): int
    {
        $schoolId = $this->option('school');

        BankStatementUpload::query()
            ->when($schoolId !== null, fn ($query) => $query->where('school_id', (int) $schoolId))
            ->whereIn('status', ['uploaded', 'matched'])
            ->orderBy('id')
            ->each(fn (BankStatementUpload $upload) => $matcher->matchUpload($upload));

        School::query()
            ->when($schoolId !== null, fn ($query) => $query->whereKey((int) $schoolId))
            ->orderBy('id')
            ->each(fn (School $school) => $matcher->matchPendingForSchool($school));

        return self::SUCCESS;
    }
}
