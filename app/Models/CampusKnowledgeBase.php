<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The brochure text and FAQ a campus teaches its WhatsApp assistant.
 *
 * @property int $id
 * @property int $school_id
 * @property string|null $brochure_markdown
 * @property list<array{question: string, answer: string}>|null $faq_entries
 * @property Carbon|null $last_synced_at
 */
class CampusKnowledgeBase extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'brochure_markdown',
        'faq_entries',
        'last_synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'faq_entries' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    /**
     * Turn editor text into FAQ entries.
     *
     * Entries are separated by a blank line. The first line of an entry is the
     * question (an optional "Q:" prefix is dropped) and the rest is the answer
     * (an optional "A:" prefix is dropped).
     *
     * @return list<array{question: string, answer: string}>
     */
    public static function parseFaqText(string $text): array
    {
        $entries = [];

        foreach (preg_split('/\R{2,}/', trim($text)) ?: [] as $block) {
            $lines = preg_split('/\R/', trim($block)) ?: [];
            $question = trim((string) preg_replace('/^Q:\s*/i', '', (string) array_shift($lines)));
            $answer = trim((string) preg_replace('/^A:\s*/i', '', trim(implode("\n", $lines))));

            if ($question !== '' && $answer !== '') {
                $entries[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $entries;
    }

    /**
     * Write the FAQ entries back as editor text.
     */
    public function faqText(): string
    {
        return collect($this->faq_entries ?? [])
            ->map(fn (array $entry): string => 'Q: '.$entry['question']."\nA: ".$entry['answer'])
            ->implode("\n\n");
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
