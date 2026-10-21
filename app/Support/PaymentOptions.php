<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The payment methods a customer can pick when booking, and the transfer
 * details shown for the manual ones. Edited from the admin "Payment Settings" page.
 */
class PaymentOptions
{
    public const ONLINE = 'online';

    public const INSTAPAY = 'instapay';

    public const BANK_TRANSFER = 'bank_transfer';

    public const LABELS = [
        self::ONLINE => 'دفع أونلاين (فيزا / محفظة)',
        self::INSTAPAY => 'إنستاباي',
        self::BANK_TRANSFER => 'تحويل بنكي',
    ];

    /**
     * Setting keys (and their defaults) managed by the admin settings page.
     */
    public const SETTINGS = [
        // Off until the Paymob live integration ID is sorted out; turn on from admin → Payment Settings.
        'payment_online_enabled' => false,
        'payment_instapay_enabled' => true,
        'instapay_address' => null,
        'instapay_phone' => null,
        'instapay_link' => null,
        'instapay_account_name' => null,
        'payment_bank_enabled' => true,
        'bank_name' => null,
        'bank_account_name' => null,
        'bank_account_number' => null,
        'bank_iban' => null,
        'bank_branch' => null,
        'transfer_note_ar' => null,
        'transfer_note_en' => null,
    ];

    public static function setting(string $key): mixed
    {
        return Setting::get($key, self::SETTINGS[$key] ?? null);
    }

    public static function paymobConfigured(): bool
    {
        $config = config('services.paymob');

        return filled($config['secret_key'] ?? null)
            && filled($config['public_key'] ?? null)
            && (filled($config['integration_id_card'] ?? null) || filled($config['integration_id_wallet'] ?? null));
    }

    /**
     * Enabled methods, in display order. Online also needs Paymob keys in .env.
     * InstaPay / bank transfer bookings are sent to the admin as a request;
     * the admin follows up with the customer (optionally sharing the
     * transfer-details link from the booking's admin page).
     *
     * @return list<string>
     */
    public static function enabled(): array
    {
        $methods = [];

        if ((bool) self::setting('payment_online_enabled') && self::paymobConfigured()) {
            $methods[] = self::ONLINE;
        }

        if ((bool) self::setting('payment_instapay_enabled')) {
            $methods[] = self::INSTAPAY;
        }

        if ((bool) self::setting('payment_bank_enabled')) {
            $methods[] = self::BANK_TRANSFER;
        }

        return $methods;
    }

    public static function isManual(?string $method): bool
    {
        return in_array($method, [self::INSTAPAY, self::BANK_TRANSFER], true);
    }

    public static function label(?string $method): ?string
    {
        return isset(self::LABELS[$method]) ? __(self::LABELS[$method]) : null;
    }

    /**
     * The account details to show the customer for a manual method, as
     * [label => value] pairs (empty values skipped).
     *
     * @return array<string, string>
     */
    public static function details(string $method): array
    {
        $fields = match ($method) {
            self::INSTAPAY => [
                'عنوان إنستاباي' => 'instapay_address',
                'رقم الموبايل' => 'instapay_phone',
                'اسم صاحب الحساب' => 'instapay_account_name',
            ],
            self::BANK_TRANSFER => [
                'البنك' => 'bank_name',
                'اسم صاحب الحساب' => 'bank_account_name',
                'رقم الحساب' => 'bank_account_number',
                'IBAN' => 'bank_iban',
                'الفرع' => 'bank_branch',
            ],
            default => [],
        };

        return collect($fields)
            ->mapWithKeys(fn ($key, $label) => [__($label) => (string) self::setting($key)])
            ->filter(fn ($value) => filled($value))
            ->all();
    }

    public static function instapayLink(): ?string
    {
        return self::setting('instapay_link') ?: null;
    }

    public static function transferNote(): ?string
    {
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';

        return self::setting("transfer_note_{$locale}") ?: self::setting('transfer_note_ar') ?: null;
    }
}
