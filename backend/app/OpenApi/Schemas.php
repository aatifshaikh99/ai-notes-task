<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Note',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'Laravel API Design'),
        new OA\Property(property: 'content', type: 'string', example: 'Full note content here.'),
        new OA\Property(property: 'ai_summary', type: 'string', nullable: true, example: 'Short AI-generated summary.'),
        new OA\Property(property: 'has_embedding', type: 'boolean', example: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-05-22T12:00:00.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-05-22T12:00:00.000000Z'),
    ]
)]
#[OA\Schema(
    schema: 'NoteWithSimilarity',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/Note'),
        new OA\Schema(
            type: 'object',
            properties: [
                new OA\Property(property: 'similarity_score', type: 'number', format: 'float', example: 0.8724),
            ]
        ),
    ]
)]
#[OA\Schema(
    schema: 'NoteInput',
    required: ['title', 'content'],
    type: 'object',
    properties: [
        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'My First Note'),
        new OA\Property(property: 'content', type: 'string', example: 'This is the note body.'),
    ]
)]
#[OA\Schema(
    schema: 'SemanticSearchInput',
    required: ['query'],
    type: 'object',
    properties: [
        new OA\Property(property: 'query', type: 'string', minLength: 2, maxLength: 500, example: 'laravel pagination'),
    ]
)]
#[OA\Schema(
    schema: 'PaginationMeta',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'per_page', type: 'integer', example: 10),
        new OA\Property(property: 'total', type: 'integer', example: 25),
        new OA\Property(property: 'last_page', type: 'integer', example: 3),
    ]
)]
#[OA\Schema(
    schema: 'ApiError',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: false),
        new OA\Property(property: 'message', type: 'string', example: 'Note not found'),
    ]
)]
#[OA\Schema(
    schema: 'ValidationError',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: false),
        new OA\Property(property: 'message', type: 'string', example: 'Validation failed'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(
                type: 'array',
                items: new OA\Items(type: 'string')
            ),
            example: ['title' => ['The note title is required.']]
        ),
    ]
)]
#[OA\Schema(
    schema: 'NoteSuccess',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Note retrieved successfully'),
        new OA\Property(property: 'data', ref: '#/components/schemas/Note'),
    ]
)]
#[OA\Schema(
    schema: 'NoteListSuccess',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Notes retrieved successfully'),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'notes',
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/Note')
                ),
                new OA\Property(property: 'pagination', ref: '#/components/schemas/PaginationMeta'),
            ]
        ),
    ]
)]
#[OA\Schema(
    schema: 'DeleteSuccess',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Note deleted successfully'),
    ]
)]
#[OA\Schema(
    schema: 'SemanticSearchSuccess',
    type: 'object',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Semantic search completed successfully'),
        new OA\Property(
            property: 'data',
            type: 'object',
            properties: [
                new OA\Property(property: 'query', type: 'string', example: 'laravel pagination'),
                new OA\Property(
                    property: 'results',
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/NoteWithSimilarity')
                ),
            ]
        ),
    ]
)]
class Schemas
{
}
