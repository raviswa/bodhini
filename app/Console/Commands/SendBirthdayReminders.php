<?php

namespace App\Console\Commands;

use App\Actions\Notice\PublishNotice;
use App\Enums\NoticeAudienceScope;
use App\Enums\NoticeStatus;
use App\Enums\Role;
use App\Models\Notice;
use App\Models\School;
use App\Models\StudentRecord;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SendBirthdayReminders extends Command
{
    protected $signature = 'skuul:send-birthday-reminders {--date= : YYYY-MM-DD; defaults to today} {--dry-run}';

    protected $description = 'Publish staff notices for enrolled children celebrating a birthday';

    public function handle(PublishNotice $publisher): int
    {
        $date = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))->startOfDay()
            : now()->startOfDay();

        $published = 0;

        foreach (School::query()->orderBy('id')->get() as $school) {
            if ($school->organization !== null && !$school->organization->isOperable()) {
                continue;
            }

            school_context()->set($school, remember: false);

            $names = $this->birthdayNames($school, $date);

            if ($names === []) {
                continue;
            }

            $cacheKey = sprintf('birthday-notice:%d:%s', $school->id, $date->toDateString());

            if (Cache::has($cacheKey)) {
                continue;
            }

            $title = $date->isToday() ? "Today's birthdays" : "Birthdays on {$date->format('j F')}";
            $content = '<p>'.e(implode(', ', $names)).'</p>';

            if ($this->option('dry-run')) {
                $this->line("{$school->name}: ".count($names).' birthday(s)');
                $published++;

                continue;
            }

            $notice = Notice::query()->create([
                'school_id' => $school->id,
                'title' => $title,
                'content' => $content,
                'active' => true,
                'start_date' => $date->toDateString(),
                'stop_date' => $date->toDateString(),
                'status' => NoticeStatus::Draft,
                'audience' => [
                    'scope' => NoticeAudienceScope::School->value,
                    'roles' => [
                        Role::Admin->value,
                        Role::Teacher->value,
                        Role::OrganizationAdmin->value,
                    ],
                ],
                'send_email' => false,
            ]);

            $publisher->publish($notice);
            Cache::put($cacheKey, true, $date->copy()->endOfDay());

            $published++;
        }

        $this->info($this->option('dry-run')
            ? "{$published} campus reminder(s) would be sent."
            : "{$published} birthday notice(s) published.");

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function birthdayNames(School $school, Carbon $date): array
    {
        return StudentRecord::query()
            ->inSchool($school->id)
            ->enrolled()
            ->whereHas('user', function ($query) use ($date): void {
                $query->whereNotNull('birthday')
                    ->whereMonth('birthday', $date->month)
                    ->whereDay('birthday', $date->day);
            })
            ->with('user:id,name')
            ->get()
            ->map(fn (StudentRecord $record): string => (string) ($record->user?->name ?? 'Child'))
            ->sort()
            ->values()
            ->all();
    }
}
