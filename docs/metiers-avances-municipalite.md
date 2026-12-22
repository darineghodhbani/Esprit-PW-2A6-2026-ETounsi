# Métiers avancés de la Municipalité

## Installation

Après avoir configuré la connexion dans `config.local.php`, importer
`database/municipalite-metiers-avances.sql` dans la base du site avec phpMyAdmin.
La migration est additive et peut être réexécutée. En ligne de commande, depuis
la racine du projet, on peut aussi lancer `C:\\xampp\\php\\php.exe scripts/migrate-metiers-municipalite.php`.
Une installation neuve avec `database/etounsi-complet.sql` contient ces tables.
Ce dernier fichier recrée des tables. Sauvegarder la base avant de l'importer.

## Démonstration

- Dans le Back Office, **Municipalité → Demandes** permet de filtrer par texte,
  statut et dates. Les 500 derniers résultats au maximum sont affichés.
- **Municipalité → Statistiques et historique** présente les totaux, les
  paiements par statut et les nouveaux dépôts et changements de statut.
  Les actions antérieures à la migration ne sont pas reconstituées.
- Depuis le récépissé du citoyen, télécharger le PDF ou utiliser l'impression.
  Le PDF texte prend en charge les caractères latins Windows-1252. Pour les
  autres écritures, utiliser l'impression du navigateur.
- Les rendez-vous confirmés dans les 24 heures donnent lieu à une notification
  unique. Le suivi du citoyen vérifie ses rappels lors de la visite. Pour les
  créer même sans visite, exécuter périodiquement
  `C:\\xampp\\php\\php.exe scripts/rappels-municipalite.php` depuis la racine
  du projet, par exemple toutes les 15 minutes avec le Planificateur de tâches.
  Le serveur PHP et le serveur SQL doivent être disponibles.
  Sur Windows, `scripts/installer-rappels-municipalite.ps1` crée une tâche
  toutes les 15 minutes pour la session Windows ouverte. Elle utilise par défaut
  `C:\\xampp\\php\\php.exe`. Sur cette machine, la tâche
  `E-Tounsi-Municipalite-Rappels` a été installée pour le dossier de travail.
  Après déplacement du projet, supprimer cette tâche dans le Planificateur et
  relancer le script depuis le nouveau dossier.

## Paiement

Le parcours Konnect existant utilise les paramètres `konnect_api_key`,
`konnect_wallet_id`, `konnect_api_base` et `public_url` de
`config.local.php`. Ne pas publier les secrets. Utiliser le bac à sable pour
les essais et vérifier le retour de paiement avec un compte de test.
Le paiement de démonstration est disponible uniquement avec
`app_env = development` et ne débite aucune somme. Un paiement réel exige un
compte Konnect autorisé et une configuration validée.

## Vérification

Depuis la racine, lancer
`C:\\xampp\\php\\php.exe scripts/test-metiers-municipalite.php`.
Le test vérifie les requêtes et la génération PDF sans modifier les dossiers.
