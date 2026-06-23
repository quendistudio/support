# Quendistudio.Support

Plugin Winter CMS — système de tickets de support dans le backend, pour les agences et leurs clients.

Vous livrez un projet à votre client en production : ce plugin permet de centraliser bugs, questions et demandes d’évolution dans le CMS, plutôt que dans des fils d’e-mails éparpillés.

## Fonctionnalités

- Gestion des tickets de support dans le backend
- Types et statuts de tickets personnalisables
- Fil de messages par ticket
- Messages enrichis et images intégrées (stockage protégé lorsqu’elles ne proviennent pas du Media Manager ou d’une URL externe)
- Notifications e-mail vers l’équipe support et les propriétaires de tickets
- Remplace `Renatio.Support` (≤ 1.0.1) avec migration des données

> **Important :** ce plugin est **réservé au backend**. Pas d’intégration frontend ni Winter User — c’est voulu, comme sur le plugin Renatio d’origine.

## Installation

### Composer (recommandé)

```bash
composer require quendistudio/support
php artisan plugin:refresh Quendistudio.Support
```

### Manuel

Clonez dans `plugins/quendistudio/support`, puis :

```bash
php artisan plugin:refresh Quendistudio.Support
```

## Utilisation

Après installation, le menu backend **Support** permet de gérer tickets, types et statuts.

### Paramètres

**Réglages → Support** — configurez l’équipe notifiée à la création d’un ticket ou d’une réponse.

### Permissions

Pour un compte client, accordez uniquement **Gérer les tickets**. Réservez la gestion des types/statuts à l’équipe support. **Accès équipe support** pour voir tous les tickets.

### Modèles d’e-mail

Trois modèles sont enregistrés (**Réglages → Courriel → Modèles de courriel**) :

| Modèle | Envoi |
|--------|--------|
| **Nouveau ticket** | À l’équipe support à la création |
| **Nouvelle réponse** | À l’équipe ou au propriétaire selon l’auteur |
| **Ticket fermé** | Au propriétaire ou à l’équipe selon qui ferme |

### Artisan

```bash
php artisan support:migrate-inline-images
php artisan support:migrate-inline-images --execute
```

## Migration depuis Renatio.Support

Le plugin déclare `'replaces' => ['Renatio.Support' => '<= 1.0.1']`.

1. Installez `Quendistudio.Support`.
2. Lancez `php artisan winter:up` — `convert_data.php` renomme les tables et réglages `renatio_support_*` vers `quendistudio_support_*`.

## Crédits & filiation

Évolution **Winter CMS 1.2.x** de **[Renatio.Support](https://octobercms.com/plugin/renatio-support)** (October CMS 1.x).

- **Renatio** — plugin *Backend Support* d’origine : tickets backend, types, statuts, messagerie, e-mails. Distribué gratuitement sur le marketplace October à l’époque open source du catalogue.
- Référence historique en ligne désormais indisponible.
- **Quendistudio** — port Winter, migration de namespace, images intégrées protégées, e-mails HTML, Purify, maintenance.

Merci à Renatio pour la conception initiale et la publication open source de cet outil.

## Notes publication publique

| Sujet | Statut |
|-------|--------|
| Dépendance autres plugins Quendistudio | **Aucune** — installation autonome |
| `stevebauman/purify` | Requis — enregistré par le plugin |
| [Quendistudio.Skin](https://github.com/quendistudio/skin) | **Optionnel** — affiche `controllers/tickets/_breadcrumb_buttons.htm` sur la liste ; simplifie aussi le menu latéral Support si les deux plugins sont installés |
| Frontend | **Hors périmètre** |
| Usage générique | **Oui** pour agences livrant des backends Winter à des clients |
| Factories de test | Dev uniquement (`laracasts/testdummy`) |

## Support

- Site : [quendistudio.com](https://quendistudio.com)

## Licence

MIT — voir [LICENCE.md](LICENCE.md).
