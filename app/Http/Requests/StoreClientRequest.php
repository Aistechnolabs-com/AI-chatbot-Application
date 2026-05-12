<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:clients,email'],
            'country_code_id' => ['nullable', 'exists:country_codes,id'],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]+$/',
                Rule::unique('clients', 'phone')->whereNotNull('phone')
            ],
            'status' => ['required', 'in:active,inactive'],
            'company_id' => ['required', 'exists:companies,id'],
            'contact_type' => ['nullable', 'in:visitor,lead,customer'],
            'is_ai_active' => ['boolean'],
            'ai_followup' => ['boolean'],
            'is_onboarded' => ['boolean'],
            'client_id' => [
                'nullable',
                'required_if:is_onboarded,1',
                'min:3',
                'max:10',
                'regex:/^(?=.*[a-zA-Z])[a-zA-Z0-9]*[^a-zA-Z0-9\s]?[a-zA-Z0-9]*$/',
                'unique:clients,client_id'
            ],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'first_name.max' => 'First name cannot exceed 255 characters.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email is already registered.',
            'phone.regex' => 'Phone number can only contain numbers, plus (+), minus (-), spaces, and parentheses.',
            'phone.max' => 'Phone number cannot exceed 20 characters.',
            'phone.unique' => 'This phone number is already registered.',
            'country_code_id.exists' => 'The selected country code is invalid.',
            'company_id.required' => 'Please select a company.',
            'company_id.exists' => 'The selected company is invalid.',
            'status.required' => 'Status is required.',
            'status.in' => 'Status must be either active or inactive.',
            'contact_type.in' => 'Contact type must be visitor, lead, or customer.',
            'client_id.required_if' => 'Client ID is required when client is onboarded.',
            'client_id.min' => 'Client ID must be at least 3 characters.',
            'client_id.max' => 'Client ID cannot exceed 10 characters.',
            'client_id.regex' => 'Client ID must contain at least one alphabet, can have numbers and one special character. No spaces allowed.',
            'client_id.unique' => 'This Client ID is already in use.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim whitespace from string inputs
        $this->merge([
            'first_name' => $this->first_name ? trim($this->first_name) : null,
            'last_name' => $this->last_name ? trim($this->last_name) : null,
            'name' => $this->name ? trim($this->name) : null,
            'email' => $this->email ? trim(strtolower($this->email)) : null,
            'phone' => $this->phone ? trim($this->phone) : null,
            'client_id' => $this->client_id ? trim($this->client_id) : null,
        ]);
    }
}
