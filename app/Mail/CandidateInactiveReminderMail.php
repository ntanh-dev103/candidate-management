<?php

namespace App\Mail;

use App\Models\Candidate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CandidateInactiveReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public Candidate $candidate;

    public int $inactiveDays;

    public function __construct(Candidate $candidate, int $inactiveDays = 30)
    {
        $this->candidate = $candidate;
        $this->inactiveDays = $inactiveDays;
    }

    public function build()
    {
        return $this
            ->subject('We miss you - Candidate Management')
            ->view('emails.remind-inactive');
    }
}
