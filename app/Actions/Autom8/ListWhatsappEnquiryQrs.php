<?php

namespace App\Actions\Autom8;

use App\Enums\WhatsappConnectionState;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappConnection;
use App\Services\Autom8\WhatsappEnquiryQr;
use Illuminate\Support\Collection;

class ListWhatsappEnquiryQrs
{
    public function __construct(private WhatsappEnquiryQr $enquiryQr) {}

    /**
     * @return list<array{label: string, display_number: string, click_url: string, qr_data_uri: string, download_name: string}>
     */
    public function handle(Organization $organization, WhatsappConnection $connection): array
    {
        if (in_array($connection->state, [
            WhatsappConnectionState::NotLinked,
            WhatsappConnectionState::NotStarted,
            WhatsappConnectionState::Disconnected,
        ], true)) {
            return [];
        }

        $schoolsByKey = $organization->schools()
            ->get(['id', 'name', 'public_id'])
            ->keyBy('public_id');

        $rows = [];

        foreach ($connection->phone_numbers ?? [] as $phone) {
            $display = is_string($phone['display_phone_number'] ?? null)
                ? trim((string) $phone['display_phone_number'])
                : '';
            $branchKeys = is_array($phone['branch_keys'] ?? null)
                ? array_values(array_filter(array_map(strval(...), $phone['branch_keys'])))
                : [];

            $this->remember($rows, $display, $this->labelForBranchKeys($branchKeys, $schoolsByKey));
        }

        $channels = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->whereNotNull('display_phone_number')
            ->where('display_phone_number', '!=', '')
            ->orderBy('campus_key')
            ->get();

        foreach ($channels as $channel) {
            $label = $channel->isOrgDefault()
                ? 'Organization default'
                : (string) ($schoolsByKey->get($channel->campus_key)?->name ?: 'Campus');

            $this->remember($rows, (string) $channel->display_phone_number, $label);
        }

        return array_values($rows);
    }

    /**
     * @param  array<string, array{label: string, display_number: string, click_url: string, qr_data_uri: string, download_name: string}>  $rows
     */
    private function remember(array &$rows, string $displayNumber, string $label): void
    {
        $digits = $this->enquiryQr->digits($displayNumber);
        $clickUrl = $this->enquiryQr->clickUrl($displayNumber);
        $qrDataUri = $this->enquiryQr->dataUri($displayNumber);

        if ($digits === null || $clickUrl === null || $qrDataUri === null || isset($rows[$digits])) {
            return;
        }

        $rows[$digits] = [
            'label' => $label,
            'display_number' => $displayNumber,
            'click_url' => $clickUrl,
            'qr_data_uri' => $qrDataUri,
            'download_name' => 'enquiry-qr-'.$digits.'.png',
        ];
    }

    /**
     * @param  list<string>  $branchKeys
     * @param  Collection<string, School>  $schoolsByKey
     */
    private function labelForBranchKeys(array $branchKeys, Collection $schoolsByKey): string
    {
        if ($branchKeys === [] || in_array(TenantWhatsappChannel::ORG_CAMPUS_KEY, $branchKeys, true)) {
            return 'Organization default';
        }

        $names = [];

        foreach ($branchKeys as $branchKey) {
            $name = $schoolsByKey->get($branchKey)?->name;
            if (is_string($name) && $name !== '') {
                $names[] = $name;
            }
        }

        return $names === [] ? 'Campus' : implode(', ', $names);
    }
}
