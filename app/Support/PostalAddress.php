<?php

namespace App\Support;

final class PostalAddress
{
    public const DEFAULTS = [
        'address_line_1' => '',
        'address_line_2' => null,
        'address_line_3' => null,
        'area' => null,
        'city' => '',
        'state' => '',
        'country' => '',
        'postal_code' => '',
    ];

    public const LEGACY_KEYS = [
        'address_line_one' => 'address_line_1',
        'address_line_two' => 'address_line_2',
        'address_line_three' => 'address_line_3',
        'zip_code' => 'postal_code',
    ];

    /**
     * Maps legacy address field names to the shared postal address format.
     */
    public static function normalize(array $address): array
    {
        foreach (self::LEGACY_KEYS as $old => $current) {
            if (array_key_exists($old, $address)) {
                $address += [$current => $address[$old]];
                unset($address[$old]);
            }
        }

        return $address;
    }

    /**
     * Provides the shared validation limits for employee and office addresses.
     */
    public static function rules(): array
    {
        return [
            'address_line_1' => 'required|string|max:5000',
            'address_line_2' => 'nullable|string|max:5000',
            'address_line_3' => 'nullable|string|max:5000',
            'area' => 'nullable|string|max:191',
            'city' => 'required|string|max:191',
            'state' => 'required|string|max:191',
            'country' => 'required|string|max:191',
            'postal_code' => 'required|string|max:191',
        ];
    }
}
