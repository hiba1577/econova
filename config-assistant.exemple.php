<?php
/**
 * Configuration de l'assistant IA Vivora
 * Copiez ce fichier en config-assistant.php et remplissez votre clé API.
 *
 * Obtenir une clé API gratuite : https://openrouter.ai/keys
 * (Inscrivez-vous, créez une clé, les modèles "free" ne coûtent rien)
 */
return [
    // Clé API OpenRouter (commence par "sk-or-v1-...")
    'api_key' => 'VOTRE_CLE_OPENROUTER_ICI',

    // Modèle utilisé — gratuit, rapide, multilingue
    'model' => 'mistralai/mistral-7b-instruct:free',

    // Nombre maximum de tokens dans la réponse
    'max_tokens' => 400,

    // Température (0 = très factuel, 1 = créatif)
    'temperature' => 0.5,

    // Nombre de messages d'historique conservés par session
    'historique_max' => 10,
];
