<?php

namespace App\Jobs;

use App\Models\Thesis;
use App\Services\ThesisExtractionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessThesisJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 600;

    public function __construct(
        public Thesis $thesis
    ) {}

    public function handle(ThesisExtractionService $service): void
    {
        $service->process($this->thesis);
    }
}
