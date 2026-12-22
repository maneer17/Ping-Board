import { QueryCache, QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom'
import { ApiError } from './api'
import { ProtectedRoute } from './components/ProtectedRoute'
import { CreateMonitorPage } from './pages/CreateMonitorPage'
import { DashboardPage } from './pages/DashboardPage'
import { EditMonitorPage } from './pages/EditMonitorPage'
import { LoginPage } from './pages/LoginPage'

const queryClient = new QueryClient({
  queryCache: new QueryCache({
    // The session ended mid-use (e.g. expiry): mark the user signed out so ProtectedRoute
    // redirects to /login instead of leaving a page stuck on a failed request.
    onError: (error, query) => {
      if (error instanceof ApiError && error.status === 401 && query.queryKey[0] !== 'auth') {
        queryClient.setQueryData(['auth', 'user'], null)
      }
    },
  }),
  defaultOptions: {
    queries: {
      retry: 1,
      staleTime: 30_000,
    },
  },
})

function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <BrowserRouter>
        <Routes>
          <Route path="/login" element={<LoginPage />} />
          <Route element={<ProtectedRoute />}>
            <Route path="/dashboard" element={<DashboardPage />} />
            <Route path="/monitors/create" element={<CreateMonitorPage />} />
            <Route path="/monitors/:id/edit" element={<EditMonitorPage />} />
          </Route>
          <Route path="/" element={<Navigate to="/dashboard" replace />} />
        </Routes>
      </BrowserRouter>
    </QueryClientProvider>
  )
}

export default App
