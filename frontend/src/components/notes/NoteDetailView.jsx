import { toast } from 'sonner'
import Button from '../ui/Button'
import Card from '../ui/Card'
import { formatDate } from '../../utils/formatDate'

export default function NoteDetailView({
  note,
  similarityScore,
  onBack,
  onEdit,
  onDelete,
  onGenerateSummary,
  summaryLoading,
}) {
  const handleCopySummary = async () => {
    if (!note.ai_summary) return
    try {
      await navigator.clipboard.writeText(note.ai_summary)
      toast.success('Summary copied to clipboard')
    } catch {
      toast.error('Could not copy summary')
    }
  }

  return (
    <Card className="max-w-4xl">
      <div className="mb-6 flex flex-wrap items-start justify-between gap-4">
        <Button variant="ghost" size="sm" onClick={onBack}>
          <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
          </svg>
          Back to notes
        </Button>
        <div className="flex flex-wrap gap-2">
          {!note.ai_summary && (
            <Button
              variant="ghost"
              size="sm"
              onClick={() => onGenerateSummary(note)}
              loading={summaryLoading}
              disabled={summaryLoading}
            >
              Generate AI Summary
            </Button>
          )}
          <Button variant="secondary" size="sm" onClick={() => onEdit(note)}>
            Edit
          </Button>
          <Button variant="danger" size="sm" onClick={() => onDelete(note)}>
            Delete
          </Button>
        </div>
      </div>

      <div className="mb-4 flex flex-wrap items-center gap-3">
        <h2 className="text-2xl font-bold text-slate-900 dark:text-slate-100">{note.title}</h2>
        {similarityScore != null && (
          <span className="rounded-full bg-indigo-100 px-3 py-1 text-sm font-medium text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300">
            {(similarityScore * 100).toFixed(1)}% semantic match
          </span>
        )}
      </div>

      <p className="mb-6 text-xs text-slate-400 dark:text-slate-500">
        Created {formatDate(note.created_at)}
        {note.updated_at && note.updated_at !== note.created_at && (
          <> · Updated {formatDate(note.updated_at)}</>
        )}
      </p>

      <div className="mb-6">
        <h3 className="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
          Content
        </h3>
        <div className="whitespace-pre-wrap rounded-lg border border-slate-100 bg-slate-50/50 p-4 text-sm leading-relaxed text-slate-700 dark:border-slate-700 dark:bg-slate-900/50 dark:text-slate-300">
          {note.content}
        </div>
      </div>

      {note.ai_summary ? (
        <div className="rounded-lg border border-indigo-100 bg-indigo-50/50 p-4 dark:border-indigo-900/50 dark:bg-indigo-950/30">
          <div className="mb-2 flex items-center justify-between gap-2">
            <h3 className="text-sm font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">
              AI Summary
            </h3>
            <button
              type="button"
              onClick={handleCopySummary}
              className="text-sm text-indigo-600 hover:underline dark:text-indigo-400"
            >
              Copy
            </button>
          </div>
          <p className="text-sm leading-relaxed text-slate-700 dark:text-slate-300">
            {note.ai_summary}
          </p>
        </div>
      ) : (
        <p className="text-sm italic text-slate-400 dark:text-slate-500">
          No AI summary yet. Generate one from the actions above.
        </p>
      )}
    </Card>
  )
}
