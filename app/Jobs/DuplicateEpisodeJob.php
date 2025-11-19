<?php

namespace App\Jobs;

use App\Models\Episode;
use App\Models\Part;
use App\Models\Item;
use App\Models\Block;
use App\Models\BlockField;
use App\Models\Media;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class DuplicateEpisodeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $episodeId;
    private int $userId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $episodeId, int $userId)
    {
        $this->episodeId = $episodeId;
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        DB::transaction(function () {

            $episode = Episode::with([
                "parts.items.blocks.fields",
                "parts.items.blocks.media"
            ])->findOrFail($this->episodeId);

            // Duplicate Episode
            $newEpisode = $episode->replicate();
            $newEpisode->title = $episode->title . " (Copy)";
            $newEpisode->created_by = $this->userId;
            $newEpisode->push();

            // Duplicate Parts
            foreach ($episode->parts as $part) {
                $newPart = $part->replicate();
                $newPart->episode_id = $newEpisode->id;
                $newPart->push();

                // Duplicate Items
                foreach ($part->items as $item) {
                    $newItem = $item->replicate();
                    $newItem->part_id = $newPart->id;
                    $newItem->push();

                    // Duplicate Blocks
                    foreach ($item->blocks as $block) {
                        $newBlock = $block->replicate();
                        $newBlock->item_id = $newItem->id;
                        $newBlock->push();

                        // Duplicate Block Fields
                        foreach ($block->fields as $field) {
                            $newField = $field->replicate();
                            $newField->block_id = $newBlock->id;
                            $newField->save();
                        }

                        // Duplicate Media
                        foreach ($block->media as $media) {
                            $newMedia = $media->replicate();
                            $newMedia->block_id = $newBlock->id;
                            $newMedia->save();
                        }
                    }
                }
            }
        });
    }
}
