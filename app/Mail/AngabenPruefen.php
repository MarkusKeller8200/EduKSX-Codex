<?php

namespace App\Mail;

use App\Models\Kampagne;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Einladung, die Angaben eines Schulträgers zu prüfen: einmal mit der Adresse, einmal nur mit dem PIN. */
final class AngabenPruefen extends Mailable
{
    public function __construct(public readonly string $traeger, public readonly Kampagne $kampagne, public readonly ?string $pin = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->pin === null ? "Bitte prüfen: Angaben zu {$this->traeger} im EduKSX-Codex" : 'Ihr PIN für die Prüfung der Angaben');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.angaben-pruefen');
    }
}
