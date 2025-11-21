<?php

namespace App\Http\Controllers;

use DB;
use App\Models\Part;
use App\Models\Team;
use App\Models\TeamPartPrice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Jobs\ImportTeamPartsChunkJob;
use Maatwebsite\Excel\Facades\Excel;

class TeamPartPriceController extends Controller
{
    public function index(Request $request)
    {
        $team = auth()->user()->team;

        $query = Part::whereDoesntHave('teams', function ($q) use ($team) {
            $q->where('team_id', $team->id);
        });

        if ($search = $request->get('search')) {
            $query->where(function($q) use ($search) {
                $q->where('type', 'like', "%{$search}%")
                ->orWhere('manufacturer', 'like', "%{$search}%")
                ->orWhere('model_number', 'like', "%{$search}%");
            });
        }

        $perPage = $request->get('per_page', 10);
        $parts = $query->orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        return inertia('TeamParts/Index', [
            'parts' => $parts,
        ]);
    }

    public function memberIndex(Request $request)
    {
        $team = auth()->user()->team;

        $query = TeamPartPrice::with('part')
            ->where('team_id', $team->id)
            ->when($request->search, function ($q, $search) {
                $q->whereHas('part', function ($q2) use ($search) {
                    $q2->where('type', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%")
                    ->orWhere('model_number', 'like', "%{$search}%");
                });
            })
            ->orderBy('id', 'asc');

        $perPage = $request->get('per_page', 10);
        $parts = $query->paginate($perPage)->appends($request->all());

        $parts->getCollection()->transform(function ($item) {
            return [
                'id' => $item->id,
                'part_id' => $item->part_id,
                'type' => $item->part?->type,
                'manufacturer' => $item->part?->manufacturer,
                'model_number' => $item->part?->model_number,
                'part_price' => (float) ($item->part?->part_price ?? 0),
                'multiplier' => (float) ($item->multiplier ?? 0),
                'static_price' => (float) ($item->static_price ?? 0),
                'price' => (float) ($item->price ?? $item->part?->part_price ?? 0),
            ];
        });

        return inertia('TeamParts/MemberIndex', [
            'parts' => $parts,
        ]);
    }

    public function associate(Request $request)
    {
        $request->validate([
            'parts' => 'array',
        ]);

        $teamId = auth()->user()->team_id;

        foreach ($request->parts as $partId) {
            TeamPartPrice::updateOrCreate(
                ['team_id' => $teamId, 'part_id' => $partId],
                ['price' => 0]
            );
        }

        return redirect()->back()->with('success', 'Parts associated successfully');
    }

    public function teamPriceUpload(Request $request)
    {
        $team = auth()->user()->team;

        $query = TeamPartPrice::with('part')
            ->where('team_id', $team->id)
            ->when($request->search, function ($q, $search) {
                $q->whereHas('part', function ($q2) use ($search) {
                    $q2->where('type', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%")
                    ->orWhere('model_number', 'like', "%{$search}%");
                });
            })
            ->orderBy('id', 'asc');

        $perPage = $request->get('per_page', 10);
        $parts = $query->paginate($perPage)->appends($request->all());

        return inertia('TeamParts/PriceUpload', [
            'parts' => $parts,
        ]);
    }

    public function downloadTeamPrices()
    {
        $team = auth()->user()->team;

        $parts = TeamPartPrice::with('part')->where('team_id', $team->id)->get();

        $response = new StreamedResponse(function() use ($parts) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Part Type', 'Manufacturer', 'Model Number', 'List Price', 'Multiplier', 'Static Price']);
            foreach ($parts as $teamPart) {
                $p = $teamPart->part;
                fputcsv($handle, [
                    $p->type,
                    $p->manufacturer,
                    $p->model_number,
                    $p->part_price,
                    $teamPart->multiplier,
                    $teamPart->static_price,
                ]);
            }
            fclose($handle);
        });

        $response->headers->set('Content-Type','text/csv');
        $response->headers->set('Content-Disposition','attachment; filename="team_prices.csv"');

        return $response;
    }

    public function uploadCsv(Request $request)
    {
        $team = auth()->user()->team;

        if ($request->hasFile('file')) {
            $request->validate([
                'file' => 'required|file|mimes:csv,txt,xlsx',
            ]);

            $file = $request->file('file');
            $filename = time() . '_' . $file->getClientOriginalName();

            $path = $file->storeAs('team-imports', $filename);

            $rows = Excel::toArray([], storage_path('app/' . $path))[0];
            array_shift($rows);

            $chunks = array_chunk($rows, 1000);

            foreach ($chunks as $index => $chunk) {
                ImportTeamPartsChunkJob::dispatch($chunk, $team->id, auth()->id(), $index + 1);
            }

            return redirect()->back()
                ->with('success', 'Team pricing import started. You will be notified when all chunks finish.');
        }
    }


    public function saveManual(Request $request)
    {
        $request->validate([
            'updates' => 'required|array',
            'updates.*.id' => 'required|integer|exists:team_part_prices,id',
            'updates.*.multiplier' => 'nullable|numeric|min:0',
            'updates.*.static_price' => 'nullable|numeric|min:0',
        ]);

        foreach ($request->updates as $update) {
            $teamPart = TeamPartPrice::findOrFail($update['id']);

            $teamPart->multiplier = $update['multiplier'] ?? 0;
            $teamPart->static_price = $update['static_price'] ?? 0;

            if ($teamPart->multiplier > 0) {
                $teamPart->price = $teamPart->part->part_price * $teamPart->multiplier;
            } elseif ($teamPart->static_price > 0) {
                $teamPart->price = $teamPart->static_price;
            } else {
                $teamPart->price = $teamPart->part->part_price;
            }

            $teamPart->save();
        }

        $teamParts = TeamPartPrice::with('part')
            ->where('team_id', auth()->user()->team_id)
            ->paginate(10);

        return inertia('TeamParts/PriceUpload', [
            'parts' => $teamParts,
        ])->with('success', 'Team prices updated successfully.');
    }
}
