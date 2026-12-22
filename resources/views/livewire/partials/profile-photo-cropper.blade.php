{{-- Shared crop, zoom, and rotate controls for a person photo. --}}
@php
    $photoModel = $photoModel ?? 'profilePhoto';
    $uploadedPhoto = $uploadedPhoto ?? null;
    $previewUrl = $previewUrl ?? $photoUrl ?? '';
    $cropSourceUrl = $cropSourceUrl ?? $previewUrl;
    $hasStoredPhoto = $hasStoredPhoto ?? false;
    $photoFileMissing = $photoFileMissing ?? false;
    $cropX = $cropX ?? null;
    $cropY = $cropY ?? null;
    $cropSize = $cropSize ?? null;
    $cropRotation = $cropRotation ?? 0;
    $photoError = $photoError ?? $photoModel;
    $rotationError = $rotationError ?? 'profilePhotoCropRotation';

    try {
        if ($uploadedPhoto && method_exists($uploadedPhoto, 'temporaryUrl')) {
            $previewUrl = $uploadedPhoto->temporaryUrl();
            $cropSourceUrl = $previewUrl;
        }
    } catch (\Throwable) {
        $previewUrl = $photoUrl ?? $previewUrl;
    }

    $showCropper = $hasStoredPhoto || (bool) $uploadedPhoto;
@endphp
@if ($showCropper)
    <div
        class="flex flex-col gap-4"
        wire:key="profile-photo-cropper-{{ md5($cropSourceUrl) }}"
        x-data="profilePhotoCropper({
            src: @js($cropSourceUrl),
            cropX: @js($cropX),
            cropY: @js($cropY),
            cropSize: @js($cropSize),
            cropRotation: @js($cropRotation),
            syncOnReady: @js((bool) $uploadedPhoto),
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
                    class="pointer-events-none absolute inset-0 h-full w-full max-w-none select-none object-cover"
                    x-on:load="ready()"
                    x-bind:style="imageStyle"
                >
            </div>
            <p class="mt-2 text-center text-xs text-muted-foreground">Drag to reposition. Pinch, scroll, or use the buttons to zoom. Rotate by degrees to straighten the photo.</p>
        </div>
        <div class="min-w-0">
            <label for="profile-photo" class="text-sm text-muted-foreground">Profile picture</label>
            <input id="profile-photo" type="file" accept="image/jpeg,image/png" wire:model="{{ $photoModel }}" class="mt-1 block w-full text-sm file:mr-3 file:h-11 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:text-sm" {{ field_error_bindings($photoError) }}>
            <p class="mt-1 text-xs text-muted-foreground">JPG or PNG, up to 12 MB. The picture is saved only when Save changes succeeds.</p>
            <p wire:loading wire:target="{{ $photoModel }}" class="mt-1 text-sm text-muted-foreground">Uploading…</p>
            <x-field-error :name="$photoError" class="mt-1" />
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button type="button" class="inline-flex h-11 items-center rounded-md border border-input bg-background px-3 text-sm" x-on:click="zoomBy(-0.1)" aria-label="Zoom out">Zoom out</button>
                <label for="profile-photo-zoom" class="sr-only">Zoom</label>
                <input id="profile-photo-zoom" type="range" min="1" max="4" step="0.05" value="1" class="h-11 min-w-0 flex-1" x-bind:value="zoom" x-on:input="zoomTo($event.target.value)">
                <button type="button" class="inline-flex h-11 items-center rounded-md border border-input bg-background px-3 text-sm" x-on:click="zoomBy(0.1)" aria-label="Zoom in">Zoom in</button>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button type="button" class="inline-flex h-11 items-center rounded-md border border-input bg-background px-3 text-sm" x-on:click="rotateBy(-90)" aria-label="Rotate left 90 degrees">Rotate left</button>
                <label for="profile-photo-rotation" class="sr-only">Angle</label>
                <input id="profile-photo-rotation" type="range" min="-180" max="180" step="1" value="0" class="h-11 min-w-0 flex-1" x-bind:value="rotation" x-on:input="rotation = Number($event.target.value); applyRotation()">
                <button type="button" class="inline-flex h-11 items-center rounded-md border border-input bg-background px-3 text-sm" x-on:click="rotateBy(90)" aria-label="Rotate right 90 degrees">Rotate right</button>
                <label for="profile-photo-rotation-degrees" class="sr-only">Angle in degrees</label>
                <input id="profile-photo-rotation-degrees" type="number" min="-180" max="180" step="1" value="0" class="h-11 w-20 rounded-md border border-input bg-background px-2 text-sm" x-bind:value="rotation" x-on:change="rotation = Number($event.target.value); applyRotation()">
                <span class="text-sm text-muted-foreground">degrees</span>
            </div>
            <x-field-error :name="$rotationError" class="mt-1" />
        </div>
    </div>
@else
    <div class="flex items-center gap-4">
        <img src="{{ $previewUrl }}" alt="" class="size-16 shrink-0 rounded-full border object-cover">
        <div class="min-w-0 flex-1">
            <label for="profile-photo" class="text-sm text-muted-foreground">Profile picture</label>
            @if ($photoFileMissing)
                <p class="mt-1 text-sm text-amber-700">The photo file is missing. Upload the picture again.</p>
            @endif
            <input id="profile-photo" type="file" accept="image/jpeg,image/png" wire:model="{{ $photoModel }}" class="mt-1 block w-full text-sm file:mr-3 file:h-11 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:text-sm" {{ field_error_bindings($photoError) }}>
            <p class="mt-1 text-xs text-muted-foreground">JPG or PNG, up to 12 MB. The picture is saved only when Save changes succeeds.</p>
            <p wire:loading wire:target="{{ $photoModel }}" class="mt-1 text-sm text-muted-foreground">Uploading…</p>
            <x-field-error :name="$photoError" class="mt-1" />
        </div>
    </div>
@endif
