<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Stores the site's Jotform connection. The API key is encrypted with a key derived from the site's salts and
 * saved with autoload off, so it's never loaded on public pages and never leaves PHP.
 * Each site of a multisite network has its own options, so each site connects separately.
 */
class Jotform_Embed_Token_Store {

    const CONNECTION_OPTION = 'jotform_embed_connection';
    const API_KEY_OPTION = 'jotform_embed_api_key';

    const CIPHER_PREFIX = 'v1:';

    /**
     * @return array{server: string, host: string, username: string, name: string, connectedAt: int, needsReconnect: bool}|null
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

    public static function markNeedsReconnect() {
        $connection = self::getConnection();
        if ($connection !== null && empty($connection['needsReconnect'])) {
            $connection['needsReconnect'] = true;
            self::saveConnection($connection);
        }
    }

    /**
     * @return string|null Null when there's no key, or it can't be decrypted because the salts changed.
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

    public static function clear() {
        delete_option(self::CONNECTION_OPTION);
        delete_option(self::API_KEY_OPTION);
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

    /**
     * Returns false when the salts changed or the value was tampered with; the admin then reconnects.
     */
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
