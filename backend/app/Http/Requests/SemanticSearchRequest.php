<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use OpenApi\Attributes as OA;

#[OA\RequestBody(
    request: 'SemanticSearchRequestBody',
    description: 'Semantic search query. Validated: query (required, string, min 2, max 500 characters).',
    required: true,
    content: new OA\JsonContent(ref: '#/components/schemas/SemanticSearchInput')
)]
class SemanticSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'query' => ['required', 'string', 'min:2', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'query.required' => 'A search query is required.',
            'query.string' => 'The search query must be a valid string.',
            'query.min' => 'The search query must be at least 2 characters.',
            'query.max' => 'The search query may not exceed 500 characters.',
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
