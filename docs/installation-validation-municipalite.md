# Installer et valider le module Municipalité

Le code est commun dans le dépôt Git. Chaque installation conserve toutefois sa configuration `config.local.php`, sa base MySQL et ses comptes.

## Nouvelle installation XAMPP

1. Extraire le dossier `E-Tounsi` dans `C:\xampp\htdocs\E-Tounsi`.
2. Démarrer Apache et MySQL dans XAMPP.
3. Pour une base neuve uniquement, importer `database/etounsi-complet.sql` dans phpMyAdmin. Ce script recrée `etounsi_validation`; ne pas l’importer si cette base contient des données à conserver.
4. Copier `config.local.example.php` en `config.local.php` à la racine et vérifier l’hôte, le port, la base, l’utilisateur et le mot de passe MySQL. Ne pas publier `config.local.php` sur Git.
5. Ouvrir `http://localhost/E-Tounsi/index.php?page=login`, se connecter avec un compte actif dont le rôle global est `admin`, puis ouvrir le tableau de bord.
6. Dans **Municipalité**, ouvrir **Services** ou **Demandes**.

## Base déjà installée

Ne pas importer le script complet sur une base contenant des données à conserver. Sélectionner la base utilisée par `config.local.php` dans phpMyAdmin, puis importer `database/municipalite-integration.sql` pour installer ou mettre à jour le schéma municipal.

Les pages Back Office Municipalité sont accessibles à tout compte actif ayant le rôle global `admin`. La Municipalité n’utilise pas de rôle Agent ni d’habilitation supplémentaire. Une coéquipière se connectant sur la même base doit avoir son propre compte actif avec le rôle `admin`. Les comptes créés dans des bases locales séparées ne sont pas partagés par Git.

Après avoir récupéré cette version, importez aussi `database/relation-propriete-municipalite.sql` dans la base sélectionnée si vous utilisez le service « Autorisation d’occupation du domaine public ». Cette migration est additive et réexécutable. Les formulaires municipaux ordinaires et les rendez-vous restent compatibles avec une base ancienne pendant cette mise à jour.

## Comprendre une liste de demandes vide

L’écran **Demandes des citoyens** liste les lignes de `municipalite_demande` dans la base effectivement configurée. S’il n’y a aucune ligne, la page propose maintenant un état vide explicite : il faut déposer une demande depuis le Front Office pour qu’elle apparaisse ici. Les demandes d’une autre base MySQL ne peuvent pas s’afficher dans celle-ci.

## Diagnostic et routes

- Connexion : `index.php?page=login`
- Tableau de bord : `index.php?page=dashboard`
- Services municipaux : `index.php?page=admin-services`
- Demandes municipales : `index.php?page=admin-demandes-municipales`
- **403 / accès refusé** : vérifier que le compte est actif et que `citoyen.role` vaut `admin` dans la base de cette installation.
- **Erreur PDO / table inconnue** : vérifier MySQL et importer le script municipal dans la base configurée.
- **Demandes vides** : vérifier le nombre de lignes de `municipalite_demande` dans cette base, puis soumettre une demande de test depuis le Front Office.
