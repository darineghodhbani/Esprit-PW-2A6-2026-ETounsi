# Entités métier du module Municipalité

La fiche de répartition du projet présente quatre entités métier propres à la Municipalité. Leurs noms dans le code PHP et leurs tables SQL sont :

| Entité du projet | Classe PHP | Table SQL |
|---|---|---|
| MunicipalService | `MunicipaliteService` | `municipalite_service` |
| AdministrativeRequest | `DemandeMunicipale` | `municipalite_demande` |
| Appointment | `RendezVous` | `municipalite_rendez_vous` |
| Document | `DocumentMunicipal` | `municipalite_document` |

Les fonctions Paiement et Notification restent présentes et opérationnelles comme entités transversales supplémentaires. Elles ne remplacent pas les quatre entités municipales indiquées dans la fiche de répartition.

Les relations partenaires sont modélisées par deux entités distinctes : `RelationMunicipaliteCNAM` (`municipalite_relation_cnam`) et `RelationMunicipaliteFinances` (`municipalite_relation_finances`). Elles ne remplacent pas les quatre entités métier du module.

```mermaid
classDiagram
  class MunicipalService {
    +int id
    +string libelle
    +string typeFormulaire
    +string description
    +string piecesRequises
    +float frais
    +string modeTraitement
  }
  class AdministrativeRequest {
    +int idDemande
    +int idService
    +int idCitoyen
    +string telephone
    +string detailsJson
    +string statut
  }
  class Appointment {
    +int idRendezVous
    +int idDemande
    +string gouvernorat
    +string delegation
    +string dateRendezVous
    +string statut
  }
  class Document {
    +int idDocument
    +int idDemande
    +string typeDocument
    +string nomOriginal
    +string cheminStockage
    +string mimeType
    +int tailleOctets
    +string statut
  }
  class RelationMunicipaliteCNAM {
    +int idRelationCNAM
    +int idDemandeMunicipale
    +int idDocumentMunicipal
    +int idDocumentCNAM
  }
  class RelationMunicipaliteFinances {
    +int idRelationFinances
    +int idDemandeMunicipale
    +int idPropriete
  }
  MunicipalService "1" --> "0..*" AdministrativeRequest : propose
  AdministrativeRequest "1" --> "0..1" Appointment : peut nécessiter
  AdministrativeRequest "1" --> "0..1" Document : produit
  AdministrativeRequest "1" --> "0..*" RelationMunicipaliteCNAM : rattache un justificatif
  AdministrativeRequest "1" --> "0..1" RelationMunicipaliteFinances : référence une propriété
  RelationMunicipaliteCNAM "0..*" --> "1" DocumentCNAM : preuve déposée
  RelationMunicipaliteFinances "0..*" --> "1" Propriete : propriété concernée
```

La clé `id_service` relie une demande au service. La clé unique `id_demande` dans la table Document relie au plus un document municipal à sa demande. Le citoyen est référencé par `id_citoyen` dans la demande. La ligne Document est créée avec la demande et son état suit son traitement : en attente, préparation, prêt à retirer ou rejeté. Le chemin d'un éventuel fichier est privé et n'est jamais servi comme URL publique.

La page publique « Municipalité » affiche maintenant quatre parcours fonctionnels : consulter les services, suivre ses demandes, prendre un rendez-vous et suivre ses documents. Ces cartes sont des actions utilisateur, pas des entités de base de données. Elles donnent accès aux quatre entités métier décrites ci-dessus.
