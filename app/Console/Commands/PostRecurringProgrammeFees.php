<?php

namespace App\Console\Commands;

use App\Actions\Finance\PostRecurringProgrammeFees as PostRecurringProgrammeFeesAction;
use App\Models\School;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PostRecurringProgrammeFees extends Command
{
    protected $signature = 'programme-fees:post-recurring {--month= : Bill for YYYY-MM; defaults to this month}';

    protected $description = 'Post monthly recurring programme fee charges for every campus';

    public function handle(PostRecurringProgrammeFeesAction $postRecurring): int
    {
        $month = $this->option('month')
            ? Carbon::createFromFormat('Y-m', (string) $this->option('month'))->startOfMonth()
            : now()->startOfMonth();

        $total = 0;

        School::query()->orderBy('id')->each(function (School $school) use ($postRecurring, $month, &$total): void {
            school_context()->set($school, remember: false);

            $posted = $postRecurring->forSchool($school, $month);

            $total += count($posted);

            if ($posted !== []) {
                $this->line(sprintf('%s: %d charge(s)', $school->name, count($posted)));
            }
        });

        $this->info("Posted {$total} recurring programme fee charge(s) for {$month->format('F Y')}.");

        return self::SUCCESS;
    }
}
