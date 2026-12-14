<?php

namespace App\Services;

class IntegrationCodeMapper
{
    /**
     * Bidirectional material code map: MM-SD code => PP-FI code.
     */
    private const MM_TO_PP = [
        'RM-EMS-999' => 'RM-AU',
        'RM-PRK-999' => 'RM-AG',
        'RM-BTU-ZRC' => 'SC-BTU',
        'FG-CNC-750' => 'FG-CIN-001',
        'FG-GLG-700' => 'FG-GEL-002',
    ];

    public static function toPpFi(string $mmCode): string
    {
        $key = strtoupper(trim($mmCode));

        return self::MM_TO_PP[$key] ?? $mmCode;
    }

    public static function toMmSd(string $ppCode): string
    {
        $key = strtoupper(trim($ppCode));
        $flipped = array_flip(self::MM_TO_PP);

        return $flipped[$key] ?? $ppCode;
    }

    public static function mapTable(): array
    {
        return self::MM_TO_PP;
    }
}
