<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ChatSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ChatController extends Controller
{
    /**
     * Get or create a chat session for the current visitor, then return messages.
     */
    public function messages(Request $request): JsonResponse
    {
        $response = $this->rust()->postJson('/internal/chat/sessions/ensure', [
            'session_id' => $request->session()->get('chat_session_id'),
            'customer_name' => $this->customerName($request),
            'user_id' => auth()->id(),
        ]);

        if (! $response->successful()) {
            return response()->json(['success' => false, 'message' => 'Chat service is unavailable.'], 503);
        }

        $data = $response->json();

        $sessionId = (string) ($data['session_id'] ?? '');
        if ($sessionId !== '') {
            $request->session()->put('chat_session_id', $sessionId);
        }

        return response()->json([
            'session_id' => $data['session_id'] ?? '',
            'messages' => $data['messages'] ?? [],
        ]);
    }

    /**
     * Store a new message from the customer.
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
            'customer_name' => 'nullable|string|max:100',
        ]);

        $sessionResponse = $this->rust()->postJson('/internal/chat/sessions/ensure', [
            'session_id' => $request->session()->get('chat_session_id'),
            'customer_name' => $this->customerName($request),
            'user_id' => auth()->id(),
        ]);

        if (! $sessionResponse->successful()) {
            return response()->json(['success' => false, 'message' => 'Chat service is unavailable.'], 503);
        }

        $sessionId = (string) $sessionResponse->json('session_id');

        $messageResponse = $this->rust()
            ->postJson("/internal/chat/sessions/{$sessionId}/messages", [
                'message' => $validated['message'],
                'is_admin' => false,
                'user_id' => auth()->id(),
            ]);

        if (! $messageResponse->successful()) {
            return response()->json(['success' => false, 'message' => 'Gagal mengirim pesan chat.'], 502);
        }

        $message = $messageResponse->json('message') ?? [];

        ActivityLog::record('send_chat', 'Mengirim pesan chat.', ChatSession::find($sessionId), ['message' => $validated['message']]);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message['id'] ?? null,
                'message' => $validated['message'],
                'is_admin' => false,
                'created_at' => $message['created_at'] ?? now()->format('H:i'),
            ],
        ]);
    }

    private function rust()
    {
        return Http::baseUrl((string) config('rust.base_url'))
            ->timeout((int) config('rust.timeout'));
    }

    private function customerName(Request $request): string
    {
        if (auth()->check()) {
            return (string) auth()->user()->name;
        }

        $name = trim((string) ($request->input('customer_name') ?? ''));

        return $name !== '' ? $name : 'Pengunjung';
    }
}
