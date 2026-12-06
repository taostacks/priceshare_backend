<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // ─── Compute trust score (% of rated posts with more confirms than denies) ─
    private function getTrustScore(User $user): ?int
    {
        $rated = $user->posts()
            ->withCount(['confirms', 'denies'])
            ->get()
            ->filter(fn($p) => ($p->confirms_count + $p->denies_count) > 0);

        if ($rated->isEmpty()) return null;

        $confirmed = $rated->filter(fn($p) => $p->confirms_count > $p->denies_count)->count();
        return (int) round(($confirmed / $rated->count()) * 100);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadCount('posts');
        $trustScore = $this->getTrustScore($user);
        return response()->json(['user' => array_merge($user->toArray(), ['trust_score' => $trustScore])]);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'name'       => 'sometimes|string|min:2|max:100',
            'username'   => 'sometimes|string|unique:users,username,' . $request->user()->id,
            'bio'        => 'sometimes|nullable|string|max:300',
            'state'      => 'sometimes|string',
            'occupation' => 'sometimes|nullable|string',
            'gender'     => 'sometimes|nullable|string',
            'dob'        => 'sometimes|nullable|date',
            'visibility' => 'sometimes|in:public,private',
            'language'   => 'sometimes|string|max:10',
            'avatar_url' => 'sometimes|nullable|string|max:500',
        ]);

        $request->user()->update($request->only([
            'name', 'username', 'bio', 'state', 'occupation',
            'gender', 'dob', 'visibility', 'language', 'avatar_url',
        ]));

        return response()->json(['user' => $request->user()->fresh()]);
    }

    public function show(User $user): JsonResponse
    {
        $viewer = request()->user();
        $privacy = $user->privacy_settings ?? [];
        if (($privacy['showProfile'] ?? true) !== true
            && (!$viewer || ($viewer->id !== $user->id && !$viewer->isAdmin()))) {
            return response()->json(['message' => 'This profile is private.'], 403);
        }

        $user->loadCount('posts');
        $trustScore = $this->getTrustScore($user);
        $data = $user->makeHidden(['email', 'phone', 'notification_settings', 'privacy_settings'])->toArray();
        return response()->json(['user' => array_merge($data, ['trust_score' => $trustScore])]);
    }

    public function posts(Request $request, User $user): JsonResponse
    {
        $viewer = $request->user();
        $privacy = $user->privacy_settings ?? [];
        if (($privacy['showProfile'] ?? true) !== true
            && (!$viewer || ($viewer->id !== $user->id && !$viewer->isAdmin()))) {
            return response()->json(['message' => 'This profile is private.'], 403);
        }

        $posts = $user->posts()
            ->withCount(['likes', 'comments', 'confirms', 'denies'])
            ->where('is_hidden', false)   // respect per-post hide
            ->latest()
            ->paginate(15);

        return response()->json($posts);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->delete();
        return response()->json(['message' => 'Account deleted successfully.']);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
            'notification_settings' => 'sometimes|array',
            'privacy_settings'      => 'sometimes|array',
            'language'              => 'sometimes|string|max:10',
        ]);

        $request->user()->update($request->only([
            'notification_settings',
            'privacy_settings',
            'language',
        ]));

        return response()->json(['message' => 'Settings updated.']);
    }
}
