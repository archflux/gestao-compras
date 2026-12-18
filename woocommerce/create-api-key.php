<?php
/**
 * Cria ou atualiza a chave de leitura da REST API usada pela conciliação do backend.
 * Executado pelo setup.sh com: wp eval-file /scripts/create-api-key.php
 *
 * A chave tem valores fixos vindos do ambiente, para o backend receber as mesmas
 * credenciais pelo .env. Gravada como o WooCommerce grava: hash na consumer_key e segredo em texto.
 */

$consumerKey = (string) getenv('WOOCOMMERCE_CONSUMER_KEY');
$consumerSecret = (string) getenv('WOOCOMMERCE_CONSUMER_SECRET');

if ($consumerKey === '' || $consumerSecret === '') {
    echo "WOOCOMMERCE_CONSUMER_KEY e WOOCOMMERCE_CONSUMER_SECRET são obrigatórias.\n";
    exit(1);
}

$admin = get_user_by('login', (string) getenv('WP_ADMIN_USER'));
$userId = $admin ? (int) $admin->ID : 1;

global $wpdb;

$table = $wpdb->prefix . 'woocommerce_api_keys';
// O WooCommerce procura a chave pelo hash da consumer_key, nunca pelo valor puro.
$keyHash = wc_api_hash($consumerKey);

$existing = $wpdb->get_row($wpdb->prepare(
    "SELECT key_id, user_id, permissions, consumer_secret FROM {$table} WHERE consumer_key = %s",
    $keyHash
));

if ($existing === null) {
    $wpdb->insert($table, [
        'user_id' => $userId,
        'description' => 'Conciliação do backend (somente leitura)',
        'permissions' => 'read',
        'consumer_key' => $keyHash,
        'consumer_secret' => $consumerSecret,
        'truncated_key' => substr($consumerKey, -7),
    ]);

    echo "Chave da REST API criada.\n";
} elseif (
    $existing->consumer_secret !== $consumerSecret
    || (int) $existing->user_id !== $userId
    || $existing->permissions !== 'read'
) {
    $wpdb->update(
        $table,
        [
            'user_id' => $userId,
            'permissions' => 'read',
            'consumer_secret' => $consumerSecret,
        ],
        ['key_id' => (int) $existing->key_id]
    );

    echo "Chave da REST API atualizada.\n";
} else {
    echo "Chave da REST API já existe; nada a alterar.\n";
}
