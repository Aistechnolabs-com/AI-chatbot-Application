<?php
namespace App\Services;

use App\Models\CountryCode;
use Illuminate\Support\Facades\Cache;

class PhoneParser
{
    /**
     * Parse phone number and return country_code_id, dial_code and national_number
     */
    public static function parse(?string $phone): array
    {
        if (!$phone) {
            return self::emptyResult();
        }

        // Normalize: keep + and digits only
        $phone = preg_replace('/(?!^\+)[^\d]/', '', trim($phone));

        if (!str_starts_with($phone, '+')) {
            return self::emptyResult($phone);
        }


        // Cache active country codes (longest dial code first)
        $countryCodes = Cache::remember('country_codes_active_longest', 3600, function () {
            return CountryCode::query()
                ->where('is_active', 1)
                ->select('id', 'dial_code')
                ->get()
                ->sortByDesc(fn ($row) => strlen($row->dial_code))
                ->values();
        });

        foreach ($countryCodes as $row) {
            if (str_starts_with($phone, $row->dial_code)) {
                return [
                    'country_code_id'       => $row->id,
                    'dial_code'        => $row->dial_code,
                    'national_number' => substr($phone, strlen($row->dial_code)),
                    'phone'       => $phone,
                    'matched'          => true,
                ];
            }
        }

        return self::emptyResult($phone);
    }

    private static function emptyResult(?string $phone = null): array
    {
        return [
            'country_code_id'       => null,
            'dial_code'        => null,
            'national_number' => null,
            'phone'       => $phone,
            'matched'          => false,
        ];
    }
}
