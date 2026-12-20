<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $conversations = ChatConversation::query()
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('sender_type', 'visitor')->whereNull('read_at')])
            ->with(['messages' => fn ($q) => $q->latest('id')->limit(1)])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->orderByDesc('last_message_at')
            ->limit(100)
            ->get();

        return response()->json(['data' => $conversations]);
    }

    public function messages(ChatConversation $conversation, Request $request): JsonResponse
    {
        $after = (int) $request->integer('after');
        $messages = $conversation->messages()
            ->when($after > 0, fn ($q) => $q->where('id', '>', $after))
            ->orderBy('id')
            ->limit(100)
            ->get();

        $conversation->messages()
            ->where('sender_type', 'visitor')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['messages' => $messages]);
    }

    public function reply(ChatConversation $conversation, Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'not_regex:/^\s*$/', 'max:2000'],
        ]);

        $message = $conversation->messages()->create([
            'admin_id' => $request->user()->id,
            'sender_type' => 'admin',
            'body' => trim($data['message']),
        ]);
        $conversation->update([
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        return response()->json(['message' => $message], 201);
    }

    public function close(ChatConversation $conversation): JsonResponse
    {
        $conversation->update(['status' => 'closed']);

        return response()->json(['conversation' => $conversation->fresh()]);
    }
}
