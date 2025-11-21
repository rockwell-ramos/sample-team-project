<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Part;
use Illuminate\Http\Request;
use App\Jobs\ImportPartsChunkJob;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');

        $query = Part::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('type', 'like', "%{$search}%")
                ->orWhere('manufacturer', 'like', "%{$search}%")
                ->orWhere('model_number', 'like', "%{$search}%");
            });
        }

        $parts = $query->orderBy('id', 'asc')
                    ->paginate($perPage)
                    ->withQueryString();

        return Inertia::render('SystemParts', [
            'parts' => $parts,
            'search' => $search,
        ]);
    }

    public function exportCsv()
    {
        $response = new StreamedResponse(function() {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Active', 'Part Type', 'Manufacturer', 'Model Number', 'List Price']);
            foreach (Part::all() as $part) {
                fputcsv($handle, [
                    $part->active ? 'Yes' : 'No',
                    $part->type,
                    $part->manufacturer,
                    $part->model_number,
                    $part->part_price
                ]);
            }
            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="parts.csv"');

        return $response;
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx',
        ]);

        $file = $request->file('file');
        $filename = time() . '_' . $file->getClientOriginalName();

        $path = $file->storeAs('imports', $filename);

        $rows = Excel::toArray([], storage_path('app/' . $path))[0];
        array_shift($rows);

        $chunks = array_chunk($rows, 1000);

        foreach ($chunks as $index => $chunk) {
            ImportPartsChunkJob::dispatch($chunk, auth()->id(), $index + 1);
        }

        return redirect()->route('system-parts.index')
            ->with('success', 'Import started. You will be notified when all chunks finish.');
    }


    public function importStatus(Request $request)
    {
        $done = Cache::get("parts_import_done_{$request->user()->id}", false);
        return response()->json(['done' => $done]);
    }

}
