import type { Monitor } from '../types/api'
import { StatusBadge } from './StatusBadge'

export function MonitorList({ monitors }: { monitors: Monitor[] }) {
  return (
    <table className="monitor-list" aria-label="Monitors">
      <thead>
        <tr>
          <th scope="col">Name</th>
          <th scope="col">URL</th>
          <th scope="col">Status</th>
          <th scope="col">Interval</th>
        </tr>
      </thead>
      <tbody>
        {monitors.map((monitor) => (
          <tr key={monitor.id}>
            <td>{monitor.name}</td>
            <td>{monitor.url}</td>
            <td>
              <StatusBadge state={monitor.state} />
            </td>
            <td>{monitor.interval_minutes} min</td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}
