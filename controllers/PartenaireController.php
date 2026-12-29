<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Partenaire.php';

class PartenaireController
{
    public function readPartenaire()
    {
        $db = config::getConnexion();
        try {
            $liste = $db->query('SELECT * FROM partenaire ORDER BY nom');
            return $liste->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    const CRITERES = [
        'rampe_acces' => 'Rampe d\'accès',
        'ascenseur' => 'Ascenseur',
        'parking_handicap' => 'Parking handicapé',
        'toilettes_adaptees' => 'Toilettes adaptées',
        'langue_des_signes' => 'Accueil en langue des signes'
    ];

    const NIVEAUX = ['aucun' => 'Aucun', 'bronze' => 'Bronze', 'argent' => 'Argent', 'or' => 'Or'];

    const ICONES_NIVEAUX = ['bronze' => '🥉', 'argent' => '🥈', 'or' => '🥇'];

    // Les sponsors Or d'abord, puis Argent, puis Bronze
    const ORDRE_SPONSOR = " ORDER BY FIELD(niveau_sponsor, 'or', 'argent', 'bronze', 'aucun')";

    public function readSponsors()
    {
        $sql = 'SELECT * FROM partenaire WHERE statut = :statut AND niveau_sponsor <> :aucun' . self::ORDRE_SPONSOR . ', nom';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['statut' => 'actif', 'aucun' => 'aucun']);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function readPartenairesActifs($type = '', $fauteuil = false, $recherche = '', $niveau = '')
    {
        $sql = 'SELECT * FROM partenaire WHERE statut = :statut';
        $params = ['statut' => 'actif'];
        if ($type !== '') {
            $sql .= ' AND type = :type';
            $params['type'] = $type;
        }
        $q = trim((string) $recherche);
        if ($q !== '') {
            $sql .= ' AND (nom LIKE :q1 OR description LIKE :q2 OR adresse LIKE :q3)';
            $terme = '%' . $q . '%';
            $params['q1'] = $terme;
            $params['q2'] = $terme;
            $params['q3'] = $terme;
        }
        if (in_array($niveau, ['bronze', 'argent', 'or'], true)) {
            $sql .= ' AND niveau_sponsor = :niveau';
            $params['niveau'] = $niveau;
        }
        if ($fauteuil) {
            $sql .= ' AND rampe_acces = 1 AND ascenseur = 1';
        }
        $sql .= self::ORDRE_SPONSOR . ', nom';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function getPartenaireById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM partenaire WHERE id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Create(Partenaire $partenaire)
    {
        $sql = 'INSERT INTO partenaire (nom, type, email, telephone, adresse, description, logo, statut, date_debut,
                rampe_acces, ascenseur, parking_handicap, toilettes_adaptees, langue_des_signes, niveau_sponsor)
                VALUES (:nom, :type, :email, :telephone, :adresse, :description, :logo, :statut, :date_debut,
                :rampe_acces, :ascenseur, :parking_handicap, :toilettes_adaptees, :langue_des_signes, :niveau_sponsor)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($partenaire));
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Partenaire $partenaire, $id)
    {
        $sql = 'UPDATE partenaire SET nom = :nom, type = :type, email = :email, telephone = :telephone,
                adresse = :adresse, description = :description, logo = :logo, statut = :statut,
                date_debut = :date_debut, rampe_acces = :rampe_acces, ascenseur = :ascenseur,
                parking_handicap = :parking_handicap, toilettes_adaptees = :toilettes_adaptees,
                langue_des_signes = :langue_des_signes, niveau_sponsor = :niveau_sponsor WHERE id = :id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(array_merge(['id' => $id], $this->parametres($partenaire)));
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    private function parametres(Partenaire $partenaire)
    {
        return [
            'nom' => $partenaire->getNom(),
            'type' => $partenaire->getType(),
            'email' => $partenaire->getEmail(),
            'telephone' => $partenaire->getTelephone(),
            'adresse' => $partenaire->getAdresse(),
            'description' => $partenaire->getDescription(),
            'logo' => $partenaire->getLogo(),
            'statut' => $partenaire->getStatut(),
            'date_debut' => $partenaire->getDateDebut(),
            'rampe_acces' => $partenaire->getRampeAcces(),
            'ascenseur' => $partenaire->getAscenseur(),
            'parking_handicap' => $partenaire->getParkingHandicap(),
            'toilettes_adaptees' => $partenaire->getToilettesAdaptees(),
            'langue_des_signes' => $partenaire->getLangueDesSignes(),
            'niveau_sponsor' => $partenaire->getNiveauSponsor()
        ];
    }

    // Score sur 5 : un point par critère d'accessibilité
    public function scoreAccessibilite($p)
    {
        $score = 0;
        foreach (array_keys(self::CRITERES) as $critere) {
            $score += (int) $p[$critere];
        }
        return $score;
    }

    public function etoiles($score)
    {
        return str_repeat('★', $score) . str_repeat('☆', 5 - $score);
    }

    public function criteresDepuisFormulaire(Partenaire $partenaire, $donnees)
    {
        $partenaire->setRampeAcces(isset($donnees['rampe_acces']) ? 1 : 0);
        $partenaire->setAscenseur(isset($donnees['ascenseur']) ? 1 : 0);
        $partenaire->setParkingHandicap(isset($donnees['parking_handicap']) ? 1 : 0);
        $partenaire->setToilettesAdaptees(isset($donnees['toilettes_adaptees']) ? 1 : 0);
        $partenaire->setLangueDesSignes(isset($donnees['langue_des_signes']) ? 1 : 0);
        $partenaire->setNiveauSponsor($donnees['niveau_sponsor']);
    }

    public function Delete($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('DELETE FROM partenaire WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function compterPartenaires()
    {
        $db = config::getConnexion();
        try {
            return $db->query('SELECT COUNT(*) FROM partenaire')->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    // Besoin moteur : rampe et ascenseur ; besoin auditif : langue des signes
    public function correspondAuProfil($p, $profil)
    {
        if (!$profil || (!$profil['besoin_moteur'] && !$profil['besoin_auditif'])) {
            return false;
        }
        if ($profil['besoin_moteur'] && (!$p['rampe_acces'] || !$p['ascenseur'])) {
            return false;
        }
        if ($profil['besoin_auditif'] && !$p['langue_des_signes']) {
            return false;
        }
        return true;
    }

    /**
     * Recommande jusqu'à trois partenaires actifs à partir d'un besoin général.
     * Seuls les champs publics des partenaires et le texte saisi sont envoyés à Gemini.
     */
    public function trouverMonPartenaire($besoin)
    {
        if (!is_string($besoin)) {
            return ['erreur' => 'Saisissez un besoin général pour obtenir des suggestions.', 'resultats' => [], 'source' => ''];
        }
        $besoin = trim($besoin);
        $longueur = mb_strlen($besoin, 'UTF-8');
        if ($longueur < 3 || $longueur > 500) {
            return ['erreur' => 'Votre besoin doit contenir entre 3 et 500 caractères.', 'resultats' => [], 'source' => ''];
        }

        try {
            $db = config::getConnexion();
            // Le schéma Partenaire stocke une adresse, sans colonne ville distincte.
            $query = $db->prepare(
                'SELECT id, nom, COALESCE(description, \'\') AS description, adresse AS ville,
                        rampe_acces, ascenseur, parking_handicap, toilettes_adaptees, langue_des_signes
                 FROM partenaire WHERE statut = :statut ORDER BY nom'
            );
            $query->execute(['statut' => 'actif']);
            $partenaires = $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return ['erreur' => 'Les partenaires ne sont pas disponibles pour le moment.', 'resultats' => [], 'source' => ''];
        }

        if (!$partenaires) {
            return ['erreur' => 'Aucun partenaire actif ne peut être proposé pour le moment.', 'resultats' => [], 'source' => ''];
        }

        try {
            $recommandations = $this->recommanderAvecGemini($besoin, $partenaires);
        } catch (Throwable $e) {
            $this->journaliserErreurGemini('exception_assistant', ['provider_code' => (int) $e->getCode()]);
            $recommandations = null;
        }
        if ($recommandations !== null) {
            $resultats = $this->associerRecommandations($recommandations, $partenaires);
            if ($resultats) {
                return ['erreur' => '', 'resultats' => $resultats, 'source' => 'ia'];
            }
        }

        return $this->recherchePartenaireParMotsCles($besoin, $partenaires);
    }

    private function recommanderAvecGemini(string $besoin, array $partenaires): ?array
    {
        $fichierConfiguration = __DIR__ . '/../config-ai.php';
        if (!is_file($fichierConfiguration)) {
            $this->journaliserErreurGemini('configuration_absente');
            return null;
        }
        if (!function_exists('curl_init')) {
            $this->journaliserErreurGemini('extension_curl_absente');
            return null;
        }
        $configuration = require $fichierConfiguration;
        $cle = is_array($configuration) ? trim((string) ($configuration['gemini_api_key'] ?? '')) : '';
        $modele = is_array($configuration) ? trim((string) ($configuration['gemini_model'] ?? 'gemini-2.5-flash')) : 'gemini-2.5-flash';
        if ($cle === '') {
            $this->journaliserErreurGemini('cle_api_absente');
            return null;
        }
        if ($modele === '') {
            $this->journaliserErreurGemini('modele_absent');
            return null;
        }

        $donneesPubliques = array_map(static function (array $partenaire): array {
            return [
                'id' => (int) $partenaire['id'],
                'nom' => (string) $partenaire['nom'],
                'description' => (string) $partenaire['description'],
                'ville' => (string) $partenaire['ville'],
                'accessibilite' => [
                    'rampe_acces' => (bool) $partenaire['rampe_acces'],
                    'ascenseur' => (bool) $partenaire['ascenseur'],
                    'parking_handicap' => (bool) $partenaire['parking_handicap'],
                    'toilettes_adaptees' => (bool) $partenaire['toilettes_adaptees'],
                    'langue_des_signes' => (bool) $partenaire['langue_des_signes'],
                ],
            ];
        }, $partenaires);

        $besoinPourIa = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/iu', '[e-mail masqué]', $besoin) ?? $besoin;
        $besoinPourIa = preg_replace('/(?<!\d)\+?\d(?:[\s().-]*\d){7,14}(?!\d)/u', '[numéro masqué]', $besoinPourIa) ?? $besoinPourIa;
        $prompt = "Choisis au maximum trois partenaires actifs qui répondent le mieux au besoin général suivant. "
            . "N'invente aucun partenaire. Réponds uniquement en JSON selon le schéma fourni, avec une raison courte en français.\n"
            . 'Besoin général: ' . $besoinPourIa . "\nPartenaires disponibles: "
            . json_encode($donneesPubliques, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'recommandations' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'id' => ['type' => 'INTEGER'],
                            'raison' => ['type' => 'STRING'],
                        ],
                        'required' => ['id', 'raison'],
                    ],
                ],
            ],
            'required' => ['recommandations'],
        ];
        $corps = json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'responseSchema' => $schema],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($corps === false) {
            return null;
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modele) . ':generateContent';
        $curl = curl_init($url);
        if ($curl === false) {
            $this->journaliserErreurGemini('curl_initialisation_echouee');
            return null;
        }
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $corps,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $cle],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $reponse = curl_exec($curl);
        $statutHttp = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $codeCurl = (int) curl_errno($curl);
        curl_close($curl);
        if (!is_string($reponse)) {
            $this->journaliserErreurGemini('curl_requete_echouee', ['curl_errno' => $codeCurl]);
            return null;
        }
        if ($statutHttp < 200 || $statutHttp >= 300) {
            $corpsErreur = json_decode($reponse, true);
            $erreurApi = is_array($corpsErreur) ? ($corpsErreur['error'] ?? []) : [];
            $details = ['http_status' => $statutHttp];
            if (isset($erreurApi['code']) && is_numeric($erreurApi['code'])) $details['provider_code'] = (int) $erreurApi['code'];
            if (isset($erreurApi['status']) && is_string($erreurApi['status'])) $details['provider_status'] = substr($erreurApi['status'], 0, 60);
            $this->journaliserErreurGemini('reponse_http_echouee', $details);
            return null;
        }

        $enveloppe = json_decode($reponse, true);
        $texte = is_array($enveloppe) ? ($enveloppe['candidates'][0]['content']['parts'][0]['text'] ?? null) : null;
        if (!is_string($texte)) {
            $this->journaliserErreurGemini('reponse_gemini_invalide', ['http_status' => $statutHttp]);
            return null;
        }
        $json = json_decode($texte, true);
        if (!is_array($json) || !isset($json['recommandations']) || !is_array($json['recommandations'])) {
            $this->journaliserErreurGemini('json_gemini_invalide');
            return null;
        }
        return array_slice($json['recommandations'], 0, 3);
    }

    private function journaliserErreurGemini(string $code, array $details = []): void
    {
        $journal = ['date' => date(DATE_ATOM), 'service' => 'partenaire', 'code' => $code];
        foreach (['http_status', 'curl_errno', 'provider_code', 'provider_status'] as $champ) {
            if (isset($details[$champ]) && is_scalar($details[$champ])) $journal[$champ] = $details[$champ];
        }
        $ligne = json_encode($journal, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (is_string($ligne)) @error_log($ligne . PHP_EOL, 3, __DIR__ . '/../logs/assistant-ai.log');
    }

    private function associerRecommandations(array $recommandations, array $partenaires): array
    {
        $parId = [];
        foreach ($partenaires as $partenaire) {
            $parId[(int) $partenaire['id']] = $partenaire;
        }
        $resultats = [];
        $dejaVus = [];
        foreach ($recommandations as $recommandation) {
            if (!is_array($recommandation) || !isset($recommandation['id']) || !is_numeric($recommandation['id'])) {
                continue;
            }
            $id = (int) $recommandation['id'];
            if (!isset($parId[$id]) || isset($dejaVus[$id])) {
                continue;
            }
            $raison = trim(strip_tags((string) ($recommandation['raison'] ?? '')));
            if ($raison === '') {
                $raison = 'Ce partenaire correspond à votre besoin.';
            }
            $resultats[] = ['partenaire' => $parId[$id], 'raison' => mb_substr($raison, 0, 180, 'UTF-8')];
            $dejaVus[$id] = true;
            if (count($resultats) === 3) {
                break;
            }
        }
        return $resultats;
    }

    private function recherchePartenaireParMotsCles(string $besoin, array $partenaires): array
    {
        $mots = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($besoin, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY);
        $mots = array_values(array_unique(array_filter($mots ?: [], static function ($mot): bool {
            return mb_strlen($mot, 'UTF-8') >= 3 && !in_array($mot, ['avec', 'pour', 'dans', 'des', 'une', 'les', 'qui', 'est', 'mon', 'ma', 'mes'], true);
        })));
        $scores = [];
        foreach ($partenaires as $partenaire) {
            $accessibilite = [];
            foreach (self::CRITERES as $champ => $libelle) {
                if (!empty($partenaire[$champ])) {
                    $accessibilite[] = $libelle;
                }
            }
            $texte = mb_strtolower(implode(' ', [
                $partenaire['nom'], $partenaire['description'], $partenaire['ville'], implode(' ', $accessibilite),
            ]), 'UTF-8');
            $score = 0;
            foreach ($mots as $mot) {
                if (mb_strpos($texte, $mot, 0, 'UTF-8') !== false) {
                    $score++;
                }
            }
            if ($score > 0) {
                $scores[] = ['partenaire' => $partenaire, 'score' => $score];
            }
        }
        usort($scores, static function (array $a, array $b): int {
            return $b['score'] <=> $a['score'] ?: strcasecmp($a['partenaire']['nom'], $b['partenaire']['nom']);
        });
        $resultats = [];
        foreach (array_slice($scores, 0, 3) as $ligne) {
            $resultats[] = [
                'partenaire' => $ligne['partenaire'],
                'raison' => 'Correspond à ' . $ligne['score'] . ' mot(s)-clé(s) de votre besoin.',
            ];
        }
        return [
            'erreur' => '',
            'message' => 'Suggestions calculées par mots-clés, car le service IA est indisponible.',
            'resultats' => $resultats,
            'source' => 'mots_cles',
        ];
    }
    public function uploadLogo($fichier)
    {
        if (!isset($fichier) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return ['nom' => null, 'erreur' => null];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            return ['nom' => null, 'erreur' => 'Erreur lors de l\'envoi du fichier (2 Mo maximum).'];
        }
        if ($fichier['size'] > 2 * 1024 * 1024) {
            return ['nom' => null, 'erreur' => 'L\'image ne doit pas dépasser 2 Mo.'];
        }
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!isset($types[$mime]) || !in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['nom' => null, 'erreur' => 'Seules les images jpg, png ou webp sont acceptées.'];
        }
        $nom = 'logo_' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
        if (!move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../uploads/' . $nom)) {
            return ['nom' => null, 'erreur' => 'Impossible d\'enregistrer l\'image.'];
        }
        return ['nom' => $nom, 'erreur' => null];
    }

    public function valider($donnees)
    {
        $erreurs = [];
        $nom = trim($donnees['nom'] ?? '');
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $erreurs['nom'] = 'Le nom doit contenir de 2 à 100 caractères.';
        }
        if (!in_array($donnees['type'] ?? '', ['association', 'clinique', 'pharmacie', 'sponsor'], true)) {
            $erreurs['type'] = 'Veuillez choisir un type valide.';
        }
        if (!filter_var(trim($donnees['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Adresse e-mail invalide.';
        }
        if (!preg_match('/^[0-9]{8}$/', trim($donnees['telephone'] ?? ''))) {
            $erreurs['telephone'] = 'Le téléphone doit contenir 8 chiffres.';
        }
        if (mb_strlen(trim($donnees['adresse'] ?? '')) < 5) {
            $erreurs['adresse'] = 'L\'adresse doit contenir au moins 5 caractères.';
        }
        if (!in_array($donnees['statut'] ?? '', ['actif', 'inactif'], true)) {
            $erreurs['statut'] = 'Statut invalide.';
        }
        $date = DateTime::createFromFormat('Y-m-d', $donnees['date_debut'] ?? '');
        if (!$date || $date->format('Y-m-d') !== $donnees['date_debut']) {
            $erreurs['date_debut'] = 'Date de début invalide.';
        }
        if (!isset(self::NIVEAUX[$donnees['niveau_sponsor'] ?? ''])) {
            $erreurs['niveau_sponsor'] = 'Veuillez choisir un niveau de sponsor valide.';
        }
        return $erreurs;
    }
}
