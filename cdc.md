# Cahier des charges : Welcobook

> Le livret d'accueil de votre location, en un QR code.

## 1. Le projet

Welcobook est un SaaS qui permet à un hôte de créer un livret d'accueil numérique et de le partager avec ses voyageurs grâce à un QR code affiché dans le logement.

## 2. Problème

- Les voyageurs posent souvent les mêmes questions (Wi-Fi, arrivée, départ, poubelles, bonnes adresses).
- Un livret papier se périme et coûte du temps à mettre à jour.
- Les voyageurs étrangers ne lisent pas forcément le français.

## 3. Cible

- **Principale :** hôtes en location courte durée (dont ceux qui louent sur Airbnb), public essentiellement français.
- **Secondaire :** gîtes, chambres d'hôtes, locations saisonnières, conciergeries.

## 4. Parcours

**Hôte :** il crée un compte, ajoute un logement, remplit le livret, télécharge le QR code et l'affiche.

**Voyageur :** il scanne le QR code et consulte le livret dans son navigateur, sans compte ni application.

## 4.5 Construction du book

- Poser des questions de façon simple, quel est le code Wifi, heure de depart..
- Construit une page par default selon les questions/réponses
- Devra etre editable comme un editeur de théme/page builder en drag and drop

## 5. Périmètre de la première version 

### Inclus

- Inscription et connexion de l'hôte
- Création et modification d'un ou plusieurs logements
- Livret organisé en rubriques :
  - bienvenue
  - arrivée et départ
  - Wi-Fi
  - équipements
  - règlement intérieur
  - contacts et urgences
  - bonnes adresses
- QR code unique par logement, inchangé quand le livret est modifié
- Téléchargement d'un support imprimable avec le QR code
- Page voyageur pensée pour le mobile
- Livret en français et en anglais
- Book de demonstration via un lien sur page home

### Exclu pour le moment

- Réservation et paiement des séjours
- Synchronisation avec les plateformes de location
- Messagerie entre hôte et voyageur
- Application mobile native

## 6. Exigences

- **Simplicité :** un premier livret créé en une dizaine de minutes.
- **Accessibilité :** textes lisibles, bons contrastes, navigation au clavier.
- **Sécurité :** le livret peut contenir un code Wi-Fi ou un code d'accès. L'adresse doit être impossible à deviner, les pages ne doivent pas être indexées et l'hôte doit pouvoir changer le lien s'il a fuité (le QR code est alors à réimprimer).
- **RGPD :** collecter le minimum de données, informer les utilisateurs, permettre la suppression du compte.
- **Marque :** ne pas utiliser le nom ou le logo d'Airbnb comme élément de marque.

## 7. Concurrence

Produits repérés lors d'une recherche web rapide, à étudier plus en détail :

- StayScan
- HostBook
- Touch Stay
- Le livret numérique de Gîtes de France (développé avec StyQR)

**Différenciation visée** : un produit pensé en français, rapide à remplir, avec un prix clair pour les petits hôtes.

## 8. Modèle économique 

Piste : 

- Periode d'essai de deux semaine
- Construction du book
- Payant aprés deux semaine. 

## 9. Questions ouvertes

- [ ] Quelle technologie et quel hébergement ?


- [ ] Quel prix et quelles limites pour l'offre gratuite ? 
1 logement: 9,99e (default page) + XX pour spécifique builder option
2 logement: 15,99 (default page) + XX pour spécifique builder option
3 logement 19,99 (default page) + XX pour spécifique builder option

- [ ] Faut-il d'autres langues que le français et l'anglais ? (espagnol et italien)
- [ ] La traduction est-elle saisie par l'hôte ou automatique ? (auto)
- [ ] Les noms de domaine `welcobook.com` et `welcobook.fr` sont-ils libres ?
- [ ] La marque Welcobook est-elle disponible à l'INPI ?
