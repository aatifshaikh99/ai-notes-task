<?php

namespace Tests\Feature;

use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NoteAiApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'gemini.api_key' => 'test-api-key',
            'gemini.summary_model' => 'gemini-flash-latest',
            'gemini.embedding_model' => 'gemini-embedding-001',
        ]);
    }

    public function test_can_generate_ai_summary(): void
    {
        Http::fake([
            '*/models/*:generateContent' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'A concise summary of the Laravel note.'],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $note = Note::factory()->create([
            'title' => 'Laravel Notes',
            'content' => 'Content about Laravel pagination and APIs.',
            'ai_summary' => null,
        ]);

        $response = $this->postJson("/api/notes/{$note->id}/summary");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'AI summary generated successfully')
            ->assertJsonPath('data.ai_summary', 'A concise summary of the Laravel note.');

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'ai_summary' => 'A concise summary of the Laravel note.',
        ]);
    }

    public function test_summary_skips_regeneration_when_already_exists(): void
    {
        Http::fake();

        $note = Note::factory()->create([
            'ai_summary' => 'Existing summary',
        ]);

        $response = $this->postJson("/api/notes/{$note->id}/summary");

        $response->assertOk()
            ->assertJsonPath('message', 'AI summary already exists')
            ->assertJsonPath('data.ai_summary', 'Existing summary');

        Http::assertNothingSent();
    }

    public function test_semantic_search_returns_ranked_results(): void
    {
        Http::fake([
            '*/models/*:embedContent' => Http::response([
                'embedding' => ['values' => [1.0, 0.0, 0.0]],
            ]),
        ]);

        Note::factory()->create([
            'title' => 'Laravel Pagination',
            'content' => 'How to paginate results in Laravel.',
            'embedding' => [1.0, 0.0, 0.0],
        ]);

        Note::factory()->create([
            'title' => 'Cooking Pasta',
            'content' => 'Italian recipes and sauces.',
            'embedding' => [0.0, 1.0, 0.0],
        ]);

        $response = $this->postJson('/api/notes/search', [
            'query' => 'laravel pagination',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.results')
            ->assertJsonPath('data.results.0.title', 'Laravel Pagination')
            ->assertJsonStructure([
                'data' => [
                    'query',
                    'results' => [
                        ['similarity_score', 'has_embedding'],
                    ],
                ],
            ]);

        $this->assertArrayNotHasKey('embedding', $response->json('data.results.0'));
    }

    public function test_semantic_search_validation_fails_without_query(): void
    {
        $response = $this->postJson('/api/notes/search', []);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Validation failed');
    }

    public function test_create_note_succeeds_when_embedding_api_fails(): void
    {
        Http::fake([
            '*/models/*:embedContent' => Http::response([], 500),
        ]);

        $response = $this->postJson('/api/notes', [
            'title' => 'Test Note',
            'content' => 'Body content',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Test Note');

        $this->assertDatabaseHas('notes', ['title' => 'Test Note']);
    }

    public function test_summary_returns_error_when_api_key_missing(): void
    {
        config(['gemini.api_key' => null]);

        $note = Note::factory()->create(['ai_summary' => null]);

        $response = $this->postJson("/api/notes/{$note->id}/summary");

        $response->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'GEMINI_API_KEY is not configured.');
    }

    public function test_semantic_search_returns_helpful_error_without_embeddings(): void
    {
        Note::factory()->create(['embedding' => null]);

        $response = $this->postJson('/api/notes/search', ['query' => 'test query']);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertStringContainsString('notes:sync-embeddings', (string) $response->json('message'));
    }
}
