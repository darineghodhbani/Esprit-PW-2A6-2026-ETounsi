# Plan — Remboursement CNAM calculé automatiquement et versé par La Poste

Rédigé le 4 décembre 2026, avant tout code. Rien n'est encore modifié.

**Décision du 5 décembre 2026 : on suit la vraie règle CNAM.** Le montant dépend du type de soin, du tarif conventionnel et du plafond annuel selon la famille. Le salaire n'entre pas dans le calcul.

**Réalisé le 5 décembre 2026.** Étapes 1 à 8 faites :
- base : `database/cnam-poste.sql` (3 tables, 2 colonnes) ;
- calcul : `CnamCalculController` ;
- mandat : `MandatPostalController` ;
- pages : « Barème de remboursement » et « Mandats CNAM » dans le Back Office ;
- citoyen : choix du soin et du bureau dans le formulaire, mandat dans « Mes remboursements » ;
- Aslema : nouvelle « Mandat disponible ».

Écart avec le plan : `mandat_postal.id_demande` n'est pas UNIQUE, pour permettre la réémission d'un mandat expiré. Le code garantit un seul mandat en cours par demande. Le délai de retrait est de 30 jours, un choix du site.

## 1. Ce que dit la recherche sur le remboursement CNAM

Sources : presse tunisienne de mai 2026 et guides non officiels (liste en bas). Aucune n'est un texte officiel de la CNAM : à confirmer sur cnam.nat.tn avant la soutenance.

**Le salaire ne joue aucun rôle dans le montant remboursé.** La cotisation dépend du salaire (6,75 % du salaire : 4 % pour l'employeur, 2,75 % pour le salarié), mais le remboursement, lui, dépend de trois choses :

1. **Le type de soin** : la CNAM paie un pourcentage du *tarif conventionnel* (le prix de référence), pas du prix réellement payé.

   | Soin | Taux |
   |---|---|
   | Consultation (médecin, sage-femme) | 70 % |
   | Actes médicaux | 80 % |
   | Actes paramédicaux | 70 % |
   | Radiologie, analyses | 75 % |
   | Dentaire | 60 % |
   | Hémodialyse, prothèses, rééducation, chirurgie cardiovasculaire | 100 % |
   | Médicaments vitaux / essentiels / intermédiaires | 100 % / 85 % / 40 % |

   Exemple de tarif conventionnel cité : consultation de généraliste 35 à 45 DT, de spécialiste 50 à 70 DT.

2. **Le plafond annuel**, selon la famille (en vigueur depuis février 2024) :

   | Personnes à charge | 0 | 1 | 2 | 3 | 4 et plus |
   |---|---|---|---|---|---|
   | Plafond | 450 DT | 675 DT | 900 DT | 1 125 DT | 1 350 DT |

   Majorations : +100 DT par ascendant à charge, +100 DT par enfant handicapé, +150 DT pour le dentaire, +150 DT pour le suivi de grossesse.
   **Hors plafond** : maladies chroniques reconnues (APCI), hospitalisations, IRM, scanner, scintigraphie, Cone Beam, rééducation, hémodialyse, appareillages ; lunettes : 200 DT par paire, hors plafond.

3. **La filière** :
   - *Système de remboursement* : l'assuré avance tout, la CNAM rembourse ensuite. **C'est le cas que notre site traite.**
   - *Filière privée* (médecin de famille) : tiers payant, l'assuré ne paie que sa part ; seul le dentaire passe par un remboursement.
   - *Filière publique* : soins à l'hôpital, l'assuré paie un ticket modérateur. Ici seulement, le revenu compte : au-delà d'un seuil lié au revenu (exemple : 1,5 fois la pension pour un retraité), il est exonéré.

**Formule retenue pour le site :**

```
base        = min(montant payé, tarif conventionnel du soin)
part CNAM   = base × taux du soin
plafond     = 450 + 225 × min(personnes à charge, 4) + 100 × ascendants (+ majorations)
déjà utilisé = somme des montants accordés à l'assuré cette année, soins « sous plafond » seulement
montant proposé = soin hors plafond ? part CNAM : min(part CNAM, plafond − déjà utilisé)
```

Le « budget » de l'assuré, c'est donc le **reste du plafond annuel**, pas le salaire. La relation : plus la famille déclarée et validée est grande, plus le budget est élevé ; chaque remboursement accepté dans l'année le réduit.

**Le versement par La Poste existe vraiment** : la CNAM envoie ses remboursements sous forme de *mandats* (plus de 1,8 million par an pour les soins). L'assuré les touche au guichet avec l'avis d'arrivée et sa CIN, ou les reçoit sur un compte CCP.

## 2. Ce qui existe déjà dans la base

```
citoyen ──< assure_social (filiere_soins) ──< beneficiaire (lien_parente, statut_validation)
                                                   └──< demande_remboursement (montant_demande, statut, date_versement, reference_versement)
                                                              └──< decision_cnam (resultat, montant_accorde : saisi à la main par l'admin)
citoyen ──< colis >── bureau_postal (nom, adresse, ville)
```

Aujourd'hui, l'admin tape le montant accordé à la main. Le versement se limite à une date et une référence libre (« VIR-2026-0412 »), sans lien avec La Poste.
`nature_soins` est un texte libre : on ne peut donc pas savoir quel taux appliquer. C'est le seul vrai manque.

## 3. Tables à ajouter

Règle du projet : on ajoute, on ne casse rien. Aucune colonne existante n'est modifiée.

**`cnam_bareme`** : le barème, modifiable par l'admin.

| Colonne | Rôle |
|---|---|
| `id_bareme` PK | |
| `code` UNIQUE | `consultation_generaliste`, `consultation_specialiste`, `analyses`, `radiologie`, `dentaire`, `lunettes`, `kine`, `hospitalisation`… |
| `libelle_fr`, `libelle_ar` | |
| `tarif_conventionnel` DECIMAL(12,3) NULL | NULL = pas de tarif de référence (le montant payé sert de base) |
| `taux` DECIMAL(5,2) | 70.00, 75.00… |
| `hors_plafond` TINYINT | 1 pour hospitalisation, IRM, lunettes… |
| `forfait_max` DECIMAL NULL | ex. lunettes 200 DT |

**`cnam_calcul`** : le calcul proposé pour chaque demande, conservé comme preuve.

| Colonne | Rôle |
|---|---|
| `id_demande` PK, FK → `demande_remboursement` | une seule ligne par demande |
| `id_bareme` FK → `cnam_bareme` | soin choisi par le citoyen dans une liste |
| `base`, `taux`, `part_cnam` | copiés au moment du calcul (le barème peut changer ensuite) |
| `plafond_annuel`, `deja_utilise`, `montant_propose` | |
| `date_calcul` | |

**`mandat_postal`** : le lien entre la CNAM et La Poste.

| Colonne | Rôle |
|---|---|
| `id_mandat` PK | |
| `numero` UNIQUE | ex. `MDT-2026-000123`, affiché au citoyen |
| `id_demande` UNIQUE, FK → `demande_remboursement` | un mandat par remboursement |
| `id_citoyen` FK → `citoyen` | le bénéficiaire du paiement (l'assuré) |
| `id_bureau` FK → `bureau_postal` | bureau où retirer l'argent, choisi par le citoyen |
| `montant` DECIMAL(12,3) | = `montant_accorde` de la décision |
| `statut` ENUM(`EMIS`, `DISPONIBLE`, `PAYE`, `EXPIRE`) | |
| `date_emission`, `date_disponible`, `date_paiement`, `date_limite` | |
| `id_agent_paiement` FK → `citoyen` NULL | l'agent du guichet qui a payé |

Avec ce découpage, CNAM et Poste restent séparés : la Poste ne lit que `mandat_postal` et `bureau_postal`, et la CNAM n'écrit qu'un mandat.

## 4. Les jointures (exemples)

Calcul du « déjà utilisé » de l'assuré pour l'année :

```sql
SELECT COALESCE(SUM(dc.montant_accorde), 0)
FROM demande_remboursement d
JOIN beneficiaire b   ON b.id_beneficiaire = d.id_beneficiaire
JOIN cnam_calcul cc   ON cc.id_demande = d.id_demande
JOIN cnam_bareme cb   ON cb.id_bareme = cc.id_bareme AND cb.hors_plafond = 0
JOIN decision_cnam dc ON dc.id_demande = d.id_demande AND dc.resultat = 'ACCEPTEE'
WHERE b.id_assure = ? AND d.statut IN ('ACCEPTEE', 'PAYEE') AND YEAR(d.date_soins) = YEAR(CURDATE());
```

Personnes à charge (pour le plafond) :

```sql
SELECT SUM(lien_parente IN ('CONJOINT','ENFANT','AUTRE')) AS a_charge, SUM(lien_parente = 'PARENT') AS ascendants
FROM beneficiaire WHERE id_assure = ? AND statut_validation = 'VALIDE';
```

Liste des mandats à payer, côté Poste (ce qui relie les deux modules) :

```sql
SELECT m.numero, m.montant, m.statut, c.nom, c.prenom, bp.nom AS bureau, d.reference AS reference_cnam
FROM mandat_postal m
JOIN citoyen c                ON c.id_citoyen = m.id_citoyen
JOIN bureau_postal bp         ON bp.id_bureau = m.id_bureau
JOIN demande_remboursement d  ON d.id_demande = m.id_demande
WHERE m.statut = 'DISPONIBLE' AND m.id_bureau = ?;
```

## 5. Parcours complet

1. **Citoyen, CNAM** : en créant sa demande, il choisit le type de soin dans une liste (`cnam_bareme`) et le bureau de poste où il veut retirer l'argent.
2. **Admin CNAM** : en ouvrant une demande « En étude », il voit le calcul détaillé (base, taux, plafond, déjà utilisé, montant proposé). Le champ « Montant accordé » est pré-rempli. L'admin peut le changer, mais il doit alors écrire pourquoi. Le contrôle existant reste : montant accordé ≤ montant demandé.
3. **Acceptation** : la décision est enregistrée comme aujourd'hui, et un mandat est créé (`EMIS`, montant = montant accordé).
4. **Admin Poste** : il voit les mandats reçus et passe chacun à `DISPONIBLE` au bureau choisi.
5. **Citoyen** : sur « Mes remboursements » et dans Aslema, il voit : « Mandat MDT-… de 160,000 DT disponible au Bureau Sfax Ville jusqu'au … : présentez votre CIN ».
6. **Guichet Poste** : l'agent marque le mandat `PAYE`. Le site passe la demande CNAM en `PAYEE` en réutilisant la fonction existante `enregistrerVersement()`, avec la date du jour et la référence = numéro du mandat. Rien de nouveau côté CNAM.
7. **Sans retrait avant la date limite** : le mandat passe en `EXPIRE` et l'admin CNAM peut le réémettre.

## 6. Étapes de travail

1. Créer les tables dans `database/cnam-poste.sql` et remplir `cnam_bareme` avec les taux ci-dessus.
2. Écrire le calcul dans un seul endroit (`CnamCalcul::proposer($idDemande)`), avec un test en ligne de commande sur les 11 demandes de démonstration.
3. Ajouter au formulaire de demande les champs « type de soin » et « bureau de retrait ». Pour les anciennes demandes sans type de soin, rien n'est proposé et la saisie manuelle reste possible.
4. Back Office CNAM : bloc « Calcul proposé » et montant pré-rempli.
5. Création du mandat à l'acceptation, dans la même transaction que la décision.
6. Back Office Poste : page « Mandats CNAM » (disponible, payé, expiré).
7. Front : le mandat sur « Mes remboursements » et dans « Mes colis / Poste » ; nouvelle notification Aslema « Mandat disponible ».
8. Vérification complète dans le navigateur (citoyen, admin CNAM, admin Poste), français et arabe, mobile.

## Sources

- [La Presse — Plafond annuel de la CNAM (24 mai 2026)](https://www.lapresse.tn/2026/05/24/plafond-annuel-de-la-cnam-details-des-nouvelles-dispositions/)
- [Tunisie Tribune — Relèvement du plafond annuel (25 mai 2026)](https://www.tunisie-tribune.com/2026/05/25/cnam-tunisie-tout-savoir-sur-le-relevement-historique-du-plafond-annuel-de-remboursement/)
- [ADFE Tunisie — La CNAM tunisienne en détails (taux, filières, APCI)](https://fdm-adfe-tunisie.org/2021/01/06/la-cnam-tunisienne-en-details/)
- [demarches.tn — Remboursement CNAM (guide non officiel)](https://www.demarches.tn/remboursement-cnam/)
- [Leaders — La Poste tunisienne et les mandats CNAM](https://www.leaders.com.tn/article/12429-la-poste-tunisienne-les-grands-defis-d-une-profonde-mutation)
- [SICAD — Paiement des mandats au guichet](http://www.sicad.gov.tn/Fr/imprimer.php?code=3&id=2255)
- [Loi 2004-71 sur l'assurance maladie (cotisation 6,75 %)](http://www.humanforcetunisie.com/Bibli/loi-assurance-maladie-tunisie.php)
