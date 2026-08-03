<?php

namespace App\Jobs;

use App\Exports\CandidateExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;

class ExportCandidatesJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function handle(): void
    {
        Excel::store(
            new CandidateExport($this->filters),
            'exports/candidates.xlsx',
            'public'
        );
    }
}
