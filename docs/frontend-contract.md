# Contrat front office : ce que la refonte ne doit jamais casser

Ce fichier liste tout ce dont dépendent le PHP et le JavaScript. La refonte peut changer le style, les classes de mise en page et ajouter du balisage autour, mais **pas** les éléments ci-dessous.
Base de référence : commit `baseline` (`git diff --stat d0a7e4d -- app/Controllers app/Models app/routes.php index.php` doit rester vide).

## Fichiers interdits à la modification
`app/Controllers/*`, `app/Models/*`, `app/routes.php`, `index.php`, `config*.php`, `google.local*.php`, `app/security.php`, `app/poste.php`, `app/i18n.php` (logique), `app/GoogleSignIn.php`, `database/*`, `scripts/*`, `app/Views/backoffice/*`, `assets/backoffice/*`.
`app/modules.php` : on peut seulement **ajouter** des clés de présentation (images, coordonnées de porte). Aucune clé existante n'est supprimée ni renommée.

## Formulaires (action, méthode, champs `name`)
Chaque formulaire en POST garde `<input type="hidden" name="csrf">`, que vérifie `index.php`.

| Vue | action | méthode | champs `name` |
|---|---|---|---|
| login.php | `index.php?page=login` | post, `data-validate-form` | csrf, email, mot_de_passe (+ reCAPTCHA) |
| login.php / profile.php | `index.php?page=google-start` | post | csrf |
| signup.php | `index.php?page=signup` | post, `data-validate-form` | csrf, nom, prenom, email, telephone, mot_de_passe, mot_de_passe2 |
| profile.php | `index.php?page=profile` | post | csrf, mode, password, champs générés `$champ` |
| includes/navbar.php, profile.php | `index.php?page=logout` | post | csrf |
| poste/bureaux.php | `./` | get | page, lang, ville |
| poste/suiviColis.php | `./` | get | page, lang, numero |
| poste/declarerEnvoi.php | `frontUrl('declarer-envoi' \| 'modifier-colis')` | post | csrf, nom_citoyen, date_declaration, id_bureau_depart |
| poste/mesColis.php | `frontUrl('supprimer-colis')`, `frontUrl('historique')` | post, `data-confirm` | csrf, id_colis |
| finances/declarerPropriete.php | `index.php?page=declarer-propriete` | post, `data-validate-form` | csrf, reference, type, adresse, valeur |
| finances/payerImpot.php | (payer-impot) | post | csrf, id |
| cnam/monDossier.php | `index.php?page=mon-dossier` | post | csrf, matricule_cnam, nom, prenom, date_naissance, telephone, adresse, filiere_soins |
| cnam/beneficiaireForm.php | `index.php?page=beneficiaire-form[&id]` | post multipart | csrf, id_beneficiaire, nom, prenom, date_naissance, lien_parente, justificatifs[] |
| cnam/beneficiaires.php | `index.php?page=beneficiaire-delete` | post | csrf, id_beneficiaire |
| cnam/remboursementForm.php | `index.php?page=remboursement-form[&id]` | post multipart | csrf, id_demande, version, creation_token, id_beneficiaire, date_soins, nature_soins, montant_demande, justificatifs[], action_demande |
| cnam/remboursements.php | `index.php?page=remboursement-delete` | post | csrf, id_demande, version |
| transport/lignes.php | `index.php` | get, role=search | page, q |
| transport/stations.php | `index.php` | get | page, q, ligne |

Le texte des valeurs, les boucles `foreach`, les `if`, les affichages de `$erreurs` / `$old` et les `href` restent identiques.

## Sélecteurs utilisés par le JavaScript
**main.js**: `#spinner` (+ classe `.hide`), `[data-menu-toggle]`, `#main-nav` avec `data-collapsed`, `aria-expanded`, `#backToTop`.
**validation.js**:
- `form[data-validate-form]`, `[data-validate]` (avec les règles dans l'attribut), `form[data-confirm]`.
- Il ajoute ou retire `.is-invalid`, `aria-invalid`, `p.field-error.js-error` et supprime `.server-error`.
- Il place l'erreur après `.form-floating` ou `.input-group` si le champ y est imbriqué, sinon après le champ. **Le style doit couvrir `.field-error`, `.is-invalid` et `.server-error`.**
- `match:<id>` lit `document.getElementById(id)`, donc les `id` des champs mot de passe restent inchangés.

**portal.js** (accueil), dans le contrat actuel, à garder dans la réécriture :
- `[data-portal]`, `[data-administrations]` et `[data-scene-i18n]` (JSON produit par `home.php`), `[data-hotspot]` (de vrais `<a href="index.php?page=module&id=…">`).
- `[data-scene-stage]`, `[data-street-plane]`, `[data-camera-viewport]`, `[data-interior]`, `[data-welcome]`, `[data-welcome-title]`, `[data-handoff]`, `[data-handoff-label]`, `[data-portal-controls]`, `[data-return]`, `[data-scene-status]`, `[data-scene-intro]`, `[data-scroll-services]`, `#services-title`.
- Machine à états : `street → loading → approaching → threshold → interior → handoff → returning`, plus `error`. Écrite dans `data-scene-state`.

## Ce qui doit continuer à fonctionner (vérification finale)
Avec les comptes de démonstration seedés (README) en local :
1. Connexion, déconnexion, inscription, profil, connexion Google.
2. Poste : déclarer, modifier puis supprimer un colis, suivi, bureaux avec filtre.
3. CNAM : dossier, ajout et suppression d'un bénéficiaire, remboursement en brouillon puis déposé.
4. Finances : déclarer, payer, reçus.
5. Transport : lignes et stations avec recherche.

Il faut aussi vérifier les erreurs de validation PHP et JS, et le CSRF.
