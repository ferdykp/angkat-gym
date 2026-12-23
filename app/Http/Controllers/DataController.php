<?php

namespace App\Http\Controllers;

use App\Enums\WorkoutStatus;
use App\Models\Workout;
use App\Services\CsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataController extends Controller
{
    /** CSV in Hevy layout so it re-imports here and into other apps. */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, CsvImporter::EXPORT_HEADER, ',', '"', '');
            Workout::where('status', WorkoutStatus::Finished)->orderBy('started_at')->with('sets.exercise')
                ->chunk(100, function ($workouts) use ($out) {
                    foreach ($workouts as $w) {
                        $notes = collect($w->meta['exercises'] ?? [])->keyBy('exercise_id');
                        foreach ($w->sets as $set) {
                            fputcsv($out, [
                                $w->name, $w->started_at->format('Y-m-d H:i:s'), $w->finished_at?->format('Y-m-d H:i:s'), '',
                                $set->exercise->name, '', $notes[$set->exercise_id]['note'] ?? '', $set->position, $set->set_type->value,
                                $set->weight_kg, $set->reps, '', $set->duration_seconds, '',
                            ], ',', '"', '');
                        }
                    }
                });
            fclose($out);
        }, 'angkat-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(Request $request, CsvImporter $importer): View|RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel', 'max:10240'],
            'unit' => ['required', 'in:kg,lbs'],
        ]);

        try {
            $parsed = $importer->parse($request->file('file')->getRealPath(), $request->input('unit'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        if (! $parsed['workouts']) {
            return back()->withErrors(['file' => __('Tidak ada workout yang bisa dibaca dari file ini.')]);
        }

        $token = Str::random(32);
        Cache::put("import:{$request->user()->id}:{$token}", $parsed['workouts'], now()->addMinutes(30));
        $matches = $importer->matchExercises($request->user(), $parsed['workouts']);

        return view('me.import-preview', [
            'token' => $token,
            'format' => $parsed['format'],
            'workouts' => collect($parsed['workouts']),
            'matched' => collect($matches)->filter()->count(),
            'unmatched' => collect($matches)->filter(fn ($id) => ! $id)->keys(),
        ]);
    }

    public function import(Request $request, CsvImporter $importer): RedirectResponse
    {
        $token = $request->validate(['token' => ['required', 'string', 'size:32']])['token'];
        $workouts = Cache::pull("import:{$request->user()->id}:{$token}");
        if (! $workouts) {
            return redirect()->route('me')->withErrors(['file' => __('Pratinjau kedaluwarsa. Unggah ulang file.')]);
        }

        $result = $importer->import($request->user(), $workouts);

        return redirect()->route('report')->with('toast', __(':n workout diimpor, :s dilewati (sudah ada).', ['n' => $result['workouts'], 's' => $result['skipped']]));
    }
}
