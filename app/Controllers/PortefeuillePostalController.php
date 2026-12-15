<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/ColisController.php';
require_once __DIR__ . '/AbonnementTransportController.php';
require_once __DIR__ . '/MandatPostalController.php';

class PortefeuillePostalController extends Controller {

    public function citoyen(): void {
        $citoyen = exigerRole(['citoyen']);
        $idCitoyen = (int) $citoyen['id'];
        header('Cache-Control: private, no-store');
        // Le filtre du service Transport est facultatif si l’identifiant vaut zéro.
        if ($idCitoyen < 1) {
            http_response_code(403);
            return;
        }

        if (isset($_GET['mandat'])) {
            $this->detailMandat($idCitoyen);
            return;
        }

        $categories = [
            'colis' => t('poste.wallet.colis'),
            'impots' => t('poste.wallet.impots'),
            'transport' => t('poste.wallet.transport'),
            'cnam' => t('poste.wallet.cnam'),
        ];
        $categorie = posteText($_GET, 'categorie');
        $recherche = posteText($_GET, 'q');
        $documents = [];
        $indisponibles = [];
        $erreur = '';

        if (!is_string($_GET['categorie'] ?? '') || ($categorie !== '' && !isset($categories[$categorie]))
            || !is_string($_GET['q'] ?? '') || mb_strlen($recherche) > 100) {
            http_response_code(422);
            $erreur = t('poste.wallet.filtres_invalides');
        } else {
            foreach ($categories as $type => $libelle) {
                if ($categorie !== '' && $categorie !== $type) continue;

                try {
                    $pieces = $this->documentsDuService($type, $idCitoyen);
                    foreach ($pieces as $piece) {
                        $texte = $piece['reference'] . ' ' . $piece['statut'] . ' ' . implode(' ', $piece['details']);
                        if (posteMatches($recherche, $texte)) {
                            $piece['type'] = $type;
                            $documents[] = $piece;
                        }
                    }
                } catch (PDOException $e) {
                    // Un service indisponible ne bloque pas l’accès aux autres documents.
                    error_log($e->getMessage());
                    $indisponibles[] = $libelle;
                }
            }
        }

        $total = count($documents);
        $pages = max(1, (int) ceil($total / 12));
        $numeroPage = min($pages, posteId($_GET, 'p') ?? 1);
        $this->renderFront('poste/portefeuille', [
            'title' => t('poste.wallet.titre'), 'currentPage' => 'portefeuille-poste',
            'categories' => $categories, 'categorie' => $categorie, 'recherche' => $recherche,
            'erreur' => $erreur, 'indisponibles' => $indisponibles,
            'documents' => array_slice($documents, ($numeroPage - 1) * 12, 12),
            'total' => $total, 'numeroPage' => $numeroPage, 'pages' => $pages,
        ]);
    }

    private function documentsDuService(string $type, int $idCitoyen): array {
        $pieces = [];
        if ($type === 'colis') {
            $colisC = new ColisController();
            foreach ($colisC->listerColisCitoyen($idCitoyen) as $colis) {
                $pieces[] = [
                    'reference' => $colis['numero_suivi'],
                    'statut' => parcelStatus($colis['statut']),
                    'details' => [
                        $colis['bureau'] . ' — ' . $colis['ville'],
                        date('d/m/Y', strtotime($colis['date_declaration'])),
                    ],
                    'url' => frontUrl('recu-colis', ['id' => $colis['id_colis']]),
                ];
            }
        } elseif ($type === 'impots') {
            foreach ($this->recusFiscaux($idCitoyen) as $impot) {
                $details = [
                    t('poste.wallet.propriete') . ' ' . $impot['propriete'] . ' · ' . $impot['annee'],
                    $impot['montant'] . ' TND',
                ];
                if ($impot['reference_postale']) {
                    $details[] = $impot['bureau'] . ' · ' . $impot['reference_postale'];
                    if ($impot['reference_recu']) {
                        $details[] = t('poste.wallet.recu_postal') . ' ' . $impot['reference_recu'];
                    }
                }
                $pieces[] = [
                    'reference' => 'REC-' . $impot['id'],
                    'statut' => t('poste.wallet.paye'),
                    'details' => $details,
                    'url' => frontUrl('recu-impot', ['id' => $impot['id']]),
                ];
            }
        } elseif ($type === 'transport') {
            $abonnementC = new AbonnementTransportController();
            $abonnements = $abonnementC->listerAbonnements(['id_citoyen' => $idCitoyen]);
            foreach ($abonnements as $abonnement) {
                $etat = AbonnementTransportController::etat($abonnement);
                $details = [
                    t('poste.wallet.ligne') . ' ' . $abonnement['numero'] . ' — ' . $abonnement['ligne_nom'],
                    $abonnement['bureau_nom'] . ' · ' . AbonnementTransportController::dinars($abonnement['montant']),
                ];
                if ($abonnement['reference_recu']) {
                    $details[] = t('poste.wallet.recu_postal') . ' ' . $abonnement['reference_recu'];
                }
                $pieces[] = [
                    'reference' => $abonnement['reference_paiement'],
                    'statut' => AbonnementTransportController::libelleEtat($etat),
                    'details' => $details,
                    'url' => frontUrl('abonnement-transport', ['id' => $abonnement['id_abonnement']]),
                ];
            }
        } elseif ($type === 'cnam') {
            foreach ($this->mandats($idCitoyen) as $mandat) {
                $pieces[] = [
                    'reference' => $mandat['numero'],
                    'statut' => $mandat['libelle'],
                    'details' => [
                        $mandat['bureau'] . ' — ' . $mandat['ville'],
                        $mandat['reference_cnam'] . ' · ' . $mandat['montant'] . ' TND',
                    ],
                    'url' => frontUrl('portefeuille-poste', ['mandat' => $mandat['id_mandat']]),
                ];
            }
        }
        return $pieces;
    }

    private function recusFiscaux(int $idCitoyen): array {
        // Un seul reçu par impôt payé, avec les références du guichet si le paiement est postal.
        $sql = "SELECT i.id, i.annee, i.montant, p.reference AS propriete,
                       pp.reference AS reference_postale, pp.reference_recu, b.nom AS bureau
                FROM impot i
                JOIN propriete p ON p.id = i.id_propriete
                LEFT JOIN paiement_postal pp ON pp.id_impot = i.id
                    AND pp.id_citoyen = p.id_citoyen AND pp.statut = 'paye'
                LEFT JOIN bureau_postal b ON b.id_bureau = pp.id_bureau
                WHERE p.id_citoyen = :citoyen AND i.statut = 'paye'
                ORDER BY i.annee DESC, i.id DESC";
        $db = Database::getConnection();
        $query = $db->prepare($sql);
        $query->execute(['citoyen' => $idCitoyen]);
        return $query->fetchAll();
    }

    private function mandats(int $idCitoyen, ?int $idMandat = null): array {
        $sql = "SELECT m.id_mandat, m.numero, m.montant, m.statut, m.date_emission,
                       m.date_limite, m.date_paiement, b.nom AS bureau, b.ville, b.adresse,
                       d.reference AS reference_cnam
                FROM mandat_postal m
                JOIN bureau_postal b ON b.id_bureau = m.id_bureau
                JOIN demande_remboursement d ON d.id_demande = m.id_demande
                JOIN beneficiaire ben ON ben.id_beneficiaire = d.id_beneficiaire
                JOIN assure_social a ON a.id_assure = ben.id_assure AND a.id_citoyen = m.id_citoyen
                WHERE m.id_citoyen = :citoyen";
        $parametres = ['citoyen' => $idCitoyen];
        if ($idMandat !== null) {
            $sql .= " AND m.id_mandat = :mandat";
            $parametres['mandat'] = $idMandat;
        }
        $sql .= " ORDER BY m.date_emission DESC, m.id_mandat DESC";
        $db = Database::getConnection();
        $query = $db->prepare($sql);
        $query->execute($parametres);
        $mandats = $query->fetchAll();
        $aujourdhui = (new DateTimeImmutable('today', new DateTimeZone('Africa/Tunis')))->format('Y-m-d');
        foreach ($mandats as $index => $mandat) {
            $libelle = MandatPostalController::statutLabel($mandat['statut'], et_lang() === 'ar');
            if ($mandat['statut'] === 'DISPONIBLE' && $mandat['date_limite'] && $mandat['date_limite'] < $aujourdhui) {
                $libelle = t('poste.wallet.delai');
            }
            $mandats[$index]['libelle'] = $libelle;
        }
        return $mandats;
    }

    private function detailMandat(int $idCitoyen): void {
        $idMandat = posteId($_GET, 'mandat');
        $mandat = null;
        $erreur = '';
        try {
            if ($idMandat !== null) {
                $mandat = $this->mandats($idCitoyen, $idMandat)[0] ?? null;
            }
            if (!$mandat) {
                http_response_code(404);
                $erreur = t('poste.wallet.introuvable');
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(503);
            $erreur = t('poste.wallet.indisponible');
        }
        $this->renderFront('poste/portefeuille', [
            'title' => t('poste.wallet.mandat'), 'currentPage' => 'portefeuille-poste',
            'impressionPoste' => true, 'mandat' => $mandat, 'erreur' => $erreur,
        ]);
    }
}
