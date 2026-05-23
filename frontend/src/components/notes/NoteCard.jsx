import { toast } from 'sonner'
import Card from '../ui/Card'
import Button from '../ui/Button'
import { formatDate, truncateText } from '../../utils/formatDate'

export default function NoteCard({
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
    <Card
      className={`h-full cursor-pointer transition-all hover:shadow-md ${
        selected ? 'border-indigo-400 ring-2 ring-indigo-500/30 dark:border-indigo-500' : ''
      }`}
      onClick={() => onSelect?.(note)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault()
          onSelect?.(note)
        }
      }}
    >
      <div className="mb-3 flex items-start justify-between gap-2">
        <h3 className="line-clamp-2 text-base font-semibold text-slate-900 dark:text-slate-100">
          {note.title}
        </h3>
        {similarityScore != null && (
          <span className="shrink-0 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300">
            {(similarityScore * 100).toFixed(1)}% match
          </span>
        )}
      </div>

      <p className="mb-3 flex-1 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
        {truncateText(note.content, 140)}
      </p>

      {note.ai_summary && (
        <div className="mb-3 rounded-lg border border-indigo-100 bg-indigo-50/50 p-3 dark:border-indigo-900/50 dark:bg-indigo-950/30">
          <div className="mb-1 flex items-center justify-between gap-2">
            <span className="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">
              AI Summary
            </span>
            <button
              type="button"
              onClick={handleCopySummary}
              className="text-xs text-indigo-600 hover:underline dark:text-indigo-400"
            >
              Copy
            </button>
          </div>
          <p className="text-sm text-slate-700 dark:text-slate-300">{note.ai_summary}</p>
        </div>
      )}

      <p className="mb-4 text-xs text-slate-400 dark:text-slate-500">
        {formatDate(note.created_at)}
      </p>

      <div
        className="mt-auto flex flex-wrap gap-2 border-t border-slate-100 pt-4 dark:border-slate-700"
        onClick={(e) => e.stopPropagation()}
      >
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
    </Card>
  )
}
