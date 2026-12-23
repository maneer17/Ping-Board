import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../hooks/useAuth'

export function Header() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const [logoutError, setLogoutError] = useState<string | null>(null)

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

  return (
    <header className="border-b border-outline-variant bg-background">
      <div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
        <div className="flex items-center gap-2">
          <span
            className="dot-up inline-block h-2 w-2 rounded-full bg-primary"
            aria-hidden="true"
          />
          <span className="font-semibold text-on-surface">PingBoard</span>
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
