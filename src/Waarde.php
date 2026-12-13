<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw;

/**
 * Interne helpers om RDW-velden (die altijd als tekst binnenkomen) om te zetten.
 *
 * @internal
 */
final class Waarde
{
    private const LEEG = ['', 'Niet geregistreerd', 'N.v.t.'];

    /** @param array<string, mixed> $data */
    public static function tekst(array $data, string $veld): ?string
    {
        $waarde = $data[$veld] ?? null;

        if ($waarde === null) {
            return null;
        }

        $waarde = trim((string) $waarde);

        return in_array($waarde, self::LEEG, true) ? null : $waarde;
    }

    /** @param array<string, mixed> $data */
    public static function getal(array $data, string $veld): ?float
    {
        $waarde = self::tekst($data, $veld);

        return $waarde !== null && is_numeric($waarde) ? (float) $waarde : null;
    }

    /** @param array<string, mixed> $data */
    public static function geheel(array $data, string $veld): ?int
    {
        $waarde = self::getal($data, $veld);

        return $waarde === null ? null : (int) round($waarde);
    }

    /** "Ja" / "Nee" naar bool. @param array<string, mixed> $data */
    public static function jaNee(array $data, string $veld): ?bool
    {
        return match (strtolower((string) self::tekst($data, $veld))) {
            'ja'    => true,
            'nee'   => false,
            default => null,
        };
    }

    /** RDW-datum "20110721" naar DateTimeImmutable. @param array<string, mixed> $data */
    public static function datum(array $data, string $veld): ?\DateTimeImmutable
    {
        $waarde = self::tekst($data, $veld);

        if ($waarde === null || !preg_match('/^\d{8}$/', $waarde)) {
            return null;
        }

        $datum = \DateTimeImmutable::createFromFormat(
            '!Ymd',
            $waarde,
            new \DateTimeZone('Europe/Amsterdam'),
        );

        return $datum === false ? null : $datum;
    }
}
