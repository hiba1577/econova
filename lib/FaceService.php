<?php
class FaceService
{
    private $config;

    public function __construct()
    {
        $fichier = __DIR__ . '/../config-face.php';
        $this->config = file_exists($fichier) ? require $fichier : ['actif' => false];
    }

    public function estActif()
    {
        return !empty($this->config['actif']) && !empty($this->config['api_key']) && !empty($this->config['api_secret']);
    }

    private function post($chemin, $champs)
    {
        $baseUrl = rtrim($this->config['base_url'] ?? 'https://api-us.faceplusplus.com/facepp/v3', '/');
        $champs['api_key'] = $this->config['api_key'];
        $champs['api_secret'] = $this->config['api_secret'];
        $ch = curl_init($baseUrl . $chemin);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_POSTFIELDS => $champs
        ]);
        $reponse = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($reponse === false || $code < 200 || $code >= 300) {
            throw new Exception('Face++ indisponible.');
        }
        $data = json_decode($reponse, true);
        if (!is_array($data)) {
            throw new Exception('Réponse Face++ invalide.');
        }
        if (isset($data['error_message'])) {
            throw new Exception($data['error_message']);
        }
        return $data;
    }

    public function creerFaceSetSiAbsent()
    {
        try {
            return $this->post('/faceset/create', ['outer_id' => $this->config['faceset'] ?? 'vivora_utilisateurs']);
        } catch (Exception $e) {
            if (stripos($e->getMessage(), 'exist') !== false) {
                return ['existe' => true];
            }
            throw $e;
        }
    }

    public function validerImageBase64($valeur)
    {
        if (!is_string($valeur) || !preg_match('/^data:image\/jpeg;base64,(.+)$/s', $valeur, $m)) {
            throw new Exception('Format image invalide.');
        }
        $base64 = $m[1];
        $image = base64_decode($base64, true);
        if ($image === false || strlen($image) > 2 * 1024 * 1024) {
            throw new Exception('L\'image ne doit pas dépasser 2 Mo.');
        }
        if (getimagesizefromstring($image) === false) {
            throw new Exception('Image JPEG invalide.');
        }
        return $image;
    }

    public function detecter($imageBase64)
    {
        $this->validerImageBase64($imageBase64);
        $base64 = preg_replace('/^data:image\/jpeg;base64,/s', '', $imageBase64);
        $data = $this->post('/detect', ['image_base64' => $base64]);
        $visages = $data['faces'] ?? [];
        if (count($visages) === 0) {
            throw new Exception('Aucun visage détecté');
        }
        if (count($visages) > 1) {
            throw new Exception('Plusieurs visages détectés');
        }
        return $visages[0]['face_token'];
    }

    public function ajouterAuFaceSet($faceToken)
    {
        return $this->post('/faceset/addface', ['outer_id' => $this->config['faceset'] ?? 'vivora_utilisateurs', 'face_tokens' => $faceToken]);
    }

    public function supprimerDuFaceSet($faceToken)
    {
        return $this->post('/faceset/removeface', ['outer_id' => $this->config['faceset'] ?? 'vivora_utilisateurs', 'face_tokens' => $faceToken]);
    }

    public function comparer($faceToken, $imageBase64)
    {
        $this->validerImageBase64($imageBase64);
        return $this->post('/compare', [
            'face_token1' => $faceToken,
            'image_base64_2' => preg_replace('/^data:image\/jpeg;base64,/s', '', $imageBase64)
        ]);
    }
}
