<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\DataExtractionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessDocumentJob implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $timeout = 300; // 5 minutes

    protected Document $document;

    /**
     * Create a new job instance.
     */
    public function __construct(Document $document)
    {
        $this->document = $document;
    }

    /**
     * Execute the job.
     */
    public function handle(DataExtractionService $extractionService): void
    {
        $extractionService->process($this->document);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        $this->document->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }
}
