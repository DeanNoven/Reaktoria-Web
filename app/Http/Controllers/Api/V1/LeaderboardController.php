<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaderboardController extends Controller
{
    public function __invoke(Request $request, string $stageId): JsonResponse
    {
        $limit = max(1, min(100, (int) $request->query('limit', 50)));

        $rows = DB::table('player_stage_progress')
            ->join('players', 'players.id', '=', 'player_stage_progress.player_id')
            ->where('player_stage_progress.stage_id', $stageId)
            ->where('player_stage_progress.is_cleared', true)
            ->whereNotNull('player_stage_progress.best_time_sec')
            ->where('players.status', 'active')
            ->orderBy('player_stage_progress.best_time_sec')
            ->orderBy('player_stage_progress.updated_at')
            ->select([
                'players.id as player_id',
                'players.display_name',
                'players.emblem_id',
                'players.title',
                'player_stage_progress.best_time_sec',
            ])
            ->limit($limit)
            ->get();

        $entries = [];
        foreach ($rows as $idx => $row) {
            $entries[] = [
                'rank' => $idx + 1,
                'player_id' => $row->player_id,
                'display_name' => $row->display_name,
                'emblem_id' => $row->emblem_id,
                'title' => $row->title,
                'best_time_sec' => (float) $row->best_time_sec,
            ];
        }

        $myEntry = null;
        $viewer = $request->user('sanctum');
        if ($viewer instanceof Player && $viewer->status === 'active') {
            $mine = DB::table('player_stage_progress')
                ->where('player_id', $viewer->id)
                ->where('stage_id', $stageId)
                ->where('is_cleared', true)
                ->whereNotNull('best_time_sec')
                ->first();

            if ($mine) {
                $betterCount = DB::table('player_stage_progress')
                    ->join('players', 'players.id', '=', 'player_stage_progress.player_id')
                    ->where('player_stage_progress.stage_id', $stageId)
                    ->where('player_stage_progress.is_cleared', true)
                    ->whereNotNull('player_stage_progress.best_time_sec')
                    ->where('players.status', 'active')
                    ->where(function ($query) use ($mine): void {
                        $query->where('player_stage_progress.best_time_sec', '<', $mine->best_time_sec)
                            ->orWhere(function ($sub) use ($mine): void {
                                $sub->where('player_stage_progress.best_time_sec', '=', $mine->best_time_sec)
                                    ->where('player_stage_progress.updated_at', '<', $mine->updated_at);
                            });
                    })
                    ->count();

                $myEntry = [
                    'rank' => $betterCount + 1,
                    'best_time_sec' => (float) $mine->best_time_sec,
                ];
            }
        }

        return response()->json([
            'stage_id' => $stageId,
            'updated_at' => time(),
            'entries' => $entries,
            'my_entry' => $myEntry,
        ]);
    }
}
