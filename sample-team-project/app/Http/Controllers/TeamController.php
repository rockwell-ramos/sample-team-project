<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\Part;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $teams = Team::withCount('users')
            ->orderBy('name')
            ->paginate(10);

        return inertia('Teams/Index', [
            'teams' => $teams,
        ]);
    }

    public function exportPartsCsv()
    {
        $response = new StreamedResponse(function() {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Type', 'Manufacturer', 'Model Number', 'List Price']);
            foreach (Part::all() as $part) {
                fputcsv($handle, [$part->type, $part->manufacturer, $part->model_number, $part->part_price]);
            }
            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="system_parts.csv"');

        return $response;
    }

    public function importPartsCsv(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $file = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($file);

        while (($row = fgetcsv($file)) !== false) {
            Part::updateOrCreate(
                [
                    'type' => $row[0],
                    'manufacturer' => $row[1],
                    'model_number' => $row[2],
                ],
                [
                    'part_price' => $row[3],
                ]
            );
        }

        fclose($file);

        return redirect()->back()->with('success', 'CSV Imported successfully!');
    }
}
