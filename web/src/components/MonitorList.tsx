import { Link } from 'react-router-dom'
import type { Monitor } from '../types/api'
import { StatusBadge } from './StatusBadge'

interface MonitorListProps {
  monitors: Monitor[]
  onDelete: (id: number) => void
  deletingId: number | null
}

export function MonitorList({ monitors, onDelete, deletingId }: MonitorListProps) {
  return (
    <div className="monitor-list__wrapper">
      <table className="monitor-list" aria-label="Monitors">
        <thead>
          <tr>
            <th scope="col">Name</th>
            <th scope="col">URL</th>
            <th scope="col">Status</th>
            <th scope="col">Interval</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          {monitors.map((monitor) => (
            <tr key={monitor.id}>
              <td><Link to={`/monitors/${monitor.id}`}>{monitor.name}</Link></td>
              <td>{monitor.url}</td>
              <td>
                <StatusBadge state={monitor.state} />
              </td>
              <td>{monitor.interval_minutes} min</td>
              <td className="monitor-list__actions">
                <Link to={`/monitors/${monitor.id}/edit`}>Edit</Link>
                <button
                  type="button"
                  onClick={() => onDelete(monitor.id)}
                  disabled={deletingId === monitor.id}
                >
                  {deletingId === monitor.id ? 'Deleting...' : 'Delete'}
                </button>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
