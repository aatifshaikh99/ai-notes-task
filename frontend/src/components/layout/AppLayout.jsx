export default function AppLayout({ children }) {
  return (
    <div className="min-h-svh bg-slate-50 dark:bg-slate-950">
      <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">{children}</main>
    </div>
  )
}
