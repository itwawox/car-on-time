<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

class FormSubmission extends Mailable
{
    public function __construct(public string $submission) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('app.name').' — '.Str::before($this->submission, "\n"));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.form-submission');
    }
}
