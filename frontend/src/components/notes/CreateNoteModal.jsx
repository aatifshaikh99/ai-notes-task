import { useState } from 'react'
import { toast } from 'sonner'
import Modal, { ModalActions } from '../ui/Modal'
import Input from '../ui/Input'
import Textarea from '../ui/Textarea'
import { createNote } from '../../services/noteService'
import { validateNoteForm } from '../../utils/validation'
import { getErrorMessage, getValidationErrors } from '../../utils/errorHandler'

const initialForm = { title: '', content: '' }

export default function CreateNoteModal({ open, onClose, onSuccess }) {
  const [form, setForm] = useState(initialForm)
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(false)

  const handleClose = () => {
    if (loading) return
    setForm(initialForm)
    setErrors({})
    onClose()
  }

  const handleSubmit = async (e) => {
    e?.preventDefault?.()
    const { valid, errors: clientErrors, values } = validateNoteForm(form)
    setErrors(clientErrors)
    if (!valid) return

    setLoading(true)
    try {
      const response = await createNote(values)
      toast.success(response.message || 'Note created successfully')
      setForm(initialForm)
      setErrors({})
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
      title="Create Note"
      footer={
        <ModalActions
          onCancel={handleClose}
          onConfirm={handleSubmit}
          confirmLabel="Create Note"
          loading={loading}
        />
      }
    >
      <form id="create-note-form" onSubmit={handleSubmit} className="space-y-4">
        <Input
          label="Title"
          name="title"
          placeholder="Note title"
          value={form.title}
          onChange={(e) => setForm((f) => ({ ...f, title: e.target.value }))}
          error={errors.title}
          maxLength={255}
        />
        <Textarea
          label="Content"
          name="content"
          placeholder="Write your note..."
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
