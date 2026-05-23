import NoteCard from './NoteCard'
import NoteListItem from './NoteListItem'
import { SkeletonGrid, SkeletonList } from '../ui/Loader'
import EmptyState from '../ui/EmptyState'
import Button from '../ui/Button'

export default function NotesList({
  notes,
  layout = 'grid',
  loading,
  emptyTitle,
  emptyDescription,
  onCreateNote,
  showSimilarity,
  selectedNoteId,
  onSelectNote,
  onEdit,
  onDelete,
  onGenerateSummary,
  summaryLoadingId,
}) {
  if (loading) {
    return layout === 'list' ? <SkeletonList /> : <SkeletonGrid />
  }

  if (!notes?.length) {
    return (
      <EmptyState
        title={emptyTitle}
        description={emptyDescription}
        action={
          onCreateNote && (
            <Button onClick={onCreateNote}>Create your first note</Button>
          )
        }
      />
    )
  }

  if (layout === 'list') {
    return (
      <div className="flex flex-col gap-3">
        {notes.map((note) => (
          <NoteListItem
            key={note.id}
            note={note}
            selected={selectedNoteId === note.id}
            similarityScore={showSimilarity ? note.similarity_score : undefined}
            onSelect={onSelectNote}
            onEdit={onEdit}
            onDelete={onDelete}
            onGenerateSummary={onGenerateSummary}
            summaryLoading={summaryLoadingId === note.id}
          />
        ))}
      </div>
    )
  }

  return (
    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {notes.map((note) => (
        <NoteCard
          key={note.id}
          note={note}
          selected={selectedNoteId === note.id}
          similarityScore={showSimilarity ? note.similarity_score : undefined}
          onSelect={onSelectNote}
          onEdit={onEdit}
          onDelete={onDelete}
          onGenerateSummary={onGenerateSummary}
          summaryLoading={summaryLoadingId === note.id}
        />
      ))}
    </div>
  )
}
