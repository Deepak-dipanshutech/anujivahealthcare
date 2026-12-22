<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected static ?array $cache = null;

    /** What the contact page shows where the admin has saved nothing under Settings. */
    public const CONTACT_PAGE = [
        'store_address' => "Anujiva Healthcare Private Limited\n2nd Floor, Shop No. SF-22a, Sun Twilight, Metro Street, Sec-27, Opposite Delta-01 Metro Station, G.B. Nagar, Greater Noida, Uttar Pradesh - 201310",
        'contact_phone' => '+91 9821493222',
        'care_hours' => 'Monday to Saturday (9:00 AM - 6:00 PM)',
        'contact_email' => 'contact@anujivahealthcare.com',
        'website_address' => 'www.anujivahealthcare.com',
    ];

    /** Where the contact and consultation forms are sent when the admin has set nothing under Settings. */
    public const ENQUIRY_EMAIL = 'Anujivahealthcarepvtltd@gmail.com';

    protected static function booted(): void
    {
        static::saved(fn () => static::$cache = null);
        static::deleted(fn () => static::$cache = null);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        static::$cache ??= static::pluck('value', 'key')->all();
        $value = static::$cache[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
