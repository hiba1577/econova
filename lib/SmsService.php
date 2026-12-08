<?php
class SmsService
{
    public static function formaterNumero($telephone)
    {
        $chiffres = preg_replace('/\D/', '', (string) $telephone);
        return strlen($chiffres) === 8 ? '+216' . $chiffres : null;
    }

    public static function envoyer($telephone, $message)
    {
        $numero = self::formaterNumero($telephone);
        if ($numero === null) {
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
        curl_close($ch);
        if ($reponse === false || $code < 200 || $code >= 300) {
            @mkdir(__DIR__ . '/../logs', 0775, true);
            file_put_contents(__DIR__ . '/../logs/sms.log', date('c') . ' | ECHEC | ' . $numero . ' | ' . $message . "\n", FILE_APPEND);
            return false;
        }
        return true;
    }
}
