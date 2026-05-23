<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListNotesRequest;
use App\Http\Requests\SemanticSearchRequest;
use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Http\Resources\NoteCollection;
use App\Http\Resources\NoteResource;
use App\Http\Resources\SemanticSearchResource;
use App\Services\NoteService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class NoteController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly NoteService $noteService
    ) {}

    #[OA\Get(
        path: '/api/notes',
        operationId: 'listNotes',
        summary: 'List notes with pagination',
        description: 'Returns a paginated list of notes. Supports optional keyword search on title and content.',
        tags: ['Notes'],
        parameters: [
            new OA\Parameter(
                name: 'page',
                in: 'query',
                description: 'Page number (starts at 1)',
                required: false,
                schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)
            ),
            new OA\Parameter(
                name: 'limit',
                in: 'query',
                description: 'Items per page (max 100)',
                required: false,
                schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, example: 10)
            ),
            new OA\Parameter(
                name: 'search',
                in: 'query',
                description: 'Keyword search on title and content',
                required: false,
                schema: new OA\Schema(type: 'string', maxLength: 255, example: 'laravel')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Notes retrieved successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/NoteListSuccess')
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid query parameters',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
            new OA\Response(
                response: 429,
                description: 'Rate limit exceeded',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
        ]
    )]
    public function index(ListNotesRequest $request): JsonResponse
    {
        $notes = $this->noteService->getPaginatedNotes(
            page: (int) $request->input('page', 1),
            limit: $request->filled('limit') ? (int) $request->input('limit') : null,
            search: $request->input('search')
        );

        return $this->successResponse(
            'Notes retrieved successfully',
            new NoteCollection($notes)
        );
    }

    #[OA\Get(
        path: '/api/notes/{id}',
        operationId: 'getNote',
        summary: 'Get a single note',
        description: 'Returns one note by ID.',
        tags: ['Notes'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                description: 'Note ID',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Note retrieved successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/NoteSuccess')
            ),
            new OA\Response(
                response: 404,
                description: 'Note not found',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
            new OA\Response(
                response: 429,
                description: 'Rate limit exceeded',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $note = $this->noteService->getNoteById($id);

        return $this->successResponse(
            'Note retrieved successfully',
            new NoteResource($note)
        );
    }

    #[OA\Post(
        path: '/api/notes',
        operationId: 'createNote',
        summary: 'Create a note',
        description: 'Creates a new note. Automatically generates an embedding via Gemini when the API key is configured.',
        tags: ['Notes'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/NoteInput')
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Note created successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/NoteSuccess')
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ValidationError',
                    example: [
                        'success' => false,
                        'message' => 'Validation failed',
                        'errors' => ['title' => ['The note title is required.']],
                    ]
                )
            ),
            new OA\Response(
                response: 429,
                description: 'Rate limit exceeded',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
        ]
    )]
    public function store(StoreNoteRequest $request): JsonResponse
    {
        $note = $this->noteService->createNote($request->validated());

        return $this->successResponse(
            'Note created successfully',
            new NoteResource($note),
            201
        );
    }

    #[OA\Put(
        path: '/api/notes/{id}',
        operationId: 'updateNote',
        summary: 'Update a note',
        description: 'Updates title and content. Re-syncs the embedding when Gemini is available.',
        tags: ['Notes'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/NoteInput')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Note updated successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/NoteSuccess')
            ),
            new OA\Response(
                response: 404,
                description: 'Note not found',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
            new OA\Response(
                response: 429,
                description: 'Rate limit exceeded',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
        ]
    )]
    public function update(UpdateNoteRequest $request, int $id): JsonResponse
    {
        $note = $this->noteService->updateNote($id, $request->validated());

        return $this->successResponse(
            'Note updated successfully',
            new NoteResource($note)
        );
    }

    #[OA\Delete(
        path: '/api/notes/{id}',
        operationId: 'deleteNote',
        summary: 'Delete a note',
        description: 'Soft-deletes a note by ID.',
        tags: ['Notes'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Note deleted successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/DeleteSuccess')
            ),
            new OA\Response(
                response: 404,
                description: 'Note not found',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
            new OA\Response(
                response: 429,
                description: 'Rate limit exceeded',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $this->noteService->deleteNote($id);

        return $this->successResponse('Note deleted successfully');
    }

    #[OA\Post(
        path: '/api/notes/{id}/summary',
        operationId: 'generateNoteSummary',
        summary: 'Generate AI summary',
        description: 'Generates a concise summary using Google Gemini. If a summary already exists, returns the existing note without calling Gemini again. Uses stricter AI rate limiting.',
        tags: ['AI'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Summary generated or already exists',
                content: new OA\JsonContent(
                    examples: [
                        new OA\Examples(
                            example: 'generated',
                            summary: 'New summary',
                            value: [
                                'success' => true,
                                'message' => 'AI summary generated successfully',
                                'data' => [
                                    'id' => 1,
                                    'title' => 'Laravel Notes',
                                    'content' => 'Full note content...',
                                    'ai_summary' => 'Short AI generated summary...',
                                    'has_embedding' => true,
                                    'created_at' => '2026-05-22T12:00:00.000000Z',
                                    'updated_at' => '2026-05-22T12:00:00.000000Z',
                                ],
                            ]
                        ),
                        new OA\Examples(
                            example: 'exists',
                            summary: 'Summary already exists',
                            value: [
                                'success' => true,
                                'message' => 'AI summary already exists',
                                'data' => ['id' => 1, 'ai_summary' => 'Existing summary...'],
                            ]
                        ),
                    ],
                    ref: '#/components/schemas/NoteSuccess'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Note not found',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
            new OA\Response(
                response: 422,
                description: 'Note content empty',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
            new OA\Response(
                response: 429,
                description: 'AI or API rate limit exceeded',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
            new OA\Response(
                response: 502,
                description: 'AI service error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
        ]
    )]
    public function generateSummary(int $id): JsonResponse
    {
        $note = $this->noteService->getNoteById($id);
        $hadSummary = ! empty($note->ai_summary);

        $note = $this->noteService->generateAiSummary($id);

        $message = $hadSummary
            ? 'AI summary already exists'
            : 'AI summary generated successfully';

        return $this->successResponse($message, new NoteResource($note));
    }

    #[OA\Post(
        path: '/api/notes/search',
        operationId: 'semanticSearch',
        summary: 'Semantic search',
        description: 'AI-powered search by meaning using Gemini embeddings and cosine similarity. Notes without embeddings are excluded. Uses stricter AI rate limiting.',
        tags: ['AI'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/SemanticSearchInput')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Search completed',
                content: new OA\JsonContent(
                    examples: [
                        new OA\Examples(
                            example: 'results',
                            summary: 'Matching notes',
                            value: [
                                'success' => true,
                                'message' => 'Semantic search completed successfully',
                                'data' => [
                                    'query' => 'laravel pagination',
                                    'results' => [
                                        [
                                            'id' => 1,
                                            'title' => 'Laravel Pagination Guide',
                                            'content' => '...',
                                            'ai_summary' => null,
                                            'has_embedding' => true,
                                            'similarity_score' => 0.8724,
                                            'created_at' => '2026-05-22T12:00:00.000000Z',
                                            'updated_at' => '2026-05-22T12:00:00.000000Z',
                                        ],
                                    ],
                                ],
                            ]
                        ),
                        new OA\Examples(
                            example: 'empty',
                            summary: 'No matches',
                            value: [
                                'success' => true,
                                'message' => 'No matching notes found',
                                'data' => ['query' => 'unknown topic', 'results' => []],
                            ]
                        ),
                    ],
                    ref: '#/components/schemas/SemanticSearchSuccess'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed or no embeddings',
                content: new OA\JsonContent(
                    examples: [
                        new OA\Examples(
                            example: 'validation',
                            summary: 'Missing query',
                            value: [
                                'success' => false,
                                'message' => 'Validation failed',
                                'errors' => ['query' => ['A search query is required.']],
                            ]
                        ),
                    ],
                    ref: '#/components/schemas/ValidationError'
                )
            ),
            new OA\Response(
                response: 429,
                description: 'AI or API rate limit exceeded',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
            new OA\Response(
                response: 502,
                description: 'AI service error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError')
            ),
        ]
    )]
    public function semanticSearch(SemanticSearchRequest $request): JsonResponse
    {
        $query = $request->validated('query');
        $results = $this->noteService->semanticSearch($query);

        if ($results === []) {
            return $this->successResponse('No matching notes found', [
                'query' => $query,
                'results' => [],
            ]);
        }

        return $this->successResponse(
            'Semantic search completed successfully',
            [
                'query' => $query,
                'results' => SemanticSearchResource::collection($results),
            ]
        );
    }
}
