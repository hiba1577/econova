<?php
// Copier ce fichier en config-mail.php (qui n'est jamais envoyé sur Git) puis remplir les vrais identifiants.
// Gmail : activer la validation en deux étapes, puis créer un « mot de passe d'application »
// sur https://myaccount.google.com/apppasswords et le coller dans 'mot_de_passe'.
// Tant que 'actif' vaut false, le site est en mode démo : les liens s'affichent à l'écran.
return [
    'actif' => false,
    'hote' => 'smtp.gmail.com',
    'port' => 587,
    'securite' => 'tls',
    'utilisateur' => 'votre.adresse@gmail.com',
    'mot_de_passe' => 'mot de passe d\'application (16 lettres)',
    'expediteur' => 'votre.adresse@gmail.com',
    'nom_expediteur' => 'Vivora',
    // Adresse du site utilisée dans les liens des e-mails (jamais lue dans la requête)
    'url_site' => 'http://localhost/vivora'
];
