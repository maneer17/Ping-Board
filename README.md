# PingBoard

Uptime monitoring app that tracks URL availability, detects outages, and sends alerts through webhooks and email.

## Stack

- **Backend:** Laravel 13, PHP 8.3, PostgreSQL, Redis
- **Frontend:** React 19, TypeScript, TanStack Query, Tailwind CSS
- **Auth:** Sanctum SPA (cookie-based)

## Features

- Monitor URLs with configurable check intervals (1, 5, 10 min)
- State machine tracking: unknown → up / down with asymmetric thresholds
- Alert channels: HMAC-signed webhooks and email notifications
- Live dashboard with auto-refresh
- SSRF protection and DNS rebinding prevention
- Queue-based health checks with auto-disable after repeated failures
