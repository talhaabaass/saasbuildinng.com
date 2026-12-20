<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_and_admin_can_exchange_chat_messages(): void
    {
        $started = $this->postJson('/chat/conversations', [
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'message' => 'Can you help?',
        ])->assertCreated();

        $token = $started->json('token');
        $conversationId = $started->json('conversation_id');

        $this->assertDatabaseHas('chat_conversations', [
            'id' => $conversationId,
            'email' => 'visitor@example.com',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversationId,
            'sender_type' => 'visitor',
            'body' => 'Can you help?',
        ]);

        $this->postJson("/chat/conversations/$token/messages", [
            'message' => 'I need a backlink package.',
        ])->assertCreated();

        $admin = User::factory()->create(['role' => 'support', 'is_active' => true]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/chat/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.id', $conversationId);

        $this->postJson("/api/admin/chat/conversations/$conversationId/reply", [
            'message' => 'Yes, I can help.',
        ])->assertCreated()
            ->assertJsonPath('message.sender_type', 'admin')
            ->assertJsonPath('message.admin_id', $admin->id);

        $this->getJson("/chat/conversations/$token/messages")
            ->assertOk()
            ->assertJsonPath('messages.2.sender_type', 'admin')
            ->assertJsonPath('messages.2.body', 'Yes, I can help.');

    }
}
