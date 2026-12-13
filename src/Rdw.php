<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw;

use DuncanElfrink\Rdw\Exception\OngeldigKentekenException;
use DuncanElfrink\Rdw\Exception\RdwException;
use DuncanElfrink\Rdw\Exception\VerbindingException;
use DuncanElfrink\Rdw\Http\CurlClient;
use DuncanElfrink\Rdw\Http\HttpClient;

/**
 * Client voor de open data van de RDW (opendata.rdw.nl).
 *
 *   $rdw = new Rdw();
 *   $auto = $rdw->zoek('16-RSL-9');
 *   echo $auto?->merkEnModel();
 */
final class Rdw
{
    public const BASIS_URL = 'https://opendata.rdw.nl/resource/';

    public const DATASET_VOERTUIGEN = 'm9d7-ebf2';
    public const DATASET_BRANDSTOF  = '8ys7-d773';

    private readonly HttpClient $http;

    public function __construct(?HttpClient $http = null)
    {
        $this->http = $http ?? new CurlClient();
    }

    /**
     * Zoekt een voertuig op kenteken. Geeft null terug als de RDW het kenteken niet kent.
     *
     * @throws OngeldigKentekenException Als de invoer geen geldig kenteken is.
     * @throws VerbindingException       Als de RDW niet bereikbaar is.
     */
    public function zoek(string|Kenteken $kenteken): ?Voertuig
    {
        $kenteken = $kenteken instanceof Kenteken ? $kenteken : Kenteken::van($kenteken);

        $voertuigen = $this->dataset(self::DATASET_VOERTUIGEN, $kenteken);

        if ($voertuigen === []) {
            return null;
        }

        return Voertuig::vanRdw(
            $voertuigen[0],
            $this->dataset(self::DATASET_BRANDSTOF, $kenteken),
        );
    }

    /**
     * Zoals zoek(), maar gooit een exception als het voertuig niet bestaat.
     *
     * @throws RdwException
     */
    public function haal(string|Kenteken $kenteken): Voertuig
    {
        return $this->zoek($kenteken)
            ?? throw new RdwException(sprintf('Geen voertuig gevonden met kenteken %s.', $kenteken instanceof Kenteken ? $kenteken : Kenteken::van($kenteken)));
    }

    /**
     * Haalt ruwe regels op uit een willekeurige RDW-dataset op kenteken,
     * bijv. 'vezc-m2t6' (carrosserie) of '3huj-srit' (assen).
     *
     * @return list<array<string, mixed>>
     */
    public function dataset(string $datasetId, Kenteken $kenteken): array
    {
        if (!preg_match('/^[a-z0-9]{4}-[a-z0-9]{4}$/', $datasetId)) {
            throw new RdwException(sprintf('Ongeldige dataset-id "%s".', $datasetId));
        }

        return $this->http->getJson(
            self::BASIS_URL . $datasetId . '.json',
            ['kenteken' => $kenteken->kaal()],
        );
    }
}
