<?php

namespace App\Mail;

use App\Enums\MonitorState;
use App\Models\Monitor;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class MonitorStateChangedMail extends Mailable
{
    public function __construct(
        public Monitor $monitor,
        public MonitorState $previousState,
        public MonitorState $nextState,
        public CarbonInterface $transitionedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Monitor {$this->monitor->name} is {$this->nextState->value}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.monitor-state-changed',
        );
    }
}
