import { useQuery } from '@tanstack/react-query'
import { alertChannels as alertChannelsApi } from '../api'

export function useAlertChannels(monitorId: number) {
  const { data, isLoading, error } = useQuery({
    queryKey: ['monitors', monitorId, 'alertChannels'],
    queryFn: () => alertChannelsApi.list(monitorId),
    enabled: !Number.isNaN(monitorId),
  })

  return {
    channels: data ?? [],
    isLoading,
    error,
  }
}
