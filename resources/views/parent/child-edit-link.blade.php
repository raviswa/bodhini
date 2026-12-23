<!DOCTYPE html>
<html lang="en" @class(['dark' => school_appearance()->value === 'dark']) data-school-theme="{{ school_appearance()->value }}" style="color-scheme: {{ school_appearance()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Update child details</title>
    <x-partials.theme-script />
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f6f7f9; color: #111; }
        main { max-width: 40rem; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
        h1 { font-size: 1.35rem; margin: 0 0 0.35rem; }
        p.lead { color: #555; margin: 0 0 1.25rem; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem; margin-bottom: 1rem; }
        label { display: block; font-size: 0.85rem; margin-bottom: 0.25rem; }
        input, textarea, select { width: 100%; box-sizing: border-box; padding: 0.55rem 0.65rem; border: 1px solid #d1d5db; border-radius: 0.5rem; margin-bottom: 0.75rem; }
        button { background: #111; color: #fff; border: 0; border-radius: 0.5rem; padding: 0.65rem 1rem; font-weight: 600; cursor: pointer; }
        .ok { background: #ecfdf5; color: #065f46; padding: 0.75rem; border-radius: 0.5rem; margin-bottom: 1rem; }
        .err { background: #fef2f2; color: #991b1b; padding: 0.75rem; border-radius: 0.5rem; margin-bottom: 1rem; }
        .hint { font-size: 0.8rem; color: #6b7280; margin-top: -0.4rem; margin-bottom: 0.75rem; }
        html.dark body { background: #09090b; color: #fafafa; }
        html.dark p.lead, html.dark .hint { color: #a1a1aa; }
        html.dark .card { background: #18181b; border-color: #3f3f46; }
        html.dark input, html.dark textarea, html.dark select { background: #09090b; color: #fafafa; border-color: #3f3f46; }
        html.dark button { background: #fafafa; color: #18181b; }
        html.dark .ok { background: #064e3b; color: #d1fae5; }
        html.dark .err { background: #7f1d1d; color: #fee2e2; }
    </style>
</head>
<body>
<main>
    <h1>Update details for {{ $learner->name }}</h1>
    <p class="lead">Send a correction for the school to approve, or update contact details directly.</p>

    @if (session('status'))
        <div class="ok">{{ session('status') }}</div>
    @endif
    @error('form')
        <div class="err">{{ $message }}</div>
    @enderror

    <div class="card">
        <h2 style="font-size:1rem;margin:0 0 0.75rem;">Correction request</h2>
        <p class="hint">Name and birthday need school approval.</p>
        <form method="post" action="{{ URL::route('parent.links.child-edit.store', array_merge(['studentRecord' => $enrollment->public_id], $signatureQuery)) }}">
            @csrf
            <input type="hidden" name="mode" value="correction">
            <input type="hidden" name="guardian" value="{{ $guardian->id }}">

            <label for="proposed_name">Name</label>
            <input id="proposed_name" name="proposed[name]" value="{{ old('proposed.name', $learner->name) }}">

            <label for="proposed_birthday">Date of birth</label>
            <input id="proposed_birthday" type="date" name="proposed[birthday]" value="{{ old('proposed.birthday', optional($learner->birthday)->format('Y-m-d')) }}">

            <label for="proposed_address">Address</label>
            <input id="proposed_address" name="proposed[address]" value="{{ old('proposed.address', $learner->address) }}">

            <label for="proposed_city">City</label>
            <input id="proposed_city" name="proposed[city]" value="{{ old('proposed.city', $learner->city) }}">

            <label for="proposed_alternate_phone">Alternate phone</label>
            <input id="proposed_alternate_phone" type="tel" name="proposed[alternate_phone]" value="{{ old('proposed.alternate_phone', $learner->alternate_phone) }}">

            <label for="message">Note to school</label>
            <textarea id="message" name="message" rows="3">{{ old('message') }}</textarea>

            <button type="submit">Send for approval</button>
        </form>
    </div>

    <div class="card">
        <h2 style="font-size:1rem;margin:0 0 0.75rem;">Update contact details now</h2>
        <p class="hint">Address, alternate phone, and emergency contact only.</p>
        <form method="post" action="{{ URL::route('parent.links.child-edit.store', array_merge(['studentRecord' => $enrollment->public_id], $signatureQuery)) }}">
            @csrf
            <input type="hidden" name="mode" value="direct">
            <input type="hidden" name="guardian" value="{{ $guardian->id }}">

            <label for="address">Address</label>
            <input id="address" name="address" value="{{ old('address', $learner->address) }}">

            <label for="city">City</label>
            <input id="city" name="city" value="{{ old('city', $learner->city) }}">

            <label for="alternate_phone">Alternate phone</label>
            <input id="alternate_phone" type="tel" name="alternate_phone" value="{{ old('alternate_phone', $learner->alternate_phone) }}">

            <label for="emergency_contact_name">Emergency contact name</label>
            <input id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name') }}">

            <label for="emergency_contact_phone">Emergency contact phone</label>
            <input id="emergency_contact_phone" type="tel" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}">

            <button type="submit">Save contact details</button>
        </form>
    </div>
</main>
</body>
</html>
