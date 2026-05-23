<?php

namespace App\Services;

use App\Exceptions\AiServiceException;
use App\Helpers\ApiHelper;
use App\Models\Note;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

class NoteService
{
    public function __construct(
        private readonly AiService $aiService
    ) {}

    public function getPaginatedNotes(int $page = 1, ?int $limit = null, ?string $search = null): LengthAwarePaginator
    {
        $perPage = ApiHelper::sanitizePerPage($limit);
        $page = max($page, 1);

        $query = Note::query()->latest()->orderByDesc('id');

        if ($search !== null && trim($search) !== '') {
            $keyword = '%'.addcslashes(trim($search), '%_\\').'%';

            $query->where(function ($builder) use ($keyword) {
                $builder->where('title', 'like', $keyword)
                    ->orWhere('content', 'like', $keyword);
            });
        }

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function getNoteById(int $id): Note
    {
        $note = Note::find($id);

        if ($note === null) {
            throw new ModelNotFoundException('Note not found.');
        }

        return $note;
    }

    public function createNote(array $data): Note
    {
        $note = Note::create([
            'title' => $data['title'],
            'content' => $data['content'],
        ]);

        $this->syncEmbedding($note);

        return $note->fresh();
    }

    public function updateNote(int $id, array $data): Note
    {
        $note = $this->getNoteById($id);

        $note->update([
            'title' => $data['title'],
            'content' => $data['content'],
        ]);

        $note = $note->fresh();

        $this->syncEmbedding($note);

        return $note;
    }

    public function deleteNote(int $id): void
    {
        $note = $this->getNoteById($id);
        $note->delete();
    }

    public function generateAiSummary(int $id): Note
    {
        $note = $this->getNoteById($id);

        if (! empty($note->ai_summary)) {
            return $note;
        }

        $text = trim($note->title.' '.$note->content);
        if ($text === '') {
            throw new AiServiceException('Note content is empty. Cannot generate summary.', 422);
        }

        $summary = $this->aiService->generateSummary($note->title, $note->content);

        $note->forceFill(['ai_summary' => $summary])->save();

        return $note->fresh();
    }

    /**
     * @return array<int, array{note: Note, similarity_score: float}>
     */
    public function semanticSearch(string $query): array
    {
        $notes = Note::query()
            ->whereNotNull('embedding')
            ->get();

        if ($notes->isEmpty()) {
            throw new AiServiceException(
                'No notes have embeddings yet. Set GEMINI_EMBEDDING_MODEL=gemini-embedding-001, run php artisan config:clear, then php artisan notes:sync-embeddings.',
                422
            );
        }

        return $this->aiService->semanticSearch($query, $notes);
    }

    public function syncEmbeddingForNote(Note $note): bool
    {
        try {
            $text = $this->buildEmbeddingText($note);
            $embedding = $this->aiService->generateEmbedding($text);

            $note->forceFill(['embedding' => $embedding])->save();

            return true;
        } catch (AiServiceException $exception) {
            Log::warning('Embedding generation failed for note', [
                'note_id' => $note->id,
                'message' => $exception->getMessage(),
            ]);
        } catch (\Throwable $exception) {
            Log::error('Unexpected embedding generation error', [
                'note_id' => $note->id,
                'message' => $exception->getMessage(),
            ]);
        }

        return false;
    }

    private function syncEmbedding(Note $note): void
    {
        $this->syncEmbeddingForNote($note);
    }

    private function buildEmbeddingText(Note $note): string
    {
        return trim($note->title."\n".$note->content);
    }
}
