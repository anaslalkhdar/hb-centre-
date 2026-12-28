# HB Center

Logiciel interne du cabinet HB Center (Casablanca) : agenda, athlètes, séances, forfaits et encaissements. Phase 1, un seul centre, interface en français.

## Stack réelle

Laravel **13** (PHP 8.3+) et PHPUnit 12. Laravel 11 est en fin de vie et bloqué par les avis de sécurité Composer ; Pest n’est pas compatible avec cette version de PHPUnit. Le frontend est React, Vite et TypeScript.

Les tests et l’installation locale utilisent SQLite. PostgreSQL 16 est le moteur prévu en production : les contraintes d’exclusion d’agenda ne s’activent que sur PostgreSQL.

## Prérequis

- PHP 8.3 ou plus, avec `pdo_sqlite`. Sur cette machine, XAMPP 8.0 est en tête du `PATH` : placez PHP 8.5 devant avant `composer` et `php artisan`.
- Composer
- Node.js 22 ou plus
- Docker, seulement si vous voulez PostgreSQL

```powershell
$env:Path = "C:\php-8.5.3;" + $env:Path
php -v
```

## Démarrage

```powershell
cd backend
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Dans un second terminal :

```powershell
cd frontend
copy .env.example .env
npm install
npm run dev
```

Ouvrez http://localhost:5173. Vite proxifie `/api` et `/sanctum` vers Laravel (`127.0.0.1:8000`) pour que le cookie de session Sanctum reste sur le même site.

## Comptes de démonstration

Mot de passe : `HbCenter-Demo-2026!`

| E-mail | Rôle |
| --- | --- |
| hamza@hbcenter.test | Admin |
| sara@hbcenter.test | Kinésithérapeute |
| omar@hbcenter.test | Ostéopathe |
| nadia@hbcenter.test | Secrétaire |

Changez ces mots de passe avant toute utilisation réelle. La secrétaire voit l’agenda, les forfaits et les paiements ; les champs cliniques sont absents de l’API. Le chiffre d’affaires n’est renvoyé qu’à l’admin.

## PostgreSQL

```powershell
docker compose up -d
```

Dans `backend/.env`, commentez SQLite et activez le bloc `pgsql` (`hb_center` / `hb` / `hb`), puis activez `pdo_pgsql` dans `php.ini` et relancez les migrations. Les chevauchements d’agenda sont alors refusés aussi par la base (`btree_gist`).

## Sauvegardes et clé

Les textes cliniques sont chiffrés avec `APP_KEY`. Une sauvegarde de la base sans cette clé est illisible.

```powershell
php artisan hb:backup-database
```

Le planificateur lance cette commande chaque jour à 02:00 (Africa/Casablanca) et expire les forfaits à 00:10. En production : `php artisan schedule:work` ou le cron `schedule:run`, HTTPS, et `SESSION_SECURE_COOKIE=true`.

## Tests

```powershell
cd backend
php artisan test
```
