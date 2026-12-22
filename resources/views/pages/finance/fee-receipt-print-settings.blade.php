@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('fee-receipt-print-settings.edit'), 'text' => 'Fee receipt printing', 'active'],
]])

@section('title', 'Fee receipt printing')
@section('page_heading', 'Fee receipt printing')

@section('content')
    <div class="space-y-6">
        <p class="text-sm text-muted-foreground">Customise the PDF guardians and staff download for programme fee receipts. Changes apply to this campus only.</p>

        @can('create', App\Models\FeeReceiptPrintSetting::class)
            <april:card>
                <slot:title>Print layout</slot:title>
                <slot:description>Title, colours, footer, and which fields appear on the receipt.</slot:description>
                <slot:content>
                    @livewire('fee-receipt-print-settings-form')
                </slot:content>
            </april:card>
        @endcan
    </div>
@endsection