import { useState, type FormEvent } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { ApiError } from '../api'
import { useAuth } from '../hooks/useAuth'

const inputClasses =
  'w-full rounded-md border border-outline bg-surface-container-low px-3 py-2 text-on-surface outline-none placeholder:text-placeholder focus:ring-1 focus:ring-primary aria-invalid:border-error'

export function RegisterPage() {
  const { isAuthenticated, isLoading, register } = useAuth()
  const navigate = useNavigate()

  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [fieldErrors, setFieldErrors] = useState<Readonly<Record<string, string[]>>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [isSubmitting, setIsSubmitting] = useState(false)

  if (isLoading) {
    return <p className="p-8 text-on-surface-variant">Loading…</p>
  }

  if (isAuthenticated) {
    return <Navigate to="/dashboard" replace />
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setFieldErrors({})
    setFormError(null)
    setIsSubmitting(true)

    try {
      await register(name, email, password, passwordConfirmation)
      void navigate('/dashboard', { replace: true })
    } catch (error) {
      if (error instanceof ApiError && error.status === 422 && error.errors) {
        setFieldErrors(error.errors)
      } else if (error instanceof Error) {
        setFormError(error.message)
      } else {
        setFormError('Something went wrong. Please try again.')
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  const nameError = fieldErrors.name?.[0]
  const emailError = fieldErrors.email?.[0]
  const passwordError = fieldErrors.password?.[0]

  return (
    <main className="flex min-h-screen items-center justify-center px-4">
      <div className="w-full max-w-sm rounded-xl border border-outline bg-surface-container p-6 shadow-sm">
        <h1 className="mb-6 text-lg font-semibold text-on-surface">Create your PingBoard account</h1>

        <form className="flex flex-col gap-4" onSubmit={(event) => void handleSubmit(event)} noValidate>
          {formError && (
            <p className="text-sm text-error" role="alert">
              {formError}
            </p>
          )}

          <div className="flex flex-col gap-1">
            <label htmlFor="name" className="text-xs tracking-wide text-on-surface-variant uppercase">
              name
            </label>
            <input
              id="name"
              type="text"
              autoComplete="name"
              value={name}
              onChange={(event) => setName(event.target.value)}
              aria-invalid={nameError ? true : undefined}
              aria-describedby={nameError ? 'name-error' : undefined}
              required
              className={inputClasses}
            />
            {nameError && (
              <p className="text-sm text-error" id="name-error" role="alert">
                {nameError}
              </p>
            )}
          </div>

          <div className="flex flex-col gap-1">
            <label htmlFor="email" className="text-xs tracking-wide text-on-surface-variant uppercase">
              email
            </label>
            <input
              id="email"
              type="email"
              autoComplete="email"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              aria-invalid={emailError ? true : undefined}
              aria-describedby={emailError ? 'email-error' : undefined}
              required
              className={inputClasses}
            />
            {emailError && (
              <p className="text-sm text-error" id="email-error" role="alert">
                {emailError}
              </p>
            )}
          </div>

          <div className="flex flex-col gap-1">
            <label htmlFor="password" className="text-xs tracking-wide text-on-surface-variant uppercase">
              password
            </label>
            <input
              id="password"
              type="password"
              autoComplete="new-password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              aria-invalid={passwordError ? true : undefined}
              aria-describedby={passwordError ? 'password-error' : undefined}
              required
              className={inputClasses}
            />
            {passwordError && (
              <p className="text-sm text-error" id="password-error" role="alert">
                {passwordError}
              </p>
            )}
          </div>

          <div className="flex flex-col gap-1">
            <label
              htmlFor="password-confirmation"
              className="text-xs tracking-wide text-on-surface-variant uppercase"
            >
              confirm password
            </label>
            <input
              id="password-confirmation"
              type="password"
              autoComplete="new-password"
              value={passwordConfirmation}
              onChange={(event) => setPasswordConfirmation(event.target.value)}
              required
              className={inputClasses}
            />
          </div>

          <button
            type="submit"
            disabled={isSubmitting}
            className="mt-2 rounded-lg border border-outline px-3 py-2 text-primary transition-colors duration-150 hover:border-primary disabled:cursor-not-allowed disabled:opacity-50"
          >
            {isSubmitting ? 'Creating account…' : 'Create account'}
          </button>
        </form>

        <p className="mt-6 text-center text-sm text-on-surface-variant">
          Already have an account?{' '}
          <Link to="/login" className="text-primary hover:underline">
            Login
          </Link>
        </p>
      </div>
    </main>
  )
}
