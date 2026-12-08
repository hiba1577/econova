<?php
/**
 * VIVORA – Authentification du Front Office.
 * Actions : connexion, inscription, deconnexion.
 * Le rôle d'un compte créé depuis le site est TOUJOURS « utilisateur » :
 * seul un administrateur déjà présent en base accède au Back Office.
 */

require_once __DIR__ . '/../config/database.php';

class AuthController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /** Redirige selon le rôle : admin → Back Office, utilisateur → site. */
    private function redirectionApresConnexion(): void
    {
        $cible = estAdmin()
            ? 'index.php?controller=evenement&action=adminDashboard'
            : 'index.php';
        header('Location: ' . BASE_URL . $cible);
        exit;
    }

    public function connexion(): void
    {
        if (estConnecte()) {
            $this->redirectionApresConnexion();
        }

        $erreurs = [];
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierPost();
            $email = trim($_POST['email'] ?? '');
            $mdp   = $_POST['mot_de_passe'] ?? '';

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreurs['email'] = 'Adresse e-mail invalide.';
            }
            if ($mdp === '') {
                $erreurs['mot_de_passe'] = 'Veuillez saisir votre mot de passe.';
            }

            if (!$erreurs) {
                $stmt = $this->pdo->prepare('SELECT * FROM utilisateur WHERE email = :e');
                $stmt->execute([':e' => $email]);
                $u = $stmt->fetch();

                if (!$u || !password_verify($mdp, $u['mot_de_passe'])) {
                    $erreurs['general'] = 'E-mail ou mot de passe incorrect.';
                } elseif ($u['statut'] === 'bloque') {
                    $erreurs['general'] = 'Votre compte est bloqué. Contactez l\'administrateur.';
                } else {
                    connecterUtilisateur($u);
                    $_SESSION['message'] = 'Bienvenue ' . $u['prenom'] . ' !';
                    $this->redirectionApresConnexion();
                }
            }
        }

        require __DIR__ . '/../views/front/auth/connexion.php';
    }

    public function inscription(): void
    {
        if (estConnecte()) {
            $this->redirectionApresConnexion();
        }

        $erreurs = [];
        $d = ['nom' => '', 'prenom' => '', 'email' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierPost();
            $d['nom']    = trim($_POST['nom'] ?? '');
            $d['prenom'] = trim($_POST['prenom'] ?? '');
            $d['email']  = trim($_POST['email'] ?? '');
            $mdp  = $_POST['mot_de_passe'] ?? '';
            $conf = $_POST['confirmation'] ?? '';

            $lettres = '/^[\p{L}\' -]{2,50}$/u';
            if (!preg_match($lettres, $d['nom']))    { $erreurs['nom'] = 'Nom : 2 à 50 lettres.'; }
            if (!preg_match($lettres, $d['prenom'])) { $erreurs['prenom'] = 'Prénom : 2 à 50 lettres.'; }
            if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                $erreurs['email'] = 'Adresse e-mail invalide.';
            } else {
                $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM utilisateur WHERE email = :e');
                $stmt->execute([':e' => $d['email']]);
                if ((int) $stmt->fetchColumn() > 0) {
                    $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
                }
            }
            if (strlen($mdp) < 8 || !preg_match('/[A-Z]/', $mdp) || !preg_match('/\d/', $mdp)) {
                $erreurs['mot_de_passe'] = 'Au moins 8 caractères, une majuscule et un chiffre.';
            }
            if ($mdp !== $conf) {
                $erreurs['confirmation'] = 'Les mots de passe ne sont pas identiques.';
            }

            if (!$erreurs) {
                // Le rôle n'est jamais lu depuis le formulaire : toujours « utilisateur ».
                $stmt = $this->pdo->prepare(
                    "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, statut)
                     VALUES (:n, :p, :e, :m, 'utilisateur', 'actif')"
                );
                $stmt->execute([
                    ':n' => $d['nom'], ':p' => $d['prenom'], ':e' => $d['email'],
                    ':m' => password_hash($mdp, PASSWORD_DEFAULT),
                ]);
                $_SESSION['message'] = 'Compte créé. Vous pouvez vous connecter.';
                header('Location: ' . BASE_URL . 'index.php?controller=auth&action=connexion');
                exit;
            }
        }

        require __DIR__ . '/../views/front/auth/inscription.php';
    }

    public function deconnexion(): void
    {
        if (!verifyCsrfToken($_GET['jeton'] ?? '') && !verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            header('Location: ' . BASE_URL . 'index.php');
            exit;
        }
        fermerSession();
        session_start();
        $_SESSION['message'] = 'Vous êtes déconnecté. À bientôt sur Vivora !';
        header('Location: ' . BASE_URL . 'index.php?controller=auth&action=connexion');
        exit;
    }

    private function verifierPost(): void
    {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Requête refusée : jeton CSRF invalide ou absent.');
        }
    }
}
