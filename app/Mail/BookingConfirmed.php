<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
        $this->booking->loadMissing('court');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Booking confirmed · ' . $this->booking->court->name);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.booking-confirmed');
    }
}
