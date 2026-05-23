import Button from '../ui/Button'

export default function Pagination({ pagination, onPageChange, loading }) {
  if (!pagination || pagination.last_page <= 1) return null

  const { current_page, last_page, total } = pagination

  return (
    <div className="mt-8 flex flex-col items-center justify-between gap-4 sm:flex-row">
      <p className="text-sm text-slate-500 dark:text-slate-400">
        Page {current_page} of {last_page} · {total} note{total !== 1 ? 's' : ''}
      </p>
      <div className="flex gap-2">
        <Button
          variant="secondary"
          size="sm"
          disabled={current_page <= 1 || loading}
          onClick={() => onPageChange(current_page - 1)}
        >
          Previous
        </Button>
        <Button
          variant="secondary"
          size="sm"
          disabled={current_page >= last_page || loading}
          onClick={() => onPageChange(current_page + 1)}
        >
          Next
        </Button>
      </div>
    </div>
  )
}
