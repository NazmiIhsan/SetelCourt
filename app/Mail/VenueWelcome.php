<?php

namespace App\Mail;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent when the platform admin sets up a venue for a company: a link to choose a password. */
class VenueWelcome extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $owner, public Tenant $tenant, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome to SetelCourt · ' . $this->tenant->name);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.venue-welcome', with: [
            'url' => route('password.reset', ['token' => $this->token, 'email' => $this->owner->email]),
        ]);
    }
}
