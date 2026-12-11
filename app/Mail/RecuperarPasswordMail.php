<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RecuperarPasswordMail extends Mailable
{
    public function __construct(public string $codigo, public int $minutos)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Código para recuperar tu contraseña',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.recuperar-password',
            with: [
                'codigo' => $this->codigo,
                'minutos' => $this->minutos,
            ],
        );
    }
}
