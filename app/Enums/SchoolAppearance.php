<?php

namespace App\Enums;

use App\Models\School;
use App\Services\School\DomainContext;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The look a school chooses for the whole app.
 */
enum SchoolAppearance: string
{
    case Light = 'light';
    case Dark = 'dark';

    public function label(): string
    {
        return match ($this) {
            self::Light => 'Light',
            self::Dark => 'Dark',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Light => 'A bright background with dark text.',
            self::Dark => 'A dark background with light text.',
        };
    }

    public static function default(): self
    {
        return self::Dark;
    }

    /**
     * The appearance of the school this request belongs to.
     *
     * Error pages pass $queryDatabase as false so they only use a school already loaded.
     */
    public static function current(bool $queryDatabase = true): self
    {
        $request = request();
        $cacheKey = $queryDatabase ? 'school_appearance' : 'school_appearance_loaded';
        $cached = $request->attributes->get($cacheKey);

        if ($cached instanceof self) {
            return $cached;
        }

        $appearance = self::default();

        try {
            $school = current_school();

            if ($school === null && $queryDatabase && Schema::hasTable('schools')) {
                $domain = app(DomainContext::class);

                if (!$domain->isResolved()) {
                    $domain->resolveFor($request);
                }

                $school = $domain->school();

                if ($school === null) {
                    $organization = $domain->organization();
                    $school = $organization !== null
                        ? $organization->schools()->orderBy('id')->first()
                        : School::query()->orderBy('id')->first();
                }
            }

            if ($school instanceof School && array_key_exists('appearance', $school->getAttributes())) {
                $appearance = $school->chosenAppearance();
            }
        } catch (Throwable) {
            $appearance = self::default();
        }

        $request->attributes->set($cacheKey, $appearance);

        return $appearance;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $appearance): string => $appearance->value, self::cases());
    }
}
