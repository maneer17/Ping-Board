<?php

use Illuminate\Console\Scheduling\Schedule;

it('registers monitors:dispatch-due to run every minute without overlapping', function (): void {
    $schedule = app(Schedule::class);

    $event = collect($schedule->events())
        ->first(fn ($event) => str_contains($event->command ?? '', 'monitors:dispatch-due'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
