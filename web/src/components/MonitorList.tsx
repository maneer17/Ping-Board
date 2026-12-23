import { Link } from 'react-router-dom'
import type { Monitor } from '../types/api'
import { MONITOR_LIST_GRID_COLS as GRID_COLS } from './monitorListGrid'
import { StatusBadge } from './StatusBadge'

interface MonitorListProps {
  monitors: Monitor[]
  onDelete: (id: number) => void
  deletingId: number | null
}

export function MonitorList({ monitors, onDelete, deletingId }: MonitorListProps) {
  return (
    <div className="overflow-x-auto" role="table" aria-label="Monitors">
      <div
        className={`grid ${GRID_COLS} min-w-[40rem] gap-x-4 px-4 pb-2 text-xs font-medium tracking-wide text-on-surface-variant uppercase`}
        role="row"
      >
        <span role="columnheader" aria-hidden="true" />
        <span role="columnheader">Name</span>
        <span role="columnheader">URL</span>
        <span role="columnheader" className="text-right">
          Interval
        </span>
        <span role="columnheader" className="text-right">
          Actions
        </span>
      </div>
      <div className="flex flex-col gap-2" role="rowgroup">
        {monitors.map((monitor) => (
          <div
            key={monitor.id}
            role="row"
            className={`grid ${GRID_COLS} min-w-[40rem] items-center gap-x-4 rounded-xl border border-outline bg-surface-container-low px-4 py-3 transition-all duration-150 hover:bg-surface-container-high hover:shadow-sm`}
          >
            <span role="cell" className="flex items-center">
              <StatusBadge state={monitor.state} labelled={false} />
            </span>
            <span role="cell" className="truncate">
              <Link to={`/monitors/${monitor.id}`} className="text-on-surface hover:text-primary">
                {monitor.name}
              </Link>
            </span>
            <span role="cell" className="truncate font-mono text-on-surface-variant">
              {monitor.url}
            </span>
            <span role="cell" className="text-right font-mono tabular-nums text-on-surface-variant">
              {monitor.interval_minutes}m
            </span>
            <span role="cell" className="flex items-center justify-end gap-3 text-sm">
              <Link
                to={`/monitors/${monitor.id}/edit`}
                className="text-on-surface-variant hover:text-primary"
              >
                Edit
              </Link>
              <button
                type="button"
                onClick={() => onDelete(monitor.id)}
                disabled={deletingId === monitor.id}
                className="text-on-surface-variant hover:text-error disabled:cursor-not-allowed disabled:opacity-50"
              >
                {deletingId === monitor.id ? 'Deleting…' : 'Delete'}
              </button>
            </span>
          </div>
        ))}
      </div>
    </div>
  )
}
