<?php

namespace App\Console\Commands;

use App\Actions\Autom8\ImportAutom8GuardianConsent;
use App\Models\Organization;
use Illuminate\Console\Command;

class ImportAutom8GuardianConsentCommand extends Command
{
    protected $signature = 'whatsapp:import-consent {organization : Organization id}';

    protected $description = 'Import Autom8 consent onto Bodhini guardians matched by E.164 phone';

    public function handle(ImportAutom8GuardianConsent $import): int
    {
        $organization = Organization::query()->findOrFail((int) $this->argument('organization'));
        $report = $import->import($organization);

        $this->info('Imported '.count($report['imported']).' consent row(s).');
        $this->line('Unmatched contacts: '.count($report['unmatched']));
        foreach ($report['unmatched'] as $row) {
            $this->line('  unmatched '.$row['phone_e164'].' ('.$row['status'].')');
        }
        $this->line('Left unknown: '.count($report['skipped_unknown']));

        return self::SUCCESS;
    }
}
