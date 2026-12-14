<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidValueException;
use App\Models\ImportBatch;
use App\Services\Import\ImportCsvTemplate;
use App\Services\Import\ImportRegistry;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Show the imports a school has run, and what one of them found.
 */
class ImportController extends Controller
{
    public function __construct(
        private ImportRegistry $registry,
        private ImportCsvTemplate $templates,
    ) {}

    /**
     * Show the imports the school has run, and the way to start another.
     */
    public function index(): View
    {
        $this->authorize('viewAny', ImportBatch::class);

        return view('pages.import.index', [
            'imports' => $this->registry->describe(),
        ]);
    }

    /**
     * Download a CSV whose headings match the import.
     */
    public function template(string $type): StreamedResponse
    {
        $this->authorize('create', ImportBatch::class);

        try {
            $importer = $this->registry->get($type);
        } catch (InvalidValueException) {
            abort(404);
        }

        $csv = $this->templates->csv($importer);
        $filename = $this->templates->filename($importer);

        return response()->streamDownload(
            function () use ($csv): void {
                echo $csv;
            },
            $filename,
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * Show what one import found, row by row.
     */
    public function show(ImportBatch $importBatch): View
    {
        $this->authorize('view', $importBatch);

        $importBatch->load('createdBy:id,name');

        return view('pages.import.show', ['batch' => $importBatch]);
    }
}
