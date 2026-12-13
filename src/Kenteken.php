<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw;

use DuncanElfrink\Rdw\Exception\OngeldigKentekenException;

/**
 * Een Nederlands kenteken: normaliseren, valideren en netjes opmaken met streepjes.
 *
 *   $k = Kenteken::van('16-rsl-9');
 *   $k->kaal();      // "16RSL9"
 *   $k->opgemaakt(); // "16-RSL-9"
 *   $k->sidecode();  // 7
 */
final class Kenteken
{
    /**
     * Sidecodes 1 t/m 14. L = letter, D = cijfer.
     * Elke sidecode: [patroon, groepslengtes].
     *
     * @var array<int, array{0: string, 1: list<int>}>
     */
    private const SIDECODES = [
        1  => ['LLDDDD', [2, 2, 2]], // XX-99-99
        2  => ['DDDDLL', [2, 2, 2]], // 99-99-XX
        3  => ['DDLLDD', [2, 2, 2]], // 99-XX-99
        4  => ['LLDDLL', [2, 2, 2]], // XX-99-XX
        5  => ['LLLLDD', [2, 2, 2]], // XX-XX-99
        6  => ['DDLLLL', [2, 2, 2]], // 99-XX-XX
        7  => ['DDLLLD', [2, 3, 1]], // 99-XXX-9
        8  => ['DLLLDD', [1, 3, 2]], // 9-XXX-99
        9  => ['LLDDDL', [2, 3, 1]], // XX-999-X
        10 => ['LDDDLL', [1, 3, 2]], // X-999-XX
        11 => ['LLLDDL', [3, 2, 1]], // XXX-99-X
        12 => ['LDDLLL', [1, 2, 3]], // X-99-XXX
        13 => ['DLLDDD', [1, 2, 3]], // 9-XX-999
        14 => ['DDDLLD', [3, 2, 1]], // 999-XX-9
    ];

    private function __construct(
        private readonly string $kaal,
        private readonly int $sidecode,
    ) {
    }

    /**
     * @throws OngeldigKentekenException
     */
    public static function van(string $invoer): self
    {
        $kaal = self::normaliseer($invoer);
        $sidecode = self::bepaalSidecode($kaal);

        if ($sidecode === null) {
            throw OngeldigKentekenException::voor($invoer);
        }

        return new self($kaal, $sidecode);
    }

    public static function probeer(string $invoer): ?self
    {
        try {
            return self::van($invoer);
        } catch (OngeldigKentekenException) {
            return null;
        }
    }

    public static function isGeldig(string $invoer): bool
    {
        return self::probeer($invoer) !== null;
    }

    /** Hoofdletters, zonder streepjes, spaties en andere tekens. */
    public static function normaliseer(string $invoer): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($invoer));
    }

    public function kaal(): string
    {
        return $this->kaal;
    }

    public function sidecode(): int
    {
        return $this->sidecode;
    }

    public function opgemaakt(): string
    {
        $groepen = [];
        $positie = 0;

        foreach (self::SIDECODES[$this->sidecode][1] as $lengte) {
            $groepen[] = substr($this->kaal, $positie, $lengte);
            $positie += $lengte;
        }

        return implode('-', $groepen);
    }

    public function equals(self $ander): bool
    {
        return $this->kaal === $ander->kaal;
    }

    public function __toString(): string
    {
        return $this->opgemaakt();
    }

    private static function bepaalSidecode(string $kaal): ?int
    {
        if (strlen($kaal) !== 6) {
            return null;
        }

        $patroon = (string) preg_replace(['/[A-Z]/', '/[0-9]/'], ['L', 'D'], $kaal);

        foreach (self::SIDECODES as $nummer => [$sidecodePatroon]) {
            if ($patroon === $sidecodePatroon) {
                return $nummer;
            }
        }

        return null;
    }
}
