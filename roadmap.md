# Roadmap Welcobook : version 1

Référence : [cdc.md](cdc.md). Stack : Laravel 13 (PHP 8.5), Inertia, React 19, TypeScript, Tailwind, PostgreSQL, Puck, Laravel Cashier (Stripe), DeepL, Docker sur un VPS en Europe.

Les phases de la version 1 se suivent dans l'ordre. Une phase est terminée quand sa ligne « Terminé quand » est vérifiée.

## Phase 0 : Préalables

À lancer tout de suite, car le nom et le domaine conditionnent la suite.

- [ ] Vérifier la disponibilité de `welcobook.fr` et `welcobook.com`, puis les réserver
- [ ] Trancher les [décisions ouvertes](#décisions-ouvertes) qui bloquent les phases 4 et 7
- [ ] Choisir l'hébergeur du VPS, le service d'envoi d'e-mails et le stockage des sauvegardes
- [ ] Ouvrir les comptes Stripe et DeepL (clés de test)

**Terminé quand :** le domaine est réservé et la marque vérifiée.

> Le domaine est inscrit dans chaque QR code imprimé. Il doit être définitif avant qu'un premier hôte imprime le sien.

## Phase 1 : Socle technique

- [x] Initialiser le dépôt Git et le `.gitignore`
- [x] Créer le projet Laravel avec le kit de démarrage React (Inertia, TypeScript, Tailwind)
- [x] Écrire le `docker-compose.yml` de développement avec Sail : application, PostgreSQL, worker de file d'attente, planificateur, boîte e-mail de test
- [x] Écrire le `Dockerfile` de production (image multi-étapes : build des assets, puis PHP)
- [x] Écrire le `.env.example`, sans aucun secret réel
- [x] Mettre en place les tests (Pest), le formatage et l'analyse statique
- [x] Mettre en place l'intégration continue : tests, build des assets, build de l'image

**Terminé quand :** le projet démarre avec une seule commande et les tests passent en CI.

## Phase 2 : Comptes et logements

- [x] Inscription, connexion, déconnexion, mot de passe oublié
- [x] Vérification de l'adresse e-mail
- [x] Création, modification et suppression d'un ou plusieurs logements
- [x] Contrôle d'accès : un hôte ne voit que ses logements
- [x] Suppression du compte et de toutes ses données

**Terminé quand :** les tests prouvent qu'un hôte ne peut pas accéder aux données d'un autre.

## Phase 3 : Questionnaire et contenu du livret

- [x] Modèle de données : rubriques, réponses, blocs de page en `jsonb` avec numéro de version
- [x] Questionnaire simple, une question à la fois, avec reprise là où l'hôte s'est arrêté
- [x] Rubriques : bienvenue, arrivée et départ, Wi-Fi, équipements, règlement intérieur, contacts et urgences, bonnes adresses
- [x] Chiffrement en base des codes Wi-Fi et d'accès
- [x] Génération de la page par défaut à partir des réponses

**Terminé quand :** un premier livret complet se crée en une dizaine de minutes. La durée reste à mesurer avec des hôtes.

## Phase 4 : Éditeur de page (drag and drop)

- [x] Intégrer Puck (`@puckeditor/core`) avec une version figée (0.24.3)
- [x] Créer un bloc par rubrique, plus les blocs libres : titre, texte, image, lien
- [x] Faire lire les réponses du questionnaire par les blocs, sans les recopier
- [x] Choix du thème : couleurs et police, avec contrôle du contraste
- [x] Envoi d'images : types et taille limités, redimensionnement, suppression des métadonnées (position GPS)
- [x] Brouillon, aperçu mobile, puis publication

**Terminé quand :** un hôte réorganise sa page, la publie, et une réponse modifiée s'y répercute sans perdre sa mise en page.

## Phase 5 : Page voyageur, QR code et support imprimable

- [x] Page voyageur pensée pour le mobile, sans compte ni application
- [x] Adresse impossible à deviner : jeton aléatoire distinct de l'identifiant du logement
- [x] Non-indexation : en-tête `X-Robots-Tag: noindex` et balise meta
- [x] Limitation du nombre de requêtes sur les adresses de livrets
- [x] QR code unique par logement avec `endroid/qr-code`, inchangé quand le livret est modifié
- [x] Changement de lien en cas de fuite, avec avertissement de réimpression
- [x] Support imprimable en PDF (A4 et A5) avec QR code et consigne en français et en anglais

**Terminé quand :** un QR code imprimé se scanne sur iPhone et sur Android, et l'ancien lien ne répond plus après un changement. Le scan avec un iPhone et un Android reste à vérifier sur des appareils physiques.

## Phase 7 : Essai et abonnements

- [x] Essai de 14 jours à l'inscription
- [ ] Deux formules Stripe mensuelles : 1 à 3 logements, et plus de 3 ([ADR](docs/adr/pricing.md))
- [ ] Paiement, changement de formule, résiliation et factures (portail client Stripe)
- [ ] Webhooks Stripe : paiement réussi, échec, résiliation
- [x] Limites appliquées selon la formule
- [x] E-mails avant la fin de l'essai et en cas d'échec de paiement
- [x] Comportement à l'expiration (voir décisions ouvertes)

Le code est en place et testé avec des événements simulés, désactivé tant que `BILLING_ENABLED=false`. Restent à configurer Stripe et à vérifier paiement, formules et résiliation en mode test ([ADR](docs/adr/billing.md)).

**Terminé quand :** les parcours essai, paiement, échec et résiliation passent en mode test Stripe.

## Phase 8 : Site public et conformité

- [x] Page d'accueil : promesse, fonctionnement, tarifs indicatifs, inscription
- [x] Livret de démonstration accessible par un lien depuis l'accueil, avec des données fictives
- [x] Référencement du site public (les livrets restent non indexés)
- [ ] Mentions légales, CGU, CGV et politique de confidentialité, à faire relire
- [ ] RGPD : collecte minimale, information des utilisateurs, liste des sous-traitants, durées de conservation
- [x] Vérifier qu’aucun nom ni logo de plateforme de réservation ne sert d’élément de marque

Les projets de textes sont dans [le dossier juridique](docs/phase-8-juridique.md). Les coordonnées de l’éditeur et de l’hébergeur, les conditions commerciales et les modalités de conservation restent à confirmer.

**Terminé quand :** un visiteur comprend l'offre, ouvre la démonstration et s'inscrit.

## Phase 9 : Qualité

- [ ] Accessibilité : contrastes, tailles de texte, navigation au clavier (éditeur compris)
- [ ] Performance de la page voyageur sur réseau mobile lent
- [ ] Revue de sécurité : accès aux données, envoi de fichiers, webhooks, en-têtes HTTP
- [ ] Tests de bout en bout : inscription, questionnaire, publication, scan, paiement
- [ ] Essai avec quelques vrais hôtes, en chronométrant la création du premier livret

**Terminé quand :** aucun défaut bloquant ne reste ouvert.

## Phase 10 : Mise en production

- [ ] Préparer le VPS : pare-feu, accès SSH par clé, mises à jour
- [ ] `docker-compose.prod.yml` : proxy HTTPS, application, worker, planificateur, PostgreSQL non exposé
- [ ] Configurer le DNS, le certificat HTTPS et les e-mails (SPF, DKIM, DMARC)
- [ ] **Configurer les services externes avant ouverture au public : Stripe et OVHcloud SMTP**
  - [ ] Définir les secrets dans l'environnement du serveur (fichier `.env` non versionné ou gestionnaire de secrets), jamais dans Git ni dans le frontend
  - [ ] Définir `APP_ENV=production`, `APP_DEBUG=false` et `APP_URL=https://<domaine-final>`
  - [ ] Configurer Stripe en mode test d'abord : `BILLING_ENABLED=true`, `STRIPE_KEY=pk_test_…`, `STRIPE_SECRET=sk_test_…`, `STRIPE_WEBHOOK_SECRET=whsec_…`
  - [ ] Créer les deux prix récurrents dans Stripe et renseigner leurs identifiants `price_…` dans `STRIPE_PRICE_STANDARD` et `STRIPE_PRICE_UNLIMITED` (ne pas mettre les montants dans ces variables)
  - [ ] Déclarer dans Stripe le webhook `https://<domaine-final>/stripe/webhook` avec les événements nécessaires au paiement, à l'échec et à la résiliation; mettre le secret de signature fourni dans `STRIPE_WEBHOOK_SECRET`
  - [ ] Vérifier paiement, changement de formule, portail client, échec et résiliation en mode test; au passage en production, remplacer les clés test et le secret webhook par les valeurs du mode réel, et vérifier les identifiants `price_…` réels
  - [ ] Configurer OVHcloud SMTP avec `MAIL_MAILER=smtp`, `MAIL_HOST=proX.mail.ovh.net` (remplacer `X` par le serveur indiqué dans OVH Manager), `MAIL_PORT=587`, `MAIL_SCHEME=smtp`, `MAIL_USERNAME=<adresse-email-OVH-complète>`, `MAIL_PASSWORD=<mot-de-passe-SMTP>`
  - [ ] Définir `MAIL_FROM_ADDRESS=<adresse-expéditrice-autorisée>` et `MAIL_FROM_NAME=Welcobook`; vérifier que l'adresse d'expédition est autorisée par le service OVH choisi
  - [ ] Fixer les limites d'envoi de campagne avec `CAMPAIGN_GLOBAL_INTERVAL_MINUTES` et `CAMPAIGN_GLOBAL_DAILY_LIMIT` selon les limites du contrat OVH et la réputation du domaine; commencer bas et augmenter progressivement
  - [ ] Vérifier la connexion SMTP et les e-mails transactionnels, puis envoyer une campagne pilote limitée avant tout envoi plus large
  - [ ] Garder `MAIL_PASSWORD`, `STRIPE_SECRET` et `STRIPE_WEBHOOK_SECRET` confidentiels; après leur ajout ou changement, reconstruire le cache de configuration Laravel sur le serveur et vérifier les journaux sans afficher les secrets
- [ ] Déploiement automatisé avec migrations et retour arrière possible
- [ ] Sauvegardes chiffrées hors du serveur (base, images, clé `APP_KEY` à part), avec test de restauration
- [ ] Suivi des erreurs, surveillance de disponibilité et journaux

**Terminé quand :** Stripe réel traite un paiement et les webhooks attendus, OVHcloud SMTP envoie correctement les e-mails prévus, un vrai scan fonctionne sur le domaine définitif et une sauvegarde a été restaurée.

## Hors version 1

- Réservation et paiement des séjours
- Synchronisation avec les plateformes de location
- Messagerie entre hôte et voyageur
- Application mobile native

## Décisions ouvertes

| Question | Proposition (à valider) | Bloque |
|---|---|---|
| Builder inclus ou en option payante, et son prix | à fixer | phase 7 |
| Ce qui est gratuit sans l'option « builder » | page par défaut sans drag and drop | phases 4 et 7 |
| Offre annuelle en plus du mensuel, TVA | à fixer | phase 7 |
| Page voyageur après un essai non payé | implémenté : en ligne 7 jours avec alerte à l'hôte, puis suspendue (à confirmer) | phase 7 |
| Espagnol et italien | après la version 1 | phase 6 |
| Correction manuelle des traductions par l'hôte | après la version 1 | phase 6 |

Prix arrêtés : 9,99 € par mois pour 1 à 3 logements, 19,99 € par mois au-delà ([ADR](docs/adr/pricing.md)).

## V2 — Phase 6 : Français et anglais

- [ ] Interface de la page voyageur en français et en anglais
- [ ] Traduction automatique du contenu avec DeepL, en tâche de fond à la publication
- [ ] Stockage des traductions par langue, pour ajouter d'autres langues plus tard
- [ ] Exclure de l'envoi à DeepL les codes Wi-Fi, les codes d'accès et les coordonnées
- [ ] Choix de la langue par le voyageur, avec détection de celle du navigateur
- [ ] Gérer une panne ou un quota dépassé : la page reste disponible en français

**Terminé quand :** un livret publié est consultable dans les deux langues.
