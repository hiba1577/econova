<?php
// Photo de profil, ou avatar avec les initiales si l'utilisateur n'a pas de photo.
// Les pages du Front et du Back office sont dans views/xxx/, donc le chemin des photos est le même.
function afficherAvatar($prenom, $nom, $photo, $taille = 'petit')
{
    $nomComplet = $prenom . ' ' . $nom;
    if (!empty($photo) && basename($photo) === $photo && is_file(__DIR__ . '/../uploads/profils/' . $photo)) {
        return '<img src="../../uploads/profils/' . htmlspecialchars($photo) . '" alt="Photo de ' . htmlspecialchars($nomComplet) . '" class="avatar avatar-' . $taille . '">';
    }
    $initiales = mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
    $couleurs = ['#1F7A72', '#123B3A', '#8E4A2F', '#4A5A9C', '#6B4C8A', '#2E6B3A'];
    $couleur = $couleurs[abs(crc32($nomComplet)) % count($couleurs)];
    return '<span class="avatar avatar-' . $taille . ' avatar-initiales" style="background:' . $couleur . '" role="img" aria-label="' . htmlspecialchars($nomComplet) . '">'
        . htmlspecialchars($initiales) . '</span>';
}
