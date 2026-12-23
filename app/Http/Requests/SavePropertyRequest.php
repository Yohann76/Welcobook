<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePropertyRequest extends FormRequest
{
    /** Maximum length supported by the name and city columns. */
    private const MAX_FIELD_LENGTH = 255;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.self::MAX_FIELD_LENGTH],
            'city' => ['nullable', 'string', 'max:'.self::MAX_FIELD_LENGTH],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Indiquez le nom du logement.',
            'name.string' => 'Le nom doit être du texte.',
            'name.max' => 'Le nom doit contenir au maximum :max caractères.',
            'city.string' => 'La ville doit être du texte.',
            'city.max' => 'La ville doit contenir au maximum :max caractères.',
        ];
    }
}
