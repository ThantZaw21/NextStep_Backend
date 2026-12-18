<?php

namespace App\Listeners;

use App\Events\PasswordResetOtpRequested;
use App\Mail\PasswordResetCodeMail;
use Illuminate\Support\Facades\Mail;

class SendPasswordResetOtpEmail
{
    public function handle(PasswordResetOtpRequested $event): void
    {
        Mail::to($event->email)
            ->send(new PasswordResetCodeMail($event->otp));
    }
}