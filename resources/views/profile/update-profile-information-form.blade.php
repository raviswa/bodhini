<x-partials.form-section submit="updateProfileInformation">
    <x-slot name="title">
        {{ __('Profile Information') }}
    </x-slot>

    <x-slot name="description">
        {{ __('Update your account\'s profile information and email address.') }}
    </x-slot>

    <x-slot name="form">
        <x-action-message on="saved">
            {{ __('Saved.') }}
        </x-action-message>
        <p class="text-sm text-muted-foreground">
            {{ __('All fields marked * are required.') }}
        </p>

        @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
            <div class="rounded-lg border bg-muted/20 p-4">
                @include('livewire.partials.profile-photo-cropper', [
                    'photoModel' => 'photo',
                    'uploadedPhoto' => $photo,
                    'photoUrl' => $this->user->profile_photo_url,
                    'cropSourceUrl' => $this->user->profilePhotoOriginalUrl(),
                    'hasStoredPhoto' => $this->user->hasProfilePhotoFile(),
                    'photoFileMissing' => filled($this->user->profile_photo_path) && ! $this->user->hasProfilePhotoFile(),
                    'cropX' => $profilePhotoCropX,
                    'cropY' => $profilePhotoCropY,
                    'cropSize' => $profilePhotoCropSize,
                    'cropRotation' => $profilePhotoCropRotation,
                    'photoError' => 'photo',
                ])

                @if ($this->user->hasProfilePhotoFile())
                    <div class="mt-3">
                        <april:button type="button" size="sm" variant="destructive" wire:click="deleteProfilePhoto">
                            {{ __('Remove') }}
                        </april:button>
                    </div>
                @endif
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <april:input-group label="Full name *" id="name" name="name" placeholder="Your full name" wire:model.live="state.name" />
            <april:input-group label="Email *" id="email" name="email" placeholder="Your email address" wire:model.live="state.email" />
            <april:input-group type="date" id="birthday" name="birthday" label="Date of birth" wire:model.live="state.birthday" />

            <div class="flex w-full flex-col gap-2">
                <april:label for="gender">Gender</april:label>
                <april:select id="gender" name="gender" wire:model.live="state.gender">
                @php ($genders = ['', 'Male', 'Female', 'Non-binary', 'Prefer not to say'])
                @foreach ($genders as $gender)
                <option value="{{$gender}}">{{$gender ?: 'Not specified'}}</option>
                @endforeach

                </april:select>
                <x-field-error name="gender" />
            </div>

            <april:input-group id="nationality" name="nationality" label="Nationality" placeholder="Your nationality" wire:model.live="state.nationality" />
            <april:input-group id="phone" name="phone" type="tel" autocomplete="tel" label="Phone number" placeholder="Your phone number" wire:model.live="state.phone" />

            <div class="flex flex-col gap-1 border-t pt-6 sm:col-span-2">
                <h3 class="font-semibold">{{ __('Address') }}</h3>
                <p class="text-sm text-muted-foreground">
                    {{ __('Use the same format you would use for a billing address.') }}
                </p>
            </div>

            <div class="sm:col-span-2">
                {{-- Nationality is rendered above; this component supplies country and state only. --}}
                @livewire('nationality-and-state-input-fields', ['country' => ucfirst($this->user->country),
                'state' => ucfirst($this->user->state), 'showNationality' => false])
            </div>

            <script>
                window.addEventListener('country-updated', event => {
                    @this.set('state.country', event.detail.country)
                })
                window.addEventListener('state-updated', event => {
                    @this.set('state.state', event.detail.state)
                })
            </script>

            <april:input-group id="address" name="address" label="Address line 1" placeholder="Street address" autocomplete="street-address" wire:model.live="state.address" />
            <april:input-group id="address_line_2" name="address_line_2" label="Address line 2" placeholder="Apartment, suite, unit (optional)" autocomplete="address-line2" wire:model.live="state.address_line_2" />
            <april:input-group id="city" name="city" label="City" placeholder="Your city" autocomplete="address-level2" wire:model.live="state.city" />
            <april:input-group id="postal_code" name="postal_code" label="Postal / ZIP code" placeholder="Postal or ZIP code" autocomplete="postal-code" wire:model.live="state.postal_code" />

        </div>
    </x-slot>
    <x-slot name="actions">
        <april:button type="submit">
            {{ __('Save') }}
        </april:button>
    </x-slot>
</x-partials.form-section>
