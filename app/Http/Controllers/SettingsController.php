<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SettingsController
{
    public function sendTestEmail(Request $request): RedirectResponse
    {
        ['email' => $email] = $request->validate(['email' => ['required', 'string', 'email']]);

        try {
            Mail::raw('This is a test email from '.config('app.name').'.', fn ($message) => $message
                ->to($email)
                ->subject('Test email from '.config('app.name')));
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', "The test email could not be sent: {$e->getMessage()}");
        }

        // The mailer is named because "log", used on dev and qa, delivers nothing.
        return back()->with('success', "Test email to {$email} handed to the \"".config('mail.default').'" mailer.');
    }
}
