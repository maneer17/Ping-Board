import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { ApiError, alertChannels } from '../api'
import { AlertChannelForm, type AlertChannelFormData } from '../components/AlertChannelForm'

export function CreateAlertChannelPage() {
  const { id } = useParams<{ id: string }>()
  const monitorId = Number(id)
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [fieldErrors, setFieldErrors] = useState<Readonly<Record<string, string[]>>>({})
  const [formError, setFormError] = useState<string | null>(null)

  const { mutate, isPending } = useMutation({
    mutationFn: (data: AlertChannelFormData) =>
      alertChannels.store(monitorId, { type: data.type, target: data.target }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['monitors', monitorId, 'alertChannels'] })
      void navigate(`/monitors/${monitorId}`, { replace: true })
    },
    onError: (error: Error) => {
      if (error instanceof ApiError && error.status === 422 && error.errors) {
        setFieldErrors(error.errors)
        setFormError(null)
      } else {
        setFormError(error.message || 'Something went wrong. Please try again.')
        setFieldErrors({})
      }
    },
  })

  function handleSubmit(data: AlertChannelFormData) {
    setFieldErrors({})
    setFormError(null)
    mutate(data)
  }

  if (Number.isNaN(monitorId)) {
    return (
      <main className="monitor-form">
        <p>Invalid monitor ID</p>
        <Link to="/dashboard">Back to dashboard</Link>
      </main>
    )
  }

  return (
    <main className="monitor-form">
      <h1>Add Alert Channel</h1>
      <AlertChannelForm
        monitorId={monitorId}
        onSubmit={handleSubmit}
        isPending={isPending}
        errors={fieldErrors}
        formError={formError}
      />
    </main>
  )
}
