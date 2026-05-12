@props([
    'name' => 'phone',
    'label' => 'Phone Number',
    'value' => '',
    'countryCodeId' => null,
    'countryCodes' => [],
    'required' => false,
    'placeholder' => 'Enter phone number',
])

@php
    $inputId = $name . '_input';
    $countryCodeName = str_replace('phone', 'country_code_id', $name);
    $countryCodeSelectId = $countryCodeName . '_select';
@endphp

<div class="form-group">
    <label for="{{ $inputId }}">
        {{ $label }}
        @if($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    <div class="input-group">
        <!-- Country Code Dropdown -->
        <select
            class="form-select country-code-select"
            id="{{ $countryCodeSelectId }}"
            name="{{ $countryCodeName }}"
            style="max-width: 180px;"
            {{ $required ? 'required' : '' }}>
            <option value="">Select Country</option>
            @foreach($countryCodes as $countryCode)
                <option
                    value="{{ $countryCode->id }}"
                    data-dial-code="{{ $countryCode->dial_code }}"
                    data-flag="{{ $countryCode->flag_emoji }}"
                    {{ old($countryCodeName, $countryCodeId) == $countryCode->id ? 'selected' : '' }}>
                    {{ $countryCode->flag_emoji }} {{ $countryCode->country->name }} ({{ $countryCode->dial_code }})
                </option>
            @endforeach
        </select>

        <!-- Phone Number Input -->
        <input
            type="text"
            class="form-control phone-number-input"
            id="{{ $inputId }}"
            name="{{ $name }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            pattern="[0-9+\-\s()]{1,20}"
            title="Numbers, plus (+), minus (-), spaces, and parentheses allowed">
    </div>

    <small class="form-text text-muted">
        Select country code and enter phone number (numbers, +, -, spaces, and parentheses allowed)
    </small>

    @error($name)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror

    @error($countryCodeName)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

@once
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
.select2-container--bootstrap-5 .select2-selection {
    min-height: 38px;
}
.select2-container {
    z-index: 9999;
}
.country-code-select + .select2-container {
    border-top-right-radius: 0 !important;
    border-bottom-right-radius: 0 !important;
}
.input-group .select2-container {
    flex: 0 0 auto;
    width: auto !important;
}
.input-group .phone-number-input {
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
    border-left: 0;
}
/* Dropdown full width */
.select2-container--bootstrap-5 .select2-dropdown {
    min-width: 300px !important;
    max-width: 400px !important;
}
.select2-container--bootstrap-5 .select2-results__option {
    padding: 8px 12px;
}
.select2-container--bootstrap-5 .select2-results__option--highlighted {
    background-color: #6571ff;
    color: white;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 for country code dropdowns
    $('.country-code-select').each(function() {
        const $select = $(this);
        const $phoneInput = $select.closest('.input-group').find('.phone-number-input');

        $select.select2({
            theme: 'bootstrap-5',
            width: '180px',
            placeholder: 'Select',
            allowClear: false,
            dropdownAutoWidth: true,
            templateResult: formatCountryCode,
            templateSelection: formatCountryCodeSelection,
            matcher: customMatcher
        });

        // Auto-detect country code when user types in phone input
        $phoneInput.on('input', function() {
            let value = this.value;
            const cursorPosition = this.selectionStart;

            // If user types a + at the start, try to match country code
            if (value.trim().startsWith('+')) {
                autoSelectCountryCode($select, value.trim());
            }

            // Allow +, -, spaces, parentheses and numbers
            let cleaned = value.replace(/[^\d+\-\s()]/g, '');

            // Get selected country code
            const selectedOption = $select.find(':selected');
            const dialCode = selectedOption.data('dial-code');

            // Format with dial code if country is selected
            if (dialCode && cleaned.length > 0) {
                // Check if cleaned value starts with dial code
                if (cleaned.startsWith(dialCode)) {
                    // Extract phone number after dial code
                    let afterDialCode = cleaned.substring(dialCode.length).trim();

                    // Reformat: dialCode + space + phone number
                    if (afterDialCode.length > 0) {
                        cleaned = dialCode + ' ' + afterDialCode;
                    } else {
                        cleaned = dialCode + ' ';
                    }
                } else if (/^\d/.test(cleaned)) {
                    // If starts with digit (not dial code), prepend dial code
                    cleaned = dialCode + ' ' + cleaned;
                }
            }

            // Update input with cleaned value if needed
            if (cleaned !== value) {
                this.value = cleaned;
            }
        });

        // When country code changes, add dial code to input
        $select.on('select2:select', function() {
            const selectedOption = $select.find(':selected');
            const dialCode = selectedOption.data('dial-code');

            // If input is empty or doesn't start with dial code, add it
            if (dialCode) {
                const currentValue = $phoneInput.val().trim();
                if (!currentValue || !currentValue.startsWith(dialCode)) {
                    $phoneInput.val(dialCode + ' ');
                }
            }

            $phoneInput.focus();
        });
    });

    // Format country code option with flag
    function formatCountryCode(option) {
        if (!option.id) {
            return option.text;
        }

        // Return the text as-is since it already includes flag, name, and dial code
        return $('<span>' + option.text + '</span>');
    }

    // Format selected country code
    function formatCountryCodeSelection(option) {
        if (!option.id) {
            return option.text;
        }

        const $option = $(option.element);
        const flag = $option.data('flag') || '';
        const dialCode = $option.data('dial-code') || '';

        return $('<span>' + flag + ' ' + dialCode + '</span>');
    }

    // Custom matcher for searching by country name or dial code
    function customMatcher(params, data) {
        // If there are no search terms, return all data
        if ($.trim(params.term) === '') {
            return data;
        }

        // Skip if there is no 'children' property
        if (typeof data.children === 'undefined') {
            // Check if the text contains the term
            const term = params.term.toLowerCase();
            const text = data.text.toLowerCase();
            const $option = $(data.element);
            const dialCode = ($option.data('dial-code') || '').toLowerCase();

            if (text.indexOf(term) > -1 || dialCode.indexOf(term) > -1) {
                return data;
            }
        }

        // Return `null` if the term should not be displayed
        return null;
    }

    // Auto-select country code based on typed dial code
    function autoSelectCountryCode($select, phoneValue) {
        // Extract potential dial code (e.g., +1, +44, +977, +1234)
        const match = phoneValue.match(/^\+(\d{1,4})/);
        if (!match) return;

        const typedDialCode = '+' + match[1];

        // Find matching country code option
        let bestMatch = null;
        let bestMatchLength = 0;

        $select.find('option').each(function() {
            const dialCode = $(this).data('dial-code');
            if (dialCode && typedDialCode.startsWith(dialCode)) {
                if (dialCode.length > bestMatchLength) {
                    bestMatch = $(this).val();
                    bestMatchLength = dialCode.length;
                }
            }
        });

        // Select the best matching country code
        if (bestMatch && $select.val() !== bestMatch) {
            $select.val(bestMatch).trigger('change');
        }
    }

    // Phone input validation
    $('.phone-number-input').on('input', function() {
        const value = this.value;
        const regex = /^[0-9+\-\s()]*$/;

        if (value && !regex.test(value)) {
            this.setCustomValidity('Only numbers, plus (+), minus (-), spaces, and parentheses allowed');
            this.classList.add('is-invalid');
        } else {
            this.setCustomValidity('');
            this.classList.remove('is-invalid');
        }
    });
});
</script>
@endpush
@endonce


