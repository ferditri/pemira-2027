<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

final class VotingSchedule
{
    public static function startsAt(): ?CarbonImmutable
    {
        return self::parse(config('pemira.voting_start'));
    }

    public static function endsAt(): ?CarbonImmutable
    {
        return self::parse(config('pemira.voting_deadline'));
    }

    /**
     * Fail-closed: jika jadwal kosong/tidak valid, pemungutan suara dianggap tutup.
     */
    public static function isOpen(?CarbonInterface $now = null): bool
    {
        $start = self::startsAt();
        $end = self::endsAt();

        if ($start === null || $end === null) {
            return false;
        }

        $now ??= now();

        return $now >= $start && $now < $end;
    }

    private static function parse(mixed $value): ?CarbonImmutable
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }
    }
}
