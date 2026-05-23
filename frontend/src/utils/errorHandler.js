export function getErrorMessage(error) {
  if (!error?.response) {
    return 'Network error. Please check your connection and try again.'
  }

  const { status, data } = error.response

  if (status === 429) {
    return data?.message || 'Too many requests. Please try again later.'
  }

  if (status === 422 && data?.errors) {
    const firstKey = Object.keys(data.errors)[0]
    return data.errors[firstKey]?.[0] || data.message || 'Validation failed'
  }

  return data?.message || 'Something went wrong. Please try again.'
}

export function getValidationErrors(error) {
  if (error?.response?.status === 422 && error?.response?.data?.errors) {
    return error.response.data.errors
  }
  return {}
}
