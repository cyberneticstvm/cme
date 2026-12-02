@use('App\ParticipantType')

@foreach([
    'full_name' => ['Full name', 'text', 120, 'name', 'Enter the delegate’s full name'],
    'email' => ['Email address', 'email', 254, 'email', 'name@example.com'],
    'phone' => ['Mobile number', 'tel', 24, 'tel', '+91 98765 43210'],
    'organisation' => ['Hospital / practice / organisation', 'text', 180, 'organization', 'Enter a hospital, practice or organisation'],
    'city' => ['City / town', 'text', 100, 'address-level2', 'Enter a city or town'],
    'state' => ['State / region', 'text', 100, 'address-level1', 'Enter a state or region'],
] as $name => [$label, $type, $maxLength, $autocomplete, $placeholder])
    @php($value = old($name, $registration?->$name))
    <div class="admin-field">
        <label for="{{ $name }}">{{ $label }} @if($name !== 'organisation')<span>*</span>@else<small>Optional</small>@endif</label>
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" maxlength="{{ $maxLength }}" autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}" value="{{ is_string($value) ? $value : $registration?->$name }}" @required($name !== 'organisation') @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        @error($name)<p class="admin-field-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
    </div>
@endforeach
@php($selectedProfession = old('profession', $registration?->profession->value))
<div class="admin-field">
    <label for="profession">Profession or designation <span>*</span></label>
    <select id="profession" name="profession" required @error('profession') aria-invalid="true" aria-describedby="profession-error" @enderror>
        <option value="" disabled @selected(blank($selectedProfession))>Select a profession or designation</option>
        @foreach($professions as $profession)
            <option value="{{ $profession->value }}" @selected($selectedProfession === $profession->value)>{{ $profession->label() }}</option>
        @endforeach
    </select>
    @error('profession')<p class="admin-field-error" id="profession-error">{{ $message }}</p>@enderror
</div>
@php($selectedParticipantType = old('participant_type', $registration?->participant_type?->value ?? ParticipantType::Delegate->value))
<fieldset class="admin-participant-type" id="participant_type" aria-describedby="participant_type-help @error('participant_type') participant_type-error @enderror">
    <legend>Participant type <span>*</span></legend>
    <div class="admin-participant-options">
        @foreach(ParticipantType::cases() as $participantType)
            <label class="admin-participant-option">
                <input type="radio" name="participant_type" value="{{ $participantType->value }}" @checked($selectedParticipantType === $participantType->value) required @error('participant_type') aria-invalid="true" @enderror>
                {{ $participantType->label() }}
            </label>
        @endforeach
    </div>
    <p class="admin-participant-help" id="participant_type-help">A Staff designation also prints a STAFF pass.</p>
    @error('participant_type')<p class="admin-field-error" id="participant_type-error">{{ $message }}</p>@enderror
</fieldset>
