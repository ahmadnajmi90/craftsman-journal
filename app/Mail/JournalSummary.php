<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class JournalSummary extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public int $postCount) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Craftsman Journal summary');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.summary');
    }

    public function attachments(): array
    {
        return [];
    }
}
