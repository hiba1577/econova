<?php
require_once __DIR__ . '/../config.php';

class FaceService
{
    private $config = [];

    public function __construct()
    {
        $fichier = __DIR__ . '/../config-face.php';
        if (is_file($fichier)) {
            $config = require $fichier;
            if (is_array($config)) {
                $this->config = $config;
            }
        }
    }

    public function estActif()
    {
        return !empty($this->config['actif']);
    }

    public static function modelesDisponibles()
    {
        $dossier = __DIR__ . '/../views/FrontOffice/assets/face/models/';
        foreach ([
            'tiny_face_detector_model-weights_manifest.json',
            'tiny_face_detector_model-shard1',
            'face_landmark_68_model-weights_manifest.json',
            'face_landmark_68_model-shard1',
            'face_recognition_model-weights_manifest.json',
            'face_recognition_model-shard1',
            'face_recognition_model-shard2'
        ] as $fichier) {
            if (!is_file($dossier . $fichier) || filesize($dossier . $fichier) === 0) {
                return false;
            }
        }
        $bibliotheque = __DIR__ . '/../views/FrontOffice/assets/face/face-api.min.js';
        return is_file($bibliotheque) && filesize($bibliotheque) > 0;
    }

    public static function validerDescripteur($descripteur)
    {
        if (!is_array($descripteur) || count($descripteur) !== 128) {
            return false;
        }
        foreach ($descripteur as $valeur) {
            if (!is_numeric($valeur) || !is_finite((float) $valeur) || (float) $valeur < -3 || (float) $valeur > 3) {
                return false;
            }
        }
        return array_map('floatval', array_values($descripteur));
    }

    public static function distance($a, $b)
    {
        $a = self::validerDescripteur($a);
        $b = self::validerDescripteur($b);
        if ($a === false || $b === false) {
            return INF;
        }
        $somme = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $difference = $a[$i] - $b[$i];
            $somme += $difference * $difference;
        }
        return sqrt($somme);
    }

    public static function meilleureDistance($recu, $stockes)
    {
        $recu = self::validerDescripteur($recu);
        if ($recu === false || !is_array($stockes) || count($stockes) !== 3) {
            return INF;
        }
        $minimum = INF;
        foreach ($stockes as $stocke) {
            $distance = self::distance($recu, $stocke);
            if ($distance < $minimum) {
                $minimum = $distance;
            }
        }
        return $minimum;
    }

    public function estCorrespondance($recu, $stockes)
    {
        $seuil = $this->config['seuil'] ?? 0.5;
        if (!is_numeric($seuil) || !is_finite((float) $seuil)) {
            $seuil = 0.5;
        }
        $seuil = max(0.0, min(0.6, (float) $seuil));
        return self::meilleureDistance($recu, $stockes) < $seuil;
    }

    public function enregistrer($utilisateurId, $descripteurs)
    {
        if (!is_array($descripteurs) || count($descripteurs) !== 3) {
            return false;
        }
        $valides = [];
        foreach ($descripteurs as $descripteur) {
            $valide = self::validerDescripteur($descripteur);
            if ($valide === false) {
                return false;
            }
            $valides[] = $valide;
        }
        $json = json_encode($valides, JSON_THROW_ON_ERROR);
        $requete = config::getConnexion()->prepare(
            'UPDATE utilisateur SET face_descripteurs = :descripteurs, face_actif = 1, face_date_enregistrement = NOW() WHERE id = :id'
        );
        return $requete->execute(['descripteurs' => $json, 'id' => (int) $utilisateurId]);
    }

    public function supprimer($utilisateurId)
    {
        $requete = config::getConnexion()->prepare(
            'UPDATE utilisateur SET face_descripteurs = NULL, face_actif = 0, face_date_enregistrement = NULL WHERE id = :id'
        );
        return $requete->execute(['id' => (int) $utilisateurId]);
    }
}
