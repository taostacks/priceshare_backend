<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostLike;
use App\Models\PostVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\PriceAlert;
use App\Notifications\PriceShareNotification;

class PostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Post::with(['user:id,name,avatar_url,state', 'tags:id,name,color'])
            ->withCount(['likes', 'comments', 'confirms', 'denies'])
            // Exclude individually hidden posts
            ->where('is_hidden', false)
            // Exclude posts from shadow-banned users
            ->whereHas('user', fn ($q) => $q->where('is_shadow_banned', false));

        if ($request->filled('state')) {
            $query->where('state', $request->state);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('search')) {
            $query->where('product', 'like', '%' . $request->search . '%');
        }

        $posts = $query->latest()->paginate(15);

        return response()->json($posts);
    }

    // ─── Aggregated compare endpoint (replaces loading 200 raw posts) ─────────
    public function compare(Request $request): JsonResponse
    {
        $query = DB::table('posts')
            ->join('users', 'posts.user_id', '=', 'users.id')
            ->where('posts.is_hidden', false)
            ->where('users.is_shadow_banned', false)
            ->select(
                'posts.product',
                'posts.category',
                'posts.state',
                DB::raw('COUNT(*) as report_count'),
                DB::raw('MIN(posts.price) as min_price'),
                DB::raw('MAX(posts.price) as max_price'),
                DB::raw('ROUND(AVG(posts.price), 2) as avg_price'),
                DB::raw('MAX(posts.created_at) as latest_report')
            )
            ->groupBy('posts.product', 'posts.category', 'posts.state');

        if ($request->filled('search')) {
            $query->where('posts.product', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('state')) {
            $query->where('posts.state', $request->state);
        }

        $results = $query->orderByDesc('report_count')->limit(300)->get();
        return response()->json($results);
    }

    // ─── Price history for a product ──────────────────────────────────────────
    public function history(Request $request): JsonResponse
    {
        $request->validate(['product' => 'required|string|max:150']);

        $query = Post::with('user:id,name')
            ->where('product', 'like', '%' . $request->product . '%')
            ->where('is_hidden', false)
            ->whereHas('user', fn($q) => $q->where('is_shadow_banned', false))
            ->select('id', 'product', 'price', 'state', 'market', 'user_id', 'created_at')
            ->latest()
            ->limit(60);

        if ($request->filled('state')) {
            $query->where('state', $request->state);
        }

        return response()->json($query->get());
    }

    // ─── Pre-flight price outlier check ───────────────────────────────────────
    public function priceCheck(Request $request): JsonResponse
    {
        $request->validate([
            'product' => 'required|string|max:150',
            'state'   => 'required|string',
            'price'   => 'required|numeric|min:0',
        ]);

        $avg = Post::where('product', 'like', '%' . $request->product . '%')
            ->where('state', $request->state)
            ->where('is_hidden', false)
            ->avg('price');

        if (!$avg || $avg == 0) {
            return response()->json(['outlier' => false, 'avg' => null, 'sample_count' => 0]);
        }

        $count  = Post::where('product', 'like', '%' . $request->product . '%')
            ->where('state', $request->state)
            ->where('is_hidden', false)
            ->count();

        $ratio   = floatval($request->price) / $avg;
        $outlier = $ratio > 3.0 || $ratio < 0.25;

        return response()->json([
            'outlier'      => $outlier,
            'avg'          => round($avg, 2),
            'ratio'        => round($ratio, 2),
            'sample_count' => $count,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'product'     => 'required|string|max:150',
            'price'       => 'required|numeric|min:0',
            'category'    => 'required|string',
            'state'       => 'required|string',
            'market'      => 'required|string|max:150',
            'location'    => 'nullable|string',
            'lat'         => 'nullable|numeric',
            'lng'         => 'nullable|numeric',
            'gps_accuracy'=> 'nullable|integer',
            'description' => 'nullable|string|max:1000',
            'image_url'   => 'nullable|url',
            'tags'        => 'nullable|array',
            'tags.*'      => 'integer|exists:tags,id',
            'force'       => 'nullable|boolean',
        ]);

        // Duplicate guard — same product + market within last 24 hours
        if (!$request->boolean('force')) {
            $duplicate = $request->user()->posts()
                ->where('product', $request->product)
                ->where('market', $request->market)
                ->where('created_at', '>=', now()->subHours(24))
                ->exists();

            if ($duplicate) {
                return response()->json([
                    'duplicate' => true,
                    'message'   => 'You already reported this product at this market in the last 24 hours. Submit again to override.',
                ], 409);
            }
        }

        $post = $request->user()->posts()->create($request->only([
            'product', 'price', 'category', 'state', 'market',
            'location', 'lat', 'lng', 'gps_accuracy', 'description', 'image_url',
        ]));

        if ($request->filled('tags')) {
            $post->tags()->sync($request->tags);
        }

        $average = Post::where('product', 'like', '%' . $post->product . '%')
            ->where('state', $post->state)
            ->where('is_hidden', false)
            ->avg('price');
        $sampleCount = Post::where('product', 'like', '%' . $post->product . '%')
            ->where('state', $post->state)
            ->where('is_hidden', false)
            ->count();

        if ($average && $sampleCount >= 3) {
            $ratio = (float) $post->price / (float) $average;
            if ($ratio > 3.0 || $ratio < 0.25) {
                $spikePct = max(0, (int) round(($ratio - 1) * 100));
                PriceAlert::firstOrCreate([
                    'product' => $post->product,
                    'state' => $post->state,
                    'message' => 'Reported price is unusually far from the state average.',
                ], [
                    'spike_pct' => $spikePct,
                    'is_active' => true,
                ]);
                $post->user->notify(new PriceShareNotification(
                    'Price alert',
                    "An outlier report was detected for {$post->product} in {$post->state}.",
                    ['post_id' => $post->id]
                ));
            }
        }

        return response()->json($post->load(['user:id,name,avatar_url', 'tags:id,name,color']), 201);
    }

    public function show(Post $post): JsonResponse
    {
        if ($post->is_hidden || $post->user->is_shadow_banned) {
            return response()->json(['message' => 'Post not found.'], 404);
        }
        $post->load(['user:id,name,avatar_url,state', 'tags:id,name,color'])
             ->loadCount(['likes', 'comments', 'confirms', 'denies']);

        return response()->json($post);
    }

    public function update(Request $request, Post $post): JsonResponse
    {
        if ($request->user()->id !== $post->user_id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $request->validate([
            'tags'   => 'nullable|array',
            'tags.*' => 'integer|exists:tags,id',
        ]);

        $post->update($request->only([
            'product', 'price', 'category', 'state', 'market',
            'location', 'lat', 'lng', 'description', 'image_url',
        ]));

        if ($request->has('tags')) {
            $post->tags()->sync($request->tags ?? []);
        }

        return response()->json($post->load('tags:id,name,color'));
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        if ($request->user()->id !== $post->user_id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }
        $post->delete();
        return response()->json(['message' => 'Post deleted.']);
    }

    public function like(Request $request, Post $post): JsonResponse
    {
        $userId = $request->user()->id;
        $existing = PostLike::where('post_id', $post->id)->where('user_id', $userId)->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            PostLike::create(['post_id' => $post->id, 'user_id' => $userId]);
            $liked = true;
        }

        return response()->json(['liked' => $liked, 'likes_count' => $post->likes()->count()]);
    }

    public function vote(Request $request, Post $post): JsonResponse
    {
        $request->validate(['type' => 'nullable|in:confirm,deny,remove']);
        $userId = $request->user()->id;

        if (is_null($request->type) || $request->type === 'remove') {
            PostVote::where('post_id', $post->id)->where('user_id', $userId)->delete();
        } else {
            PostVote::updateOrCreate(
                ['post_id' => $post->id, 'user_id' => $userId],
                ['type' => $request->type]
            );
        }

        return response()->json([
            'confirms' => $post->confirms()->count(),
            'denies'   => $post->denies()->count(),
        ]);
    }
}
