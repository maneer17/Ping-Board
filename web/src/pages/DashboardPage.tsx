import { useAuth } from '../hooks/useAuth'

export function DashboardPage() {
  const { user } = useAuth()

  if (!user) {
    return null
  }

  return (
    <main>
      <h1>Dashboard</h1>
      <p>Welcome, {user.name}</p>
    </main>
  )
}
