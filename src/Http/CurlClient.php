<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw\Http;

use DuncanElfrink\Rdw\Exception\VerbindingException;

final class CurlClient implements HttpClient
{
    /**
     * @param string|null $appToken Optionele Socrata app-token voor hogere rate limits
     *                              (gratis aan te vragen op opendata.rdw.nl).
     */
    public function __construct(
        private readonly ?string $appToken = null,
        private readonly int $timeout = 10,
    ) {
        if (!extension_loaded('curl')) {
            throw new VerbindingException('De PHP-extensie curl is vereist voor CurlClient.');
        }
    }

    public function getJson(string $url, array $query = []): array
    {
        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        $headers = ['Accept: application/json'];
        if ($this->appToken !== null) {
            $headers[] = 'X-App-Token: ' . $this->appToken;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_USERAGENT      => 'duncanelfrink/rdw-php',
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $fout = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new VerbindingException('RDW niet bereikbaar: ' . $fout);
        }

        if ($status !== 200) {
            throw new VerbindingException(sprintf('RDW gaf HTTP %d terug.', $status));
        }

        $data = json_decode((string) $body, true);

        if (!is_array($data) || !array_is_list($data)) {
            throw new VerbindingException('RDW gaf ongeldige JSON terug.');
        }

        return $data;
    }
}
