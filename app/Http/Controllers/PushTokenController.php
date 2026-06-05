<?php

namespace App\Http\Controllers;

use App\Models\PushToken;
use Illuminate\Http\Request;

class PushTokenController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
        ]);
        $token = $request->input('token');
        $user = auth('api_mobile')->user();
        $user->pushTokens()->firstOrCreate(['token' => $token, 'user_id' => $user->id]);

        return response()->json(['message' => 'Push token saved successfully']);
    }
}
