<?php

namespace App\Livewire;

use App\Actions\Finance\SaveFeeReceiptPrintSetting;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\FeeReceiptPrintSetting;
use App\Services\Finance\FeeReceiptPrintDefaults;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Campus programme fee receipt PDF layout.
 */
class FeeReceiptPrintSettingsForm extends Component
{
    use DispatchesStatusNotifications;

    public string $documentTitle = 'Fee receipt';

    public string $headerSubtitle = '';

    public string $footerText = '';

    public string $accentColor = '#0F766E';

    public bool $showLogo = true;

    public bool $showCampusAddress = true;

    public bool $showPaymentReference = true;

    public bool $showGstBreakdown = true;

    public string $signatureLabel = 'Authorised signatory';

    public function mount(FeeReceiptPrintDefaults $defaults): void
    {
        Gate::authorize('create', FeeReceiptPrintSetting::class);

        $school = current_school();
        $baseline = $defaults->forSchool($school);
        $settings = FeeReceiptPrintSetting::query()->where('school_id', $school->id)->first();

        $this->documentTitle = (string) ($settings?->document_title ?? $baseline['document_title']);
        $this->headerSubtitle = (string) ($settings?->header_subtitle ?? $baseline['header_subtitle'] ?? '');
        $this->footerText = (string) ($settings?->footer_text ?? $baseline['footer_text'] ?? '');
        $this->accentColor = (string) ($settings?->accent_color ?? $baseline['accent_color']);
        $this->showLogo = (bool) ($settings?->show_logo ?? $baseline['show_logo']);
        $this->showCampusAddress = (bool) ($settings?->show_campus_address ?? $baseline['show_campus_address']);
        $this->showPaymentReference = (bool) ($settings?->show_payment_reference ?? $baseline['show_payment_reference']);
        $this->showGstBreakdown = (bool) ($settings?->show_gst_breakdown ?? $baseline['show_gst_breakdown']);
        $this->signatureLabel = (string) ($settings?->signature_label ?? $baseline['signature_label'] ?? '');
    }

    public function save(SaveFeeReceiptPrintSetting $save): void
    {
        Gate::authorize('create', FeeReceiptPrintSetting::class);

        $this->validate([
            'documentTitle' => ['required', 'string', 'max:120'],
            'headerSubtitle' => ['nullable', 'string', 'max:200'],
            'footerText' => ['nullable', 'string', 'max:1000'],
            'accentColor' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'showLogo' => ['boolean'],
            'showCampusAddress' => ['boolean'],
            'showPaymentReference' => ['boolean'],
            'showGstBreakdown' => ['boolean'],
            'signatureLabel' => ['nullable', 'string', 'max:120'],
        ], [], [
            'documentTitle' => 'title',
            'headerSubtitle' => 'subtitle',
            'footerText' => 'footer',
            'accentColor' => 'accent colour',
            'signatureLabel' => 'signature label',
        ]);

        $save->save(current_school(), [
            'document_title' => $this->documentTitle,
            'header_subtitle' => $this->headerSubtitle !== '' ? $this->headerSubtitle : null,
            'footer_text' => $this->footerText !== '' ? $this->footerText : null,
            'accent_color' => $this->accentColor !== '' ? $this->accentColor : null,
            'show_logo' => $this->showLogo,
            'show_campus_address' => $this->showCampusAddress,
            'show_payment_reference' => $this->showPaymentReference,
            'show_gst_breakdown' => $this->showGstBreakdown,
            'signature_label' => $this->signatureLabel !== '' ? $this->signatureLabel : null,
        ]);

        $this->notify('Receipt print layout saved.');
    }

    public function render(): View
    {
        return view('livewire.fee-receipt-print-settings-form');
    }
}
