import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { monitors as monitorsApi } from '../api'

export function useMonitors(page = 1) {
  const { data, isLoading, isFetching, isPlaceholderData, error, refetch, dataUpdatedAt } = useQuery({
    queryKey: ['monitors', { page }],
    queryFn: () => monitorsApi.list(page),
    placeholderData: keepPreviousData,
    refetchInterval: 15_000,
    refetchIntervalInBackground: false,
  })

  return {
    monitors: data?.data ?? [],
    meta: data?.meta,
    isLoading,
    isFetching,
    isPlaceholderData,
    error,
    refetch,
    dataUpdatedAt,
  }
}
