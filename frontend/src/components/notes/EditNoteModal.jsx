import { useEffect, useState } from 'react'
import { toast } from 'sonner'
import Modal, { ModalActions } from '../ui/Modal'
import Input from '../ui/Input'
import Textarea from '../ui/Textarea'
import { updateNote } from '../../services/noteService'
import { validateNoteForm } from '../../utils/validation'
import { getErrorMessage, getValidationErrors } from '../../utils/errorHandler'

export default function EditNoteModal({ open, note, onClose, onSuccess }) {
  const [form, setForm] = useState({ title: '', content: '' })
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(false)

  useEffect(() => {
    if (note) {
      setForm({ title: note.title || '', content: note.content || '' })
      setErrors({})
    }
  }, [note])

  const handleClose = () => {
    if (loading) return
    setErrors({})
    onClose()
  }

  const handleSubmit = async (e) => {
    e?.preventDefault?.()
    if (!note) return

    const { valid, errors: clientErrors, values } = validateNoteForm(form)
    setErrors(clientErrors)
    if (!valid) return

    setLoading(true)
    try {
      const response = await updateNote(note.id, values)
      toast.success(response.message || 'Note updated successfully')
      onClose()
      onSuccess?.(response.data)
    } catch (err) {
      const serverErrors = getValidationErrors(err)
      if (Object.keys(serverErrors).length) {
        const mapped = {}
        Object.entries(serverErrors).forEach(([key, msgs]) => {
          mapped[key] = msgs[0]
        })
        setErrors(mapped)
      }
      toast.error(getErrorMessage(err))
    } finally {
      setLoading(false)
    }
  }

  return (
    <Modal
      open={open}
      onClose={handleClose}
      title="Edit Note"
      size="lg"
      footer={
        <ModalActions
          onCancel={handleClose}
          onConfirm={handleSubmit}
          confirmLabel="Save Changes"
          loading={loading}
        />
      }
    >
      <form onSubmit={handleSubmit} className="space-y-4">
        <Input
          label="Title"
          name="title"
          value={form.title}
          onChange={(e) => setForm((f) => ({ ...f, title: e.target.value }))}
          error={errors.title}
          maxLength={255}
        />
        <Textarea
          label="Content"
          name="content"
          value={form.content}
          onChange={(e) => setForm((f) => ({ ...f, content: e.target.value }))}
          error={errors.content}
          autoResize
          maxLength={50000}
          showCount
        />
      </form>
    </Modal>
  )
}
