import axios, { type InternalAxiosRequestConfig } from 'axios'
import { queryClient } from '../queryClient'
import type { operations } from './schema'
import type {
  AlertChannel,
  AlertChannelStoreBody,
  AlertChannelUpdateBody,
  LoginBody,
  Monitor,
  MonitorPage,
  MonitorStoreBody,
  MonitorUpdateBody,
  RegisterBody,
  ResponseBody,
  User,
} from '../types/api'

export class ApiError extends Error {
  readonly status: number
  readonly errors: Readonly<Record<string, string[]>> | undefined

  constructor(
    status: number,
    message: string,
    errors?: Record<string, string[]>,
    cause?: unknown,
  ) {
    super(message, { cause })
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

// Paths where a 401 is an expected, routine response (checking whether a session
// exists, logging in, or logging out — useAuth already treats a 401 on logout as
// "already signed out" and navigates within the SPA) rather than a session that
// expired mid-use.
const SESSION_EXPIRY_EXEMPT_PATHS = ['/api/user', '/api/login', '/api/logout']

function isSessionExpiryExempt(url: string | undefined): boolean {
  return !!url && SESSION_EXPIRY_EXEMPT_PATHS.some((path) => url.endsWith(path))
}

// Marks a config object as already retried once after a CSRF token mismatch, so a
// request can't retry forever if the retry also 419s. A WeakSet keyed on the config
// object's identity would not work here: axios rebuilds the config through several
// internal merge/clone steps (mergeConfig, toSafeFlatObject) before each dispatch, so
// the config attached to a later error is never the same object reference as the one
// passed into the retried call. A property written onto the config, by contrast,
// survives those steps, since they copy unknown enumerable keys across untouched.
interface RetryableRequestConfig extends InternalAxiosRequestConfig {
  _retriedAfterCsrfMismatch?: boolean
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null
}

function isFieldErrors(value: unknown): value is Record<string, string[]> {
  return (
    isRecord(value) &&
    Object.values(value).every(
      (messages) => Array.isArray(messages) && messages.every((m) => typeof m === 'string'),
    )
  )
}

const baseURL = import.meta.env.VITE_API_BASE_URL ?? ''

const http = axios.create({
  baseURL,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

http.interceptors.response.use(undefined, async (error: unknown) => {
  if (axios.isCancel(error) || !axios.isAxiosError(error)) {
    throw error
  }

  if (!error.response) {
    throw new ApiError(0, error.message, undefined, error)
  }

  const { status } = error.response
  const config = error.config as RetryableRequestConfig | undefined

  if (status === 419 && config && !config._retriedAfterCsrfMismatch) {
    config._retriedAfterCsrfMismatch = true
    await getCsrfCookie()
    return http(config)
  }

  if (status === 401 && !isSessionExpiryExempt(config?.url)) {
    // Clear every cached query (not just the auth one), since it belongs to a
    // session that just ended. ProtectedRoute's existing <Navigate> (driven by
    // the auth query below) then redirects to /login without a hard reload.
    queryClient.clear()
    queryClient.setQueryData(['auth', 'user'], null)
  }

  const body: unknown = error.response.data
  const message =
    isRecord(body) && typeof body.message === 'string' ? body.message : error.message
  const errors = isRecord(body) && isFieldErrors(body.errors) ? body.errors : undefined

  throw new ApiError(status, message, errors, error)
})

export async function getCsrfCookie(): Promise<void> {
  await http.get('/sanctum/csrf-cookie')
}

export const auth = {
  async register(body: RegisterBody): Promise<User> {
    await getCsrfCookie()
    const res = await http.post<ResponseBody<operations['auth.register'], 201>>(
      '/api/register',
      body,
    )
    return res.data.data
  },

  async login(body: LoginBody): Promise<User> {
    await getCsrfCookie()
    const res = await http.post<ResponseBody<operations['auth.login'], 200>>('/api/login', body)
    return res.data.data
  },

  async logout(): Promise<void> {
    await http.post('/api/logout')
  },

  async user(): Promise<User> {
    const res = await http.get<ResponseBody<operations['auth.me'], 200>>('/api/user')
    return res.data.data
  },
}

export const monitors = {
  async list(page = 1): Promise<MonitorPage> {
    const res = await http.get<MonitorPage>('/api/monitors', { params: { page } })
    return res.data
  },

  async show(id: number): Promise<Monitor> {
    const res = await http.get<ResponseBody<operations['monitor.show'], 200>>(
      `/api/monitors/${id}`,
    )
    return res.data.data
  },

  async store(body: MonitorStoreBody): Promise<Monitor> {
    const res = await http.post<ResponseBody<operations['monitor.store'], 201>>(
      '/api/monitors',
      body,
    )
    return res.data.data
  },

  async update(id: number, body: MonitorUpdateBody): Promise<Monitor> {
    const res = await http.patch<ResponseBody<operations['monitor.update'], 200>>(
      `/api/monitors/${id}`,
      body,
    )
    return res.data.data
  },

  async destroy(id: number): Promise<void> {
    await http.delete(`/api/monitors/${id}`)
  },
}

export const alertChannels = {
  async list(monitorId: number): Promise<AlertChannel[]> {
    const res = await http.get<ResponseBody<operations['alertChannels.index'], 200>>(
      `/api/monitors/${monitorId}/alert-channels`,
    )
    return res.data.data
  },

  async store(monitorId: number, body: AlertChannelStoreBody): Promise<AlertChannel> {
    const res = await http.post<ResponseBody<operations['alertChannels.store'], 201>>(
      `/api/monitors/${monitorId}/alert-channels`,
      body,
    )
    return res.data.data
  },

  async update(
    monitorId: number,
    channelId: number,
    body: AlertChannelUpdateBody,
  ): Promise<AlertChannel> {
    const res = await http.patch<ResponseBody<operations['alertChannels.update'], 200>>(
      `/api/monitors/${monitorId}/alert-channels/${channelId}`,
      body,
    )
    return res.data.data
  },

  async destroy(monitorId: number, channelId: number): Promise<void> {
    await http.delete(`/api/monitors/${monitorId}/alert-channels/${channelId}`)
  },
}
