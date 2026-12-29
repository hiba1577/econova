<?php
class SmsService
{
    private static $dernierDiagnostic = '';

    public static function testerConfiguration($telephone = null)
    {
        $fichier = __DIR__ . '/../config-sms.php';
        if (!is_file($fichier)) {
            return 'Configuration SMS absente.';
        }
        $config = require $fichier;
        if (!is_array($config)) {
            return 'Configuration SMS invalide.';
        }
        if (empty($config['actif'])) {
            return 'Envoi SMS désactivé (actif=false).';
        }
        if ($telephone !== null && self::formaterNumero($telephone) === null) {
            return 'Numéro invalide : huit chiffres tunisiens sont requis.';
        }
        foreach (['account_sid', 'auth_token', 'expediteur'] as $cle) {
            if (empty($config[$cle])) {
                return 'Configuration SMS incomplète.';
            }
        }
        if (!function_exists('curl_init')) {
            return 'Extension cURL indisponible.';
        }
        return 'ok';
    }

    public static function dernierDiagnostic()
    {
        return self::$dernierDiagnostic;
    }

    public static function formaterNumero($telephone)
    {
        $chiffres = preg_replace('/\D/', '', (string) $telephone);
        return strlen($chiffres) === 8 ? '+216' . $chiffres : null;
    }

    public static function envoyer($telephone, $message)
    {
        self::$dernierDiagnostic = '';
        $numero = self::formaterNumero($telephone);
        if ($numero === null) {
            self::$dernierDiagnostic = 'Numéro invalide : huit chiffres tunisiens sont requis.';
            return false;
        }
        $fichier = __DIR__ . '/../config-sms.php';
        $config = file_exists($fichier) ? require $fichier : ['actif' => false];

        if (empty($config['actif'])) {
            @mkdir(__DIR__ . '/../logs', 0775, true);
            file_put_contents(__DIR__ . '/../logs/sms.log', date('c') . ' | ' . $numero . ' | ' . $message . "\n", FILE_APPEND);
            return true;
        }

        $ch = curl_init('https://api.twilio.com/2010-04-01/Accounts/' . $config['account_sid'] . '/Messages.json');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERPWD => $config['account_sid'] . ':' . $config['auth_token'],
            CURLOPT_POSTFIELDS => http_build_query([
                'From' => $config['expediteur'],
                'To' => $numero,
                'Body' => $message
            ])
        ]);
        $reponse = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($reponse === false || $code < 200 || $code >= 300) {
            $json = is_string($reponse) ? json_decode($reponse, true) : null;
            $codeApi = is_array($json) && isset($json['code']) ? (string) $json['code'] : 'inconnu';
            $messageApi = is_array($json) && isset($json['message']) ? (string) $json['message'] : (curl_error($ch) ?: 'Réponse API invalide.');
            $messageApi = trim(preg_replace('/[\\r\\n]+/', ' ', $messageApi));
            self::$dernierDiagnostic = 'HTTP ' . $code . ' | code=' . $codeApi . ' | message=' . $messageApi;
            curl_close($ch);
            @mkdir(__DIR__ . '/../logs', 0775, true);
            file_put_contents(__DIR__ . '/../logs/sms.log', date('c') . ' | ECHEC | ' . $numero . ' | ' . self::$dernierDiagnostic . "\n", FILE_APPEND | LOCK_EX);
            return false;
        }
        curl_close($ch);
        return true;
    }
}
