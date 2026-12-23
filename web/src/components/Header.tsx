import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../hooks/useAuth'
import { useMonitors } from '../hooks/useMonitors'

export function Header() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const [logoutError, setLogoutError] = useState<string | null>(null)
  const { monitors } = useMonitors(1)

  if (!user) {
    return null
  }

  const hasUp = monitors.some((monitor) => monitor.state === 'up')
  const hasDown = monitors.some((monitor) => monitor.state === 'down')

  async function handleLogout() {
    setLogoutError(null)
    try {
      await logout()
      void navigate('/login', { replace: true })
    } catch (caught) {
      setLogoutError(caught instanceof Error ? caught.message : 'Logout failed. Please try again.')
    }
  }

  return (
    <header className="border-b border-outline-variant bg-background">
      <div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
        <div className="flex items-center gap-2">
          <span
            className="dot-up inline-block h-2 w-2 rounded-full bg-primary"
            aria-hidden="true"
          />
          <span className="font-semibold text-on-surface">PingBoard</span>
          <div
            className="ml-1 flex items-center gap-1.5"
            title={`${hasUp ? 'At least one monitor is up' : 'No monitors are up'}, ${hasDown ? 'at least one monitor is down' : 'none are down'}`}
          >
            <span className={`led-bezel ${hasUp ? 'led-green-on' : 'led-off'}`} aria-hidden="true" />
            <span className={`led-bezel ${hasDown ? 'led-red-on' : 'led-off'}`} aria-hidden="true" />
            <span className="sr-only">
              {hasUp || hasDown
                ? `${hasUp ? 'At least one monitor is up. ' : ''}${hasDown ? 'At least one monitor is down.' : ''}`
                : 'No monitor status available.'}
            </span>
          </div>
        </div>
        <div className="flex items-center gap-4 text-sm">
          <span className="text-on-surface-variant">@{user.name}</span>
          <button
            type="button"
            onClick={() => void handleLogout()}
            className="text-on-surface-variant transition-colors duration-150 hover:text-primary"
          >
            Log out
          </button>
        </div>
      </div>

      {logoutError && (
        <p
          className="border-t border-outline-variant px-4 py-2 text-sm text-error"
          role="alert"
        >
          {logoutError}
        </p>
      )}
    </header>
  )
}
