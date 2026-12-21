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
    // Only used to remove keys left by pre-release builds with split storage.
    const API_KEY_OPTION = 'jotform_embed_api_key';
    /** Enterprise domains the site has connected. Kept after a disconnect so their embeds keep rendering. */
    const EMBED_HOSTS_OPTION = 'jotform_embed_hosts';

    const CIPHER_PREFIX = 'v1:';

    /**
     * @return array{server: string, host: string, username: string, name: string, email?: string, connectedAt: int, needsReconnect: bool}|null
     */
    public static function getConnection() {
        $record = self::readRecord();
        if ($record === null) {
            return null;
        }

        // Never include key material in account metadata used by editors or REST responses.
        $record['needsReconnect'] = self::usableKey($record) === null;
        unset($record['encryptedKey']);
        return $record;
    }

    /** @return array{host: string, apiKey: string, connectionId: string}|WP_Error */
    public static function getCredentials() {
        // A concurrent account switch must never mix two reads of the option.
        $record = self::readRecord();
        if ($record === null) {
            return new WP_Error('jotform_not_connected');
        }
        $apiKey = self::usableKey($record);
        if ($apiKey === null) {
            return new WP_Error('jotform_needs_reconnect');
        }
        return array(
            'host' => $record['host'],
            'apiKey' => $apiKey,
            'connectionId' => hash('sha256', $record['encryptedKey']),
        );
    }

    private static function readRecord() {
        $record = get_option(self::CONNECTION_OPTION);
        if (!is_array($record) || empty($record['server']) || empty($record['host'])
            || !is_string($record['server']) || !is_string($record['host']) || !is_string($record['username'] ?? null)) {
            return null;
        }
        return $record;
    }

    private static function usableKey(array $record) {
        // The old standalone key cannot be reliably attributed to this account.
        if (!empty($record['needsReconnect']) || !is_string($record['encryptedKey'] ?? null)) {
            return null;
        }
        $apiKey = self::decrypt($record);
        return is_string($apiKey) && $apiKey !== '' ? $apiKey : null;
    }

    public static function saveConnection(array $connection, $apiKey) {
        $encrypted = self::encrypt($apiKey, $connection);
        if ($encrypted === false) {
            return false;
        }

        // A fresh nonce makes every successful connection a distinct option value.
        $connection['encryptedKey'] = $encrypted;
        if (!update_option(self::CONNECTION_OPTION, $connection, false)
            || get_option(self::CONNECTION_OPTION) !== $connection) {
            return false;
        }
        delete_option(self::API_KEY_OPTION);
        return true;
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

    public static function markNeedsReconnect($connectionId) {
        global $wpdb;

        $record = self::readRecord();
        if (!is_string($record['encryptedKey'] ?? null) || hash('sha256', $record['encryptedKey']) !== $connectionId) {
            return;
        }

        // A late rejection must not overwrite a newer connection or undo a disconnect.
        $previous = maybe_serialize($record);
        $record['needsReconnect'] = true;
        $wpdb->update(
            $wpdb->options,
            array('option_value' => maybe_serialize($record)),
            array('option_name' => self::CONNECTION_OPTION, 'option_value' => $previous)
        );
        wp_cache_delete(self::CONNECTION_OPTION, 'options');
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

    private static function key(array $record) {
        // A ciphertext copied to a different account or host must fail authentication.
        $context = implode("\0", array('jotform-embed-api-key', $record['server'], $record['host'], $record['username']));
        return hash_hkdf('sha256', wp_salt('auth') . wp_salt('secure_auth'), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, $context);
    }

    private static function encrypt($plaintext, array $connection) {
        try {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $cipher = sodium_crypto_secretbox($plaintext, $nonce, self::key($connection));
        } catch (Throwable $e) {
            return false;
        }
        return self::CIPHER_PREFIX . base64_encode($nonce . $cipher);
    }

    private static function decrypt(array $record) {
        $stored = $record['encryptedKey'];
        if (strpos($stored, self::CIPHER_PREFIX) !== 0) {
            return false;
        }

        try {
            $raw = base64_decode(substr($stored, strlen(self::CIPHER_PREFIX)), true);
            if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
                return false;
            }
            return sodium_crypto_secretbox_open(
                substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                self::key($record)
            );
        } catch (Throwable $e) {
            return false;
        }
    }
}
