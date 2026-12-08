<?php
require_once __DIR__ . '/PdfService.php';
require_once __DIR__ . '/QrService.php';

class ExportPdfService
{
    private static function configuration()
    {
        $fichier = __DIR__ . '/../config-app.php';
        if (!is_file($fichier)) {
            throw new RuntimeException('La configuration config-app.php est requise pour signer les exports.');
        }
        $configuration = require $fichier;
        if (empty($configuration['url_site']) || empty($configuration['secret_qr'])
            || $configuration['secret_qr'] === 'CHANGER-PAR-UNE-LONGUE-CHAINE-ALEATOIRE') {
            throw new RuntimeException('Configurez url_site et un secret_qr unique dans config-app.php.');
        }
        return $configuration;
    }

    public static function signature($type, $horodatage, $nb)
    {
        $configuration = self::configuration();
        return substr(hash_hmac('sha256', $type . '|' . (int) $horodatage . '|' . (int) $nb, $configuration['secret_qr']), 0, 16);
    }

    public static function urlVerificationExport($type, $horodatage, $nb)
    {
        $configuration = self::configuration();
        return rtrim($configuration['url_site'], '/') . '/views/FrontOffice/verifier-export.php?t='
            . rawurlencode($type) . '&d=' . (int) $horodatage . '&n=' . (int) $nb
            . '&sig=' . self::signature($type, $horodatage, $nb);
    }

    public static function liste($titre, $colonnes, $lignes, $filtresTexte, $typeExport, $totaux = [])
    {
        ini_set('memory_limit', '256M');
        $limite = count($lignes) > 1000;
        $lignes = array_slice($lignes, 0, 1000);
        $nombre = count($lignes);
        $horodatage = time();
        $administrateur = $_SESSION['user'] ?? [];
        $nomAdmin = trim(($administrateur['prenom'] ?? '') . ' ' . ($administrateur['nom'] ?? ''));
        if ($nomAdmin === '') {
            $nomAdmin = 'Administrateur';
        }
        $qr = QrService::dataUri(self::urlVerificationExport($typeExport, $horodatage, $nombre), 110);

        $html = '<!doctype html><html><head><meta charset="UTF-8"><style>
            @page{margin:28px 30px 35px}
            body{font-family:DejaVu Sans,sans-serif;font-size:7.5pt;color:#263238}
            h1{font-size:17pt;color:#1f8a70;margin:0 125px 5px 0}
            .meta{font-size:7pt;color:#455a64;line-height:1.5;margin:5px 125px 12px 0}
            .qr{position:absolute;right:5px;top:0;width:110px;text-align:center;font-size:6pt}
            .qr img{width:100px;height:100px}
            table{width:100%;border-collapse:collapse;table-layout:auto}
            thead{display:table-header-group}
            tr{page-break-inside:avoid}
            th,td{border:0.5px solid #9eada9;padding:4px;vertical-align:top;overflow-wrap:break-word}
            th{background:#1f8a70;color:#fff;font-weight:bold}
            tbody tr:nth-child(even){background:#f2f7f5}
            .totaux{margin-top:12px;padding:8px;background:#eef5f2}
            .alerte{color:#a33;font-weight:bold;margin:8px 0}
        </style></head><body>';
        $html .= '<div class="qr"><img src="' . htmlspecialchars($qr, ENT_QUOTES, 'UTF-8') . '" alt="QR de vérification"><br>Vérifier l\'authenticité</div>';
        $html .= '<h1>Vivora – ' . htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') . '</h1>';
        $html .= '<div class="meta">Exporté le ' . htmlspecialchars(date('d/m/Y à H:i:s', $horodatage), ENT_QUOTES, 'UTF-8')
            . ' par ' . htmlspecialchars($nomAdmin, ENT_QUOTES, 'UTF-8')
            . ' | ' . $nombre . ' ligne(s)<br>Filtres : '
            . htmlspecialchars($filtresTexte !== '' ? $filtresTexte : 'aucun', ENT_QUOTES, 'UTF-8') . '</div>';
        if ($limite) {
            $html .= '<p class="alerte">Export limité aux 1000 premières lignes, affinez les filtres.</p>';
        }
        $html .= '<table><thead><tr>';
        foreach ($colonnes as $libelle) {
            $html .= '<th>' . htmlspecialchars((string) $libelle, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($lignes as $ligne) {
            $html .= '<tr>';
            foreach ($colonnes as $cle => $libelle) {
                $valeur = (string) ($ligne[$cle] ?? '');
                $cellule = htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
                $cellule = nl2br($cellule, false);
                $html .= '<td>' . $cellule . '</td>';
            }
            $html .= '</tr>';
        }
        if ($nombre === 0) {
            $html .= '<tr><td colspan="' . max(1, count($colonnes)) . '">Aucune ligne à exporter.</td></tr>';
        }
        $html .= '</tbody></table>';
        if ($totaux) {
            $html .= '<div class="totaux"><strong>Totaux</strong><br>';
            foreach ($totaux as $libelle => $valeur) {
                $html .= htmlspecialchars((string) $libelle, ENT_QUOTES, 'UTF-8') . ' : '
                    . htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8') . '<br>';
            }
            $html .= '</div>';
        }
        $html .= '</body></html>';

        return PdfService::generer($html, true);
    }
}
