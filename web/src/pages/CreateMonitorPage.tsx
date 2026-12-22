import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { ApiError, monitors } from '../api'
import { MonitorForm } from '../components/MonitorForm'
import type { MonitorStoreBody } from '../types/api'

export function CreateMonitorPage() {
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [fieldErrors, setFieldErrors] = useState<Readonly<Record<string, string[]>>>({})
  const [formError, setFormError] = useState<string | null>(null)

  const { mutate, isPending } = useMutation({
    mutationFn: (data: MonitorStoreBody) => monitors.store(data),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['monitors'] })
      void navigate('/dashboard', { replace: true })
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

  function handleSubmit(data: MonitorStoreBody) {
    setFieldErrors({})
    setFormError(null)
    mutate(data)
  }

  return (
    <main className="monitor-form">
      <h1>Create Monitor</h1>
      <MonitorForm
        onSubmit={handleSubmit}
        isPending={isPending}
        errors={fieldErrors}
        formError={formError}
      />
    </main>
  )
}
