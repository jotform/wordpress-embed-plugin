<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Calls the Jotform API as the connected account. The API key stays in PHP: callers get decoded response
 * content, never the key.
 */
class Jotform_Embed_API_Client {

    const TIMEOUT = 10;

    /**
     * @param string $path API path such as /user/forms.
     * @param array $query Query string parameters.
     * @return mixed|WP_Error The response "content", or a WP_Error with a jotform_* code.
     */
    public static function request($path, $query = array()) {
        $connection = Jotform_Embed_Token_Store::getConnection();
        if ($connection === null) {
            return new WP_Error('jotform_not_connected');
        }
        if (!empty($connection['needsReconnect'])) {
            return new WP_Error('jotform_needs_reconnect');
        }

        $apiKey = Jotform_Embed_Token_Store::getApiKey();
        if ($apiKey === null) {
            Jotform_Embed_Token_Store::markNeedsReconnect();
            return new WP_Error('jotform_needs_reconnect');
        }

        $response = self::get($connection['host'], $path, $apiKey, $query);
        if (is_wp_error($response)) {
            return $response;
        }
        if (self::isRejected($response) && self::isKeyRevoked($connection['host'], $path, $apiKey)) {
            Jotform_Embed_Token_Store::markNeedsReconnect();
            return new WP_Error('jotform_needs_reconnect');
        }
        if (!self::isSuccess($response)) {
            return new WP_Error('jotform_api_error');
        }
        return $response['body']['content'];
    }

    /**
     * Sends a GET request with an explicit key, for checking a key before it's saved.
     *
     * @return array{status: int, body: array|null}|WP_Error
     */
    public static function get($host, $path, $apiKey, $query = array()) {
        $url = Jotform_Embed_Servers::apiBase($host) . $path;
        if (!empty($query)) {
            $url = add_query_arg(array_map('rawurlencode', $query), $url);
        }

        $response = wp_safe_remote_get($url, array(
            'timeout' => self::TIMEOUT,
            'redirection' => 0,
            'headers' => array(
                'APIKEY' => $apiKey,
                'Accept' => 'application/json',
            ),
        ));
        if (is_wp_error($response)) {
            return new WP_Error('jotform_unreachable');
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return array(
            'status' => (int) wp_remote_retrieve_response_code($response),
            'body' => is_array($body) ? $body : null,
        );
    }

    /**
     * Jotform reports errors in the body's responseCode, sometimes with HTTP 200, so both must say 200.
     *
     * @param array{status: int, body: array|null} $response
     */
    public static function isSuccess(array $response) {
        return $response['status'] === 200
            && is_array($response['body'])
            && (int) ($response['body']['responseCode'] ?? 0) === 200
            && array_key_exists('content', $response['body']);
    }

    /**
     * Jotform answers 401 both for a deleted key and for a resource the account can't use, so a rejection is
     * confirmed on /user, which every valid key can read, before the connection is marked for reconnecting.
     */
    private static function isKeyRevoked($host, $rejectedPath, $apiKey) {
        if ($rejectedPath === '/user') {
            return true;
        }
        $response = self::get($host, '/user', $apiKey);
        return !is_wp_error($response) && self::isRejected($response);
    }

    /**
     * @param array{status: int, body: array|null} $response
     */
    private static function isRejected(array $response) {
        $responseCode = is_array($response['body']) ? (int) ($response['body']['responseCode'] ?? 0) : 0;
        return in_array($response['status'], array(401, 403), true) || in_array($responseCode, array(401, 403), true);
    }
}
