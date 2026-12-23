## Technologie

- Site, espace hôte, page voyageur : Inertia, React, TypeScript, Tailwind
- Back-end : Laravel (PHP)
- Données : PostgreSQL
- Éditeur en glisser-déposer : [Puck](https://puckeditor.com), un éditeur de pages pour React
- QR code : librairie PHP `endroid/qr-code`
- Essai de 14 jours et abonnements : Laravel Cashier (Stripe)
- Traduction automatique : API DeepL, librairie `deeplcom/deepl-php`
- Hébergement : Docker sur un VPS en Europe

## Développement

Seul Docker est nécessaire.

```bash
./bin/dev
```

- Application : http://162.19.241.44:8000
- E-mails de test (Mailpit) : http://162.19.241.44:8025
- Arrêt : `docker compose down`

Sur un serveur distant, renseigner `DEV_HOST`, `APP_URL` et `DEV_BIND_IP` dans `.env` (voir `.env.example`).

GitHub Actions lance les contrôles ci-dessous à chaque pull request et à chaque push sur `main`. Le workflow construit aussi l’image Docker de production et vérifie que sa route `/up` répond.

```bash
docker compose exec -u sail app composer ci:check   # formatage, types, analyse statique, tests
docker compose exec -u sail app composer lint       # corrige le formatage PHP
docker compose exec -u sail app npm run check:fix   # corrige le formatage front
```
