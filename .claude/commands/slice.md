Implement the slice: $ARGUMENTS

1. Read CLAUDE.md, docs/spec.md and docs/api.md.
2. Propose a short plan (files to create or change, tests to write, any API contract questions) and wait for my approval before editing anything.
3. For backend work: write failing Pest tests first and show me they fail for the right reason.
4. Implement until cd api && php artisan test is green.
5. If any frontend file changed, run cd web && npm run lint && npm run build and fix errors.
6. If any UI flow changed, write or update a Playwright test in e2e/ and run it.
7. Run cd api && ./vendor/bin/pint --dirty --format agent.
8. Summarize the diff, list anything risky or any assumption you made.