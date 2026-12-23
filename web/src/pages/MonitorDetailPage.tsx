import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { alertChannels as alertChannelsApi, monitors as monitorsApi } from '../api'
import { AlertChannelList } from '../components/AlertChannelList'
import { StatusBadge } from '../components/StatusBadge'
import { useAlertChannels } from '../hooks/useAlertChannels'
import './MonitorDetailPage.css'

export function MonitorDetailPage() {
  const { id } = useParams<{ id: string }>()
  const monitorId = Number(id)
  const queryClient = useQueryClient()
  const [deletingChannelId, setDeletingChannelId] = useState<number | null>(null)
  const [deleteError, setDeleteError] = useState<string | null>(null)

  const { data: monitor, isLoading, error: fetchError } = useQuery({
    queryKey: ['monitors', monitorId],
    queryFn: () => monitorsApi.show(monitorId),
    enabled: !Number.isNaN(monitorId),
    refetchInterval: 15_000,
    refetchIntervalInBackground: false,
  })

  const { channels, isLoading: channelsLoading, error: channelsError } = useAlertChannels(monitorId)

  const deleteChannelMutation = useMutation({
    mutationFn: (channelId: number) => alertChannelsApi.destroy(monitorId, channelId),
    onSuccess: async () => {
      setDeleteError(null)
      await queryClient.invalidateQueries({ queryKey: ['monitors', monitorId, 'alertChannels'] })
    },
    onError: (error: Error) => {
      setDeleteError(error.message || 'Failed to delete channel. Please try again.')
    },
    onSettled: () => {
      setDeletingChannelId(null)
    },
  })

  function handleDeleteChannel(channelId: number) {
    if (!window.confirm('Are you sure you want to delete this alert channel?')) {
      return
    }
    setDeleteError(null)
    setDeletingChannelId(channelId)
    deleteChannelMutation.mutate(channelId)
  }

  if (Number.isNaN(monitorId)) {
    return (
      <main className="monitor-detail">
        <p>Invalid monitor ID</p>
        <Link to="/dashboard">Back to dashboard</Link>
      </main>
    )
  }

  if (isLoading) {
    return (
      <main className="monitor-detail">
        <p>Loading monitor...</p>
      </main>
    )
  }

  if (fetchError || !monitor) {
    return (
      <main className="monitor-detail">
        <p>Failed to load monitor</p>
        <Link to="/dashboard">Back to dashboard</Link>
      </main>
    )
  }

  let channelsContent
  if (channelsLoading) {
    channelsContent = <p>Loading alert channels...</p>
  } else if (channelsError) {
    channelsContent = <p>Failed to load alert channels</p>
  } else if (channels.length === 0) {
    channelsContent = <p>No alert channels configured</p>
  } else {
    channelsContent = (
      <AlertChannelList
        monitorId={monitorId}
        channels={channels}
        onDelete={handleDeleteChannel}
        deletingId={deletingChannelId}
        isDeleting={deleteChannelMutation.isPending}
      />
    )
  }

  return (
    <main className="monitor-detail">
      <header className="monitor-detail__header">
        <div>
          <h1>{monitor.name}</h1>
          <p className="monitor-detail__url">{monitor.url}</p>
        </div>
        <div className="monitor-detail__header-actions">
          <Link to={`/monitors/${monitorId}/edit`}>Edit Monitor</Link>
          <Link to="/dashboard">Back to Dashboard</Link>
        </div>
      </header>

      <dl className="monitor-detail__info">
        <div>
          <dt>Status</dt>
          <dd><StatusBadge state={monitor.state} /></dd>
        </div>
        <div>
          <dt>Interval</dt>
          <dd>{monitor.interval_minutes} min</dd>
        </div>
        <div>
          <dt>Public</dt>
          <dd>{monitor.is_public ? 'Yes' : 'No'}</dd>
        </div>
      </dl>

      <section className="monitor-detail__channels">
        <div className="monitor-detail__channels-header">
          <h2>Alert Channels</h2>
          <Link to={`/monitors/${monitorId}/alert-channels/create`}>Add Channel</Link>
        </div>

        {deleteError && (
          <p className="monitor-detail__error" role="alert">
            {deleteError}
          </p>
        )}

        {channelsContent}
      </section>
    </main>
  )
}
