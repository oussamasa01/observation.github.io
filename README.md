# Cahier des Observations — Student Observations Management System

Application web complète remplaçant le cahier papier des observations des élèves.
Backend **Laravel 13** + **MySQL/MariaDB** + **Sanctum**, frontend **React/Vite**, export PDF avec **DomPDF**.

L'application est alimentée par les **vraies listes PDF** fournies (`169 élèves`, `8 classes`, année `2026/2027`).
Aucune donnée d'observation fictive n'est préchargée : l'historique se remplit uniquement par les utilisateurs.

## Démarrage rapide

Prérequis : PHP 8.3+, Composer, Node.js 20+, MariaDB/MySQL (`mariadb-install-db`, `mariadbd`), Poppler (`pdftotext`, `pdfimages`) et MuPDF (`mutool`).

```bash
./scripts/start.sh
```

Le script initialise une base MariaDB **dans le projet** (`.data/mariadb`), crée l'utilisateur et la base,
applique les migrations, puis lance l'API et le frontend :

- Interface : **http://127.0.0.1:5173**
- API : **http://127.0.0.1:8000/api**
- Connexion initiale : **admin@ecole.ma** / **admin12345**

Pour arrêter l'API et le frontend : `pkill -f "artisan serve"` et `pkill -f "vite"`.
La base reste dans `.data/mariadb` et conserve ses données entre les redémarrages.

## Installation manuelle

```bash
cd backend
composer install
# Le fichier .env est déjà configuré pour MySQL sur le port 3307
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000

cd ../frontend
npm install
npm run dev
```

Importer les listes de référence (déjà copiées dans `backend/storage/app/reference_lists/`) :

```bash
cd backend
php artisan students:import storage/app/reference_lists
```

Importer les **vraies photos** contenues dans ces mêmes PDF (sans recréer les élèves) :

```bash
php artisan students:import-photos                 # les 8 listes
php artisan students:import-photos --dry-run       # vérification sans écriture
php artisan students:import-photos --file=storage/app/reference_lists/1AP-1.pdf
```

Réinitialiser complètement la base (données de démonstration supprimées) :

```bash
php artisan migrate:fresh --seed
php artisan students:import storage/app/reference_lists
php artisan students:import-photos
```

## Déploiement InfinityFree (gratuit, sans carte)

InfinityFree ne permet pas de changer le document root : on upload **tout le projet Laravel** dans `htdocs`, puis deux fichiers `.htaccess` font office de faux document root. Le frontend React est copié dans `public/`, donc API, photos et interface partagent le même domaine.

Préparer l'export depuis la machine locale :

```bash
./scripts/export-infinityfree.sh
```

Cela génère :

```text
dist-infinityfree/
├── htdocs/        # à uploader dans le htdocs InfinityFree
└── cahier.sql     # à importer via phpMyAdmin
```

Avant l'upload, éditer `dist-infinityfree/htdocs/.env` avec les valeurs du panneau InfinityFree :

```env
APP_URL=https://VOTRE-SOUS-DOMAINE.epizy.com
DB_HOST=sqlXXX.epizy.com
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
FRONTEND_URL=https://VOTRE-SOUS-DOMAINE.epizy.com
```

`APP_KEY` est repris automatiquement du `.env` local : ne le régénérez pas si vous restaurez la base existante.

Ensuite :

1. Créer la base MySQL dans le panneau InfinityFree.
2. Importer `cahier.sql` avec phpMyAdmin.
3. Uploader **tout le contenu** de `dist-infinityfree/htdocs/` dans le `htdocs/` du compte.
4. Activer le SSL gratuit et vérifier `https://VOTRE-SOUS-DOMAINE.epizy.com/api/health`.

Limites connues : pas de CLI (donc pas de `php artisan` en ligne), pas de cron, pas de queue worker, et les imports PDF de 10 Mo peuvent dépasser les limites du plan gratuit. Les photos et le logo sont déjà inclus dans l'export via `storage/app/public`.

## Tests et vérifications

La suite de tests utilise SQLite en mémoire et ne touche jamais la base MariaDB de production.

```bash
cd backend
php artisan test --compact          # 45 tests : auth, rôles, CRUD, import PDF/photos, filtres, dashboard, PDF, paramètres
vendor/bin/pint --test              # style PHP

cd ../frontend
npm run lint                        # avertissements React non bloquants
npm run build                       # build de production dans frontend/dist
```

Les tests d'import lisent le vrai PDF `1AP-1.pdf` et vérifient la détection des doublons avant enregistrement.

## Fonctionnalités

- **Dashboard** : statistiques réelles (élèves, classes, observations, activité 30 jours), répartition par catégorie, activité mensuelle, dernières observations, accès rapide.
- **Classes** : CRUD, effectif et nombre d'observations, import PDF avec **prévisualisation éditable**, détection et ignorement des doublons.
- **Élèves** : Recherche (nom/prénom/numéro), filtre par classe, pagination, fiche complète, **photo réelle extraite du PDF**, modification du numéro et de la classe, suppression protégée.
- **Observations** : ajout rapide depuis la fiche élève ou la liste globale, 9 catégories, filtres (catégorie, période, classe, texte), modification et suppression avec confirmation, historique chronologique.
- **Rapports PDF** : fiche individuelle, rapport de classe (effectif + observations), rapport par période, rapport par catégorie. A4, logo, identité de l'établissement, tableaux, répartition et numérotation des pages.
- **Paramètres** : nom/sous-titre de l'établissement, année scolaire, coordonnées, couleur d'accent et **logo téléversable** (remplaçable à tout moment). Le logo fourni est préinstallé dans `frontend/public/logo.png` (interface) et `backend/storage/app/public/branding/logo.png` (paramètres et rapports PDF).
- **Comptes enseignants** : l'administrateur crée, liste et supprime des comptes `teacher` depuis « Utilisateurs » ; les mots de passe sont hachés, les doublons d'e-mail refusés et les tokens révoqués à la suppression. Les routes de gestion sont protégées par un middleware `admin` (un enseignant ne peut pas y accéder).
- **Sécurité** : authentification Sanctum (tokens), routes API protégées, validation serveur et frontend, suppressions confirmées, mot de passe haché, CORS limité au frontend.

## Import PDF — method

`App\Services\PdfStudentParser` utilise `pdftotext -bbox` (Poppler) et les **coordonnées des mots** du PDF :
les noms sur deux lignes restent attachés à la bonne fiche, les colonnes et les libellés de classe sont
reconnus, et les éventuels numéros d'élèves sont conservés. Les données sont **toujours** présentées dans
un écran de prévisualisation : rien n'est enregistré avant validation humaine. Les lignes marquées
« À vérifier » ou « Doublon » ne sont pas sélectionnées par défaut.

## Photos des élèves

`App\Services\PdfPhotoExtractor` extrait les images JPEG intégrées avec `pdfimages -j` et utilise
`mutool draw -F trace` pour connaître la position exacte de chaque portrait dans la page.
Les photos sont appariées aux libellés d'élèves par **ligne et colonne**, puis validées avec les décalages
constants du document source (`x = 11.01 pt`, `y = 52.68 pt`). Toute divergence est signalée et laissée
à la validation manuelle : aucune photo n'est associée « au hasard ».

Les fichiers sont enregistrés dans `storage/app/public/students/{classe}/{id}.jpg` et servis via
`/storage/...` (lien symbolique `public/storage`). La colonne `students.photo_path` conserve le chemin ;
aucune image n'est stockée en Base64 dans MySQL. Les élèves sans photo affichent
`/default-avatar.svg`, et uniquement eux.

Un rapport `storage/app/private/photo-import-report.json` liste, pour chaque PDF, les photos extraites,
les associations (avec l'image source et les écarts de position) et les éventuels cas à valider.
La fiche PDF individuelle affiche également le portrait quand il existe.

## Structure

```
backend/
  app/Http/Controllers/   API REST (auth, dashboard, classes, élèves, observations, imports, rapports, paramètres)
  app/Models/             SchoolClass, Student, Observation, Setting, User
  app/Services/           PdfStudentParser (listes PDF) + PdfPhotoExtractor (photos PDF)
  app/Console/Commands/   students:import, students:import-photos
  database/migrations/    schéma (classes, élèves, observations, paramètres, rôle utilisateur)
  database/factories/     factories pour les tests
  tests/Feature/          tests API (auth, import, CRUD, filtres, dashboard, rapports, paramètres)
  resources/views/reports/document.blade.php   modèle PDF A4
frontend/
  src/api/                client HTTP (token Sanctum, gestion d'erreurs, téléchargement PDF)
  src/components/         layout, modales, tableaux, StudentAvatar, picker d'élèves, notifications
  src/context/            authentification + notifications visuelles
  src/pages/              Dashboard, Classes, Élèves, Fiche élève, Observations, Rapports, Paramètres
```

## API (principaux endpoints)

| Méthode | Route | Description |
|---|---|---|
| POST | `/api/auth/login` | Connexion (token Sanctum) |
| GET | `/api/dashboard` | Statistiques et activité |
| GET/POST | `/api/classes` | Liste / création de classes |
| GET/PUT/DELETE | `/api/classes/{id}` | Détail / modification / suppression |
| GET | `/api/classes/{id}/students` | Élèves d'une classe |
| GET/POST | `/api/students` | Recherche paginée / création |
| GET/PUT/DELETE | `/api/students/{id}` | Fiche / modification / suppression |
| GET | `/api/students/{id}/observations` | Historique filtrable |
| GET/POST | `/api/observations` | Liste filtrable / création |
| PUT/DELETE | `/api/observations/{id}` | Modification / suppression |
| POST | `/api/imports/preview` | Extraction PDF (sauvegarde) |
| POST | `/api/imports/commit` | Enregistrement des lignes validées |
| GET | `/api/reports/...` | Génération des PDF |
| GET/POST | `/api/settings` | Identité visuelle |

## Notes

- La base de données est configurée dans `backend/.env` : `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=cahier`.
  Pour utiliser un MySQL standard sur le port 3306, modifiez ces valeurs et adaptez `scripts/start.sh`.
- Les élèves restent rattachés à leur historique : supprimer une classe détache ses élèves sans supprimer les observations.
- Les fichiers PDF de référence sont conservés dans `backend/storage/app/reference_lists/` pour permettre un ré-import.
