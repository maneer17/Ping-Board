import { QueryClient } from '@tanstack/react-query'

// Session expiry is handled by the axios response interceptor in api/client.ts,
// which marks the user signed out on any 401 (not just query errors), so
// ProtectedRoute's redirect covers queries, mutations and direct calls alike.
export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      staleTime: 30_000,
    },
  },
})
