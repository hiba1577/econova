<?php
/**
 * VIVORA – ImageUploader
 * Enregistre une image envoyée par un formulaire (lieu ou événement) après contrôle :
 * type réel (JPEG/PNG/WebP), taille max 2 Mo.
 */

class ImageUploader
{
    private const TAILLE_MAX = 2 * 1024 * 1024; // 2 Mo
    private const TYPES      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * @param array  $fichier  entrée $_FILES['image']
     * @param string $dossier  'lieux' ou 'evenements'
     * @param string $erreur   rempli avec un message si le fichier est refusé
     * @return string|null nom du fichier enregistré, ou null si aucun fichier valide
     */
    public static function enregistrer(array $fichier, string $dossier, ?string &$erreur): ?string
    {
        $erreur = null;

        if (!isset($fichier['error']) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return null; // pas d'image envoyée : ce n'est pas une erreur
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            $erreur = 'Le téléchargement de l\'image a échoué.';
            return null;
        }
        if ($fichier['size'] > self::TAILLE_MAX) {
            $erreur = 'L\'image est trop lourde (2 Mo maximum).';
            return null;
        }

        $info = @getimagesize($fichier['tmp_name']);
        if ($info === false || !isset(self::TYPES[$info['mime']])) {
            $erreur = 'Format d\'image non autorisé (JPEG, PNG ou WebP uniquement).';
            return null;
        }

        $dir = __DIR__ . '/../uploads/lieux-evenements/' . $dossier . '/';
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            $erreur = 'Impossible d\'enregistrer l\'image sur le serveur.';
            return null;
        }

        $nom = bin2hex(random_bytes(8)) . '.' . self::TYPES[$info['mime']];
        if (!move_uploaded_file($fichier['tmp_name'], $dir . $nom)) {
            $erreur = 'Impossible d\'enregistrer l\'image sur le serveur.';
            return null;
        }

        return $nom;
    }
}
