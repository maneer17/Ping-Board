# PingBoard

Uptime monitor with public status pages.
Repo layout: api/ (Laravel 13, PHP 8.3+, JSON API only), web/ (React + TypeScript + Vite + TanStack Query), e2e/ (Playwright), docs/.
Database: PostgreSQL. Queue and cache: Redis. Backend tests: Pest, run against PostgreSQL (pingboard_test), not SQLite.

## Commands
Backend (run inside api/):
- Test: php artisan test
- Format: ./vendor/bin/pint --dirty --format agent
- Serve: php artisan serve
- Queue worker: php artisan queue:work

Frontend (run inside web/):
- Dev: npm run dev
- Build and type check: npm run build

E2E (run inside e2e/):
- Test: npx playwright test

## Backend rules
- Business logic lives in app/Actions, controllers stay thin
- Always return API Resources, never raw models or bare arrays
- All routes in routes/api.php under /api, protected routes use auth:sanctum
- Sanctum SPA cookie auth only, no API tokens for the frontend
- Check config/sanctum.php's stateful list before changing auth config; localhost:5173 must be in it
- Never edit existing migrations; add new ones
- Every query scoped to the authenticated user
- Never return response()->json(...) manually for errors; throw the matching exception (ValidationException, AuthenticationException, ModelNotFoundException, etc.) and let Laravel's exception handling render it. Customize rendering globally in bootstrap/app.php's withExceptions(), never per-controller, never with a custom trait.
- Every response follows docs/api.md's envelope exactly: single resources via an API Resource, lists with Laravel's standard pagination (data/links/meta), errors in the exact shape docs/api.md defines for that status code. Never deviate from the contract without updating docs/api.md first.
- Database credentials, including test credentials, never go in phpunit.xml. Use .env.testing (gitignored).

## Testing rules
- Write failing Pest tests first
- Use Http::fake, Queue::fake, Notification::fake, Carbon::setTestNow
- Every endpoint needs a test that another user gets 403/404
- Do not weaken or delete existing tests to make them pass
- Test the exact JSON structure of responses, not just status codes

## Frontend rules
- TypeScript strict; no any
- API types in web/src/types mirror API Resources exactly
- All requests through one axios client with withCredentials and withXSRFToken enabled

## Working rules
- Ask before adding any package
- One slice per session, small diffs
- Ask instead of guessing when requirements are unclear

## Review
After every slice is implemented and tests pass, invoke the code-reviewer subagent on `git diff` before presenting the summary to the user.