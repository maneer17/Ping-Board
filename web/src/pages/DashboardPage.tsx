import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { monitors as monitorsApi } from '../api'
import { MonitorList } from '../components/MonitorList'
import { MONITOR_LIST_GRID_COLS as GRID_COLS } from '../components/monitorListGrid'
import { Skeleton } from '../components/Skeleton'
import { useAuth } from '../hooks/useAuth'
import { useMonitors } from '../hooks/useMonitors'

function MonitorListSkeleton() {
  return (
    <div className="overflow-x-auto" aria-busy="true" aria-label="Loading monitors">
      <div
        aria-hidden="true"
        className={`grid ${GRID_COLS} min-w-[40rem] gap-x-4 px-4 pb-2`}
      >
        <span />
        <span className="text-xs font-medium tracking-wide text-on-surface-variant uppercase">
          Name
        </span>
        <span className="text-xs font-medium tracking-wide text-on-surface-variant uppercase">
          URL
        </span>
        <span className="text-right text-xs font-medium tracking-wide text-on-surface-variant uppercase">
          Interval
        </span>
        <span className="text-right text-xs font-medium tracking-wide text-on-surface-variant uppercase">
          Actions
        </span>
      </div>
      <div aria-hidden="true" className="flex flex-col gap-2">
        {Array.from({ length: 5 }, (_, i) => (
          <div
            key={i}
            className={`grid ${GRID_COLS} min-w-[40rem] items-center gap-x-4 rounded-xl border border-outline bg-surface-container-low px-4 py-3`}
          >
            <Skeleton dark height="0.625rem" width="0.625rem" />
            <Skeleton dark width="6rem" />
            <Skeleton dark width="10rem" />
            <Skeleton dark width="3rem" />
            <Skeleton dark width="3rem" />
          </div>
        ))}
      </div>
    </div>
  )
}

function formatSecondsAgo(dataUpdatedAt: number, now: number): string {
  const seconds = Math.max(0, Math.round((now - dataUpdatedAt) / 1000))
  if (seconds < 1) {
    return 'just now'
  }
  return `${seconds} second${seconds === 1 ? '' : 's'} ago`
}

export function DashboardPage() {
  const { user } = useAuth()
  const queryClient = useQueryClient()
  const [page, setPage] = useState(1)
  const { monitors, meta, isLoading, isFetching, isPlaceholderData, error, refetch, dataUpdatedAt } =
    useMonitors(page)
  const [deletingId, setDeletingId] = useState<number | null>(null)
  const [deleteError, setDeleteError] = useState<string | null>(null)
  const [now, setNow] = useState(() => Date.now())

  useEffect(() => {
    const interval = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(interval)
  }, [])

  const deleteMutation = useMutation({
    mutationFn: (id: number) => monitorsApi.destroy(id),
    onSuccess: async () => {
      setDeleteError(null)
      await queryClient.invalidateQueries({ queryKey: ['monitors'] })
    },
    onError: (error: Error) => {
      setDeleteError(error.message || 'Failed to delete monitor. Please try again.')
    },
    onSettled: () => {
      setDeletingId(null)
    },
  })

  if (!user) {
    return null
  }

  function handleRefresh() {
    void queryClient.invalidateQueries({ queryKey: ['monitors'] })
  }

  function handleDelete(id: number) {
    if (!window.confirm('Are you sure you want to delete this monitor?')) {
      return
    }
    setDeleteError(null)
    setDeletingId(id)
    deleteMutation.mutate(id)
  }

  const upCount = monitors.filter((m) => m.state === 'up').length
  const downCount = monitors.filter((m) => m.state === 'down').length
  const unknownCount = monitors.filter((m) => m.state === 'unknown').length

  const backToFirstPage = (
    <button
      type="button"
      onClick={() => setPage(1)}
      className="text-on-surface-variant underline hover:text-primary"
    >
      Back to first page
    </button>
  )

  let content
  if (isLoading) {
    content = <MonitorListSkeleton />
  } else if (error && !meta) {
    content = (
      <div role="alert" className="flex flex-col items-start gap-3 py-6">
        <p className="text-error">Failed to load monitors</p>
        <div className="flex items-center gap-4">
          <button
            type="button"
            onClick={() => void refetch()}
            className="text-on-surface-variant hover:text-primary"
          >
            Retry
          </button>
          {page > 1 && backToFirstPage}
        </div>
      </div>
    )
  } else if (!meta || monitors.length === 0) {
    content =
      page > 1 ? (
        <div className="flex flex-col items-start gap-3 py-6">
          <p className="text-on-surface-variant">No monitors on this page</p>
          {backToFirstPage}
        </div>
      ) : (
        <p className="py-6 text-on-surface-variant">No monitors yet</p>
      )
  } else {
    content = (
      <>
        {error && (
          <div role="alert" className="mb-3 flex items-center gap-4">
            <p className="text-error">Failed to refresh monitors</p>
            <button
              type="button"
              onClick={() => void refetch()}
              className="text-on-surface-variant hover:text-primary"
            >
              Retry
            </button>
          </div>
        )}
        <MonitorList monitors={monitors} onDelete={handleDelete} deletingId={deletingId} />
        <nav
          className="mt-4 flex items-center justify-center gap-3 text-sm text-on-surface-variant"
          aria-label="Pagination"
        >
          <button
            type="button"
            onClick={() => setPage((current) => Math.max(current - 1, 1))}
            disabled={meta.current_page <= 1 || isPlaceholderData}
            className="rounded-full border border-outline px-4 py-1.5 transition-colors duration-150 hover:border-primary hover:text-primary disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-outline disabled:hover:text-on-surface-variant"
          >
            Previous
          </button>
          <span>
            Page {meta.current_page} of {meta.last_page}
          </span>
          <button
            type="button"
            onClick={() => setPage((current) => Math.min(current + 1, meta.last_page))}
            disabled={meta.current_page >= meta.last_page || isPlaceholderData}
            className="rounded-full border border-outline px-4 py-1.5 transition-colors duration-150 hover:border-primary hover:text-primary disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-outline disabled:hover:text-on-surface-variant"
          >
            Next
          </button>
        </nav>
      </>
    )
  }

  return (
    <main className="mx-auto max-w-5xl px-4 py-8">
      <div className="mb-6 flex items-end justify-between">
        <div>
          <h1 className="text-lg font-semibold text-on-surface">Monitors</h1>
          {meta && monitors.length > 0 && (
            <p className="mt-1 text-sm text-on-surface-variant">
              On this page: <span className="text-on-surface">{monitors.length}</span> · Up{' '}
              <span className="text-status-up">{upCount}</span> · Down{' '}
              <span className="text-status-down">{downCount}</span> · Unknown{' '}
              <span className="text-status-unknown">{unknownCount}</span>
            </p>
          )}
        </div>
        <Link
          to="/monitors/create"
          className="rounded-lg border border-outline px-3 py-1.5 text-sm text-primary transition-colors duration-150 hover:border-primary"
        >
          + New Monitor
        </Link>
      </div>

      {deleteError && (
        <p className="mb-4 text-error" role="alert">
          {deleteError}
        </p>
      )}

      {content}

      {dataUpdatedAt > 0 && (
        <div className="mt-4 flex items-center justify-center gap-3 text-xs text-on-surface-variant">
          <span aria-live="polite">
            {isFetching ? 'Refreshing…' : `Last updated: ${formatSecondsAgo(dataUpdatedAt, now)}`}
          </span>
          <button
            type="button"
            onClick={handleRefresh}
            disabled={isFetching}
            className="hover:text-primary disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:text-on-surface-variant"
          >
            Refresh
          </button>
        </div>
      )}
    </main>
  )
}
