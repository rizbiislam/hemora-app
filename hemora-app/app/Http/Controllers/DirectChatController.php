<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\DirectChat;
use App\Models\DirectMessage;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Private 1-on-1 owner/receiver chat with automatic retention expiry and RLS enforcement.
 */
class DirectChatController extends Controller
{
    public function index(Request $request): View
    {
        DirectChat::purgeExpired();

        $user = $request->user();
        $retentionDays = SiteSetting::getInt('chat_retention_days', 1, 30);

        $chats = DirectChat::query()
            ->visibleTo($user)
            ->with(['owner:id,name,role', 'participant:id,name,role'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20);

        $contactsQuery = User::query()
            ->where('id', '!=', $user->id)
            ->where('account_status', 'active')
            ->orderBy('role')
            ->orderBy('name');

        if ($user->role === 'public') {
            $contactsQuery->whereIn('role', ['admin', 'coordinator']);
        }

        $contacts = $contactsQuery->get(['id', 'name', 'role', 'city']);

        return view('chats.index', compact('chats', 'contacts', 'retentionDays'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
            'subject' => ['nullable', 'string', 'max:120'],
        ]);

        $recipient = User::query()->findOrFail($validated['recipient_id']);
        abort_if($recipient->id === $user->id || $recipient->account_status !== 'active', 422);

        if ($user->role === 'public' && ! in_array($recipient->role, ['admin', 'coordinator'], true)) {
            abort(403, 'Public members can start direct chats with administrators or coordinators.');
        }

        [$ownerId, $participantId] = $user->id < $recipient->id
            ? [$user->id, $recipient->id]
            : [$recipient->id, $user->id];

        $retentionDays = SiteSetting::getInt('chat_retention_days', 1, 30);

        $chat = DirectChat::query()->firstOrCreate(
            ['owner_id' => $ownerId, 'participant_id' => $participantId],
            [
                'subject' => $validated['subject'] ?: 'Direct support chat',
                'expires_at' => now()->addDays($retentionDays),
            ]
        );

        return redirect()->route('chats.show', $chat);
    }

    public function show(Request $request, DirectChat $directChat): View
    {
        $this->authorize('view', $directChat);
        DirectChat::purgeExpired();

        $directChat->load(['owner:id,name,role', 'participant:id,name,role']);
        $messages = $directChat->messages()->with('sender:id,name,role')->get();
        $retentionDays = SiteSetting::getInt('chat_retention_days', 1, 30);

        return view('chats.show', compact('directChat', 'messages', 'retentionDays'));
    }

    public function messagesJson(Request $request, DirectChat $directChat): JsonResponse
    {
        $this->authorize('view', $directChat);
        DirectChat::purgeExpired();

        $afterId = max(0, (int) $request->query('after_id', 0));
        $messages = $directChat->messages()
            ->with('sender:id,name,role')
            ->where('id', '>', $afterId)
            ->get()
            ->map(static fn (DirectMessage $msg): array => [
                'id' => $msg->id,
                'sender_id' => $msg->sender_id,
                'sender_name' => $msg->sender->name,
                'sender_role' => ucfirst($msg->sender->role),
                'body' => $msg->body,
                'created_at' => $msg->created_at?->format('M j, g:i a') ?? '',
                'is_own' => $msg->sender_id === $request->user()->id,
            ]);

        return response()->json([
            'messages' => $messages,
            'expires_at' => $directChat->expires_at?->diffForHumans(),
        ]);
    }

    public function sendMessage(Request $request, DirectChat $directChat): RedirectResponse|JsonResponse
    {
        $this->authorize('sendMessage', $directChat);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $retentionDays = SiteSetting::getInt('chat_retention_days', 1, 30);
        $expiresAt = now()->addDays($retentionDays);

        $message = DB::transaction(function () use ($directChat, $request, $validated, $expiresAt): DirectMessage {
            $msg = DirectMessage::query()->create([
                'direct_chat_id' => $directChat->id,
                'sender_id' => $request->user()->id,
                'body' => $validated['body'],
                'is_encrypted' => false,
                'expires_at' => $expiresAt,
            ]);

            $directChat->update([
                'last_message_at' => now(),
                'expires_at' => $expiresAt,
            ]);

            return $msg;
        });

        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'chat.message.sent',
            'subject_type' => DirectChat::class,
            'subject_id' => $directChat->id,
            'created_at' => now(),
        ]);

        if ($request->expectsJson()) {
            $message->load('sender:id,name,role');

            return response()->json([
                'message' => [
                    'id' => $message->id,
                    'sender_id' => $message->sender_id,
                    'sender_name' => $message->sender->name,
                    'sender_role' => ucfirst($message->sender->role),
                    'body' => $message->body,
                    'created_at' => $message->created_at?->format('M j, g:i a') ?? '',
                    'is_own' => true,
                ],
            ], 201);
        }

        return back()->with('status', 'Message sent.');
    }
}
