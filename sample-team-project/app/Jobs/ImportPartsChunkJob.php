<?php

namespace App\Jobs;

use App\Models\Part;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class ImportPartsChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $rows;
    protected int $userId;
    protected int $chunkNumber;

    public function __construct(array $rows, int $userId, int $chunkNumber)
    {
        $this->rows = $rows;
        $this->userId = $userId;
        $this->chunkNumber = $chunkNumber;
    }

    public function handle()
    {
        foreach ($this->rows as $row) {
            $active = in_array(strtolower($row[0]), ['y','yes']);
            $partPrice = isset($row[4]) ? $row[4] : 0;

            Part::updateOrCreate(
                [
                    'type' => $row[1],
                    'manufacturer' => $row[2],
                    'model_number' => $row[3],
                ],
                [
                    'active' => $active,
                    'part_price' => $partPrice,
                ]
            );
        }

        $key = "parts_import_done_{$this->userId}_chunks";
        $chunksDone = Cache::get($key, 0);
        Cache::put($key, $chunksDone + 1, 3600);
    }
}
