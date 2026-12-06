<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PostEscalation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EscalationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'post_id' => 'nullable|integer|exists:posts,id',
            'agency' => 'nullable|string|max:150',
            'reason' => 'required|string|max:150',
            'details' => 'nullable|string|max:3000',
        ]);

        $escalation = PostEscalation::create([
            'post_id' => $request->post_id,
            'reported_by' => $request->user()->id,
            'agency' => $request->agency,
            'reason' => $request->reason,
            'details' => $request->details,
            'status' => 'under_review',
        ]);

        return response()->json(['escalation' => $escalation], 201);
    }
}
