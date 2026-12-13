<h1 align="center">🚗 rdw-php</h1>

<p align="center">
  Lichtgewicht PHP-library voor de <a href="https://opendata.rdw.nl">open data van de RDW</a>.<br/>
  Kentekens valideren, netjes opmaken en voertuiggegevens ophalen. Zonder dependencies.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.1+" />
  <img src="https://img.shields.io/badge/dependencies-0-e63946?style=flat-square" alt="0 dependencies" />
  <img src="https://img.shields.io/github/actions/workflow/status/DuncanElfrink/rdw-php/tests.yml?style=flat-square&label=tests" alt="Tests" />
  <img src="https://img.shields.io/badge/licentie-MIT-0d1117?style=flat-square" alt="MIT" />
</p>

---

## ✨ Wat kan het?

- ✅ **Kentekens valideren** volgens alle 14 Nederlandse sidecodes
- ✏️ **Opmaken met streepjes**: `16rsl9` → `16-RSL-9`
- 🔎 **Voertuig opzoeken**: merk, model, bouwjaar, kleur, gewicht, trekgewicht, catalogusprijs…
- ⛽ **Brandstof & vermogen**: kW, pk, verbruik, CO₂, hybride/elektrisch
- 🗓️ **APK**: vervaldatum, verlopen ja/nee, dagen te gaan
- 🚨 **Status**: WAM-verzekerd, openstaande terugroepactie, import, tellerstandoordeel
- 🔌 **Eigen HTTP-client** mogelijk (caching, Guzzle, Laravel HTTP…)

## 📦 Installatie

```bash
composer require duncanelfrink/rdw-php
```

Of zonder Composer: kopieer de map `src/` en registreer een PSR-4 autoloader voor `DuncanElfrink\Rdw\`.

## 🚀 Gebruik

### Kenteken opzoeken

```php
use DuncanElfrink\Rdw\Rdw;

$rdw  = new Rdw();
$auto = $rdw->zoek('16-RSL-9'); // null als het kenteken niet bestaat

echo $auto->merkEnModel();      // Toyota Auris
echo $auto->bouwjaar();         // 2011
echo $auto->brandstof();        // Benzine / Elektriciteit
echo $auto->vermogenPk();       // 99
echo $auto->apkVervaldatum()->format('d-m-Y'); // 13-05-2027

if ($auto->apkVerlopen()) {
    echo 'APK is verlopen!';
}
```

### Alleen kentekens valideren en opmaken (geen API-call)

```php
use DuncanElfrink\Rdw\Kenteken;

Kenteken::isGeldig('16-RSL-9');      // true
Kenteken::van('16rsl9')->opgemaakt(); // "16-RSL-9"
Kenteken::van('16rsl9')->kaal();      // "16RSL9"
Kenteken::van('16rsl9')->sidecode();  // 7
Kenteken::probeer('onzin');           // null
```

### Als JSON-endpoint (bijv. voor een occasion-formulier)

```php
header('Content-Type: application/json');

$auto = (new Rdw())->zoek($_GET['kenteken'] ?? '');

echo json_encode($auto?->toArray());
```

### Andere RDW-datasets

Elke dataset die op kenteken te doorzoeken is, kun je ruw opvragen:

```php
$carrosserie = $rdw->dataset('vezc-m2t6', Kenteken::van('16-RSL-9'));
```

### App-token en eigen HTTP-client

Zonder token geldt een beperkte rate limit. Vraag gratis een app-token aan op [opendata.rdw.nl](https://opendata.rdw.nl):

```php
use DuncanElfrink\Rdw\Http\CurlClient;

$rdw = new Rdw(new CurlClient(appToken: 'jouw-token', timeout: 5));
```

Wil je caching of een andere HTTP-library? Implementeer `DuncanElfrink\Rdw\Http\HttpClient` (één methode) en geef die mee.

## ⚠️ Foutafhandeling

| Exception | Wanneer |
|---|---|
| `OngeldigKentekenException` | De invoer is geen geldig kenteken (er wordt dan géén API-call gedaan) |
| `VerbindingException` | RDW niet bereikbaar, timeout of ongeldig antwoord |
| `RdwException` | Basisklasse, vang deze om alles af te handelen |

## 🧪 Testen

```bash
composer install
composer test
```

De tests draaien volledig offline met een nep-HTTP-client.

## 📄 Licentie

MIT. Data afkomstig van de [RDW Open Data](https://opendata.rdw.nl) (CC0).

---

<p align="center">
  Gemaakt door <a href="https://websjef.nl">Websjef</a> 👨‍🍳
</p>
