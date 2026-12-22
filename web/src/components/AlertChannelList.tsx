import { Link } from 'react-router-dom'
import type { AlertChannel } from '../types/api'

interface AlertChannelListProps {
  monitorId: number
  channels: AlertChannel[]
  onDelete: (channelId: number) => void
  deletingId: number | null
  isDeleting: boolean
}

export function AlertChannelList({ monitorId, channels, onDelete, deletingId, isDeleting }: AlertChannelListProps) {
  return (
    <table className="channel-list" aria-label="Alert channels">
      <thead>
        <tr>
          <th scope="col">Type</th>
          <th scope="col">Target</th>
          <th scope="col">Active</th>
          <th scope="col">Actions</th>
        </tr>
      </thead>
      <tbody>
        {channels.map((channel) => (
          <tr key={channel.id}>
            <td>{channel.type}</td>
            <td>{channel.target}</td>
            <td>{channel.is_active ? 'Yes' : 'No'}</td>
            <td className="channel-list__actions">
              <Link to={`/monitors/${monitorId}/alert-channels/${channel.id}/edit`}>Edit</Link>
              <button
                type="button"
                onClick={() => onDelete(channel.id)}
                disabled={isDeleting}
              >
                {deletingId === channel.id ? 'Deleting...' : 'Delete'}
              </button>
            </td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}
