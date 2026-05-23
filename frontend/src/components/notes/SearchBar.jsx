import Input from '../ui/Input'
import Button from '../ui/Button'

export default function SearchBar({ value, onChange, onClear, loading, compact = false }) {
  return (
    <div
      className={`h-full rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800/80 ${
        compact ? 'p-3' : 'p-4'
      }`}
    >
      <div className="mb-2 flex items-center gap-2">
        <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">
          <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </span>
        <h2 className="text-sm font-semibold text-slate-800 dark:text-slate-100">Keyword Search</h2>
        {loading && (
          <span className="ml-auto h-4 w-4 animate-spin rounded-full border-2 border-indigo-300 border-t-indigo-600" />
        )}
      </div>
      {!compact && (
        <p className="mb-3 text-xs text-slate-500 dark:text-slate-400">
          Search titles and content in your notes list (debounced).
        </p>
      )}
      <div className="flex gap-2">
        <Input
          label={compact ? undefined : undefined}
          name="keyword-search"
          placeholder="Search by keyword..."
          value={value}
          onChange={(e) => onChange(e.target.value)}
          className="flex-1"
        />
        {value && (
          <Button variant="secondary" size="sm" onClick={onClear} className="shrink-0 self-end">
            Clear
          </Button>
        )}
      </div>
    </div>
  )
}
