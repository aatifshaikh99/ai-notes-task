<?php

namespace App\Console\Commands;

use App\Models\Note;
use App\Services\NoteService;
use Illuminate\Console\Command;

class SyncNoteEmbeddings extends Command
{
    protected $signature = 'notes:sync-embeddings {--id= : Sync embedding for a single note ID}';

    protected $description = 'Generate Gemini embeddings for notes that are missing them';

    public function handle(NoteService $noteService): int
    {
        $query = Note::query();

        if ($this->option('id')) {
            $query->whereKey($this->option('id'));
        } else {
            $query->whereNull('embedding');
        }

        $notes = $query->get();

        if ($notes->isEmpty()) {
            $this->info('No notes need embedding sync.');

            return self::SUCCESS;
        }

        $synced = 0;
        $failed = 0;

        foreach ($notes as $note) {
            if ($noteService->syncEmbeddingForNote($note)) {
                $synced++;
                $this->line("Synced embedding for note #{$note->id}");
            } else {
                $failed++;
                $this->warn("Failed to sync embedding for note #{$note->id}");
            }
        }

        $this->info("Done. Synced: {$synced}, Failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
