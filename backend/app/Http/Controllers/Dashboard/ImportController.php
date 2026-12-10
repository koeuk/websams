<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\CsvImporter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ImportController extends Controller
{
    public function index()
    {
        return Inertia::render('Import/Index', [
            'columns'         => CsvImporter::COLUMNS,
            'defaultPassword' => CsvImporter::DEFAULT_PASSWORD,
            'canImportEnrollments' => request()->user()->hasPermission('academic.manage'),
        ]);
    }

    /** A CSV with the right headers and example rows. */
    public function template(string $type)
    {
        abort_unless(isset(CsvImporter::COLUMNS[$type]), 404);

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads Khmer text as UTF-8
            fputcsv($out, CsvImporter::COLUMNS[$type]);
            foreach (CsvImporter::EXAMPLES[$type] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, "websams-{$type}-template.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request, CsvImporter $importer)
    {
        $data = $request->validate([
            'type'    => ['required', Rule::in(array_keys(CsvImporter::COLUMNS))],
            'file'    => 'required|file|mimes:csv,txt|max:5120',
            'dry_run' => 'boolean',
        ]);

        abort_if(
            $data['type'] === 'enrollments' && ! $request->user()->hasPermission('academic.manage'),
            403,
            'Your role does not allow managing enrollments.',
        );

        $result = $importer->import($data['type'], $request->file('file')->getRealPath(), $request->boolean('dry_run'));
        $result['type'] = $data['type'];

        $done = $result['created'] + $result['updated'];
        $message = $result['dry_run']
            ? "Check finished: {$done} row(s) ready, {$result['skipped']} with errors. Nothing was saved."
            : "Imported {$done} row(s): {$result['created']} new, {$result['updated']} updated, {$result['skipped']} skipped.";

        return back()->with('importResult', $result)->with($result['skipped'] && ! $result['dry_run'] ? 'error' : 'success', $message);
    }
}
