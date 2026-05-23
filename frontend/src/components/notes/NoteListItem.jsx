import { toast } from 'sonner'
import Button from '../ui/Button'
import { formatDate, truncateText } from '../../utils/formatDate'

export default function NoteListItem({
  note,
  similarityScore,
  selected,
  onSelect,
  onEdit,
  onDelete,
  onGenerateSummary,
  summaryLoading,
}) {
  const handleCopySummary = async (e) => {
    e.stopPropagation()
    if (!note.ai_summary) return
    try {
      await navigator.clipboard.writeText(note.ai_summary)
      toast.success('Summary copied to clipboard')
    } catch {
      toast.error('Could not copy summary')
    }
  }

  return (
    <article
      role="button"
      tabIndex={0}
      onClick={() => onSelect(note)}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault()
          onSelect(note)
        }
      }}
      className={`flex cursor-pointer flex-col gap-3 rounded-xl border bg-white p-4 shadow-sm transition-all hover:shadow-md sm:flex-row sm:items-center dark:bg-slate-800/80 ${
        selected
          ? 'border-indigo-400 ring-2 ring-indigo-500/30 dark:border-indigo-500'
          : 'border-slate-200 dark:border-slate-700'
      }`}
    >
      <div className="min-w-0 flex-1">
        <div className="mb-1 flex flex-wrap items-center gap-2">
          <h3 className="truncate text-base font-semibold text-slate-900 dark:text-slate-100">
            {note.title}
          </h3>
          {similarityScore != null && (
            <span className="shrink-0 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300">
              {(similarityScore * 100).toFixed(1)}% match
            </span>
          )}
        </div>
        <p className="line-clamp-2 text-sm text-slate-600 dark:text-slate-400">
          {truncateText(note.content, 200)}
        </p>
        {note.ai_summary && (
          <p className="mt-2 line-clamp-1 text-xs text-indigo-600 dark:text-indigo-400">
            Summary: {truncateText(note.ai_summary, 80)}
          </p>
        )}
        <p className="mt-2 text-xs text-slate-400 dark:text-slate-500">
          {formatDate(note.created_at)}
        </p>
      </div>

      <div
        className="flex shrink-0 flex-wrap gap-2 sm:flex-col sm:items-end lg:flex-row"
        onClick={(e) => e.stopPropagation()}
      >
        {note.ai_summary && (
          <button
            type="button"
            onClick={handleCopySummary}
            className="text-xs text-indigo-600 hover:underline dark:text-indigo-400"
          >
            Copy summary
          </button>
        )}
        {!note.ai_summary && (
          <Button
            variant="ghost"
            size="sm"
            onClick={() => onGenerateSummary(note)}
            loading={summaryLoading}
            disabled={summaryLoading}
          >
            AI Summary
          </Button>
        )}
        <Button variant="secondary" size="sm" onClick={() => onEdit(note)}>
          Edit
        </Button>
        <Button variant="danger" size="sm" onClick={() => onDelete(note)}>
          Delete
        </Button>
      </div>
    </article>
  )
}
