<?php

class DonReceiptPdfService
{
    private static function configuration()
    {
        $fichier = __DIR__ . '/../config-app.php';
        if (!is_file($fichier)) {
            throw new RuntimeException('La configuration des reçus est indisponible.');
        }
        $configuration = require $fichier;
        $secret = is_array($configuration) ? ($configuration['secret_qr'] ?? '') : '';
        $urlSite = is_array($configuration) ? ($configuration['url_site'] ?? '') : '';
        $partiesUrl = is_string($urlSite) ? parse_url($urlSite) : false;
        if (!is_string($secret) || strlen($secret) < 32
            || $secret === 'CHANGER-PAR-UNE-LONGUE-CHAINE-ALEATOIRE'
            || !is_string($urlSite) || filter_var($urlSite, FILTER_VALIDATE_URL) === false
            || !is_array($partiesUrl) || !in_array($partiesUrl['scheme'] ?? '', ['http', 'https'], true)
            || empty($partiesUrl['host'])) {
            throw new RuntimeException('La configuration des reçus est invalide.');
        }
        return $configuration;
    }

    public static function signature($don, $horodatage)
    {
        $id = filter_var($don['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $horodatage = filter_var($horodatage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $horodatage === false || empty($don['date_don'])) {
            throw new InvalidArgumentException('Les données du reçu sont invalides.');
        }

        $configuration = self::configuration();
        $message = 'vivora-recu-don|' . $id . '|' . $don['date_don'] . '|' . $horodatage;
        return hash_hmac('sha256', $message, $configuration['secret_qr']);
    }

    public static function urlVerification($don, $horodatage)
    {
        $configuration = self::configuration();
        $signature = self::signature($don, $horodatage);
        $parametres = http_build_query([
            'id' => (int) $don['id'],
            'at' => (int) $horodatage,
            'sig' => $signature
        ], '', '&', PHP_QUERY_RFC3986);
        return rtrim($configuration['url_site'], '/') . '/views/FrontOffice/verifier-facture.php?' . $parametres;
    }

    public static function generer($don, $numero, $horodatage)
    {
        require_once __DIR__ . '/../controllers/DonPhysiqueController.php';
        require_once __DIR__ . '/PdfService.php';
        require_once __DIR__ . '/QrService.php';

        $qr = QrService::dataUri(self::urlVerification($don, $horodatage), 120);
        $statuts = [
            'valide' => 'Validé',
            'recu' => 'Reçu par le partenaire'
        ];
        $typesPartenaire = [
            'association' => 'Association',
            'clinique' => 'Clinique',
            'pharmacie' => 'Pharmacie',
            'sponsor' => 'Sponsor'
        ];
        $html = '<!doctype html><html lang="fr"><head><meta charset="UTF-8"><style>
            @page{margin:28px 34px 38px}
            body{font-family:DejaVu Sans,sans-serif;font-size:10pt;color:#253746;line-height:1.45}
            .entete{width:100%;border-bottom:3px solid #168a75;padding-bottom:14px;margin-bottom:18px}
            .marque{font-size:21pt;font-weight:bold;letter-spacing:2px;color:#127a69}
            .sous-marque{font-size:8pt;color:#637381;letter-spacing:.5px}
            .titre{text-align:right;font-size:18pt;font-weight:bold;color:#172f46}
            .numero{text-align:right;font-size:9pt;color:#127a69;font-weight:bold}
            .qr{text-align:right;font-size:7pt;color:#637381}
            .qr img{width:92px;height:92px}
            .intro{background:#edf7f4;padding:9px 12px;border-left:4px solid #168a75;margin-bottom:16px}
            h2{font-size:11pt;color:#127a69;border-bottom:1px solid #d5e4df;padding-bottom:4px;margin:17px 0 7px}
            table.infos{width:100%;border-collapse:collapse}
            table.infos th,table.infos td{padding:5px 7px;border-bottom:1px solid #e6ecea;vertical-align:top}
            table.infos th{width:29%;text-align:left;color:#536571;font-weight:normal}
            .montant{background:#f1f7f4;border:1px solid #b8d7ce;padding:12px;margin:12px 0;text-align:right}
            .montant span{font-size:9pt;color:#536571}
            .montant strong{display:block;color:#127a69;font-size:19pt}
            .message{background:#f7f9fa;padding:9px 11px;border-left:3px solid #9bb9b0}
            .pied{border-top:1px solid #cbd9d5;margin-top:22px;padding-top:10px;text-align:center;color:#536571;font-size:8pt}
            .merci{font-size:11pt;color:#127a69;font-weight:bold}
        </style></head><body>';
        $html .= '<table class="entete"><tr><td><div class="marque">VIVORA</div>'
            . '<div class="sous-marque">La santé et le bien-être accessibles à tous</div></td><td class="qr">'
            . '<img src="' . self::e($qr) . '" alt="QR code de vérification"><br>Vérifier l’authenticité</td></tr></table>';
        $html .= '<div class="titre">REÇU DE DON</div><div class="numero">N° ' . self::e($numero) . '</div>';
        $html .= '<div class="intro">Document de confirmation de donation — généré le '
            . self::e(date('d/m/Y à H:i:s', $horodatage)) . '</div>';

        $html .= '<h2>Donateur</h2><table class="infos">';
        $nomDonateur = trim(($don['utilisateur_prenom'] ?? '') . ' ' . ($don['utilisateur_nom'] ?? ''));
        $html .= self::ligne('Nom complet', $nomDonateur !== '' ? $nomDonateur : 'Compte supprimé');
        if (!empty($don['utilisateur_email'])) {
            $html .= self::ligne('Adresse e-mail', $don['utilisateur_email']);
        }
        if (!empty($don['utilisateur_telephone'])) {
            $html .= self::ligne('Téléphone', $don['utilisateur_telephone']);
        }
        $html .= '</table>';

        $html .= '<h2>Partenaire bénéficiaire</h2><table class="infos">';
        $html .= self::ligne('Nom', $don['partenaire_nom'] ?? '');
        $html .= self::ligne('Type', $typesPartenaire[$don['partenaire_type'] ?? ''] ?? ($don['partenaire_type'] ?? ''));
        $html .= self::ligne('Adresse', $don['partenaire_adresse'] ?? '');
        $html .= self::ligne('Téléphone', $don['partenaire_telephone'] ?? '');
        $html .= self::ligne('E-mail', $don['partenaire_email'] ?? '');
        $html .= '</table>';

        $html .= '<h2>Informations du don</h2><table class="infos">';
        $html .= self::ligne('Identifiant du don', (string) $don['id']);
        $html .= self::ligne('Date du don', self::date($don['date_don'] ?? null));
        $html .= self::ligne('Type', $don['type_don'] === 'financier' ? 'Don financier' : 'Don physique');
        $html .= self::ligne('Statut', $statuts[$don['statut']] ?? $don['statut']);
        if (!empty($don['campagne_titre'])) {
            $html .= self::ligne('Campagne', $don['campagne_titre']);
            if (!empty($don['campagne_description'])) {
                $html .= self::ligne('Description de la campagne', $don['campagne_description']);
            }
        }
        $html .= '</table>';

        if ($don['type_don'] === 'financier') {
            $html .= '<div class="montant"><span>Montant total du don</span><strong>'
                . self::e(number_format((float) $don['montant'], 2, ',', ' ')) . ' DT</strong></div>';
            $moyens = ['carte' => 'Carte bancaire', 'virement' => 'Virement', 'especes' => 'Espèces'];
            $html .= '<table class="infos">' . self::ligne('Mode de paiement', $moyens[$don['moyen_paiement'] ?? ''] ?? '') . '</table>';
            if (!empty($don['message'])) {
                $html .= '<h2>Message du donateur</h2><div class="message">' . nl2br(self::e($don['message']), false) . '</div>';
            }
        } else {
            $html .= '<h2>Détails du don physique</h2><table class="infos">';
            $categories = DonPhysiqueController::CATEGORIES;
            $equipements = DonPhysiqueController::EQUIPEMENTS;
            $etats = DonPhysiqueController::ETATS;
            $domaines = DonPhysiqueController::DOMAINES;
            $modesRemise = DonPhysiqueController::MODES_REMISE;
            $html .= self::ligne('Catégorie', $categories[$don['categorie'] ?? ''] ?? ($don['categorie'] ?? ''));
            $designation = '';
            if (($don['type_equipement'] ?? '') !== '') {
                $designation = $equipements[$don['type_equipement']] ?? $don['type_equipement'];
            } elseif (!empty($don['nom_medicament'])) {
                $designation = $don['nom_medicament'];
            } elseif (!empty($don['domaine_service'])) {
                $designation = $domaines[$don['domaine_service']] ?? $don['domaine_service'];
            } elseif (!empty($don['autre_article'])) {
                $designation = $don['autre_article'];
            } elseif (($don['categorie'] ?? '') === 'sang') {
                $designation = 'Don de sang';
            }
            $html .= self::ligne('Désignation', $designation);
            $html .= self::ligne('Nom du médicament', $don['nom_medicament'] ?? '');
            $html .= self::ligne('Quantité', $don['quantite'] === null ? '' : (string) $don['quantite']);
            $html .= self::ligne('Groupe sanguin', $don['groupe_sanguin'] ?? '');
            $html .= self::ligne('État', $etats[$don['etat'] ?? ''] ?? ($don['etat'] ?? ''));
            $html .= self::ligne('Date de péremption', self::date($don['date_expiration'] ?? null, false));
            $html .= self::ligne('Date de disponibilité', self::date($don['date_disponibilite'] ?? null, false));
            if (isset($don['emballage_ferme']) && $don['emballage_ferme'] !== null) {
                $html .= self::ligne('Emballage fermé', (int) $don['emballage_ferme'] === 1 ? 'Oui' : 'Non');
            }
            $html .= self::ligne('Domaine de service', $domaines[$don['domaine_service'] ?? ''] ?? ($don['domaine_service'] ?? ''));
            $html .= self::ligne('Disponibilités', $don['disponibilites'] ?? '');
            $html .= self::ligne('Heures par mois', $don['heures_par_mois'] === null ? '' : (string) $don['heures_par_mois']);
            $html .= self::ligne('Mode de remise', $modesRemise[$don['mode_remise'] ?? ''] ?? ($don['mode_remise'] ?? ''));
            $html .= self::ligne('Adresse de récupération', $don['adresse_recuperation'] ?? '');
            $html .= self::ligne('Description', $don['description'] ?? '');
            $html .= self::ligne('Autre article', $don['autre_article'] ?? '');
            $html .= '</table>';
            if (!empty($don['message'])) {
                $html .= '<h2>Message du donateur</h2><div class="message">' . nl2br(self::e($don['message']), false) . '</div>';
            }
        }

        $html .= '<div class="pied"><div class="merci">Merci pour votre générosité</div>'
            . '<div>Généré le ' . self::e(date('d/m/Y à H:i:s', $horodatage)) . '</div>'
            . '<div>Document généré automatiquement par la plateforme Vivora</div></div>';
        $html .= '</body></html>';

        return PdfService::generer($html);
    }

    private static function ligne($libelle, $valeur)
    {
        if ($valeur === null || trim((string) $valeur) === '') {
            return '';
        }
        return '<tr><th>' . self::e($libelle) . '</th><td>' . nl2br(self::e($valeur), false) . '</td></tr>';
    }

    private static function date($valeur, $avecHeure = true)
    {
        if (!$valeur) {
            return '';
        }
        $horodatage = strtotime((string) $valeur);
        if ($horodatage === false) {
            return '';
        }
        return date($avecHeure ? 'd/m/Y à H:i' : 'd/m/Y', $horodatage);
    }

    private static function e($valeur)
    {
        return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
