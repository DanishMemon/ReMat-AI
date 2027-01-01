<?php

namespace App\Mail;

use App\Models\MaterialMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewMaterialMatchMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly MaterialMatch $match,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New ReMat AI match found',
        );
    }

    public function content(): Content
    {
        $this->match->loadMissing([
            'materialListing.businessProfile',
            'materialRequirement.businessProfile',
        ]);

        return new Content(
            view: 'emails.new-material-match',
        );
    }
}
