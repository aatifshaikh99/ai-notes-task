export default function Card({ children, className = '', ...props }) {
  return (
    <article
      className={`flex flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-shadow hover:shadow-md dark:border-slate-700 dark:bg-slate-800/80 ${className}`}
      {...props}
    >
      {children}
    </article>
  )
}
