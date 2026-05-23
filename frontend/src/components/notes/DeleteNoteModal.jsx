import { useState } from 'react'
import { toast } from 'sonner'
import Modal, { ModalActions } from '../ui/Modal'
import { deleteNote } from '../../services/noteService'
import { getErrorMessage } from '../../utils/errorHandler'

export default function DeleteNoteModal({ open, note, onClose, onSuccess }) {
  const [loading, setLoading] = useState(false)

  const handleDelete = async () => {
    if (!note) return
    setLoading(true)
    try {
      const response = await deleteNote(note.id)
      toast.success(response.message || 'Note deleted successfully')
      onClose()
      onSuccess?.(note.id)
    } catch (err) {
      toast.error(getErrorMessage(err))
    } finally {
      setLoading(false)
    }
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Delete Note"
      size="sm"
      footer={
        <ModalActions
          onCancel={onClose}
          onConfirm={handleDelete}
          confirmLabel="Delete"
          confirmVariant="danger"
          loading={loading}
        />
      }
    >
      <p className="text-sm text-slate-600 dark:text-slate-400">
        Are you sure you want to delete{' '}
        <strong className="text-slate-900 dark:text-slate-100">
          {note?.title || 'this note'}
        </strong>
        ? This action cannot be undone.
      </p>
    </Modal>
  )
}
