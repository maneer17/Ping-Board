import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { monitors as monitorsApi } from '../api'

export function useMonitors(page = 1) {
  const { data, isLoading, isPlaceholderData, error, refetch } = useQuery({
    queryKey: ['monitors', { page }],
    queryFn: () => monitorsApi.list(page),
    placeholderData: keepPreviousData,
  })

  return {
    monitors: data?.data ?? [],
    meta: data?.meta,
    isLoading,
    isPlaceholderData,
    error,
    refetch,
  }
}
