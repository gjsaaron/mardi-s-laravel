<?php

namespace App\Mail;

use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BrandedNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array<int, array{label:string, value:string}> $summaryRows
     */
    public function __construct(
        public readonly string $subjectLine,
        public readonly string $headline,
        public readonly string $greetingName,
        public readonly string $introText,
        public readonly array $summaryRows,
        public readonly string $ctaLabel,
        public readonly string $ctaUrl,
        public readonly string $footerNote
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.branded',
            with: [
                'brand' => SiteSetting::current(),
            ],
        );
    }
}
