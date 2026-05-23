import { useEffect, useRef } from 'react'

export default function Textarea({
  label,
  error,
  className = '',
  autoResize = true,
  maxLength,
  showCount = false,
  value = '',
  id,
  ...props
}) {
  const textareaId = id || props.name
  const ref = useRef(null)

  useEffect(() => {
    if (!autoResize || !ref.current) return
    ref.current.style.height = 'auto'
    ref.current.style.height = `${ref.current.scrollHeight}px`
  }, [value, autoResize])

  return (
    <div className="w-full">
      {label && (
        <label
          htmlFor={textareaId}
          className="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300"
        >
          {label}
        </label>
      )}
      <textarea
        ref={ref}
        id={textareaId}
        value={value}
        maxLength={maxLength}
        rows={4}
        className={`w-full resize-y rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 ${
          error
            ? 'border-red-400 dark:border-red-500'
            : 'border-slate-200 dark:border-slate-600'
        } ${className}`}
        {...props}
      />
      <div className="mt-1 flex items-center justify-between gap-2">
        {error ? (
          <p className="text-xs text-red-600 dark:text-red-400">{error}</p>
        ) : (
          <span />
        )}
        {showCount && maxLength && (
          <p className="text-xs text-slate-400 dark:text-slate-500">
            {String(value).length}/{maxLength}
          </p>
        )}
      </div>
    </div>
  )
}
