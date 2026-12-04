# Musée des Réussites de l'Humanité · 2006–2046

Nuit de l'Info 2026, défi « Re-bienvenue au PHP ». Site fait en PHP, sans JavaScript ni framework.

## Lancer

    php -S localhost:8000

puis http://localhost:8000 (ou copier le dossier dans `htdocs` avec XAMPP).

## Fichiers

- `index.php` : la page et son style
- `data.php` : les salles et les pièces
- `lib.php` : fonctions (session, cookies, liens, voix)
- `action.php` : thème, taille du texte, voix
- `audio.php` : envoie le son de la lecture à voix haute

La lecture à voix haute a besoin d'Internet côté serveur (cURL ou `allow_url_fopen`). Les sons sont gardés dans `cache/`.
