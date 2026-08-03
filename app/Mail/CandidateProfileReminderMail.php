<?php

namespace App\Mail;

use App\Models\Candidate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CandidateProfileReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public Candidate $candidate;

    public array $missingItems;

    public function __construct(Candidate $candidate, array $missingItems)
    {
        $this->candidate = $candidate;
        $this->missingItems = $missingItems;
    }

    public function build()
    {
        return $this
            ->subject('Please complete your profile - Candidate Management')
            ->view('emails.remind-profile-completion');
    }
}
