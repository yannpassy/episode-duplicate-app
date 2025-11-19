<?php

namespace App\Http\Controllers;


use App\Models\Episode;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class EpisodeController extends Controller
{
    /**
     * GET /api/episodes
     * List all episodes (paginated)
     */
    public function index(Request $request): JsonResponse
    {
        $episodes = Episode::query()
            ->withCount('parts')
            ->latest()
            ->paginate(10);

        return response()->json($episodes);
    }

    /**
     * GET /api/episodes/{id}
     * Retrieve full Episode with nested structure
     */
    public function show(int $id): JsonResponse
    {
        $episode = Episode::with([
            'parts.items.blocks.fields',
            'parts.items.blocks.media',
        ])->find($id);

        if (!$episode) {
            return response()->json(['error' => 'Episode not found'], 404);
        }

        return response()->json($episode);
    }

    /**
     * POST /api/episodes
     * Create a new Episode with basic fields
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $episode = Episode::create([
            'title' => $validated['title'],
            'created_by' => Auth::id(),
        ]);

        return response()->json([
            'message' => 'Episode created successfully',
            'episode' => $episode
        ], 201);
    }

    /**
     * PUT /api/episodes/{id}
     * Update episode metadata
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $episode = Episode::find($id);

        if (!$episode) {
            return response()->json(['error' => 'Episode not found'], 404);
        }

        $validated = $request->validate([
            'title' => 'string|max:255',
        ]);

        $episode->update($validated);

        return response()->json([
            'message' => 'Episode updated successfully',
            'episode' => $episode,
        ]);
    }

    /**
     * DELETE /api/episodes/{id}
     * Delete an episode (not recursive)
     * Assume DB handles cascade deleting or ON DELETE CASCADE
     */
    public function destroy(int $id): JsonResponse
    {
        $episode = Episode::find($id);

        if (!$episode) {
            return response()->json(['error' => 'Episode not found'], 404);
        }

        $episode->delete();

        return response()->json(['message' => 'Episode deleted successfully']);
    }
}
