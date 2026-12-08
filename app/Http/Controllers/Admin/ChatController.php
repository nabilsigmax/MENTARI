<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Display all chat sessions for the admin.
     */
    public function index(): View
    {
        $response = $this->rust()->get('/internal/chat/sessions', ['page' => 1, 'per_page' => 20]);

        if (! $response->successful()) {
            abort(503, 'Chat service is unavailable.');
        }

        $payload = $response->json();
        $sessions = collect($payload['data'] ?? [])->map(function (array $session) {
            $lastMessage = $session['last_message'] ?? null;

            return (object) [
                'id' => (int) $session['id'],
                'customer_name' => $session['customer_name'],
                'user_id' => $session['user_id'],
                'messages_count' => (int) ($session['messages_count'] ?? 0),
                'messages' => $lastMessage !== null
                    ? collect([(object) ['message' => $lastMessage]])
                    : collect(),
                'updated_at' => $session['updated_at'] ? Carbon::parse($session['updated_at']) : null,
            ];
        });

        return view('admin.chat.index', [
            'sessions' => LengthAwarePaginator::make(
                $sessions->values(),
                (int) ($payload['meta']['total'] ?? $sessions->count()),
                (int) ($payload['meta']['per_page'] ?? 20),
                (int) ($payload['meta']['current_page'] ?? 1),
            ),
        ]);
    }

    /**
     * Show a specific chat session with all messages.
     */
    public function show(ChatSession $chatSession): View
    {
        $response = $this->rust()->get("/internal/chat/sessions/{$chatSession->id}/messages");

        if (! $response->successful()) {
            abort(503, 'Chat service is unavailable.');
        }

        $chatSession->setRelation('messages', collect($response->json('messages') ?? [])->map(function (array $message) {
            return (object) [
                'id' => (int) ($message['id'] ?? 0),
                'message' => $message['message'],
                'is_admin' => (bool) ($message['is_admin'] ?? false),
                'created_at' => isset($message['created_at'])
                    ? Carbon::createFromFormat('H:i', (string) $message['created_at'])
                    : now(),
            ];
        }));

        $sessionsResponse = $this->rust()->get('/internal/chat/sessions');
        $sessions = collect();

        if ($sessionsResponse->successful()) {
            $sessions = collect($sessionsResponse->json('data') ?? [])->map(function (array $session) {
                $lastMessage = $session['last_message'] ?? null;

                return (object) [
                    'id' => (int) $session['id'],
                    'customer_name' => $session['customer_name'],
                    'user_id' => $session['user_id'],
                    'messages_count' => (int) ($session['messages_count'] ?? 0),
                    'messages' => $lastMessage !== null
                        ? collect([(object) ['message' => $lastMessage, 'created_at' => $session['last_message_at']]])
                        : collect(),
                    'updated_at' => $session['updated_at'] ? Carbon::parse($session['updated_at']) : null,
                ];
            });
        }

        return view('admin.chat.show', compact('chatSession', 'sessions'));
    }

    /**
     * Send a reply from admin.
     */
    public function reply(Request $request, ChatSession $chatSession): RedirectResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $response = $this->rust()->postJson("/internal/chat/sessions/{$chatSession->id}/messages", [
            'message' => $validated['message'],
            'is_admin' => true,
            'user_id' => auth()->id(),
        ]);

        if (! $response->successful()) {
            return redirect()
                ->route('admin.chat.index')
                ->with('error', 'Gagal mengirim balasan.');
        }

        return redirect()
            ->route('admin.chat.show', $chatSession)
            ->with('success', 'Pesan berhasil dikirim.');
    }

    /**
     * Delete a chat session and all its messages.
     */
    public function destroy(ChatSession $chatSession): RedirectResponse
    {
        $this->rust()->delete("/internal/chat/sessions/{$chatSession->id}");

        return redirect()
            ->route('admin.chat.index')
            ->with('success', 'Obrolan berhasil dihapus.');
    }

    private function rust()
    {
        return Http::baseUrl((string) config('rust.base_url'))
            ->timeout((int) config('rust.timeout'));
    }
}
