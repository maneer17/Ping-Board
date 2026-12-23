import { useMutation, useQuery, useQueryClient, type Query } from '@tanstack/react-query'
import { ApiError, auth } from '../api'
import type { LoginBody, RegisterBody, User } from '../types/api'

const userQueryKey = ['auth', 'user'] as const

const isNotAuthQuery = (query: Query) => query.queryKey[0] !== 'auth'

async function fetchUser(): Promise<User | null> {
  try {
    return await auth.user()
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      return null
    }
    throw error
  }
}

export function useAuth() {
  const queryClient = useQueryClient()

  const { data, isLoading } = useQuery({ queryKey: userQueryKey, queryFn: fetchUser })
  const user = data ?? null

  const loginMutation = useMutation({
    mutationFn: (credentials: LoginBody) => auth.login(credentials),
    onSuccess: async () => {
      // A session can end without a logout (expiry), leaving the previous user's data cached.
      queryClient.removeQueries({ predicate: isNotAuthQuery })
      await queryClient.invalidateQueries({ queryKey: userQueryKey })

      // invalidateQueries never rejects, so a failed refetch (or a session cookie the
      // browser didn't keep) would otherwise look like a successful login.
      if (!queryClient.getQueryData(userQueryKey)) {
        throw new Error('Signed in, but the session could not be verified. Please try again.')
      }
    },
  })

  const registerMutation = useMutation({
    mutationFn: (data: RegisterBody) => auth.register(data),
    onSuccess: async () => {
      queryClient.removeQueries({ predicate: isNotAuthQuery })
      await queryClient.invalidateQueries({ queryKey: userQueryKey })

      if (!queryClient.getQueryData(userQueryKey)) {
        throw new Error('Registered, but the session could not be verified. Please try again.')
      }
    },
  })

  const logoutMutation = useMutation({
    mutationFn: async () => {
      try {
        await auth.logout()
      } catch (error) {
        // A 401 means the session is already gone, which is what logging out is for.
        if (!(error instanceof ApiError && error.status === 401)) {
          throw error
        }
      }
    },
    onSuccess: async () => {
      // Cancel any in-flight user fetch so it can't resolve afterwards and overwrite the
      // signed-out state. Then mark the user as signed out first so mounted observers
      // redirect immediately, and drop everything else cached for the previous user.
      await queryClient.cancelQueries({ queryKey: userQueryKey })
      queryClient.setQueryData(userQueryKey, null)
      queryClient.removeQueries({ predicate: isNotAuthQuery })
    },
  })

  return {
    user,
    isLoading,
    isAuthenticated: user !== null,
    login: async (email: string, password: string): Promise<void> => {
      await loginMutation.mutateAsync({ email, password })
    },
    register: async (
      name: string,
      email: string,
      password: string,
      passwordConfirmation: string,
    ): Promise<void> => {
      await registerMutation.mutateAsync({
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      })
    },
    logout: async (): Promise<void> => {
      await logoutMutation.mutateAsync()
    },
  }
}
