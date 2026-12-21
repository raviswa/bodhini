<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use Illuminate\Support\Collection;

trait DeletesSelectedTableRows
{
    /**
     * Turn the table's selected row keys into user ids.
     *
     * The April table stores each key as a string. Anything that is not a
     * positive integer is refused, so a tampered selection cannot reach a
     * delete.
     *
     * @param  array<int, mixed>  $userIds
     * @return list<int>
     */
    protected function idsSelectedForRemoval(array $userIds): array
    {
        $ids = [];

        foreach ($userIds as $userId) {
            if (is_int($userId)) {
                $id = $userId;
            } elseif (is_string($userId) && ctype_digit($userId)) {
                $id = (int) $userId;
            } else {
                abort(404);
            }

            if ($id < 1) {
                abort(404);
            }

            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Say what happened to the people who were just removed.
     *
     * @param  Collection<int, User>  $people
     */
    protected function removalMessage(Collection $people, string $plural): string
    {
        if ($people->count() === 1) {
            $person = $people->first();

            if ($person === null) {
                return "0 {$plural} were deleted.";
            }

            return $person->keepsAccountWhenRemovedHere()
                ? "{$person->name} was removed from this school."
                : "{$person->name} was deleted.";
        }

        $count = $people->count();

        if ($people->every(fn (User $person): bool => $person->keepsAccountWhenRemovedHere())) {
            return "{$count} {$plural} were removed from this school.";
        }

        return "{$count} {$plural} were deleted.";
    }
}
