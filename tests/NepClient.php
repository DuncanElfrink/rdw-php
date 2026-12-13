<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw\Tests;

use DuncanElfrink\Rdw\Http\HttpClient;

/** Geeft vaste antwoorden terug per dataset, zonder netwerk. */
final class NepClient implements HttpClient
{
    /** @var list<array{url: string, query: array<string, string>}> */
    public array $verzoeken = [];

    /** @param array<string, list<array<string, mixed>>> $antwoorden dataset-id => regels */
    public function __construct(private readonly array $antwoorden)
    {
    }

    public function getJson(string $url, array $query = []): array
    {
        $this->verzoeken[] = ['url' => $url, 'query' => $query];

        foreach ($this->antwoorden as $dataset => $regels) {
            if (str_contains($url, $dataset)) {
                return $regels;
            }
        }

        return [];
    }
}
