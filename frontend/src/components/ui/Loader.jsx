export default function Loader({ className = '' }) {
  return (
    <div className={`flex items-center justify-center py-12 ${className}`}>
      <div className="h-10 w-10 animate-spin rounded-full border-4 border-indigo-200 border-t-indigo-600 dark:border-indigo-900 dark:border-t-indigo-400" />
    </div>
  )
}

export function SkeletonGrid({ count = 6 }) {
  return (
    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {Array.from({ length: count }).map((_, i) => (
        <div
          key={i}
          className="animate-pulse rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800"
        >
          <div className="mb-3 h-5 w-2/3 rounded bg-slate-200 dark:bg-slate-700" />
          <div className="mb-2 h-3 w-full rounded bg-slate-100 dark:bg-slate-700/80" />
          <div className="mb-2 h-3 w-4/5 rounded bg-slate-100 dark:bg-slate-700/80" />
          <div className="mt-4 h-3 w-1/3 rounded bg-slate-100 dark:bg-slate-700/80" />
        </div>
      ))}
    </div>
  )
}

export function SkeletonList({ count = 6 }) {
  return (
    <div className="flex flex-col gap-3">
      {Array.from({ length: count }).map((_, i) => (
        <div
          key={i}
          className="animate-pulse rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800"
        >
          <div className="mb-2 h-5 w-1/3 rounded bg-slate-200 dark:bg-slate-700" />
          <div className="mb-2 h-3 w-full rounded bg-slate-100 dark:bg-slate-700/80" />
          <div className="h-3 w-1/4 rounded bg-slate-100 dark:bg-slate-700/80" />
        </div>
      ))}
    </div>
  )
}
