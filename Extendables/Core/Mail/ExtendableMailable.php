<?php

namespace App\Extendables\Core\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Base for every application Mailable. Exposes the brand name to the view as `$brandName`. The name comes from
 * `config('mail.brand.name')`, or from `config('app.name')` when that is not set.
 *
 * A Mailable that carries a secret or personal information must also implement
 * `Illuminate\Contracts\Queue\ShouldBeEncrypted`, so that its queued payload is not stored in plaintext.
 */
abstract class ExtendableMailable extends Mailable
{
    use Queueable, SerializesModels;

    abstract public function envelope(): Envelope;

    abstract public function content(): Content;

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(): array
    {
        return array_merge(parent::buildViewData(), ['brandName' => $this->brandName()]);
    }

    /**
     * Prefixes a subject with the brand name, e.g. `[{brand}] {title}`.
     */
    protected function brandedSubject(string $title): string
    {
        return sprintf('[%s] %s', $this->brandName(), $title);
    }

    protected function brandName(): string
    {
        return (string) (config('mail.brand.name') ?: config('app.name'));
    }
}
