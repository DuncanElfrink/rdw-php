<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw\Tests;

use DuncanElfrink\Rdw\Exception\OngeldigKentekenException;
use DuncanElfrink\Rdw\Kenteken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class KentekenTest extends TestCase
{
    /** @return array<string, array{string, string, int}> */
    public static function sidecodes(): array
    {
        return [
            'sidecode 1'  => ['AB1234', 'AB-12-34', 1],
            'sidecode 2'  => ['1234AB', '12-34-AB', 2],
            'sidecode 3'  => ['12AB34', '12-AB-34', 3],
            'sidecode 4'  => ['AB12CD', 'AB-12-CD', 4],
            'sidecode 5'  => ['ABCD12', 'AB-CD-12', 5],
            'sidecode 6'  => ['12ABCD', '12-AB-CD', 6],
            'sidecode 7'  => ['16RSL9', '16-RSL-9', 7],
            'sidecode 8'  => ['1ABC23', '1-ABC-23', 8],
            'sidecode 9'  => ['AB123C', 'AB-123-C', 9],
            'sidecode 10' => ['A123BC', 'A-123-BC', 10],
            'sidecode 11' => ['ABC12D', 'ABC-12-D', 11],
            'sidecode 12' => ['A12BCD', 'A-12-BCD', 12],
            'sidecode 13' => ['1AB234', '1-AB-234', 13],
            'sidecode 14' => ['123AB4', '123-AB-4', 14],
        ];
    }

    #[DataProvider('sidecodes')]
    public function testHerkentEnFormatteertAlleSidecodes(string $kaal, string $opgemaakt, int $sidecode): void
    {
        $kenteken = Kenteken::van($kaal);

        self::assertSame($kaal, $kenteken->kaal());
        self::assertSame($opgemaakt, $kenteken->opgemaakt());
        self::assertSame($sidecode, $kenteken->sidecode());
        self::assertSame($opgemaakt, (string) $kenteken);
    }

    public function testNormaliseertRommeligeInvoer(): void
    {
        self::assertSame('16-RSL-9', Kenteken::van(' 16 - rsl - 9 ')->opgemaakt());
        self::assertSame('16-RSL-9', Kenteken::van('16.rsl.9')->opgemaakt());
    }

    /** @return array<string, array{string}> */
    public static function ongeldig(): array
    {
        return [
            'leeg'          => [''],
            'te kort'       => ['AB123'],
            'te lang'       => ['AB12345'],
            'alleen letters' => ['ABCDEF'],
            'alleen cijfers' => ['123456'],
            'onbekend patroon' => ['A1B2C3'],
        ];
    }

    #[DataProvider('ongeldig')]
    public function testWeigertOngeldigeKentekens(string $invoer): void
    {
        self::assertFalse(Kenteken::isGeldig($invoer));
        self::assertNull(Kenteken::probeer($invoer));

        $this->expectException(OngeldigKentekenException::class);
        Kenteken::van($invoer);
    }

    public function testEquals(): void
    {
        self::assertTrue(Kenteken::van('16-RSL-9')->equals(Kenteken::van('16rsl9')));
        self::assertFalse(Kenteken::van('16-RSL-9')->equals(Kenteken::van('AB-12-34')));
    }
}
