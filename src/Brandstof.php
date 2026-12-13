<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw;

/**
 * Eén brandstofregel van een voertuig (dataset 8ys7-d773).
 * Een hybride heeft er meerdere, bijv. Benzine + Elektriciteit.
 */
final class Brandstof
{
    /** @param array<string, mixed> $data */
    private function __construct(private readonly array $data)
    {
    }

    /** @param array<string, mixed> $data */
    public static function vanRdw(array $data): self
    {
        return new self($data);
    }

    public function omschrijving(): ?string
    {
        return Waarde::tekst($this->data, 'brandstof_omschrijving');
    }

    public function volgnummer(): ?int
    {
        return Waarde::geheel($this->data, 'brandstof_volgnummer');
    }

    /** Netto maximum vermogen in kW (verbrandingsmotor). */
    public function vermogenKw(): ?float
    {
        return Waarde::getal($this->data, 'nettomaximumvermogen')
            ?? Waarde::getal($this->data, 'nominaal_continu_maximumvermogen');
    }

    /** Liter per 100 km, gecombineerd. */
    public function verbruikGecombineerd(): ?float
    {
        return Waarde::getal($this->data, 'brandstofverbruik_gecombineerd');
    }

    /** Gram CO2 per km, gecombineerd. */
    public function co2Gecombineerd(): ?int
    {
        return Waarde::geheel($this->data, 'co2_uitstoot_gecombineerd');
    }

    public function emissieklasse(): ?string
    {
        return Waarde::tekst($this->data, 'uitlaatemissieniveau');
    }

    public function isElektrisch(): bool
    {
        return strcasecmp((string) $this->omschrijving(), 'Elektriciteit') === 0;
    }

    /** @return array<string, mixed> De ruwe RDW-data. */
    public function ruw(): array
    {
        return $this->data;
    }
}
