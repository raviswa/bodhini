{{-- The identity and contact details of a person. The caller passes $controlClasses and $photoUrl. --}}
@php
    $previewUrl = $photoUrl;
    $cropSourceUrl = $cropSourceUrl ?? $photoUrl;
    $hasStoredPhoto = $hasStoredPhoto ?? false;

    try {
        if ($profilePhoto && method_exists($profilePhoto, 'temporaryUrl')) {
            $previewUrl = $profilePhoto->temporaryUrl();
            $cropSourceUrl = $previewUrl;
        }
    } catch (\Throwable) {
        $previewUrl = $photoUrl;
    }

    $showCropper = $hasStoredPhoto || (bool) $profilePhoto;
@endphp
<div class="grid gap-4 md:grid-cols-2">
    <div class="md:col-span-2">
        @if ($showCropper)
            <div
                class="flex flex-col gap-4"
                wire:key="profile-photo-cropper-{{ md5($cropSourceUrl) }}"
                x-data="profilePhotoCropper({
                    src: @js($cropSourceUrl),
                    cropX: @js($profilePhotoCropX),
                    cropY: @js($profilePhotoCropY),
                    cropSize: @js($profilePhotoCropSize),
                    cropRotation: @js($profilePhotoCropRotation),
                    syncOnReady: @js((bool) $profilePhoto || $profilePhotoCropSize !== null),
                })"
            >
                <div class="mx-auto w-full max-w-64">
                    <div
                        class="relative aspect-square w-full cursor-grab touch-none overflow-hidden rounded-full border bg-muted active:cursor-grabbing"
                        x-ref="frame"
                        x-on:pointerdown="startDrag($event)"
                        x-on:pointermove="drag($event)"
                        x-on:pointerup="stopDrag($event)"
                        x-on:pointercancel="stopDrag($event)"
                        x-on:wheel.prevent="zoomBy($event.deltaY > 0 ? -0.1 : 0.1)"
                    >
                        <img
                            x-ref="photo"
                            src="{{ $cropSourceUrl }}"
                            alt=""
                            draggable="false"
                            class="pointer-events-none absolute max-w-none select-none"
                            x-on:load="ready()"
                            x-bind:style="imageStyle"
                        >
                    </div>
                    <p class="mt-2 text-center text-xs text-muted-foreground">Drag to reposition. Pinch, scroll, or use the buttons to zoom. Rotate by degrees to straighten the photo.</p>
                </div>
                <div class="min-w-0">
                    <label for="profile-photo" class="text-sm text-muted-foreground">Profile picture</label>
                    <input id="profile-photo" type="file" accept="image/jpeg,image/png" wire:model="profilePhoto" class="mt-1 block w-full text-sm file:mr-3 file:h-11 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:text-sm" {{ field_error_bindings('profilePhoto') }}>
                    <p wire:loading wire:target="profilePhoto" class="mt-1 text-sm text-muted-foreground">Uploading…</p>
                    <x-field-error name="profilePhoto" class="mt-1" />
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button type="button" class="inline-flex h-11 items-center rounded-md border border-input bg-background px-3 text-sm" x-on:click="zoomBy(-0.1)" aria-label="Zoom out">Zoom out</button>
                        <label for="profile-photo-zoom" class="sr-only">Zoom</label>
                        <input id="profile-photo-zoom" type="range" min="1" x-bind:max="maxZoom" step="0.05" class="h-11 min-w-0 flex-1" x-model.number="zoom" x-on:input="applyZoom()">
                        <button type="button" class="inline-flex h-11 items-center rounded-md border border-input bg-background px-3 text-sm" x-on:click="zoomBy(0.1)" aria-label="Zoom in">Zoom in</button>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button type="button" class="inline-flex h-11 items-center rounded-md border border-input bg-background px-3 text-sm" x-on:click="rotateBy(-90)" aria-label="Rotate left 90 degrees">Rotate left</button>
                        <label for="profile-photo-rotation" class="sr-only">Angle</label>
                        <input id="profile-photo-rotation" type="range" min="-180" max="180" step="1" class="h-11 min-w-0 flex-1" x-model.number="rotation" x-on:input="applyRotation()">
                        <button type="button" class="inline-flex h-11 items-center rounded-md border border-input bg-background px-3 text-sm" x-on:click="rotateBy(90)" aria-label="Rotate right 90 degrees">Rotate right</button>
                        <label for="profile-photo-rotation-degrees" class="sr-only">Angle in degrees</label>
                        <input id="profile-photo-rotation-degrees" type="number" min="-180" max="180" step="1" class="h-11 w-20 rounded-md border border-input bg-background px-2 text-sm" x-model.number="rotation" x-on:change="applyRotation()">
                        <span class="text-sm text-muted-foreground">degrees</span>
                    </div>
                    <x-field-error name="profilePhotoCropRotation" class="mt-1" />
                </div>
            </div>
        @else
            <div class="flex items-center gap-4">
                <img src="{{ $previewUrl }}" alt="" class="size-16 shrink-0 rounded-full border object-cover">
                <div class="min-w-0 flex-1">
                    <label for="profile-photo" class="text-sm text-muted-foreground">Profile picture</label>
                    <input id="profile-photo" type="file" accept="image/jpeg,image/png" wire:model="profilePhoto" class="mt-1 block w-full text-sm file:mr-3 file:h-11 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:text-sm" {{ field_error_bindings('profilePhoto') }}>
                    <p wire:loading wire:target="profilePhoto" class="mt-1 text-sm text-muted-foreground">Uploading…</p>
                    <x-field-error name="profilePhoto" class="mt-1" />
                </div>
            </div>
        @endif
    </div>

    <div>
        <label for="person-name" class="text-sm text-muted-foreground">Full name</label>
        <input id="person-name" type="text" wire:model="name" required maxlength="100" autocomplete="off" placeholder="Ada Bell" class="{{ $controlClasses }}" {{ field_error_bindings('name') }}>
        <x-field-error name="name" class="mt-1" />
    </div>
    <div>
        <label for="person-email" class="text-sm text-muted-foreground">Email address</label>
        <input id="person-email" type="email" wire:model="email" required maxlength="100" autocomplete="off" placeholder="ada.bell@example.com" class="{{ $controlClasses }}" {{ field_error_bindings('email') }}>
        <x-field-error name="email" class="mt-1" />
    </div>
    <div>
        <label for="person-birthday" class="text-sm text-muted-foreground">Date of birth</label>
        <input id="person-birthday" type="date" wire:model="birthday" max="{{ now()->subDay()->toDateString() }}" class="{{ $controlClasses }}" {{ field_error_bindings('birthday') }}>
        <x-field-error name="birthday" class="mt-1" />
    </div>
    <div>
        <label for="person-gender" class="text-sm text-muted-foreground">Gender</label>
        <select id="person-gender" wire:model="gender" class="{{ $controlClasses }}" {{ field_error_bindings('gender') }}>
            <option value="">Not specified</option>
            @foreach (['Male', 'Female', 'Non-binary', 'Prefer not to say'] as $genderOption)
                <option value="{{ $genderOption }}">{{ $genderOption }}</option>
            @endforeach
        </select>
        <x-field-error name="gender" class="mt-1" />
    </div>
    <div>
        <label for="person-phone" class="text-sm text-muted-foreground">Phone number</label>
        <input id="person-phone" type="tel" wire:model="phone" maxlength="100" placeholder="+234 801 234 5678" class="{{ $controlClasses }}" {{ field_error_bindings('phone') }}>
        <x-field-error name="phone" class="mt-1" />
    </div>
    <div>
        <label for="person-nationality" class="text-sm text-muted-foreground">Nationality</label>
        <input id="person-nationality" type="text" wire:model="nationality" maxlength="100" placeholder="Nigerian" class="{{ $controlClasses }}" {{ field_error_bindings('nationality') }}>
        <x-field-error name="nationality" class="mt-1" />
    </div>
    <div>
        <label for="person-address" class="text-sm text-muted-foreground">Address line 1</label>
        <input id="person-address" type="text" wire:model="address" maxlength="255" placeholder="12 Palm Avenue" class="{{ $controlClasses }}" {{ field_error_bindings('address') }}>
        <x-field-error name="address" class="mt-1" />
    </div>
    <div>
        <label for="person-address-line-2" class="text-sm text-muted-foreground">Address line 2</label>
        <input id="person-address-line-2" type="text" wire:model="addressLine2" maxlength="255" placeholder="Flat 3" class="{{ $controlClasses }}" {{ field_error_bindings('addressLine2') }}>
        <x-field-error name="addressLine2" class="mt-1" />
    </div>
    <div class="md:col-span-2">
        <livewire:nationality-and-state-input-fields :country="$country === '' ? null : $country" :state="$state === '' ? null : $state" :show-nationality="false" wire:key="person-country-and-state" />
    </div>
    <div>
        <label for="person-city" class="text-sm text-muted-foreground">City</label>
        <input id="person-city" type="text" wire:model="city" maxlength="100" placeholder="Lagos" class="{{ $controlClasses }}" {{ field_error_bindings('city') }}>
        <x-field-error name="city" class="mt-1" />
    </div>
    <div>
        <label for="person-postal-code" class="text-sm text-muted-foreground">Postal / ZIP code</label>
        <input id="person-postal-code" type="text" wire:model="postalCode" maxlength="30" placeholder="100001" class="{{ $controlClasses }}" {{ field_error_bindings('postalCode') }}>
        <x-field-error name="postalCode" class="mt-1" />
    </div>
</div>
