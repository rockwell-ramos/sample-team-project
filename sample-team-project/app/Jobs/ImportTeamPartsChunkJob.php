<?php

namespace App\Jobs;

use App\Models\Part;
use App\Models\TeamPartPrice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class ImportTeamPartsChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $rows;
    protected $teamId;
    protected $userId;
    protected $chunkNumber;

    public function __construct(array $rows, int $teamId, int $userId, int $chunkNumber)
    {
        $this->rows = $rows;
        $this->teamId = $teamId;
        $this->userId = $userId;
        $this->chunkNumber = $chunkNumber;
    }

    public function handle()
    {
        foreach ($this->rows as $row) {

            $row = array_map(fn($v) => trim($v), $row);
            $row = array_pad($row, 6, '');

            [$type, $manufacturer, $model, $partPrice, $multiplierCol, $staticPriceCol] = $row;

            $part = Part::where([
                'type' => $type,
                'manufacturer' => $manufacturer,
                'model_number' => $model,
            ])->first();

            if (! $part) {
                info("Part not found:", compact('type','manufacturer','model'));
                continue;
            }

            $multiplier = $multiplierCol !== '' ? floatval($multiplierCol) : null;
            $staticPrice = $staticPriceCol !== '' ? floatval($staticPriceCol) : null;

            $price = null;
            if ($multiplier !== null) {
                $price = $part->part_price * $multiplier;
            } elseif ($staticPrice !== null) {
                $price = $staticPrice;
            }

            $teamPart = TeamPartPrice::firstOrNew([
                'team_id' => $this->teamId,
                'part_id' => $part->id,
            ]);

            $teamPart->multiplier   = $multiplier;
            $teamPart->static_price = $multiplier !== null ? null : $staticPrice;
            $teamPart->price        = $price;

            $teamPart->save();
        }
    }

}
