# Quendistudio.Support

Wtyczka Winter CMS — system zgłoszeń wsparcia w panelu administracyjnym dla agencji i ich klientów.

Po wdrożeniu projektu u klienta zgłoszenia o błędy, pytania i prośby o funkcje trafiają do jednego miejsca w CMS zamiast do rozproszonych wątków e-mail.

## Funkcje

- Zarządzanie zgłoszeniami w backendzie
- Konfigurowalne typy i statusy zgłoszeń
- Wątek wiadomości na zgłoszenie
- Wiadomości RTF z obrazami inline (chronione przechowywanie, gdy obraz nie pochodzi z Media Managera ani z zewnętrznego URL)
- Powiadomienia e-mail dla zespołu wsparcia i właścicieli zgłoszeń
- Zastępuje `Renatio.Support` (≤ 1.0.1) ze ścieżką migracji danych

> **Ważne:** wtyczka działa **wyłącznie w backendzie**. Brak integracji z frontendem lub Winter User — zgodnie z założeniem oryginału Renatio.

## Instalacja

### Composer (zalecane)

```bash
composer require quendistudio/support
php artisan plugin:refresh Quendistudio.Support
```

### Ręcznie

Sklonuj do `plugins/quendistudio/support`, następnie:

```bash
php artisan plugin:refresh Quendistudio.Support
```

## Użycie

Po instalacji menu **Support** w backendzie umożliwia zarządzanie zgłoszeniami, typami i statusami.

### Ustawienia

**Ustawienia → Support** — zespół powiadamiany przy nowym zgłoszeniu lub odpowiedzi.

### Uprawnienia

Dla konta klienta przyznaj tylko **Zarządzaj zgłoszeniami**. Typy i statusy — dla personelu wsparcia. **Dostęp zespołu wsparcia** — widok wszystkich zgłoszeń.

### Szablony e-mail

Trzy szablony (**Ustawienia → Poczta → Szablony**):

| Szablon | Kiedy wysyłany |
|---------|----------------|
| **Nowe zgłoszenie** | Do zespołu przy utworzeniu |
| **Nowa odpowiedź** | Do zespołu lub właściciela |
| **Zamknięte zgłoszenie** | Do właściciela lub zespołu |

### Artisan

```bash
php artisan support:migrate-inline-images
php artisan support:migrate-inline-images --execute
```

## Aktualizacja z Renatio.Support

Wtyczka deklaruje `'replaces' => ['Renatio.Support' => '<= 1.0.1']`.

1. Zainstaluj `Quendistudio.Support`.
2. Uruchom `php artisan winter:up` — `convert_data.php` przemianowuje tabele i ustawienia `renatio_support_*` na `quendistudio_support_*`.

## Podziękowania i genealogia

Rozwinięcie na **Winter CMS 1.2.x** pluginu **[Renatio.Support](https://octobercms.com/plugin/renatio-support)** (October CMS 1.x).

- **Renatio** — oryginalny *Backend Support*: zgłoszenia w backendzie, typy, statusy, wiadomości, e-maile. Dystrybuowany bezpłatnie w marketplace October, gdy ekosystem wtyczek był w dużej mierze open source.
- Historyczne źródła online nie są już dostępne.
- **Quendistudio** — port na Winter, migracja namespace, chronione obrazy inline, e-maile HTML, Purify, bieżąca konserwacja.

Dziękujemy Renatio za pierwotny projekt i udostępnienie go społeczności.

## Uwagi przed publikacją

| Temat | Status |
|-------|--------|
| Zależność od innych wtyczek Quendistudio | **Brak** — instalacja samodzielna |
| `stevebauman/purify` | Wymagane — rejestrowane przez wtyczkę |
| [Quendistudio.Skin](https://github.com/quendistudio/skin) | **Opcjonalne** — renderuje `controllers/tickets/_breadcrumb_buttons.htm` na liście; upraszcza też menu boczne Support przy obu wtyczkach |
| Frontend | **Poza zakresem** |
| Zastosowanie ogólne | **Tak** dla agencji wdrażających Winter dla klientów |
| Fabryki testowe | Tylko dev (`laracasts/testdummy`) |

## Licencja

MIT — zobacz [LICENCE.md](LICENCE.md).
