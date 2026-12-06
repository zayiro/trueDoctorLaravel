<?php

// publicaciones-web: correo al médico cuando el administrador aprueba o rechaza su publicación.
// REVISAR CON ABOGADO: textos de resources/views/emails/publications/review.blade.php
namespace App\Mail;

use App\Models\Publication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PublicationReviewMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $kind;
    public string $doctorName;
    public string $publicationTitle;
    public string $url;
    public ?string $reason = null;

    public function __construct(Publication $publication, string $kind)
    {
        $this->kind             = $kind === 'rejected' ? 'rejected' : 'approved';
        $this->doctorName       = (string) ($publication->doctor?->user?->name ?? '');
        $this->publicationTitle = (string) $publication->title;
        $this->reason           = $this->kind === 'rejected' ? $publication->rejection_reason : null;
        $this->url              = $this->kind === 'approved'
            ? route('publications.show', $publication->slug)
            : route('partner.publications.edit', $publication);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->kind === 'approved'
            ? 'Tu publicación ya está publicada en OpenDoctor'
            : 'Tu publicación necesita cambios');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.publications.review');
    }
}
