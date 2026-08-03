<?php

namespace App\Console\Commands;

use App\Mail\CandidateInactiveReminderMail;
use App\Mail\CandidateReminderMail;
use App\Models\Candidate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendCandidateRemindersCommand extends Command
{
    protected $signature = 'candidates:send-reminders {--inactive-days=30 : Number of days without activity before sending inactive reminder}';

    protected $description = 'Send reminder emails to candidates without CV and candidates inactive for a long time';

    public function handle(): int
    {
        $this->info('Start sending candidate reminders...');

        $inactiveDays = max(1, (int) $this->option('inactive-days'));

        $cvCandidates = Candidate::query()
            ->eligibleForCvReminder()
            ->get();

        $cvCandidateIds = $cvCandidates->pluck('id')->all();

        $inactiveCandidates = Candidate::query()
            ->inactiveForReminder($inactiveDays)
            ->whereNotIn('id', $cvCandidateIds)
            ->get();

        $cvSent = 0;
        $inactiveSent = 0;

        foreach ($cvCandidates as $candidate) {
            try {
                Mail::to($candidate->email)->send(new CandidateReminderMail($candidate));
                $cvSent++;
                $this->info("✓ CV reminder sent: {$candidate->email}");
            } catch (\Throwable $e) {
                $this->error("✗ CV reminder failed: {$candidate->email}");
                $this->error($e->getMessage());
            }
        }

        foreach ($inactiveCandidates as $candidate) {
            try {
                Mail::to($candidate->email)->send(new CandidateInactiveReminderMail($candidate, $inactiveDays));
                $inactiveSent++;
                $this->info("✓ Inactive reminder sent: {$candidate->email}");
            } catch (\Throwable $e) {
                $this->error("✗ Inactive reminder failed: {$candidate->email}");
                $this->error($e->getMessage());
            }
        }

        $this->newLine();
        $this->info('--------------------------------');
        $this->info("CV reminders sent: {$cvSent}");
        $this->info("Inactive reminders sent: {$inactiveSent}");
        $this->info('Command completed successfully.');

        return Command::SUCCESS;
    }
}
