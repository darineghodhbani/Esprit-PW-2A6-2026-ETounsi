# Comptes de démonstration CNAM (développement local uniquement)

Créés par `php scripts/seed-cnam-demo.php`. Pour tout effacer et recréer à l’identique :
`php scripts/seed-cnam-demo.php --reset`. Le script ne touche qu’aux comptes en `@etounsi.test`, un domaine réservé aux tests, sans vraie boîte mail. Les noms sont fictifs.

Connexion : page **Se connecter** du site, avec la case reCAPTCHA. Ce sont des comptes **citoyen** ; les décisions se prennent avec le compte admin, dans l’espace agent CNAM.

| Citoyen | Adresse e-mail | Mot de passe | Ce que le compte montre |
|---|---|---|---|
| Rim Ben Salah | rim.bensalah@etounsi.test | `Rim#Cnam2026` | Parcours complet : une demande **remboursée** après « à compléter », une demande **acceptée en attente de versement**, un **brouillon**. Enfant et conjoint validés. |
| Hichem Trabelsi | hichem.trabelsi@etounsi.test | `Hichem#Cnam2026` | Une demande **déposée** (à prendre en charge), une **en étude** (à décider), sa mère **en attente de vérification**. |
| Amel Gharbi | amel.gharbi@etounsi.test | `Amel#Cnam2026` | Une demande **à compléter** (bandeau « Action requise »), une demande **refusée** avec motif. |
| Mehdi Jlassi | mehdi.jlassi@etounsi.test | `Mehdi#Cnam2026` | Une demande **remboursée**, une **déposée**, un conjoint **refusé**, un enfant **en attente**. |
| Nour Mejri | nour.mejri@etounsi.test | `Nour#Cnam2026` | Dossier simple : la demande **déposée** la plus ancienne (hospitalisation). |
| Walid Haddad | walid.haddad@etounsi.test | `Walid#Cnam2026` | Compte **sans dossier CNAM** : pour montrer la création du dossier depuis zéro. |

## Ce qu’il reste à faire côté agent (pour la démo)

1. **Bénéficiaires** : valider ou refuser Mounira Trabelsi et Omar Jlassi.
2. **Demandes déposées** (Hichem, Mehdi, Nour) : « Prendre en charge ».
3. **En étude** (IRM de Hichem) : décider (acceptée avec montant, à compléter ou refusée).
4. **Acceptée** (kiné de Karim Ben Salah) : enregistrer le versement.
5. Côté citoyen, **Amel** complète sa demande et la renvoie ; elle repasse alors en « déposée ».

Les justificatifs sont de petits PDF de démonstration, stockés dans le dossier privé CNAM hors du site.
