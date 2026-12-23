import './Skeleton.css'

interface SkeletonProps {
  width?: string
  height?: string
  /** Use shimmer colors suited to a dark surface instead of the default light one. */
  dark?: boolean
}

export function Skeleton({ width, height, dark = false }: SkeletonProps) {
  return <span className={dark ? 'skeleton skeleton--dark' : 'skeleton'} style={{ width, height }} />
}
