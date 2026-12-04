# Contribution CNAM et connexion Google

Cette branche ajoute les cinq entités métier de la version corrigée du diagramme : `AssureSocial`, `Beneficiaire`, `DemandeRemboursement`, `DocumentCNAM` et `DecisionCNAM`. Le titulaire `SOI` est créé avec le dossier et une demande peut concerner n’importe quel bénéficiaire validé.

## Installation locale

1. Installer PHP 8.2 ou plus récent avec PDO MySQL, Fileinfo et mbstring, MySQL 8.0.16 ou plus récent, puis les dépendances PHP avec `composer install`.
2. Copier `config.local.example.php` vers `config.local.php`, puis adapter les paramètres à votre MySQL. Le fichier réel n’est pas suivi par Git.
3. Depuis le dépôt, lancer `php scripts/migrate-cnam.php`. La migration conserve les anciennes tables. Si elle détecte des données dans le modèle CNAM historique, elle s’arrête sans les remplacer : il faut alors préparer leur conversion avant de poursuivre.
4. Pour les pièces jointes, régler PHP à `upload_max_filesize=5M`, `post_max_size=16M` et `max_file_uploads=5`. Les fichiers sont stockés hors du dossier public, avec des permissions privées. `CNAM_STORAGE_DIR` permet d’indiquer un autre chemin privé.

L’administrateur valide les rattachements, traite les remboursements et enregistre les versements manuels : le module ne distingue que deux rôles, citoyen et administrateur.

En local, lancer le serveur avec `APP_ENV=development php -S 127.0.0.1:8081 -t .`. Le CAPTCHA est volontairement absent en développement. En production, définir `recaptcha_site_key` et `recaptcha_secret_key` dans la configuration locale avec de vraies clés Google reCAPTCHA ; sans ces clés, l’authentification échoue en mode fermé.

## Connexion Google

1. Le client OAuth « E-Tounsi Web (local) » existe déjà dans le projet Google Cloud de l’équipe. Mariem Kaabi transmet le fichier `google.local.php` en privé (message direct, jamais sur GitHub).
2. Placer ce fichier à la racine du projet, à côté de `index.php`. Il contient `'redirect_uri' => 'auto'` : l’adresse de retour Google est calculée à partir de l’adresse du site, il n’y a rien à modifier.
3. Ouvrir le site à l’une des adresses autorisées dans Google Cloud :

   | Installation | Adresse à ouvrir |
   |---|---|
   | XAMPP, dossier cloné `htdocs/Esprit-PW-2A6-2026-ETounsi` | `http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php` |
   | XAMPP, ZIP GitHub `htdocs/Esprit-PW-2A6-2026-ETounsi-main` | `http://localhost/Esprit-PW-2A6-2026-ETounsi-main/index.php` |
   | XAMPP, dossier `htdocs/ETounsi` | `http://localhost/ETounsi/index.php` |
   | XAMPP, dossier `htdocs/ETounsi-Integration-Preview` | `http://localhost/ETounsi-Integration-Preview/index.php` |
   | XAMPP sur le port 8080 | `http://localhost:8080/Esprit-PW-2A6-2026-ETounsi/index.php` |
   | Projet directement dans `htdocs` | `http://localhost/index.php` |
   | Serveur PHP intégré (`php -S localhost:8081 -t .`) | `http://localhost:8081/index.php` ou `http://127.0.0.1:8081/index.php` |
   | Kettle Code (Mac de Mariem) | `https://e-tounsi.com/index.php` |

   Utiliser `localhost`, pas l’adresse IP du PC ni un autre nom de dossier : Google refuse toute adresse qui n’est pas dans la liste (erreur `redirect_uri_mismatch`). Pour un autre dossier, le renommer ou demander à Mariem d’ajouter l’adresse dans le client OAuth.
4. Tant que l’application Google est en mode « Test », seuls les comptes Gmail ajoutés comme utilisateurs tests peuvent se connecter (sinon erreur `403 access_denied`). Envoyer son adresse Gmail à Mariem pour être ajoutée.
5. Une fois configuré, **Se connecter avec Google** est disponible sur l’écran de connexion. La liaison à un compte E-Tounsi existant se fait depuis le profil après confirmation de son mot de passe et avec la même adresse vérifiée.

Le flux demande uniquement `openid`, `email` et `profile`, avec `state`, `nonce` et PKCE. Le serveur vérifie la signature et l’audience de l’identité avant de créer la liaison. Google ne donne jamais le rôle `Administrateur` : celui-ci reste attribué depuis l’espace d’administration.
