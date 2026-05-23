export function validateNoteForm({ title, content }) {
  const errors = {}
  const trimmedTitle = title?.trim() ?? ''
  const trimmedContent = content?.trim() ?? ''

  if (!trimmedTitle) {
    errors.title = 'Title is required'
  } else if (trimmedTitle.length > 255) {
    errors.title = 'Title must be 255 characters or less'
  }

  if (!trimmedContent) {
    errors.content = 'Content is required'
  }

  return {
    valid: Object.keys(errors).length === 0,
    errors,
    values: { title: trimmedTitle, content: trimmedContent },
  }
}
