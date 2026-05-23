import { useState } from 'react'
import Input from '../ui/Input'
import Button from '../ui/Button'

export default function AiSearchSection({ onSearch, loading, error, compact = false }) {
  const [query, setQuery] = useState('')

  const handleSubmit = (e) => {
    e.preventDefault()
    const trimmed = query.trim()
    if (!trimmed) return
    onSearch(trimmed)
  }

  return (
    <div
      className={`h-full rounded-xl border border-indigo-200 bg-gradient-to-br from-indigo-50/80 to-violet-50/50 shadow-sm dark:border-indigo-900/50 dark:from-indigo-950/40 dark:to-violet-950/30 ${
        compact ? 'p-3' : 'p-4'
      }`}
    >
      <div className="mb-2 flex items-center gap-2">
        <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-indigo-600 text-white">
          <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 10V3L4 14h7v7l9-11h-7z" />
          </svg>
        </span>
        <h2 className="text-sm font-semibold text-indigo-900 dark:text-indigo-100">
          AI Semantic Search
        </h2>
        {loading && (
          <span className="ml-auto h-4 w-4 animate-spin rounded-full border-2 border-indigo-400 border-t-indigo-700 dark:border-indigo-600 dark:border-t-indigo-300" />
        )}
      </div>
      {!compact && (
        <p className="mb-3 text-xs text-indigo-700/80 dark:text-indigo-300/80">
          Find notes by meaning, not just keywords.
        </p>
      )}
      <form onSubmit={handleSubmit} className="flex gap-2">
        <Input
          name="ai-search"
          placeholder='e.g. "laravel pagination"'
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          className="min-w-0 flex-1 dark:bg-slate-900"
        />
        <Button
          type="submit"
          size="sm"
          loading={loading}
          disabled={!query.trim()}
          className="shrink-0 self-end"
        >
          Search
        </Button>
      </form>
      {error && <p className="mt-2 text-xs text-red-600 dark:text-red-400">{error}</p>}
    </div>
  )
}
