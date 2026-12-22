import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { ApiError, alertChannels } from '../api'
import { AlertChannelForm, type AlertChannelFormData } from '../components/AlertChannelForm'
import { useAlertChannels } from '../hooks/useAlertChannels'

export function EditAlertChannelPage() {
  const { id, channelId: channelIdParam } = useParams<{ id: string; channelId: string }>()
  const monitorId = Number(id)
  const channelId = Number(channelIdParam)
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [fieldErrors, setFieldErrors] = useState<Readonly<Record<string, string[]>>>({})
  const [formError, setFormError] = useState<string | null>(null)

  const { channels, isLoading, error: fetchError } = useAlertChannels(monitorId)
  const channel = channels.find((c) => c.id === channelId)

  const { mutate, isPending } = useMutation({
    mutationFn: (data: AlertChannelFormData) =>
      alertChannels.update(monitorId, channelId, { target: data.target, is_active: data.is_active }),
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

  if (Number.isNaN(monitorId) || Number.isNaN(channelId)) {
    return (
      <main className="monitor-form">
        <p>Invalid ID</p>
        <Link to="/dashboard">Back to dashboard</Link>
      </main>
    )
  }

  if (isLoading) {
    return (
      <main className="monitor-form">
        <p>Loading channel...</p>
      </main>
    )
  }

  if (fetchError || !channel) {
    return (
      <main className="monitor-form">
        <p>Failed to load alert channel</p>
        <Link to={`/monitors/${monitorId}`}>Back to monitor</Link>
      </main>
    )
  }

  return (
    <main className="monitor-form">
      <h1>Edit Alert Channel</h1>
      <AlertChannelForm
        key={channel.id}
        monitorId={monitorId}
        onSubmit={handleSubmit}
        initialData={channel}
        isPending={isPending}
        errors={fieldErrors}
        formError={formError}
      />
    </main>
  )
}
