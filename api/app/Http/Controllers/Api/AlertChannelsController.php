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
    public function index(Request $request, int $monitor): AnonymousResourceCollection
    {
        $found = $this->findOwned($request, $monitor, 'view');

        return AlertChannelResource::collection($found->alertChannels()->get());
    }

    public function store(StoreAlertChannelRequest $request, int $monitor): JsonResponse
    {
        $found = $this->findOwned($request, $monitor, 'update');

        $channel = $found->alertChannels()->create($request->validated())->refresh();

        return (new AlertChannelResource($channel))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateAlertChannelRequest $request, int $monitor, int $alertChannel): AlertChannelResource
    {
        $found = $this->findOwned($request, $monitor, 'update');

        $channel = $found->alertChannels()->findOrFail($alertChannel);
        $channel->update($request->validated());

        return new AlertChannelResource($channel);
    }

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
