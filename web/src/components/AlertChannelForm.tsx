import { useState, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import type { AlertChannel, AlertChannelStoreBody } from '../types/api'

export interface AlertChannelFormData {
  type: AlertChannelStoreBody['type']
  target: string
  is_active: boolean
}

interface AlertChannelFormProps {
  monitorId: number
  onSubmit: (data: AlertChannelFormData) => void
  initialData?: AlertChannel
  isPending: boolean
  errors?: Readonly<Record<string, string[]>>
  formError?: string | null
}

export function AlertChannelForm({
  monitorId,
  onSubmit,
  initialData,
  isPending,
  errors,
  formError,
}: AlertChannelFormProps) {
  const [type, setType] = useState<AlertChannelFormData['type']>(initialData?.type ?? 'webhook')
  const [target, setTarget] = useState(initialData?.target ?? '')
  const [isActive, setIsActive] = useState(initialData?.is_active ?? true)

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    onSubmit({ type, target, is_active: isActive })
  }

  const typeError = errors?.type?.[0]
  const targetError = errors?.target?.[0]

  const handledKeys = new Set(['type', 'target'])
  const unhandledErrors = errors
    ? Object.entries(errors)
        .filter(([key]) => !handledKeys.has(key))
        .flatMap(([, msgs]) => msgs)
    : []
  const displayFormError = formError ?? (unhandledErrors.length > 0 ? unhandledErrors[0] : null)

  const targetLabel = type === 'webhook' ? 'Webhook URL' : 'Email Address'
  const targetPlaceholder = type === 'webhook' ? 'https://...' : 'alerts@...'

  return (
    <form className="monitor-form__fields" onSubmit={(e) => handleSubmit(e)} noValidate>
      {displayFormError && (
        <p className="monitor-form__error" role="alert">
          {displayFormError}
        </p>
      )}

      <div className="monitor-form__field">
        <label htmlFor="type">Type</label>
        <select
          id="type"
          value={type}
          onChange={(e) => setType(e.target.value as AlertChannelFormData['type'])}
          disabled={!!initialData}
          aria-invalid={typeError ? true : undefined}
          aria-describedby={typeError ? 'type-error' : undefined}
        >
          <option value="webhook">Webhook</option>
          <option value="email">Email</option>
        </select>
        {typeError && (
          <p className="monitor-form__error" id="type-error" role="alert">
            {typeError}
          </p>
        )}
      </div>

      <div className="monitor-form__field">
        <label htmlFor="target">{targetLabel}</label>
        <input
          id="target"
          type={type === 'email' ? 'email' : 'url'}
          value={target}
          onChange={(e) => setTarget(e.target.value)}
          placeholder={targetPlaceholder}
          aria-invalid={targetError ? true : undefined}
          aria-describedby={targetError ? 'target-error' : undefined}
        />
        {targetError && (
          <p className="monitor-form__error" id="target-error" role="alert">
            {targetError}
          </p>
        )}
      </div>

      {initialData && (
        <div className="monitor-form__field monitor-form__checkbox">
          <input
            id="is-active"
            type="checkbox"
            checked={isActive}
            onChange={(e) => setIsActive(e.target.checked)}
          />
          <label htmlFor="is-active">Active</label>
        </div>
      )}

      <div className="monitor-form__actions">
        <button className="monitor-form__submit" type="submit" disabled={isPending}>
          {isPending
            ? initialData ? 'Updating...' : 'Adding...'
            : initialData ? 'Update Channel' : 'Add Channel'}
        </button>
        <Link to={`/monitors/${monitorId}`} className="monitor-form__cancel">Cancel</Link>
      </div>
    </form>
  )
}
