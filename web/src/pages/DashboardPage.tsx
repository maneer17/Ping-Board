import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { monitors as monitorsApi } from '../api'
import { MonitorList } from '../components/MonitorList'
import { Skeleton } from '../components/Skeleton'
import { useAuth } from '../hooks/useAuth'
import { useMonitors } from '../hooks/useMonitors'
import './DashboardPage.css'

function MonitorListSkeleton() {
  return (
    <div className="monitor-list__wrapper" aria-busy="true" aria-label="Loading monitors">
      <table className="monitor-list" aria-hidden="true">
        <thead>
          <tr>
            <th scope="col">Name</th>
            <th scope="col">URL</th>
            <th scope="col">Status</th>
            <th scope="col">Interval</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          {Array.from({ length: 5 }, (_, i) => (
            <tr key={i}>
              <td>
                <Skeleton width="6rem" />
              </td>
              <td>
                <Skeleton width="10rem" />
              </td>
              <td>
                <Skeleton width="3rem" />
              </td>
              <td>
                <Skeleton width="4rem" />
              </td>
              <td>
                <Skeleton width="3rem" />
              </td>
            </tr>
          ))}
        </tbody>
      </table>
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
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [page, setPage] = useState(1)
  const [logoutError, setLogoutError] = useState<string | null>(null)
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

  async function handleLogout() {
    setLogoutError(null)
    try {
      await logout()
      void navigate('/login', { replace: true })
    } catch (caught) {
      setLogoutError(caught instanceof Error ? caught.message : 'Logout failed. Please try again.')
    }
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

  const backToFirstPage = (
    <button type="button" onClick={() => setPage(1)}>
      Back to first page
    </button>
  )

  let content
  if (isLoading) {
    content = <MonitorListSkeleton />
  } else if (error && !meta) {
    content = (
      <div role="alert">
        <p>Failed to load monitors</p>
        <button type="button" onClick={() => void refetch()}>
          Retry
        </button>
        {page > 1 && backToFirstPage}
      </div>
    )
  } else if (!meta || monitors.length === 0) {
    content =
      page > 1 ? (
        <div>
          <p>No monitors on this page</p>
          {backToFirstPage}
        </div>
      ) : (
        <p>No monitors yet</p>
      )
  } else {
    content = (
      <>
        {error && (
          <div role="alert">
            <p>Failed to refresh monitors</p>
            <button type="button" onClick={() => void refetch()}>
              Retry
            </button>
          </div>
        )}
        <MonitorList monitors={monitors} onDelete={handleDelete} deletingId={deletingId} />
        <nav className="dashboard__pagination" aria-label="Pagination">
          <button
            type="button"
            onClick={() => setPage((current) => Math.max(current - 1, 1))}
            disabled={meta.current_page <= 1 || isPlaceholderData}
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
          >
            Next
          </button>
        </nav>
      </>
    )
  }

  return (
    <main className="dashboard">
      <header className="dashboard__header">
        <div>
          <h1>Dashboard</h1>
          <p>Welcome, {user.name}</p>
        </div>
        <div className="dashboard__header-actions">
          <Link to="/monitors/create" className="dashboard__add-monitor">
            Add Monitor
          </Link>
          <button type="button" onClick={() => void handleLogout()}>
            Log out
          </button>
        </div>
      </header>

      {logoutError && (
        <p className="dashboard__error" role="alert">
          {logoutError}
        </p>
      )}

      {deleteError && (
        <p className="dashboard__error" role="alert">
          {deleteError}
        </p>
      )}

      {content}

      {dataUpdatedAt > 0 && (
        <div className="dashboard__status-bar">
          <span aria-live="polite">
            {isFetching ? 'Refreshing...' : `Last updated: ${formatSecondsAgo(dataUpdatedAt, now)}`}
          </span>
          <button type="button" onClick={handleRefresh} disabled={isFetching}>
            Refresh
          </button>
        </div>
      )}
    </main>
  )
}
