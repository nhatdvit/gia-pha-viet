<?php

namespace App\Mail;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitationMail extends Mailable
{
    public function __construct(
        public Invitation $invitation,
        public string $token,
        public User $inviter,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Lời mời tham gia '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invitation',
            with: ['url' => route('invitations.show', $this->token)],
        );
    }
}
