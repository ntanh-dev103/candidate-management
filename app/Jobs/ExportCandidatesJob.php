<?php

namespace App\Jobs;

use App\Exports\CandidateExport;
use Illuminate\Support\Facades\Cache;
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

    public string $exportFilePath;

    public string $exportStatusKey;

    public function __construct(array $filters = [], string $exportFilePath = 'exports/candidates.xlsx', string $exportStatusKey = '')
    {
        $this->filters = $filters;
        $this->exportFilePath = $exportFilePath;
        $this->exportStatusKey = $exportStatusKey;
    }

    public function handle(): void
    {
        if ($this->exportStatusKey !== '') {
            Cache::put($this->exportStatusKey, [
                'status' => 'processing',
                'progress' => 55,
                'file_path' => $this->exportFilePath,
                'updated_at' => now()->toDateTimeString(),
            ], now()->addHours(6));
        }

        Excel::store(
            new CandidateExport($this->filters),
            $this->exportFilePath,
            'public'
        );

        if ($this->exportStatusKey !== '') {
            Cache::put($this->exportStatusKey, [
                'status' => 'ready',
                'progress' => 100,
                'file_path' => $this->exportFilePath,
                'file_url' => asset('storage/' . $this->exportFilePath),
                'updated_at' => now()->toDateTimeString(),
            ], now()->addHours(6));
        }
    }
}
