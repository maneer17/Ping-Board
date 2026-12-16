# PingBoard spec

## Purpose
Users add URLs to monitor. The system checks them on a schedule, records results, alerts the user when a site goes down or recovers, and shows a public status page.

## Architecture
- api/: Laravel 13 JSON API (PHP 8.3+), Sanctum cookie authentication for the first-party SPA
- web/: React + TypeScript + Vite SPA using React Router and TanStack Query, talking to /api
- docs/api.md is the contract between the two. Any API change starts by editing that file.

## Users
- Registered user: owns monitors, alert channels and one status page.
- Public visitor: can view a status page only.

## Monitors
- Fields: name (max 100), url (http or https, max 2048), interval_minutes (1, 5 or 10), expected_status (100 to 599, default 200), is_public (default false), state (unknown, up, down).
- A new monitor starts in state "unknown" and is checked as soon as the scheduler next runs.
- A user can only see and manage their own monitors.

## Checks
- A check records status_code, response_time_ms, error and checked_at.
- Timeout per check: 10 seconds. A timeout or connection error counts as a failure and stores an error message.
- A check succeeds when the status code equals expected_status.
- Redirects are not followed; the first response is judged.
- Checks older than 30 days are pruned daily.

## State and incidents
- State transitions:
  - unknown + 1 success → UP (no incident is created).
  - unknown + 1 failure → DOWN (opens an incident).
  - UP → DOWN requires 2 consecutive failures.
  - DOWN → UP on 1 success.
- A new monitor has no history, so we report what we see immediately instead of waiting a full interval.
- An incident starts when a monitor goes DOWN and ends when it goes UP.
- Alerts fire only on state change: one when going DOWN, one when recovering. No alert on the unknown to up transition.

## Alert channels
- Each monitor can have multiple alert channels (webhook or email). A channel can be deactivated without deleting it (is_active).
- Alerts fire on state transitions: up→down, down→up, unknown→down. unknown→up does not fire alerts (a new monitor's first success is expected, not news).
- Webhook URLs are SSRF-validated both when the channel is created and again at delivery time, since DNS can change in between.
- Failed deliveries are retried, up to 3 attempts, with backoff [30s, 120s].

## Status page
- Each user has a status page identified by a unique status_slug (generated at registration) and an editable status_title.
- The public endpoint is unauthenticated and read-only. It returns only monitors with is_public = true.
- It exposes name, state and last_checked_at only. The monitored URL is never exposed.
- Overall status: operational (all public monitors up), partial_outage (some down), major_outage (all down), unknown (no public monitors, or none checked yet).

## Security
- Users can make the server request arbitrary URLs, so SSRF protection is required: reject URLs whose host resolves to loopback, private, link-local or otherwise reserved addresses, both when the monitor is saved and again at check time.
- Login is rate limited. The public status endpoint is rate limited.
- Login failures never reveal whether an email exists.
- A user requesting another user's resource gets 404, not 403, so existence is not leaked.

## Non-functional
- No two checks for the same monitor run at the same time, and a slow check never causes a duplicate dispatch.
- API errors use Laravel's standard JSON format.

## Out of scope
Teams, billing, multiple regions, SMS alerts, custom domains, pausing monitors, following redirects.