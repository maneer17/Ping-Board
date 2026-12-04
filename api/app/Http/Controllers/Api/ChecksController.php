<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CheckResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ChecksController extends Controller
{
    public function index(Request $request, int $monitor): AnonymousResourceCollection
    {
        $found = $request->user()->monitors()->findOrFail($monitor);

        Gate::authorize('view', $found);

        return CheckResource::collection(
            $found->checks()->latest('checked_at')->latest('id')->paginate(50)
        );
    }
}
