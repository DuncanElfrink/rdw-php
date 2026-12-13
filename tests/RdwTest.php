<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw\Tests;

use DuncanElfrink\Rdw\Exception\OngeldigKentekenException;
use DuncanElfrink\Rdw\Exception\RdwException;
use DuncanElfrink\Rdw\Rdw;
use PHPUnit\Framework\TestCase;

final class RdwTest extends TestCase
{
    private function rdw(?NepClient &$client = null): Rdw
    {
        $client = new NepClient([
            Rdw::DATASET_VOERTUIGEN => [self::fixture('voertuig')],
            Rdw::DATASET_BRANDSTOF  => self::fixture('brandstof'),
        ]);

        return new Rdw($client);
    }

    /** @return array<string, mixed>|list<array<string, mixed>> */
    private static function fixture(string $naam): array
    {
        return json_decode((string) file_get_contents(__DIR__ . "/fixtures/{$naam}.json"), true);
    }

    public function testZoektVoertuigMetKaalKentekenInDeQuery(): void
    {
        $rdw = $this->rdw($client);
        $rdw->zoek('16-rsl-9');

        self::assertCount(2, $client->verzoeken);
        self::assertStringEndsWith('m9d7-ebf2.json', $client->verzoeken[0]['url']);
        self::assertSame(['kenteken' => '16RSL9'], $client->verzoeken[0]['query']);
        self::assertStringEndsWith('8ys7-d773.json', $client->verzoeken[1]['url']);
    }

    public function testLeestVoertuiggegevens(): void
    {
        $auto = $this->rdw()->zoek('16RSL9');

        self::assertNotNull($auto);
        self::assertSame('16-RSL-9', $auto->kenteken());
        self::assertSame('Toyota Auris', $auto->merkEnModel());
        self::assertSame('Personenauto', $auto->voertuigsoort());
        self::assertSame('BLAUW', $auto->kleur());
        self::assertNull($auto->tweedeKleur(), '"Niet geregistreerd" wordt null');
        self::assertSame(2011, $auto->bouwjaar());
        self::assertSame('2027-05-13', $auto->apkVervaldatum()?->format('Y-m-d'));
        self::assertSame(1798, $auto->cilinderinhoud());
        self::assertSame(5, $auto->aantalZitplaatsen());
        self::assertSame(27400, $auto->catalogusprijs());
        self::assertSame('A', $auto->energielabel());
        self::assertTrue($auto->isWamVerzekerd());
        self::assertFalse($auto->heeftOpenstaandeTerugroepactie());
        self::assertFalse($auto->isImport());
        self::assertSame('Logisch', $auto->tellerstandoordeel());
    }

    public function testBrandstofEnVermogenVanHybride(): void
    {
        $auto = $this->rdw()->zoek('16RSL9');

        self::assertSame('Benzine / Elektriciteit', $auto?->brandstof());
        self::assertTrue($auto->isHybride());
        self::assertFalse($auto->isVolledigElektrisch());
        self::assertSame(73.0, $auto->vermogenKw());
        self::assertSame(99, $auto->vermogenPk());
        self::assertSame(93, $auto->brandstoffen()[0]->co2Gecombineerd());
    }

    public function testApkBerekeningen(): void
    {
        $auto = $this->rdw()->zoek('16RSL9');
        $peil = new \DateTimeImmutable('2027-05-01');

        self::assertFalse($auto?->apkVerlopen($peil));
        self::assertSame(12, $auto->dagenTotApk($peil));
        self::assertTrue($auto->apkVerlopen(new \DateTimeImmutable('2027-06-01')));
        self::assertSame(-19, $auto->dagenTotApk(new \DateTimeImmutable('2027-06-01')));
    }

    public function testImportWordtHerkend(): void
    {
        $data = self::fixture('voertuig');
        $data['datum_eerste_tenaamstelling_in_nederland'] = '20150301';

        $rdw = new Rdw(new NepClient([Rdw::DATASET_VOERTUIGEN => [$data]]));

        self::assertTrue($rdw->zoek('16RSL9')?->isImport());
    }

    public function testOnbekendKentekenGeeftNull(): void
    {
        $rdw = new Rdw(new NepClient([]));

        self::assertNull($rdw->zoek('AB-12-34'));
    }

    public function testHaalGooitExceptionBijOnbekendKenteken(): void
    {
        $rdw = new Rdw(new NepClient([]));

        $this->expectException(RdwException::class);
        $this->expectExceptionMessage('AB-12-34');
        $rdw->haal('ab1234');
    }

    public function testOngeldigKentekenRaaktDeApiNiet(): void
    {
        $client = new NepClient([]);
        $rdw = new Rdw($client);

        try {
            $rdw->zoek('niet-geldig');
            self::fail('Exception verwacht');
        } catch (OngeldigKentekenException) {
            self::assertSame([], $client->verzoeken);
        }
    }

    public function testToArray(): void
    {
        $array = $this->rdw()->zoek('16RSL9')?->toArray();

        self::assertSame('16-RSL-9', $array['kenteken']);
        self::assertSame(99, $array['vermogen_pk']);
        self::assertSame('2027-05-13', $array['apk_vervaldatum']);
    }
}
