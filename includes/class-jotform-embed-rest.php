<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * jotform/v1 REST routes for wp-admin. They return connection status and form summaries only; the API key never
 * leaves PHP. Authenticated requests from wp-admin carry the wp_rest nonce, which WordPress checks before these
 * permission callbacks run.
 */
class Jotform_Embed_REST {

    const NAMESPACE_V1 = 'jotform/v1';
    const MAX_FORMS = 100;

    public static function register() {
        add_action('rest_api_init', array(__CLASS__, 'registerRoutes'));
    }

    public static function registerRoutes() {
        register_rest_route(self::NAMESPACE_V1, '/connection', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'getConnection'),
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
        ));

        register_rest_route(self::NAMESPACE_V1, '/forms', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'getForms'),
            'permission_callback' => function () {
                return current_user_can('edit_posts');
            },
            'args' => array(
                'offset' => array('type' => 'integer', 'default' => 0, 'minimum' => 0, 'sanitize_callback' => 'absint'),
                'limit' => array('type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => self::MAX_FORMS, 'sanitize_callback' => 'absint'),
            ),
        ));
    }

    public static function getConnection() {
        $connection = Jotform_Embed_Token_Store::getConnection();
        if ($connection === null) {
            return rest_ensure_response(array('connected' => false));
        }

        return rest_ensure_response(array(
            'connected' => true,
            'needsReconnect' => !empty($connection['needsReconnect']),
            'server' => $connection['server'],
            'host' => $connection['host'],
            'account' => array(
                'username' => $connection['username'],
                'name' => $connection['name'],
            ),
        ));
    }

    /**
     * @param WP_REST_Request $request
     */
    public static function getForms($request) {
        $connection = Jotform_Embed_Token_Store::getConnection();
        $forms = Jotform_Embed_API_Client::request('/user/forms', array(
            'offset' => (string) $request->get_param('offset'),
            'limit' => (string) min((int) $request->get_param('limit'), self::MAX_FORMS),
            'orderby' => 'updated_at',
            'filter' => wp_json_encode(array('status:ne' => 'DELETED')),
        ));
        if (is_wp_error($forms)) {
            return self::error($forms->get_error_code());
        }

        $embedHost = Jotform_Embed_Renderer::embedHostFor($connection);
        $result = array();
        foreach (is_array($forms) ? $forms : array() as $form) {
            if (!is_array($form) || !isset($form['id']) || !ctype_digit((string) $form['id'])) {
                continue;
            }
            $result[] = array(
                'id' => (string) $form['id'],
                'title' => isset($form['title']) ? sanitize_text_field((string) $form['title']) : '',
                'url' => isset($form['url']) ? esc_url_raw((string) $form['url']) : '',
                'host' => $embedHost,
            );
        }
        return rest_ensure_response($result);
    }

    private static function error($code) {
        $errors = array(
            'jotform_not_connected' => array(409, __('Connect a Jotform account first.', 'embed-form')),
            'jotform_needs_reconnect' => array(409, __('Reconnect your Jotform account.', 'embed-form')),
        );
        list($status, $message) = isset($errors[$code]) ? $errors[$code] : array(502, __('Jotform couldn’t load your forms. Please try again.', 'embed-form'));
        return new WP_Error($code, $message, array('status' => $status));
    }
}
