<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LiveClassRequest extends FormRequest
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
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title'      => 'required|string|max:255',
            'start_time' => 'required|date|after:now', 
            'duration'   => 'required|integer|min:5|max:300', 
            'max_seats'  => 'required|integer|min:1',
        ];
    }

    /**
     * Custom error messages (ঐচ্ছিক)
     */
    public function messages(): array
    {
        return [
            'start_time.after' => 'The start time must be a future date.',
            'duration.min'     => 'A class must be at least 5 minutes long.',
        ];
    }
}