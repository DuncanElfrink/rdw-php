<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw\Http;

use DuncanElfrink\Rdw\Exception\VerbindingException;

/**
 * Minimale HTTP-laag. Gebruik de meegeleverde CurlClient, of schrijf een eigen
 * implementatie (bijv. met Guzzle of met caching ervoor).
 */
interface HttpClient
{
    /**
     * Voert een GET-request uit en geeft de gedecodeerde JSON terug.
     *
     * @param array<string, string> $query
     * @return list<array<string, mixed>>
     *
     * @throws VerbindingException
     */
    public function getJson(string $url, array $query = []): array;
}
