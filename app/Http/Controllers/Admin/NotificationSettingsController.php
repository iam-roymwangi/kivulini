<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateNotificationSettingsRequest;
use App\Mail\NotificationTestMail;
use App\Models\Setting;
use App\Support\NotificationRecipients;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class NotificationSettingsController extends Controller
{
    /**
     * Show the email addresses that receive site notifications.
     */
    public function edit(): Response
    {
        return Inertia::render('admin/settings/Notifications', [
            'emails' => NotificationRecipients::all(),
            'isUsingDefault' => blank(Setting::get(NotificationRecipients::SETTING_KEY)),
        ]);
    }

    /**
     * Replace the notification email list.
     */
    public function update(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        NotificationRecipients::save($request->validated('emails'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Notification emails saved.']);

        return back();
    }

    /**
     * Send a test email to every saved notification address.
     */
    public function sendTest(): RedirectResponse
    {
        try {
            Mail::to(NotificationRecipients::all())->send(new NotificationTestMail);
        } catch (Throwable $exception) {
            Log::error('Failed to send test notification email', ['message' => $exception->getMessage()]);

            Inertia::flash('toast', ['type' => 'error', 'message' => 'The test email could not be sent. Check the mail settings in your .env file.']);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Test email sent to '.implode(', ', NotificationRecipients::all()).'.']);

        return back();
    }
}
