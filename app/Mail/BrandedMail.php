<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Every outgoing email uses this Mailable with a Blade template from resources/views/emails
 * (German for customers, English for staff) inside the branded layout.
 */
class BrandedMail extends Mailable
{
    /**
     * @param  array<int, array{name:string, content:string, mime:string}>  $files
     */
    public function __construct(
        public string $subjectLine,
        public string $template,
        public array $data = [],
        public array $files = [],
        public ?string $replyToAddress = null,
        public string $lang = 'de',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            replyTo: $this->replyToAddress ? [new Address($this->replyToAddress)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.'.$this->template,
            with: $this->data + ['lang' => $this->lang, 'subjectLine' => $this->subjectLine],
        );
    }

    public function attachments(): array
    {
        return array_map(fn ($f) => Attachment::fromData(fn () => $f['content'], $f['name'])->withMime($f['mime']), $this->files);
    }
}
