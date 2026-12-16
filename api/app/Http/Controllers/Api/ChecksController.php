<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CheckResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ChecksController extends Controller
{
    /**
     * List a monitor's checks, newest first.
     *
     * Another user's monitor returns 404, not 403.
     */
    public function index(Request $request, int $monitor): AnonymousResourceCollection
    {
        $found = $request->user()->monitors()->findOrFail($monitor);

        Gate::authorize('view', $found);

        return CheckResource::collection(
            $found->checks()->latest('checked_at')->latest('id')->paginate(50)
        );
    }
}
