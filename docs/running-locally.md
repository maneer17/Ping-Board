# Running locally

## Queue worker

Checks are dispatched to a queue job (`CheckMonitorJob`) rather than run inline. A worker must be running to process them:

```
cd api && php artisan queue:work
```

Alerts (`SendAlertJob`, webhook/email delivery on monitor state change) run on a separate `alerts` queue, so a slow or retrying webhook delivery can't delay check scheduling. Run a dedicated worker for it:

```
cd api && php artisan queue:work --queue=alerts
```

## Scheduler

`monitors:dispatch-due` finds every monitor due for a check and dispatches a `CheckMonitorJob` for each. It's registered in `routes/console.php` to run every minute. For local development, run Laravel's scheduler runner, which stays up and fires due commands on its own:

```
cd api && php artisan schedule:work
```

## Production

In production, don't run `schedule:work` — instead add a single cron entry that invokes Laravel's scheduler once a minute, and let it decide what's due:

```
* * * * * cd /path/to/api && php artisan schedule:run >> /dev/null 2>&1
```

## Cache store

`CheckMonitorJob` implements `ShouldBeUnique`, which needs a cache driver supporting atomic locks (`database`, `redis`, `memcached`, or Laravel's `array` driver in tests). `file` and `array`-in-production do not support this reliably. This project's `.env` sets:

```
QUEUE_CONNECTION=database
CACHE_STORE=database
```

Both work out of the box with the `database` driver's `cache_locks` table (created by the default Laravel migrations).

## API documentation

Scramble generates an OpenAPI spec from the codebase. The interactive docs UI is available at:

```
http://localhost:8000/docs/api
```

The JSON spec endpoint is at `http://localhost:8000/docs/api.json`. To export a static copy:

```
cd api && php artisan scramble:export --path=../docs/openapi.json
```
