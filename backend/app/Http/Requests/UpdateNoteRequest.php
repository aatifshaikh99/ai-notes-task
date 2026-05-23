<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use OpenApi\Attributes as OA;

#[OA\RequestBody(
    request: 'UpdateNoteRequestBody',
    description: 'Update note payload. Validated fields: title (required, max 255), content (required).',
    required: true,
    content: new OA\JsonContent(ref: '#/components/schemas/NoteInput')
)]
class UpdateNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'The note title is required.',
            'title.string' => 'The note title must be a valid string.',
            'title.max' => 'The note title may not exceed 255 characters.',
            'content.required' => 'The note content is required.',
            'content.string' => 'The note content must be a valid string.',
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
