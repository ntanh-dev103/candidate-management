<?php

namespace Database\Seeders;

use App\Models\Candidate;
use Illuminate\Database\Seeder;

class CandidateSeeder extends Seeder
{
    public function run(): void
    {

        Candidate::query()->delete();

        Candidate::factory()->count(20)->create();
    }
}
