import type { Monitor } from '../types/api'
import './StatusBadge.css'

const labels: Record<Monitor['state'], string> = {
  up: 'Up',
  down: 'Down',
  unknown: 'Unknown',
}

export function StatusBadge({ state }: { state: Monitor['state'] }) {
  return <span className={`status-badge status-badge--${state}`}>{labels[state]}</span>
}
