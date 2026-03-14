<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Client::paginate(20));
    }

    public function show(Client $client): JsonResponse
    {
        $client->load(['transactions' => function ($query) {
            $query->with('gateway')->latest();
        }]);

        return response()->json($client);
    }
}
