<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotFoundLog;
use Illuminate\Http\Request;

class NotFoundController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(NotFoundLog::query()->orderByDesc('hits')->orderByDesc('last_seen_at')->paginate(25));
    }

    public function destroy(string $id)
    {
        NotFoundLog::findOrFail($id)->delete();

        return response()->noContent();
    }

    public function clear()
    {
        NotFoundLog::query()->delete();

        return response()->noContent();
    }
}
