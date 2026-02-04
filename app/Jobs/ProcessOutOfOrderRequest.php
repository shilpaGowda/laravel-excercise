<?php

namespace App\Jobs;

use App\Models\DispatchCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessOutOfOrderRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public DispatchCommand $dispatchCommand,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Fetch All out of order entries from DispatchCommand table order by sequence and process them
        
    }
}
