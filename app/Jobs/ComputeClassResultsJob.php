<?php

namespace App\Jobs;

use App\Services\ResultComputationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ComputeClassResultsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $queue = 'results';

    public function __construct(
        public int $schoolClassId,
        public int $academicSessionId,
        public int $termId,
    ) {}

    public function handle(ResultComputationService $computation): void
    {
        $computation->computeClassResults(
            $this->schoolClassId,
            $this->academicSessionId,
            $this->termId,
        );
    }
}
