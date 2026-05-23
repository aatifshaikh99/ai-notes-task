<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'AI Notes Management API',
    description: 'Laravel 11 REST API for notes CRUD, Google Gemini AI summaries, and semantic search. Responses use a consistent JSON envelope: `{ "success": true|false, "message": "...", "data": {} }`. Authentication is not required.'
)]
#[OA\Server(
    url: 'http://127.0.0.1:8000',
    description: 'Local API server'
)]
#[OA\Tag(name: 'Notes', description: 'Create, read, update, delete, and list notes')]
#[OA\Tag(name: 'AI', description: 'AI-powered summary generation and semantic search')]
class OpenApiSpec
{
}
