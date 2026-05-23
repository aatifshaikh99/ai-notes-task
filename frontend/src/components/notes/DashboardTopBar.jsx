import Header from '../layout/Header'
import SearchBar from './SearchBar'
import AiSearchSection from './AiSearchSection'
import Button from '../ui/Button'

export default function DashboardTopBar({
  onCreateNote,
  darkMode,
  onToggleDarkMode,
  keyword,
  onKeywordChange,
  onKeywordClear,
  keywordLoading,
  onAiSearch,
  aiLoading,
  aiError,
}) {
  return (
    <div className="sticky top-0 z-10 -mx-4 mb-6 bg-slate-50/95 px-4 py-4 backdrop-blur-sm dark:bg-slate-950/95 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
      <header className="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4 dark:border-slate-800">
        <Header bar />
        <div className="flex w-full shrink-0 items-center justify-end gap-2 sm:w-auto">
          <button
            type="button"
            onClick={onToggleDarkMode}
            className="rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"
            aria-label={darkMode ? 'Switch to light mode' : 'Switch to dark mode'}
          >
            {darkMode ? (
              <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth={2}
                  d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"
                />
              </svg>
            ) : (
              <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth={2}
                  d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"
                />
              </svg>
            )}
          </button>
          <Button onClick={onCreateNote} size="sm" className="sm:px-4">
            <span className="hidden sm:inline">Create Note</span>
            <span className="sm:hidden">New Note</span>
          </Button>
        </div>
      </header>

      <div className="grid grid-cols-12 gap-4">
        <div className="col-span-12 md:col-span-6">
          <SearchBar
            compact
            value={keyword}
            onChange={onKeywordChange}
            onClear={onKeywordClear}
            loading={keywordLoading}
          />
        </div>
        <div className="col-span-12 md:col-span-6">
          <AiSearchSection
            compact
            onSearch={onAiSearch}
            loading={aiLoading}
            error={aiError}
          />
        </div>
      </div>
    </div>
  )
}
