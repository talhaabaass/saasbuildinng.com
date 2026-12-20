<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'message' => ['required', 'string', 'not_regex:/^\s*$/', 'max:2000'],
        ]);

        $conversation = ChatConversation::create([
            'public_token' => Str::random(64),
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'ip' => $request->ip(),
            'last_message_at' => now(),
        ]);

        $message = $conversation->messages()->create([
            'sender_type' => 'visitor',
            'body' => trim($data['message']),
        ]);

        return response()->json([
            'token' => $conversation->public_token,
            'conversation_id' => $conversation->id,
            'message' => $message,
        ], 201);
    }

    public function messages(Request $request, string $token): JsonResponse
    {
        $conversation = $this->conversation($token);
        $after = (int) $request->integer('after');

        $messages = $conversation->messages()
            ->when($after > 0, fn ($q) => $q->where('id', '>', $after))
            ->orderBy('id')
            ->limit(100)
            ->get();

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request, string $token): JsonResponse
    {
        $conversation = $this->conversation($token);
        $data = $request->validate([
            'message' => ['required', 'string', 'not_regex:/^\s*$/', 'max:2000'],
        ]);

        $message = $conversation->messages()->create([
            'sender_type' => 'visitor',
            'body' => trim($data['message']),
        ]);
        $conversation->update([
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        return response()->json(['message' => $message], 201);
    }

    private function conversation(string $token): ChatConversation
    {
        return ChatConversation::where('public_token', $token)->firstOrFail();
    }
}
