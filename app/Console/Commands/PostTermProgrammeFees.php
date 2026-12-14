<?php

namespace App\Console\Commands;

use App\Actions\Finance\PostTermProgrammeFees as PostTermProgrammeFeesAction;
use App\Models\School;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PostTermProgrammeFees extends Command
{
    protected $signature = 'programme-fees:post-term {--month= : Bill for YYYY-MM; defaults to this month}';

    protected $description = 'Post term programme fee charges when the template bill month matches';

    public function handle(PostTermProgrammeFeesAction $postTerm): int
    {
        $month = $this->option('month')
            ? Carbon::createFromFormat('Y-m', (string) $this->option('month'))->startOfMonth()
            : now()->startOfMonth();

        $total = 0;

        School::query()->orderBy('id')->each(function (School $school) use ($postTerm, $month, &$total): void {
            school_context()->set($school, remember: false);

            $posted = $postTerm->forSchool($school, $month);

            $total += count($posted);

            if ($posted !== []) {
                $this->line(sprintf('%s: %d term charge(s)', $school->name, count($posted)));
            }
        });

        $this->info("Posted {$total} term programme fee charge(s) for {$month->format('F Y')}.");

        return self::SUCCESS;
    }
}
