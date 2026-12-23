import type { components, operations } from '../api/schema'

export type User = components['schemas']['UserResource']
export type Monitor = components['schemas']['MonitorResource']
export type AlertChannel = components['schemas']['AlertChannelResource']

export type LoginBody = components['schemas']['LoginRequest']
export type RegisterBody = components['schemas']['RegisterRequest']
export type MonitorStoreBody = components['schemas']['StoreMonitorRequest']
export type MonitorUpdateBody = components['schemas']['UpdateMonitorRequest']
export type AlertChannelStoreBody = components['schemas']['StoreAlertChannelRequest']
export type AlertChannelUpdateBody = components['schemas']['UpdateAlertChannelRequest']

// Resolves to a visible error type (not `never`) when the spec has no JSON body
// for the given status code, so a spec change fails at the use site.
type MissingResponseBody = { readonly error: 'response body missing from OpenAPI spec' }

export type ResponseBody<Op, Code extends number> = Op extends { responses: infer R }
  ? Code extends keyof R
    ? R[Code] extends { content: { 'application/json': infer B } }
      ? B
      : MissingResponseBody
    : MissingResponseBody
  : MissingResponseBody

export type MonitorPage = ResponseBody<operations['monitor.index'], 200>
