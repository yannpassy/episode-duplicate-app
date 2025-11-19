<?php

namespace App\Http\Controllers;

use App\Jobs\DuplicateEpisodeJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;

class EpisodeDuplicateController extends Controller
{
    /**
     * POST /api/episodes/{id}/duplicate
     */
    public function duplicate(Request $request, int $id): JsonResponse
    {
        $userId = Auth::id();

        // Dispatch Job
        $batch = Bus::batch([
            new DuplicateEpisodeJob($id, $userId)
        ])->dispatch();

        return response()->json([
            'message' => 'Episode duplication started.',
            'batch_id' => $batch->id
        ], 202);
    }

    /**
     * GET /api/jobs/{batchId}/status
     */
    public function status(string $batchId): JsonResponse
    {
        $batch = Bus::findBatch($batchId);

        if (!$batch) {
            return response()->json(['error' => 'Batch not found'], 404);
        }

        return response()->json([
            'id' => $batch->id,
            'status' => $batch->state,
            'progress' => $batch->progress(),
            'failed_jobs' => $batch->failedJobs,
            'finished' => $batch->finished(),
        ]);
    }
}