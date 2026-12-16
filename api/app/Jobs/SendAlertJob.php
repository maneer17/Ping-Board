<?php

namespace App\Jobs;

use App\Actions\Alerts\DeliverEmailAction;
use App\Actions\Alerts\DeliverWebhookAction;
use App\Enums\AlertChannelType;
use App\Enums\MonitorState;
use App\Models\AlertChannel;
use App\Models\Monitor;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendAlertJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public int $timeout = 15;

    public function __construct(
        public AlertChannel $channel,
        public Monitor $monitor,
        public MonitorState $previousState,
        public MonitorState $nextState,
        public CarbonInterface $transitionedAt,
    ) {
        $this->onQueue('alerts');
    }

    public function handle(DeliverWebhookAction $webhook, DeliverEmailAction $email): void
    {
        match ($this->channel->type) {
            AlertChannelType::Webhook => $webhook->execute(
                $this->channel, $this->monitor, $this->previousState, $this->nextState, $this->transitionedAt
            ),
            AlertChannelType::Email => $email->execute(
                $this->channel, $this->monitor, $this->previousState, $this->nextState, $this->transitionedAt
            ),
        };
    }
}
