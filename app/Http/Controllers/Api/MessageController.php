<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function conversations(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $conversations = Conversation::where('user_one_id', $userId)
            ->orWhere('user_two_id', $userId)
            ->with(['userOne:id,name,avatar_url', 'userTwo:id,name,avatar_url'])
            ->latest('last_message_at')
            ->paginate(20);

        return response()->json($conversations);
    }

    public function conversation(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        if ($me->id === $user->id) {
            return response()->json(['message' => 'Cannot start a conversation with yourself.'], 422);
        }
        if (($user->privacy_settings['allowDM'] ?? false) !== true) {
            return response()->json(['message' => 'This user is not accepting direct messages.'], 403);
        }

        $low = min($me->id, $user->id);
        $high = max($me->id, $user->id);
        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $low, 'user_two_id' => $high]
        );

        return response()->json(['conversation' => $conversation]);
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $messages = $conversation->messages()
            ->with('sender:id,name,avatar_url')
            ->latest()
            ->paginate(30);

        return response()->json($messages);
    }

    public function send(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $request->validate(['body' => 'required|string|max:2000']);

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $request->body,
        ]);
        $conversation->update(['last_message_at' => now()]);

        return response()->json(['message' => $message->load('sender:id,name,avatar_url')], 201);
    }

    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        $userId = $request->user()->id;
        abort_unless(
            $conversation->user_one_id === $userId || $conversation->user_two_id === $userId,
            403,
            'Forbidden.'
        );
    }
}
