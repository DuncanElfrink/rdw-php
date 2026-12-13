<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw;

/**
 * Een gekentekend voertuig (dataset m9d7-ebf2), met zijn brandstofgegevens.
 */
final class Voertuig
{
    /**
     * @param array<string, mixed> $data
     * @param list<Brandstof>      $brandstoffen
     */
    private function __construct(
        private readonly array $data,
        private readonly array $brandstoffen,
    ) {
    }

    /**
     * @param array<string, mixed>             $data
     * @param list<array<string, mixed>>       $brandstoffen
     */
    public static function vanRdw(array $data, array $brandstoffen = []): self
    {
        $regels = array_map(Brandstof::vanRdw(...), $brandstoffen);
        usort($regels, fn (Brandstof $a, Brandstof $b) => ($a->volgnummer() ?? 0) <=> ($b->volgnummer() ?? 0));

        return new self($data, $regels);
    }

    // ── Identificatie ─────────────────────────────────────────────

    /** Opgemaakt kenteken, bijv. "16-RSL-9". Bijzondere kentekens komen kaal terug. */
    public function kenteken(): string
    {
        $ruw = (string) ($this->data['kenteken'] ?? '');

        return Kenteken::probeer($ruw)?->opgemaakt() ?? Kenteken::normaliseer($ruw);
    }

    public function merk(): ?string
    {
        return Waarde::tekst($this->data, 'merk');
    }

    public function model(): ?string
    {
        return Waarde::tekst($this->data, 'handelsbenaming');
    }

    /** Bijv. "Toyota Auris" (met nette hoofdletters). */
    public function merkEnModel(): string
    {
        $tekst = trim(($this->merk() ?? '') . ' ' . ($this->model() ?? ''));

        return ucwords(strtolower($tekst), " -");
    }

    public function voertuigsoort(): ?string
    {
        return Waarde::tekst($this->data, 'voertuigsoort');
    }

    public function inrichting(): ?string
    {
        return Waarde::tekst($this->data, 'inrichting');
    }

    public function kleur(): ?string
    {
        return Waarde::tekst($this->data, 'eerste_kleur');
    }

    public function tweedeKleur(): ?string
    {
        return Waarde::tekst($this->data, 'tweede_kleur');
    }

    // ── Datums ────────────────────────────────────────────────────

    public function datumEersteToelating(): ?\DateTimeImmutable
    {
        return Waarde::datum($this->data, 'datum_eerste_toelating');
    }

    public function bouwjaar(): ?int
    {
        return ($datum = $this->datumEersteToelating()) ? (int) $datum->format('Y') : null;
    }

    public function datumEersteTenaamstellingNl(): ?\DateTimeImmutable
    {
        return Waarde::datum($this->data, 'datum_eerste_tenaamstelling_in_nederland');
    }

    public function datumTenaamstelling(): ?\DateTimeImmutable
    {
        return Waarde::datum($this->data, 'datum_tenaamstelling');
    }

    /** True als de auto geïmporteerd is (eerste toelating ligt vóór de eerste NL-tenaamstelling). */
    public function isImport(): bool
    {
        $toelating = $this->datumEersteToelating();
        $nl = $this->datumEersteTenaamstellingNl();

        return $toelating !== null && $nl !== null && $toelating < $nl;
    }

    // ── APK ───────────────────────────────────────────────────────

    public function apkVervaldatum(): ?\DateTimeImmutable
    {
        return Waarde::datum($this->data, 'vervaldatum_apk');
    }

    public function apkVerlopen(?\DateTimeInterface $op = null): bool
    {
        $vervaldatum = $this->apkVervaldatum();
        $op ??= new \DateTimeImmutable('today', new \DateTimeZone('Europe/Amsterdam'));

        return $vervaldatum !== null && $vervaldatum < $op;
    }

    /** Aantal dagen tot de APK verloopt (negatief = al verlopen). */
    public function dagenTotApk(?\DateTimeInterface $op = null): ?int
    {
        $vervaldatum = $this->apkVervaldatum();

        if ($vervaldatum === null) {
            return null;
        }

        $op ??= new \DateTimeImmutable('today', new \DateTimeZone('Europe/Amsterdam'));
        $verschil = (new \DateTimeImmutable($op->format('Y-m-d')))->diff(new \DateTimeImmutable($vervaldatum->format('Y-m-d')));

        return (int) $verschil->format('%r%a');
    }

    // ── Techniek ──────────────────────────────────────────────────

    /** @return list<Brandstof> */
    public function brandstoffen(): array
    {
        return $this->brandstoffen;
    }

    /** Bijv. "Benzine" of "Benzine / Elektriciteit". */
    public function brandstof(): ?string
    {
        $namen = array_filter(array_map(fn (Brandstof $b) => $b->omschrijving(), $this->brandstoffen));

        return $namen === [] ? null : implode(' / ', array_unique($namen));
    }

    public function isHybride(): bool
    {
        return count($this->brandstoffen) > 1;
    }

    public function isVolledigElektrisch(): bool
    {
        return $this->brandstoffen !== []
            && array_reduce($this->brandstoffen, fn (bool $carry, Brandstof $b) => $carry && $b->isElektrisch(), true);
    }

    /** Vermogen van de (hoofd)motor in kW. */
    public function vermogenKw(): ?float
    {
        foreach ($this->brandstoffen as $brandstof) {
            if (($kw = $brandstof->vermogenKw()) !== null) {
                return $kw;
            }
        }

        return null;
    }

    public function vermogenPk(): ?int
    {
        $kw = $this->vermogenKw();

        return $kw === null ? null : (int) round($kw * 1.35962);
    }

    public function cilinderinhoud(): ?int
    {
        return Waarde::geheel($this->data, 'cilinderinhoud');
    }

    public function aantalCilinders(): ?int
    {
        return Waarde::geheel($this->data, 'aantal_cilinders');
    }

    public function aantalZitplaatsen(): ?int
    {
        return Waarde::geheel($this->data, 'aantal_zitplaatsen');
    }

    public function aantalDeuren(): ?int
    {
        return Waarde::geheel($this->data, 'aantal_deuren');
    }

    public function massaLeeg(): ?int
    {
        return Waarde::geheel($this->data, 'massa_ledig_voertuig');
    }

    public function massaRijklaar(): ?int
    {
        return Waarde::geheel($this->data, 'massa_rijklaar');
    }

    public function maxMassa(): ?int
    {
        return Waarde::geheel($this->data, 'toegestane_maximum_massa_voertuig');
    }

    public function trekgewichtGeremd(): ?int
    {
        return Waarde::geheel($this->data, 'maximum_trekken_massa_geremd');
    }

    public function trekgewichtOngeremd(): ?int
    {
        return Waarde::geheel($this->data, 'maximum_massa_trekken_ongeremd');
    }

    public function energielabel(): ?string
    {
        return Waarde::tekst($this->data, 'zuinigheidsclassificatie');
    }

    public function catalogusprijs(): ?int
    {
        return Waarde::geheel($this->data, 'catalogusprijs');
    }

    // ── Status ────────────────────────────────────────────────────

    public function isWamVerzekerd(): ?bool
    {
        return Waarde::jaNee($this->data, 'wam_verzekerd');
    }

    public function heeftOpenstaandeTerugroepactie(): ?bool
    {
        return Waarde::jaNee($this->data, 'openstaande_terugroepactie_indicator');
    }

    public function isGeexporteerd(): ?bool
    {
        return Waarde::jaNee($this->data, 'export_indicator');
    }

    public function isTaxi(): ?bool
    {
        return Waarde::jaNee($this->data, 'taxi_indicator');
    }

    /** Bijv. "Logisch", "Onlogisch" of "Geen oordeel". */
    public function tellerstandoordeel(): ?string
    {
        return Waarde::tekst($this->data, 'tellerstandoordeel');
    }

    // ── Overig ────────────────────────────────────────────────────

    /** @return array<string, mixed> De ruwe RDW-data, voor velden zonder eigen methode. */
    public function ruw(): array
    {
        return $this->data;
    }

    /** Handig voor een JSON-endpoint of om op te slaan in je database. */
    public function toArray(): array
    {
        return [
            'kenteken'              => $this->kenteken(),
            'merk'                  => $this->merk(),
            'model'                 => $this->model(),
            'voertuigsoort'         => $this->voertuigsoort(),
            'inrichting'            => $this->inrichting(),
            'kleur'                 => $this->kleur(),
            'bouwjaar'              => $this->bouwjaar(),
            'datum_eerste_toelating' => $this->datumEersteToelating()?->format('Y-m-d'),
            'import'                => $this->isImport(),
            'apk_vervaldatum'       => $this->apkVervaldatum()?->format('Y-m-d'),
            'brandstof'             => $this->brandstof(),
            'vermogen_kw'           => $this->vermogenKw(),
            'vermogen_pk'           => $this->vermogenPk(),
            'cilinderinhoud'        => $this->cilinderinhoud(),
            'zitplaatsen'           => $this->aantalZitplaatsen(),
            'deuren'                => $this->aantalDeuren(),
            'massa_rijklaar'        => $this->massaRijklaar(),
            'trekgewicht_geremd'    => $this->trekgewichtGeremd(),
            'energielabel'          => $this->energielabel(),
            'catalogusprijs'        => $this->catalogusprijs(),
            'wam_verzekerd'         => $this->isWamVerzekerd(),
            'terugroepactie'        => $this->heeftOpenstaandeTerugroepactie(),
            'tellerstandoordeel'    => $this->tellerstandoordeel(),
        ];
    }
}
