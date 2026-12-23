import './Skeleton.css'

interface SkeletonProps {
  width?: string
  height?: string
}

export function Skeleton({ width, height }: SkeletonProps) {
  return <span className="skeleton" style={{ width, height }} />
}
