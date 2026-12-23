import { QueryClientProvider } from '@tanstack/react-query'
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom'
import { ErrorBoundary } from './components/ErrorBoundary'
import { Layout } from './components/Layout'
import { ProtectedRoute } from './components/ProtectedRoute'
import { CreateAlertChannelPage } from './pages/CreateAlertChannelPage'
import { CreateMonitorPage } from './pages/CreateMonitorPage'
import { DashboardPage } from './pages/DashboardPage'
import { EditAlertChannelPage } from './pages/EditAlertChannelPage'
import { EditMonitorPage } from './pages/EditMonitorPage'
import { LoginPage } from './pages/LoginPage'
import { MonitorDetailPage } from './pages/MonitorDetailPage'
import { RegisterPage } from './pages/RegisterPage'
import { queryClient } from './queryClient'

function App() {
  return (
    <ErrorBoundary>
      <QueryClientProvider client={queryClient}>
        <BrowserRouter>
          <div className="min-h-screen bg-background font-sans text-on-surface antialiased">
            <Routes>
              <Route path="/login" element={<LoginPage />} />
              <Route path="/register" element={<RegisterPage />} />
              <Route element={<ProtectedRoute />}>
                <Route element={<Layout />}>
                  <Route path="/dashboard" element={<DashboardPage />} />
                  <Route path="/monitors/create" element={<CreateMonitorPage />} />
                  <Route path="/monitors/:id" element={<MonitorDetailPage />} />
                  <Route path="/monitors/:id/edit" element={<EditMonitorPage />} />
                  <Route
                    path="/monitors/:id/alert-channels/create"
                    element={<CreateAlertChannelPage />}
                  />
                  <Route
                    path="/monitors/:id/alert-channels/:channelId/edit"
                    element={<EditAlertChannelPage />}
                  />
                </Route>
              </Route>
              <Route path="/" element={<Navigate to="/dashboard" replace />} />
            </Routes>
          </div>
        </BrowserRouter>
      </QueryClientProvider>
    </ErrorBoundary>
  )
}

export default App
