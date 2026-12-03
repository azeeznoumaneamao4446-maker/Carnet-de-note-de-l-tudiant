# Carnet de notes étudiant

Application web (HTML, CSS, JavaScript, PHP — sans base de données) permettant à un étudiant de saisir ses notes et de suivre :
- sa **moyenne générale pondérée** et sa **mention** ;
- sa **marche de progression** (graphique de la moyenne cumulée) et sa **tendance** ;
- ses **moyennes par matière** ;
- la **note nécessaire** au prochain devoir pour atteindre un objectif.

Les notes sont stockées dans `data/notes.json`.

## Lancer

**Docker**
```bash
docker build -t carnet-notes .
docker run -p 8080:80 -v "$(pwd)/data:/var/www/html/data" carnet-notes
```
Puis ouvrir http://localhost:8080

**PHP intégré**
```bash
php -S localhost:8080 -t public
```

## Tests
```bash
php tests/lint.php
php tests/smoke.php
```

## API (`public/api/notes.php`)
| Méthode | URL | Effet |
|---|---|---|
| GET | `/api/notes.php` | Notes + moyenne, mention, matières, progression |
| GET | `/api/notes.php?objectif=14&coef=2` | + note nécessaire |
| POST | `/api/notes.php` (JSON `matiere, intitule, note, coefficient, date`) | Ajoute une note |
| DELETE | `/api/notes.php?id=…` (ou `id=all`) | Supprime |

## Répartition de l'équipe
| Rôle | Branche | Fichiers |
|---|---|---|
| Dev A . Koffi Lahoban Jean Eudes · Données | `feature/donnees` | `data/notes.json`, `src/Stockage.php` |
| Dev B ·Dally Yvan Abel . Logique | `feature/calcul` | `src/Carnet.php`, `public/api/notes.php` |
| Dev C · Monso Yavo Samuel . Interface | `feature/interface` | `public/style.css`, `public/app.js` |
| Dev D · Azeez Noumane Amao Lead | `main`, `docs/readme` | `public/index.html`, `.gitignore`, `Dockerfile`, CI, tests, `README.md` — version `v1.0` |
