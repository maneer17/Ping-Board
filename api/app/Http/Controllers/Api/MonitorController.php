<?php

namespace App\Http\Controllers\Api;

use App\Actions\Monitors\CreateMonitorAction;
use App\Actions\Monitors\UpdateMonitorAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitors\StoreMonitorRequest;
use App\Http\Requests\Monitors\UpdateMonitorRequest;
use App\Http\Resources\MonitorResource;
use App\Models\Monitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MonitorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return MonitorResource::collection(
            $request->user()->monitors()->latest()->latest('id')->paginate(20)
        );
    }

    public function store(StoreMonitorRequest $request, CreateMonitorAction $action): JsonResponse
    {
        $monitor = $action->execute($request->user(), $request->validated());

        return (new MonitorResource($monitor))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $monitor): MonitorResource
    {
        return new MonitorResource($this->findOwned($request, $monitor, 'view'));
    }

    public function update(UpdateMonitorRequest $request, UpdateMonitorAction $action, int $monitor): MonitorResource
    {
        $found = $this->findOwned($request, $monitor, 'update');

        return new MonitorResource($action->execute($found, $request->validated()));
    }

    public function destroy(Request $request, int $monitor): Response
    {
        $this->findOwned($request, $monitor, 'delete')->delete();

        return response()->noContent();
    }

    private function findOwned(Request $request, int $id, string $ability): Monitor
    {
        $monitor = $request->user()->monitors()->findOrFail($id);

        Gate::authorize($ability, $monitor);

        return $monitor;
    }
}
