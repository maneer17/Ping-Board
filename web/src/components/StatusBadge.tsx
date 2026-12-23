import type { Monitor } from '../types/api'

const dotClasses: Record<Monitor['state'], string> = {
  up: 'dot-up bg-status-up',
  down: 'dot-down bg-status-down',
  unknown: 'bg-status-unknown',
}

const labels: Record<Monitor['state'], string> = {
  up: 'Up',
  down: 'Down',
  unknown: 'Unknown',
}

interface StatusBadgeProps {
  state: Monitor['state']
  /** Show the state as visible text next to the dot. Defaults to true. */
  labelled?: boolean
}

export function StatusBadge({ state, labelled = true }: StatusBadgeProps) {
  return (
    <span className="inline-flex items-center gap-2">
      <span
        className={`inline-block h-2.5 w-2.5 rounded-full ${dotClasses[state]}`}
        aria-hidden="true"
      />
      <span className={labelled ? 'font-mono text-on-surface-variant' : 'sr-only'}>
        {labels[state]}
      </span>
    </span>
  )
}
