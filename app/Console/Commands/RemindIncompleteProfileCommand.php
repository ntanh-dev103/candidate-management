<?php

namespace App\Console\Commands;

use App\Mail\CandidateProfileReminderMail;
use App\Models\Candidate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class RemindIncompleteProfileCommand extends Command
{
    protected $signature = 'candidates:remind-incomplete-profile';

    protected $description = 'Automatically remind active candidates missing CV or avatar after 2 minutes';

    public function handle(): int
    {
        $this->info('Start sending profile completion reminders...');

        $candidates = Candidate::query()
            ->eligibleForProfileReminder()
            ->with(['skills'])
            ->get();

        if ($candidates->isEmpty()) {
            $this->warn('No active candidates need a profile reminder yet.');
            $this->info('Total emails sent: 0');
            return Command::SUCCESS;
        }

        $sentCount = 0;

        foreach ($candidates as $candidate) {
            $missingItems = [];

            if (! $candidate->cv_url) {
                $missingItems[] = 'CV';
            }

            if (! $candidate->avatar_url) {
                $missingItems[] = 'Avatar';
            }

            if (empty($missingItems)) {
                continue;
            }

            try {
                Mail::to($candidate->email)->send(
                    new CandidateProfileReminderMail($candidate, $missingItems)
                );

                $candidate->forceFill([
                    'profile_reminded_at' => now(),
                ])->save();

                $sentCount++;
                $this->info("✓ Sent: {$candidate->email} ({$candidate->full_name})");
            } catch (\Throwable $e) {
                $this->error("✗ Failed: {$candidate->email}");
                $this->error($e->getMessage());
            }
        }

        $this->newLine();
        $this->info('--------------------------------');
        $this->info("Total emails sent: {$sentCount}");
        $this->info('Command completed successfully.');

        return Command::SUCCESS;
    }
}
