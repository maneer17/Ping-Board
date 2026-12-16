<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\IncidentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class IncidentsController extends Controller
{
    /**
     * List a monitor's incidents, newest first.
     *
     * Another user's monitor returns 404, not 403.
     */
    public function index(Request $request, int $monitor): AnonymousResourceCollection
    {
        $found = $request->user()->monitors()->findOrFail($monitor);

        Gate::authorize('view', $found);

        return IncidentResource::collection(
            $found->incidents()->latest('started_at')->latest('id')->paginate(50)
        );
    }
}
