<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Stores the site's Jotform connection.
 * Each site of a multisite network has its own options, so each site connects separately.
 */
class Jotform_Embed_Token_Store {

    const CONNECTION_OPTION = 'jotform_embed_connection';
    const API_KEY_OPTION = 'jotform_embed_api_key';
    /** Enterprise domains the site has connected. Kept after a disconnect so their embeds keep rendering. */
    const EMBED_HOSTS_OPTION = 'jotform_embed_hosts';

    const CIPHER_PREFIX = 'v1:';

    /**
     * @return array{server: string, host: string, username: string, name: string, email?: string, connectedAt: int, needsReconnect: bool}|null
     */
    public static function getConnection() {
        $connection = get_option(self::CONNECTION_OPTION);
        if (!is_array($connection) || empty($connection['server']) || empty($connection['host'])) {
            return null;
        }
        return $connection;
    }

    public static function saveConnection(array $connection) {
        update_option(self::CONNECTION_OPTION, $connection, false);
    }

    /**
     * @return string[]
     */
    public static function getEmbedHosts() {
        $hosts = get_option(self::EMBED_HOSTS_OPTION, array());
        return is_array($hosts) ? array_values(array_filter($hosts, 'is_string')) : array();
    }

    public static function rememberEmbedHost($host) {
        $hosts = self::getEmbedHosts();
        if (!in_array($host, $hosts, true)) {
            $hosts[] = $host;
            update_option(self::EMBED_HOSTS_OPTION, $hosts);
        }
    }

    public static function markNeedsReconnect() {
        $connection = self::getConnection();
        if ($connection !== null && empty($connection['needsReconnect'])) {
            $connection['needsReconnect'] = true;
            self::saveConnection($connection);
        }
    }

    /**
     * @return string|null Null when there's no usable key; the admin then reconnects.
     */
    public static function getApiKey() {
        $stored = get_option(self::API_KEY_OPTION);
        if (!is_string($stored) || $stored === '') {
            return null;
        }

        $apiKey = self::decrypt($stored);
        return is_string($apiKey) && $apiKey !== '' ? $apiKey : null;
    }

    public static function saveApiKey($apiKey) {
        $encrypted = self::encrypt($apiKey);
        if ($encrypted === false) {
            return false;
        }
        update_option(self::API_KEY_OPTION, $encrypted, false);
        return true;
    }

    /** @return bool True only when both options are absent from this site's database. */
    public static function clear() {
        global $wpdb;

        // A failed DELETE can still populate WordPress's negative option cache.
        // Verify against the database and keep the account available for a retry if the key remains.
        if (!delete_option(self::API_KEY_OPTION)) {
            $keyCount = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s",
                self::API_KEY_OPTION
            ));
            if ((string) $keyCount !== '0') {
                wp_cache_delete('notoptions', 'options');
                return false;
            }
        }

        delete_option(self::CONNECTION_OPTION);
        if (!self::isCleared()) {
            wp_cache_delete('notoptions', 'options');
            return false;
        }
        return true;
    }

    public static function isCleared() {
        global $wpdb;

        $remaining = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name IN (%s, %s)",
            self::API_KEY_OPTION,
            self::CONNECTION_OPTION
        ));
        // A failed verification query returns null, which must not count as zero.
        return (string) $remaining === '0';
    }

    private static function key() {
        return hash_hkdf('sha256', wp_salt('auth') . wp_salt('secure_auth'), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'jotform-embed-api-key');
    }

    private static function encrypt($plaintext) {
        try {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $cipher = sodium_crypto_secretbox($plaintext, $nonce, self::key());
        } catch (Throwable $e) {
            return false;
        }
        return self::CIPHER_PREFIX . base64_encode($nonce . $cipher);
    }

    private static function decrypt($stored) {
        if (strpos($stored, self::CIPHER_PREFIX) !== 0) {
            return false;
        }

        $raw = base64_decode(substr($stored, strlen(self::CIPHER_PREFIX)), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return false;
        }

        try {
            return sodium_crypto_secretbox_open(
                substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                self::key()
            );
        } catch (Throwable $e) {
            return false;
        }
    }
}
