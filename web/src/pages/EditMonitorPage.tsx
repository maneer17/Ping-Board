import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { ApiError, monitors } from '../api'
import { MonitorForm } from '../components/MonitorForm'
import { Skeleton } from '../components/Skeleton'
import type { MonitorStoreBody } from '../types/api'

function MonitorFormSkeleton() {
  return (
    <div className="monitor-form__fields" aria-busy="true" aria-label="Loading monitor">
      <div className="monitor-form__field">
        <Skeleton width="4rem" height="0.875rem" />
        <Skeleton height="2.25rem" />
      </div>
      <div className="monitor-form__field">
        <Skeleton width="3rem" height="0.875rem" />
        <Skeleton height="2.25rem" />
      </div>
      <div className="monitor-form__field">
        <Skeleton width="7rem" height="0.875rem" />
        <Skeleton height="2.25rem" />
      </div>
      <div className="monitor-form__field monitor-form__checkbox">
        <Skeleton width="1rem" height="1rem" />
        <Skeleton width="8rem" height="0.875rem" />
      </div>
      <div className="monitor-form__actions">
        <Skeleton width="8rem" height="2.5rem" />
        <Skeleton width="4rem" height="1.5rem" />
      </div>
    </div>
  )
}

export function EditMonitorPage() {
  const { id } = useParams<{ id: string }>()
  const monitorId = Number(id)
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [fieldErrors, setFieldErrors] = useState<Readonly<Record<string, string[]>>>({})
  const [formError, setFormError] = useState<string | null>(null)

  const { data: monitor, isLoading, error: fetchError } = useQuery({
    queryKey: ['monitors', monitorId],
    queryFn: () => monitors.show(monitorId),
    enabled: !Number.isNaN(monitorId),
  })

  const { mutate, isPending } = useMutation({
    mutationFn: (data: MonitorStoreBody) => monitors.update(monitorId, data),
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

  if (Number.isNaN(monitorId)) {
    return (
      <main className="monitor-form">
        <p>Invalid monitor ID</p>
        <Link to="/dashboard">Back to dashboard</Link>
      </main>
    )
  }

  if (isLoading) {
    return (
      <main className="monitor-form">
        <h1>Edit Monitor</h1>
        <MonitorFormSkeleton />
      </main>
    )
  }

  if (fetchError || !monitor) {
    return (
      <main className="monitor-form">
        <p>Failed to load monitor</p>
        <Link to="/dashboard">Back to dashboard</Link>
      </main>
    )
  }

  return (
    <main className="monitor-form">
      <h1>Edit Monitor</h1>
      <MonitorForm
        key={monitor.updated_at}
        onSubmit={handleSubmit}
        initialData={monitor}
        isPending={isPending}
        errors={fieldErrors}
        formError={formError}
      />
    </main>
  )
}
