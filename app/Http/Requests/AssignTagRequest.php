<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignTagRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'conversation_id' => 'required|integer|exists:conversations,id',
            'tag_id' => 'required|integer|exists:tags,id',
            'notes' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'conversation_id.required' => 'Conversation ID is required',
            'conversation_id.exists' => 'The specified conversation does not exist',
            'tag_id.required' => 'Tag ID is required',
            'tag_id.exists' => 'The specified tag does not exist',
            'notes.max' => 'Notes cannot exceed 500 characters',
        ];
    }
}

