<?php

namespace App\Mail;

use App\Fachlogik\Mitteilungen;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Gesammelte Mitteilung an eine Organisation: geänderte Erlasse und eigene Dokumente, die zu prüfen sind.
 *
 * @phpstan-import-type Aenderung from Mitteilungen
 */
final class Rechtsaenderungen extends Mailable
{
    /** @param  list<Aenderung>  $aenderungen */
    public function __construct(public readonly string $organisation, public readonly string $schluessel, public readonly array $aenderungen) {}

    public function envelope(): Envelope
    {
        $check = count(array_filter($this->aenderungen, fn (array $a): bool => ! $a['zur_kenntnis']));

        return new Envelope(subject: $check > 0 ? "Rechtsänderungen: Dokumente prüfen ({$this->organisation})" : "Rechtsänderungen zur Kenntnis ({$this->organisation})");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.rechtsaenderungen');
    }
}
