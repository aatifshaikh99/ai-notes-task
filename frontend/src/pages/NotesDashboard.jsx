import { useCallback, useEffect, useState } from 'react'
import { toast } from 'sonner'
import AppLayout from '../components/layout/AppLayout'
import DashboardTopBar from '../components/notes/DashboardTopBar'
import NotesList from '../components/notes/NotesList'
import NoteDetailView from '../components/notes/NoteDetailView'
import ViewToggle from '../components/notes/ViewToggle'
import Pagination from '../components/notes/Pagination'
import CreateNoteModal from '../components/notes/CreateNoteModal'
import EditNoteModal from '../components/notes/EditNoteModal'
import DeleteNoteModal from '../components/notes/DeleteNoteModal'
import Button from '../components/ui/Button'
import { useDebounce } from '../hooks/useDebounce'
import {
  getNotes,
  generateSummary,
  semanticSearch,
} from '../services/noteService'
import { getErrorMessage } from '../utils/errorHandler'

const PER_PAGE = 9

export default function NotesDashboard({ darkMode, onToggleDarkMode }) {
  const [notes, setNotes] = useState([])
  const [pagination, setPagination] = useState(null)
  const [page, setPage] = useState(1)
  const [keyword, setKeyword] = useState('')
  const debouncedKeyword = useDebounce(keyword)

  const [listLoading, setListLoading] = useState(true)
  const [listError, setListError] = useState(null)

  const [resultsMode, setResultsMode] = useState('browse')
  const [layoutView, setLayoutView] = useState('grid')
  const [selectedNote, setSelectedNote] = useState(null)

  const [aiResults, setAiResults] = useState([])
  const [aiQuery, setAiQuery] = useState('')
  const [aiLoading, setAiLoading] = useState(false)
  const [aiError, setAiError] = useState(null)

  const [createOpen, setCreateOpen] = useState(false)
  const [editNote, setEditNote] = useState(null)
  const [deleteNoteTarget, setDeleteNoteTarget] = useState(null)
  const [summaryLoadingId, setSummaryLoadingId] = useState(null)

  const fetchNotes = useCallback(async () => {
    setListLoading(true)
    setListError(null)
    try {
      const params = { page, limit: PER_PAGE }
      if (debouncedKeyword.trim()) {
        params.search = debouncedKeyword.trim()
      }
      const response = await getNotes(params)
      if (response.success) {
        setNotes(response.data.notes)
        setPagination(response.data.pagination)
      }
    } catch (err) {
      setListError(getErrorMessage(err))
      setNotes([])
      setPagination(null)
    } finally {
      setListLoading(false)
    }
  }, [page, debouncedKeyword])

  useEffect(() => {
    if (resultsMode === 'browse') {
      fetchNotes()
    }
  }, [fetchNotes, resultsMode])

  useEffect(() => {
    setPage(1)
  }, [debouncedKeyword])

  const handleAiSearch = async (query) => {
    setAiLoading(true)
    setAiError(null)
    setResultsMode('ai')
    setAiQuery(query)
    setSelectedNote(null)
    try {
      const response = await semanticSearch(query)
      if (response.success) {
        setAiResults(response.data.results || [])
        if (!response.data.results?.length) {
          toast.info(response.message || 'No matching notes found')
        }
      }
    } catch (err) {
      setAiError(getErrorMessage(err))
      setAiResults([])
      toast.error(getErrorMessage(err))
    } finally {
      setAiLoading(false)
    }
  }

  const clearAiSearch = () => {
    setResultsMode('browse')
    setAiResults([])
    setAiQuery('')
    setAiError(null)
    setSelectedNote(null)
  }

  const handleSelectNote = (note) => {
    setSelectedNote(note)
  }

  const handleBackFromDetail = () => {
    setSelectedNote(null)
  }

  const syncSelectedNote = (updated) => {
    setSelectedNote((prev) => (prev?.id === updated.id ? { ...prev, ...updated } : prev))
    setNotes((prev) => prev.map((n) => (n.id === updated.id ? { ...n, ...updated } : n)))
    setAiResults((prev) =>
      prev.map((n) => (n.id === updated.id ? { ...n, ...updated } : n)),
    )
  }

  const handleGenerateSummary = async (note) => {
    setSummaryLoadingId(note.id)
    try {
      const response = await generateSummary(note.id)
      toast.success(response.message || 'Summary generated')
      syncSelectedNote(response.data)
    } catch (err) {
      toast.error(getErrorMessage(err))
    } finally {
      setSummaryLoadingId(null)
    }
  }

  const handleNoteCreated = () => {
    if (resultsMode === 'ai') clearAiSearch()
    setSelectedNote(null)
    setPage(1)
    fetchNotes()
  }

  const handleNoteUpdated = (updated) => {
    syncSelectedNote(updated)
    if (resultsMode === 'browse') fetchNotes()
  }

  const handleNoteDeleted = (id) => {
    setNotes((prev) => prev.filter((n) => n.id !== id))
    setAiResults((prev) => prev.filter((n) => n.id !== id))
    if (selectedNote?.id === id) setSelectedNote(null)
    setDeleteNoteTarget(null)
    fetchNotes()
  }

  const displayNotes = resultsMode === 'ai' ? aiResults : notes
  const isAiView = resultsMode === 'ai'

  const selectedSimilarity =
    isAiView && selectedNote ? selectedNote.similarity_score : undefined

  return (
    <AppLayout>
      <DashboardTopBar
        onCreateNote={() => setCreateOpen(true)}
        darkMode={darkMode}
        onToggleDarkMode={onToggleDarkMode}
        keyword={keyword}
        onKeywordChange={setKeyword}
        onKeywordClear={() => setKeyword('')}
        keywordLoading={listLoading && !isAiView}
        onAiSearch={handleAiSearch}
        aiLoading={aiLoading}
        aiError={aiError}
      />

      {selectedNote ? (
        <NoteDetailView
          note={selectedNote}
          similarityScore={selectedSimilarity}
          onBack={handleBackFromDetail}
          onEdit={setEditNote}
          onDelete={setDeleteNoteTarget}
          onGenerateSummary={handleGenerateSummary}
          summaryLoading={summaryLoadingId === selectedNote.id}
        />
      ) : (
        <>
          <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 className="text-lg font-semibold text-slate-900 dark:text-slate-100">
                {isAiView ? 'AI Search Results' : 'Your Notes'}
              </h2>
              {isAiView && aiQuery && (
                <p className="text-sm text-slate-500 dark:text-slate-400">
                  Query: &quot;{aiQuery}&quot;
                </p>
              )}
            </div>
            <div className="flex flex-wrap items-center gap-2">
              <ViewToggle layout={layoutView} onChange={setLayoutView} />
              {isAiView && (
                <Button variant="secondary" size="sm" onClick={clearAiSearch}>
                  Back to all notes
                </Button>
              )}
            </div>
          </div>

          {listError && !isAiView && (
            <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/50 dark:text-red-300">
              {listError}
              <button
                type="button"
                onClick={fetchNotes}
                className="ml-2 font-medium underline"
              >
                Retry
              </button>
            </div>
          )}

          <NotesList
            notes={displayNotes}
            layout={layoutView}
            loading={isAiView ? aiLoading : listLoading}
            showSimilarity={isAiView}
            selectedNoteId={null}
            onSelectNote={handleSelectNote}
            emptyTitle={isAiView ? 'No semantic matches' : 'No notes yet'}
            emptyDescription={
              isAiView
                ? 'Try a different query or create notes with related content.'
                : debouncedKeyword
                  ? 'No notes match your search. Try another keyword.'
                  : 'Create your first note to get started.'
            }
            onCreateNote={() => setCreateOpen(true)}
            onEdit={setEditNote}
            onDelete={setDeleteNoteTarget}
            onGenerateSummary={handleGenerateSummary}
            summaryLoadingId={summaryLoadingId}
          />

          {!isAiView && (
            <Pagination
              pagination={pagination}
              onPageChange={setPage}
              loading={listLoading}
            />
          )}
        </>
      )}

      <CreateNoteModal
        open={createOpen}
        onClose={() => setCreateOpen(false)}
        onSuccess={handleNoteCreated}
      />
      <EditNoteModal
        open={!!editNote}
        note={editNote}
        onClose={() => setEditNote(null)}
        onSuccess={handleNoteUpdated}
      />
      <DeleteNoteModal
        open={!!deleteNoteTarget}
        note={deleteNoteTarget}
        onClose={() => setDeleteNoteTarget(null)}
        onSuccess={handleNoteDeleted}
      />
    </AppLayout>
  )
}
