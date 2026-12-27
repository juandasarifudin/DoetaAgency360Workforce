<?php

namespace App\Mail;

use App\Models\Employee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WorkerApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Employee $employee,
        public readonly bool $manual = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Akun Pekerja Disetujui - ID Login Anda - Doeta 360 Workforce',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.worker-approved',
        );
    }
}
