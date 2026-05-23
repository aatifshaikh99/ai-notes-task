<?php

namespace Tests\Feature;

use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_notes_with_pagination(): void
    {
        Note::factory()->count(15)->create();

        $response = $this->getJson('/api/notes?page=1&limit=10');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pagination.per_page', 10)
            ->assertJsonPath('data.pagination.current_page', 1)
            ->assertJsonPath('data.pagination.total', 15)
            ->assertJsonCount(10, 'data.notes');
    }

    public function test_can_search_notes_by_keyword(): void
    {
        Note::factory()->create(['title' => 'Laravel API Design', 'content' => 'Sample content']);
        Note::factory()->create(['title' => 'Other Note', 'content' => 'Unrelated']);

        $response = $this->getJson('/api/notes?search=Laravel');

        $response->assertOk()
            ->assertJsonCount(1, 'data.notes')
            ->assertJsonPath('data.notes.0.title', 'Laravel API Design');
    }

    public function test_can_create_note(): void
    {
        $payload = [
            'title' => 'My First Note',
            'content' => 'This is the note body.',
        ];

        $response = $this->postJson('/api/notes', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'My First Note');

        $this->assertDatabaseHas('notes', ['title' => 'My First Note']);
    }

    public function test_create_note_validation_fails_without_title(): void
    {
        $response = $this->postJson('/api/notes', [
            'content' => 'Missing title',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['errors' => ['title']]);
    }

    public function test_can_show_single_note(): void
    {
        $note = Note::factory()->create();

        $response = $this->getJson("/api/notes/{$note->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $note->id);
    }

    public function test_show_returns_not_found_for_missing_note(): void
    {
        $response = $this->getJson('/api/notes/9999');

        $response->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Note not found');
    }

    public function test_can_update_note(): void
    {
        $note = Note::factory()->create();

        $response = $this->putJson("/api/notes/{$note->id}", [
            'title' => 'Updated Title',
            'content' => 'Updated content body.',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.title', 'Updated Title');

        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_can_delete_note(): void
    {
        $note = Note::factory()->create();

        $response = $this->deleteJson("/api/notes/{$note->id}");

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('notes', ['id' => $note->id]);
    }
}
