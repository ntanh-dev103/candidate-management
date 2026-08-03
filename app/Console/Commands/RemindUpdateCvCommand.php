<?php

namespace App\Console\Commands;

use App\Mail\CandidateReminderMail;
use App\Models\Candidate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class RemindUpdateCvCommand extends Command
{
    protected $signature = 'candidates:remind-update-cv';

    protected $description =
        'Send reminder emails to candidates without CV';

    public function handle()
    {
        $this->info('Start reminding candidates...');

        // Đếm số email gửi thành công
        $count = 0;

        // Chỉ nhắc những candidate đã hoạt động nhưng chưa có CV
        $candidates = Candidate::query()
            ->eligibleForCvReminder()
            ->get();

        if ($candidates->isEmpty()) {

            $this->warn(
                'No active candidates without CV found.'
            );

            $this->newLine();

            $this->info('--------------------------------');

            $this->info(
                'Total emails sent: 0'
            );

            $this->info(
                'Command completed successfully.'
            );

            return Command::SUCCESS;
        }

        // Gửi mail
        foreach ($candidates as $candidate) {

            try {

                Mail::to($candidate->email)
                    ->send(
                        new CandidateReminderMail($candidate)
                    );

                $count++;

                $this->info(
                    "✓ Sent: {$candidate->email}"
                );

            } catch (\Throwable $e) {

                $this->error(
                    "✗ Failed: {$candidate->email}"
                );

                $this->error(
                    $e->getMessage()
                );
            }
        }

        // Tổng kết
        $this->newLine();

        $this->info("--------------------------------");

        $this->info(
            "Total emails sent: {$count}"
        );

        $this->info(
            "Command completed successfully."
        );

        return Command::SUCCESS;
    }
}
