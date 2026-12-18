<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Calls the Jotform API as the connected account.
 */
class Jotform_Embed_API_Client {

    const TIMEOUT = 10;
    const NO_RESPONSE_TIMEOUT = 2;

    /**
     * @param string $path API path such as /user/forms.
     * @param array $query Query parameters for GET, or form fields for POST.
     * @param string $method GET or POST.
     * @return mixed|WP_Error The response "content", or a WP_Error with a jotform_* code.
     */
    public static function request($path, $query = array(), $method = 'GET') {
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

        $response = self::send($connection['host'], $path, $apiKey, $query, $method);
        if (is_wp_error($response)) {
            return $response;
        }
        if (self::isRejected($response) && self::isKeyRevoked($connection['host'], $path, $apiKey)) {
            Jotform_Embed_Token_Store::markNeedsReconnect();
            return new WP_Error('jotform_needs_reconnect');
        }
        if (!self::isSuccess($response)) {
            return new WP_Error('jotform_api_error', '', array(
                'api_status' => $response['status'],
                'api_response_code' => (int) ($response['body']['responseCode'] ?? 0),
            ));
        }
        return $response['body']['content'];
    }

    /**
     * Sends a GET request with an explicit key, for checking a key before it's saved.
     *
     * @return array{status: int, body: array|null}|WP_Error
     */
    public static function get($host, $path, $apiKey, $query = array()) {
        return self::send($host, $path, $apiKey, $query, 'GET');
    }

    /**
     * Sends a POST as the connected account without reading the response.
     *
     * @return bool False when no account is connected.
     */
    public static function postWithoutResponse($path, $fields) {
        $connection = Jotform_Embed_Token_Store::getConnection();
        $apiKey = Jotform_Embed_Token_Store::getApiKey();
        if ($connection === null || !empty($connection['needsReconnect']) || $apiKey === null) {
            return false;
        }

        self::postWithKeyWithoutResponse($connection['host'], $path, $apiKey, $fields);
        return true;
    }

    /** Sends a non-blocking POST with credentials captured before disconnecting. */
    public static function postWithKeyWithoutResponse($host, $path, $apiKey, $fields) {
        wp_safe_remote_post(Jotform_Embed_Servers::apiBase($host) . $path, array(
            'timeout' => self::NO_RESPONSE_TIMEOUT,
            'blocking' => false,
            'redirection' => 0,
            'headers' => array('APIKEY' => $apiKey),
            'body' => $fields,
        ));
    }

    private static function send($host, $path, $apiKey, $query, $method) {
        if (!in_array($method, array('GET', 'POST'), true)) {
            return new WP_Error('jotform_api_error');
        }
        $url = Jotform_Embed_Servers::apiBase($host) . $path;
        if ($method === 'GET' && !empty($query)) {
            $url = add_query_arg(array_map('rawurlencode', $query), $url);
        }

        $args = array(
            'method' => $method,
            'timeout' => self::TIMEOUT,
            'redirection' => 0,
            'headers' => array(
                'APIKEY' => $apiKey,
                'Accept' => 'application/json',
            ),
        );
        if ($method === 'POST') {
            $args['body'] = $query;
        }
        $response = wp_safe_remote_request($url, $args);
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
