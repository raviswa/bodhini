<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $slugs = [
        'leave_decision',
        'injury_parent_note',
        'family_request_answered',
    ];

    public function up(): void
    {
        DB::table('tenant_whatsapp_channels')->orderBy('id')->each(function (object $channel): void {
            $workflows = json_decode((string) $channel->enabled_workflows, true);

            if (!is_array($workflows)) {
                $workflows = [];
            }

            foreach ($this->slugs as $slug) {
                if (!array_key_exists($slug, $workflows)) {
                    $workflows[$slug] = true;
                }
            }

            DB::table('tenant_whatsapp_channels')->where('id', $channel->id)->update([
                'enabled_workflows' => json_encode($workflows),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('tenant_whatsapp_channels')->orderBy('id')->each(function (object $channel): void {
            $workflows = json_decode((string) $channel->enabled_workflows, true);

            if (!is_array($workflows)) {
                return;
            }

            foreach ($this->slugs as $slug) {
                unset($workflows[$slug]);
            }

            DB::table('tenant_whatsapp_channels')->where('id', $channel->id)->update([
                'enabled_workflows' => json_encode($workflows),
            ]);
        });
    }
};
