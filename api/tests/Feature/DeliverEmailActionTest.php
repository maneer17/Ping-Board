<?php

use App\Actions\Alerts\DeliverEmailAction;
use App\Enums\MonitorState;
use App\Mail\MonitorStateChangedMail;
use App\Models\AlertChannel;
use App\Models\Monitor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

it('sends MonitorStateChangedMail to the channel target', function (): void {
    Mail::fake();

    $monitor = Monitor::factory()->create([
        'name' => 'My API',
        'url' => 'https://93.184.216.34/health',
    ]);
    $channel = AlertChannel::factory()->for($monitor)->create([
        'type' => 'email',
        'target' => 'alerts@example.com',
    ]);

    app(DeliverEmailAction::class)->execute(
        $channel,
        $monitor,
        MonitorState::Up,
        MonitorState::Down,
        Carbon::parse('2026-12-07 10:00:00')
    );

    Mail::assertSent(MonitorStateChangedMail::class, function ($mail) use ($monitor) {
        return $mail->hasTo('alerts@example.com')
            && $mail->monitor->is($monitor)
            && $mail->previousState === MonitorState::Up
            && $mail->nextState === MonitorState::Down;
    });
});

it('sets the subject using the monitor name and new state', function (): void {
    Mail::fake();

    $monitor = Monitor::factory()->create(['name' => 'My API']);
    $channel = AlertChannel::factory()->for($monitor)->create([
        'type' => 'email',
        'target' => 'alerts@example.com',
    ]);

    $mailable = new MonitorStateChangedMail($monitor, MonitorState::Up, MonitorState::Down, Carbon::now());

    expect($mailable->envelope()->subject)->toBe('Monitor My API is down');
});
