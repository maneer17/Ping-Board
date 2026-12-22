import { useState, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import type { Monitor, MonitorStoreBody } from '../types/api'
import './MonitorForm.css'

interface MonitorFormProps {
  onSubmit: (data: MonitorStoreBody) => void
  initialData?: Monitor
  isPending: boolean
  errors?: Readonly<Record<string, string[]>>
  formError?: string | null
}

export function MonitorForm({ onSubmit, initialData, isPending, errors, formError }: MonitorFormProps) {
  const [name, setName] = useState(initialData?.name ?? '')
  const [url, setUrl] = useState(initialData?.url ?? '')
  const [intervalMinutes, setIntervalMinutes] = useState<MonitorStoreBody['interval_minutes']>(
    initialData ? (String(initialData.interval_minutes) as MonitorStoreBody['interval_minutes']) : '5',
  )
  const [isPublic, setIsPublic] = useState(initialData?.is_public ?? false)

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    onSubmit({ name, url, interval_minutes: intervalMinutes, is_public: isPublic })
  }

  const nameError = errors?.name?.[0]
  const urlError = errors?.url?.[0]
  const intervalError = errors?.interval_minutes?.[0]

  const handledKeys = new Set(['name', 'url', 'interval_minutes'])
  const unhandledErrors = errors
    ? Object.entries(errors)
        .filter(([key]) => !handledKeys.has(key))
        .flatMap(([, msgs]) => msgs)
    : []
  const displayFormError = formError ?? (unhandledErrors.length > 0 ? unhandledErrors[0] : null)

  return (
    <form className="monitor-form__fields" onSubmit={(e) => handleSubmit(e)} noValidate>
      {displayFormError && (
        <p className="monitor-form__error" role="alert">
          {displayFormError}
        </p>
      )}

      <div className="monitor-form__field">
        <label htmlFor="name">Name</label>
        <input
          id="name"
          type="text"
          value={name}
          onChange={(e) => setName(e.target.value)}
          aria-invalid={nameError ? true : undefined}
          aria-describedby={nameError ? 'name-error' : undefined}
          required
        />
        {nameError && (
          <p className="monitor-form__error" id="name-error" role="alert">
            {nameError}
          </p>
        )}
      </div>

      <div className="monitor-form__field">
        <label htmlFor="url">URL</label>
        <input
          id="url"
          type="url"
          value={url}
          onChange={(e) => setUrl(e.target.value)}
          placeholder="https://example.com"
          aria-invalid={urlError ? true : undefined}
          aria-describedby={urlError ? 'url-error' : undefined}
          required
        />
        {urlError && (
          <p className="monitor-form__error" id="url-error" role="alert">
            {urlError}
          </p>
        )}
      </div>

      <div className="monitor-form__field">
        <label htmlFor="interval">Check interval</label>
        <select
          id="interval"
          value={intervalMinutes}
          onChange={(e) => setIntervalMinutes(e.target.value as MonitorStoreBody['interval_minutes'])}
          aria-invalid={intervalError ? true : undefined}
          aria-describedby={intervalError ? 'interval-error' : undefined}
        >
          <option value="1">Every 1 minute</option>
          <option value="5">Every 5 minutes</option>
          <option value="10">Every 10 minutes</option>
        </select>
        {intervalError && (
          <p className="monitor-form__error" id="interval-error" role="alert">
            {intervalError}
          </p>
        )}
      </div>

      <div className="monitor-form__field monitor-form__checkbox">
        <input
          id="is-public"
          type="checkbox"
          checked={isPublic}
          onChange={(e) => setIsPublic(e.target.checked)}
        />
        <label htmlFor="is-public">Public on status page</label>
      </div>

      <div className="monitor-form__actions">
        <button className="monitor-form__submit" type="submit" disabled={isPending}>
          {isPending
            ? initialData ? 'Updating...' : 'Creating...'
            : initialData ? 'Update Monitor' : 'Create Monitor'}
        </button>
        <Link to="/dashboard" className="monitor-form__cancel">Cancel</Link>
      </div>
    </form>
  )
}
