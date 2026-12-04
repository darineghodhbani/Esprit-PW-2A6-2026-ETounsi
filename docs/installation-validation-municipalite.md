# Installer le Back Office Municipalité sur un autre PC

Le dépôt contient le code du Back Office, mais Git ne transfère ni la base MySQL locale, ni `config.local.php`, ni les comptes et leurs rôles. Chaque PC doit donc être configuré séparément. Pour une validation sur un seul PC du groupe, tous les membres doivent utiliser cette même installation et cette même base.

## Nouvelle installation XAMPP

1. Extraire l’archive en gardant le dossier `E-Tounsi` dans `C:\xampp\htdocs\E-Tounsi`.
2. Démarrer Apache et MySQL dans XAMPP.
3. Pour une installation neuve, ouvrir `http://localhost/phpmyadmin/` et importer `database/etounsi-complet.sql` sans sélectionner de base. Ce script recrée `etounsi_validation` et insère les données de démonstration : ne pas l’importer sur une base qui contient des données à garder.
4. Copier `config.local.example.php` en `config.local.php` à la racine du projet. Pour XAMPP standard, utiliser `127.0.0.1`, port `3306`, base `etounsi_validation`, utilisateur `root`, mot de passe vide. Adapter ces valeurs si MySQL local est configuré autrement. Ne pas envoyer `config.local.php` sur Git.
5. En local (`app_env` à `development`), le CAPTCHA est désactivé pour que l’inscription et la connexion fonctionnent sans dépendre de Google. Ouvrir `http://localhost/E-Tounsi/index.php?page=login` et utiliser le compte de démonstration : `admin@etounsi.tn` / `password`.
6. Ouvrir `http://localhost/E-Tounsi/index.php?page=dashboard`, puis **Municipalité → Services**, **Demandes** ou **Accès des agents municipaux**.

Sur une base existante, ne pas importer le script complet. Sélectionner la base configurée dans `config.local.php` et importer `database/municipalite-integration.sql` pour installer le schéma Municipalité sans remplacer les données des autres modules. Utiliser un compte actif dont le rôle global est `admin` pour gérer le Back Office.

## Installation sur une base déjà existante

Ne pas importer le script complet sur une base de validation qui contient des données à conserver. Sélectionner la base configurée dans `config.local.php`, puis importer `database/municipalite-integration.sql`. Ce script crée également la table des habilitations. Vérifier ensuite les rôles et la table avec la requête ci-dessous.

```sql
SELECT id_citoyen, nom, prenom, email, role, actif
FROM citoyen
WHERE role IN ('admin', 'agent');

SHOW TABLES LIKE 'municipalite_agent_access';
```

Pour accorder l’accès métier à un agent, ouvrir **Back Office → Municipalité → Accès des agents municipaux**, cocher Lecture ou Traitement, puis enregistrer. Un compte agent sans droit municipal n’accède pas aux demandes. Les comptes des autres PC ne sont pas automatiquement ajoutés à la base locale.

## Diagnostic rapide

- **Redirection vers Connexion** : se connecter avec un compte actif.
- **403 / accès refusé** : le compte doit avoir le rôle global `admin` pour gérer les services et les agents ; un agent doit recevoir une habilitation municipale pour consulter ou traiter les demandes.
- **Erreur PDO / base inconnue** : vérifier que MySQL tourne, que la base a été importée et que `config.local.php` pointe vers cette base.
- **Table municipale inconnue** : importer le script municipal correspondant dans la base effectivement configurée.
- **La page s’ouvre, mais les autres ordinateurs ne voient pas les mêmes comptes ou demandes** : ils utilisent des bases distinctes. Pour partager les données, il faut que toutes les installations pointent vers le serveur MySQL commun de l’équipe ; ne pas exposer le MySQL local publiquement.

## Routes de validation

- Connexion : `index.php?page=login`
- Tableau de bord : `index.php?page=dashboard`
- Services municipaux (admin) : `index.php?page=admin-services`
- Demandes municipales : `index.php?page=admin-demandes-municipales`
- Attribution des droits agents : `index.php?page=admin-municipalite-agents`

Les routes sont protégées côté serveur. Masquer ou afficher un lien dans le menu ne remplace pas la vérification de rôle et d’habilitation.
