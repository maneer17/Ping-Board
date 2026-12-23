import { useState, type FormEvent } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { ApiError } from '../api'
import { useAuth } from '../hooks/useAuth'
import './LoginPage.css'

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
    return <p>Loading...</p>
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
    <main className="login">
      <h1>Create your PingBoard account</h1>

      <form className="login__form" onSubmit={(event) => void handleSubmit(event)} noValidate>
        {formError && (
          <p className="login__error" role="alert">
            {formError}
          </p>
        )}

        <div className="login__field">
          <label htmlFor="name">Name</label>
          <input
            id="name"
            type="text"
            autoComplete="name"
            value={name}
            onChange={(event) => setName(event.target.value)}
            aria-invalid={nameError ? true : undefined}
            aria-describedby={nameError ? 'name-error' : undefined}
            required
          />
          {nameError && (
            <p className="login__error" id="name-error" role="alert">
              {nameError}
            </p>
          )}
        </div>

        <div className="login__field">
          <label htmlFor="email">Email</label>
          <input
            id="email"
            type="email"
            autoComplete="email"
            value={email}
            onChange={(event) => setEmail(event.target.value)}
            aria-invalid={emailError ? true : undefined}
            aria-describedby={emailError ? 'email-error' : undefined}
            required
          />
          {emailError && (
            <p className="login__error" id="email-error" role="alert">
              {emailError}
            </p>
          )}
        </div>

        <div className="login__field">
          <label htmlFor="password">Password</label>
          <input
            id="password"
            type="password"
            autoComplete="new-password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            aria-invalid={passwordError ? true : undefined}
            aria-describedby={passwordError ? 'password-error' : undefined}
            required
          />
          {passwordError && (
            <p className="login__error" id="password-error" role="alert">
              {passwordError}
            </p>
          )}
        </div>

        <div className="login__field">
          <label htmlFor="password-confirmation">Confirm password</label>
          <input
            id="password-confirmation"
            type="password"
            autoComplete="new-password"
            value={passwordConfirmation}
            onChange={(event) => setPasswordConfirmation(event.target.value)}
            required
          />
        </div>

        <button className="login__submit" type="submit" disabled={isSubmitting}>
          {isSubmitting ? 'Creating account...' : 'Create account'}
        </button>
      </form>

      <p className="login__alt-action">
        Already have an account? <Link to="/login">Login</Link>
      </p>
    </main>
  )
}
