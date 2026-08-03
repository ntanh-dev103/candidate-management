<?php

namespace App\Exports;

use App\Models\Candidate;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CandidateExport implements FromCollection, WithHeadings
{
    public function __construct(protected array $filters = [])
    {
    }

    public function collection()
    {
        $query = Candidate::query()->with('skills');

        if (!empty($this->filters['country'])) {
            $query->where('current_country', $this->filters['country']);
        }

        if (!empty($this->filters['experience'])) {
            $query->where('experience_years', '>=', (int) $this->filters['experience']);
        }

        if (!empty($this->filters['languages'])) {
            $query->where('languages', 'like', '%' . $this->filters['languages'] . '%');
        }

        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (!empty($this->filters['skill_ids'])) {
            $skillIds = array_map('intval', $this->filters['skill_ids']);

            $query->whereHas('skills', function ($skillQuery) use ($skillIds) {
                $skillQuery->whereIn('skills.id', $skillIds);
            });
        }

        return $query
            ->latest()
            ->get()
            ->map(function (Candidate $candidate): array {
                return [
                    $candidate->id,
                    $candidate->full_name,
                    $candidate->email,
                    $candidate->current_country,
                    $candidate->experience_years,
                    $candidate->skills->pluck('name')->implode(', '),
                    $candidate->languages,
                    $candidate->status,
                    $candidate->avatar_url ? 'Has avatar' : $candidate->avatar_initials,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Full Name',
            'Email',
            'Country',
            'Experience',
            'Skills',
            'Languages',
            'Status',
            'Avatar',
        ];
    }
}
