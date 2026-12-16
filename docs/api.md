# PingBoard API contract

Base path: /api. All requests and responses are JSON. Field names are snake_case. Timestamps are ISO 8601 in UTC. Ids are integers.

## Authentication
Sanctum SPA cookie auth. Before logging in, the client calls GET /sanctum/csrf-cookie (204), then sends the XSRF-TOKEN cookie value in the X-XSRF-TOKEN header on every state-changing request. Every endpoint below needs authentication unless marked public.

## Conventions
- Single resource: { "data": { ... } }
- List: { "data": [ ... ], "links": { ... }, "meta": { ... } } (standard Laravel pagination, 20 per page unless stated)
- No content: 204 with an empty body
- Errors:
  - 401 { "message": "Unauthenticated." }
  - 403 { "message": "..." }
  - 404 { "message": "..." }
  - 419 { "message": "CSRF token mismatch." }
  - 422 { "message": "...", "errors": { "field": ["..."] } }
  - 429 { "message": "Too Many Attempts." }
- Another user's resource always returns 404.

## Resources

### User
{ "id": 1, "name": "Maneer", "email": "m@example.com", "status_slug": "maneer-k3x9a2", "status_title": "Maneer's services", "created_at": "2026-11-27T12:00:00Z" }

### Monitor
{ "id": 1, "name": "Main site", "url": "https://example.com", "interval_minutes": 5, "expected_status": 200, "is_public": false, "state": "up", "last_checked_at": "2026-11-27T12:05:00Z", "next_check_at": "2026-11-27T12:10:00Z", "created_at": "...", "updated_at": "..." }
state is one of: unknown, up, down. last_checked_at is null before the first check.

### Check
{ "id": 10, "status_code": 200, "response_time_ms": 143, "error": null, "checked_at": "2026-11-27T12:05:00Z" }
status_code is null when the request failed; error then holds a short message.

### Incident
{ "id": 3, "started_at": "2026-11-27T11:00:00Z", "resolved_at": "2026-11-27T11:12:00Z", "duration_seconds": 720 }
resolved_at and duration_seconds are null while the incident is ongoing.

### Alert channel
{ "id": 2, "type": "webhook", "target": "https://hooks.example.com/x", "is_active": true, "created_at": "...", "updated_at": "..." }
type is one of: email, webhook. Alert channels belong to a monitor, not directly to the user.

## Endpoints

### Auth
| Method | Path | Body | Success | Errors |
|---|---|---|---|---|
| GET | /sanctum/csrf-cookie | none | 204 | |
| POST | /api/register | name, email, password, password_confirmation | 201 User (user is logged in) | 422 |
| POST | /api/login | email, password | 200 User | 422 (generic credentials message), 429 |
| POST | /api/logout | none | 204 | 401 |
| GET | /api/user | none | 200 User | 401 |

### Monitors
| Method | Path | Body | Success | Errors |
|---|---|---|---|---|
| GET | /api/monitors | none | 200 list of Monitor, newest first | 401 |
| POST | /api/monitors | name, url, interval_minutes, expected_status (optional), is_public (optional) | 201 Monitor | 401, 422 |
| GET | /api/monitors/{id} | none | 200 Monitor | 401, 404 |
| PATCH | /api/monitors/{id} | any of the create fields | 200 Monitor | 401, 404, 422 |
| DELETE | /api/monitors/{id} | none | 204 | 401, 404 |
| GET | /api/monitors/{id}/checks | none (50 per page, newest first) | 200 list of Check | 401, 404 |
| GET | /api/monitors/{id}/incidents | none | 200 list of Incident, newest first | 401, 404 |

422 on url means: not http or https, too long, or its host resolves to a reserved address.

### Alert channels
| Method | Path | Body | Success | Errors |
|---|---|---|---|---|
| GET | /api/monitors/{id}/alert-channels | none | 200 list of Alert channel | 401, 404 |
| POST | /api/monitors/{id}/alert-channels | type, target (email address, or http(s) URL for webhook) | 201 Alert channel | 401, 404, 422 |
| PATCH | /api/monitors/{id}/alert-channels/{channel\_id} | target (optional), is\_active (optional) | 200 Alert channel | 401, 404, 422 |
| DELETE | /api/monitors/{id}/alert-channels/{channel\_id} | none | 204 | 401, 404 |

422 on target means: not a valid email (type=email), or not http/https, too long, or resolves to a reserved address (type=webhook).

### Status page
| Method | Path | Body | Success | Errors |
|---|---|---|---|---|
| GET | /api/status-page | none | 200 { "data": { "status_slug": "...", "status_title": "..." } } | 401 |
| PATCH | /api/status-page | status_title, status_slug (both optional; slug unique, lowercase letters, digits and hyphens) | 200 same shape | 401, 422 |
| GET | /api/status/{slug} (public, no auth) | none | 200 (below) | 404, 429 |

Public status response:
{ "data": { "title": "Maneer's services", "overall": "operational", "monitors": [ { "name": "Main site", "state": "up", "last_checked_at": "2026-11-27T12:05:00Z" } ] } }
overall is one of: operational, partial_outage, major_outage, unknown.