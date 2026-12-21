import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { MonitorList } from '../components/MonitorList'
import { useAuth } from '../hooks/useAuth'
import { useMonitors } from '../hooks/useMonitors'
import './DashboardPage.css'

export function DashboardPage() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const [page, setPage] = useState(1)
  const [logoutError, setLogoutError] = useState<string | null>(null)
  const { monitors, meta, isLoading, isPlaceholderData, error, refetch } = useMonitors(page)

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

  const backToFirstPage = (
    <button type="button" onClick={() => setPage(1)}>
      Back to first page
    </button>
  )

  let content
  if (isLoading) {
    content = <p>Loading monitors...</p>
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
        <MonitorList monitors={monitors} />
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
        <button type="button" onClick={() => void handleLogout()}>
          Log out
        </button>
      </header>

      {logoutError && (
        <p className="dashboard__error" role="alert">
          {logoutError}
        </p>
      )}

      {content}
    </main>
  )
}
