<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlertChannels\StoreAlertChannelRequest;
use App\Http\Requests\AlertChannels\UpdateAlertChannelRequest;
use App\Http\Resources\AlertChannelResource;
use App\Models\Monitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AlertChannelsController extends Controller
{
    /**
     * List a monitor's alert channels.
     *
     * Another user's monitor returns 404, not 403.
     */
    public function index(Request $request, int $monitor): AnonymousResourceCollection
    {
        $found = $this->findOwned($request, $monitor, 'view');

        return AlertChannelResource::collection($found->alertChannels()->get());
    }

    /**
     * Create a new alert channel for a monitor.
     *
     * Webhook URLs are validated against SSRF at creation time — private/internal IPs are rejected. Another user's monitor returns 404, not 403.
     */
    public function store(StoreAlertChannelRequest $request, int $monitor): JsonResponse
    {
        $found = $this->findOwned($request, $monitor, 'update');

        $channel = $found->alertChannels()->create($request->validated())->refresh();

        return (new AlertChannelResource($channel))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update an alert channel's target or active status.
     *
     * A webhook target is re-validated against SSRF, since DNS can change between creation and now. Another user's monitor or channel returns 404, not 403.
     */
    public function update(UpdateAlertChannelRequest $request, int $monitor, int $alertChannel): AlertChannelResource
    {
        $found = $this->findOwned($request, $monitor, 'update');

        $channel = $found->alertChannels()->findOrFail($alertChannel);
        $channel->update($request->validated());

        return new AlertChannelResource($channel);
    }

    /**
     * Delete an alert channel.
     *
     * Another user's monitor or channel returns 404, not 403.
     */
    public function destroy(Request $request, int $monitor, int $alertChannel): Response
    {
        $found = $this->findOwned($request, $monitor, 'update');

        $found->alertChannels()->findOrFail($alertChannel)->delete();

        return response()->noContent();
    }

    private function findOwned(Request $request, int $id, string $ability): Monitor
    {
        $monitor = $request->user()->monitors()->findOrFail($id);

        Gate::authorize($ability, $monitor);

        return $monitor;
    }
}
