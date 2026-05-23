<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use OpenApi\Attributes as OA;

#[OA\Parameter(
    name: 'page',
    in: 'query',
    description: 'Page number (optional, integer, min 1)',
    required: false,
    schema: new OA\Schema(type: 'integer', minimum: 1)
)]
#[OA\Parameter(
    name: 'limit',
    in: 'query',
    description: 'Items per page (optional, integer, min 1, max 100)',
    required: false,
    schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)
)]
#[OA\Parameter(
    name: 'search',
    in: 'query',
    description: 'Keyword search (optional, string, max 255)',
    required: false,
    schema: new OA\Schema(type: 'string', maxLength: 255)
)]
class ListNotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'page.integer' => 'The page must be a valid integer.',
            'page.min' => 'The page must be at least 1.',
            'limit.integer' => 'The limit must be a valid integer.',
            'limit.min' => 'The limit must be at least 1.',
            'limit.max' => 'The limit may not exceed 100.',
            'search.string' => 'The search keyword must be a valid string.',
            'search.max' => 'The search keyword may not exceed 255 characters.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], 422));
    }
}
