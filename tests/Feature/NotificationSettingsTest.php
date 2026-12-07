<?php

use App\Mail\ContactMail;
use App\Mail\NotificationTestMail;
use App\Models\User;
use App\Support\NotificationRecipients;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('guests cannot view or change notification emails', function () {
    $this->get(route('admin.notifications.edit'))->assertRedirect(route('login'));
    $this->put(route('admin.notifications.update'), ['emails' => ['x@example.com']])->assertRedirect(route('login'));
    $this->post(route('admin.notifications.test'))->assertRedirect(route('login'));

    expect(NotificationRecipients::all())->toBe([NotificationRecipients::default()]);
});

test('admin sees the default address until a list is saved', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.notifications.edit'))
        ->assertInertia(fn ($page) => $page
            ->component('admin/settings/Notifications')
            ->where('emails', [NotificationRecipients::default()])
            ->where('isUsingDefault', true));
});

test('admin can save several notification emails', function () {
    $this->actingAs(User::factory()->create());

    $this->from(route('admin.notifications.edit'))
        ->put(route('admin.notifications.update'), ['emails' => [' Owner@Kivulini.test ', '', 'ops@kivulini.test']])
        ->assertRedirect(route('admin.notifications.edit'));

    expect(NotificationRecipients::all())->toBe(['owner@kivulini.test', 'ops@kivulini.test']);

    $this->get(route('admin.notifications.edit'))
        ->assertInertia(fn ($page) => $page->where('isUsingDefault', false));
});

test('notification emails must be valid, unique and non-empty', function (array $emails, string $errorKey) {
    $this->actingAs(User::factory()->create());
    NotificationRecipients::save(['owner@kivulini.test']);

    $this->put(route('admin.notifications.update'), ['emails' => $emails])
        ->assertSessionHasErrors($errorKey);

    expect(NotificationRecipients::all())->toBe(['owner@kivulini.test']);
})->with([
    'empty list' => [['', ' '], 'emails'],
    'invalid address' => [['not-an-email'], 'emails.0'],
    'duplicate address' => [['a@kivulini.test', 'A@kivulini.test'], 'emails.1'],
]);

test('admin can send a test email to every notification address', function () {
    Mail::fake();
    $this->actingAs(User::factory()->create());
    NotificationRecipients::save(['owner@kivulini.test', 'ops@kivulini.test']);

    $this->post(route('admin.notifications.test'))->assertRedirect();

    Mail::assertSent(NotificationTestMail::class, fn ($mail) => $mail->hasTo('owner@kivulini.test') && $mail->hasTo('ops@kivulini.test'));
});

test('contact form messages go to the notification emails', function () {
    Mail::fake();
    NotificationRecipients::save(['owner@kivulini.test']);

    $this->postJson(route('contact.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'subject' => 'Trip inquiry',
        'message' => 'Tell me about the next hike.',
    ])->assertOk();

    Mail::assertSent(ContactMail::class, fn ($mail) => $mail->hasTo('owner@kivulini.test'));
});
