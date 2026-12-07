<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The admin email addresses that receive site notifications
 * (payments received, contact form messages).
 */
final class NotificationRecipients
{
    public const SETTING_KEY = 'notification_emails';

    public const FALLBACK = 'info@kivuliniadventures.com';

    /**
     * Addresses saved in the admin panel, or the configured default when none are saved.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $saved = Setting::get(self::SETTING_KEY, []);

        if (is_array($saved) && $saved !== []) {
            return array_values($saved);
        }

        return [self::default()];
    }

    /**
     * @param  list<string>  $emails
     */
    public static function save(array $emails): void
    {
        Setting::put(self::SETTING_KEY, array_values(array_unique(array_map(
            fn (string $email): string => mb_strtolower(trim($email)),
            $emails,
        ))));
    }

    public static function default(): string
    {
        return config('mail.contact_address') ?: config('mail.from.address') ?: self::FALLBACK;
    }
}
