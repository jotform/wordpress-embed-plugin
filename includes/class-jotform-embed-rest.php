<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * jotform/v1 REST routes for wp-admin: connection status and form summaries.
 */
class Jotform_Embed_REST {

    const NAMESPACE_V1 = 'jotform/v1';
    const MAX_FORMS = 100;
    const MAX_SEARCH_LENGTH = 100;
    const NEXT_OFFSET_HEADER = 'X-Jotform-Next-Offset';

    // Classic and card forms. Sign documents, sheets, boards, workflows and similar assets aren't embeddable forms.
    const EMBEDDABLE_TYPES = array('LEGACY', 'CARD');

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
                'offset' => array(
                    'type' => 'integer',
                    'default' => 0,
                    'minimum' => 0,
                    'validate_callback' => 'rest_validate_request_arg',
                    'sanitize_callback' => 'absint',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => self::MAX_FORMS,
                    'validate_callback' => 'rest_validate_request_arg',
                    'sanitize_callback' => 'absint',
                ),
                'search' => array(
                    'type' => 'string',
                    'default' => '',
                    'maxLength' => self::MAX_SEARCH_LENGTH,
                    'validate_callback' => 'rest_validate_request_arg',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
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
     * One page of the connected account's embeddable forms, newest first. Forms that can't be embedded are left out,
     * so a page can hold fewer forms than the limit; the X-Jotform-Next-Offset header carries the offset of the next
     * page and is absent on the last one.
     *
     * @param WP_REST_Request $request
     */
    public static function getForms($request) {
        $connection = Jotform_Embed_Token_Store::getConnection();
        $offset = (int) $request->get_param('offset');
        $limit = min((int) $request->get_param('limit'), self::MAX_FORMS);
        $filter = array('status:eq' => 'ENABLED');
        $search = trim((string) $request->get_param('search'));
        if ($search !== '') {
            $filter['fullText'] = $search;
        }

        $forms = Jotform_Embed_API_Client::request('/user/forms', array(
            'offset' => (string) $offset,
            'limit' => (string) $limit,
            'orderby' => 'updated_at',
            'filter' => wp_json_encode($filter),
            'addPaymentProps' => '1',
        ));
        if (is_wp_error($forms)) {
            return self::error($forms->get_error_code());
        }
        $forms = is_array($forms) ? $forms : array();

        $embedHost = Jotform_Embed_Renderer::embedHostFor($connection);
        $result = array();
        foreach ($forms as $form) {
            if (!self::isEmbeddable($form)) {
                continue;
            }
            $result[] = array(
                'id' => (string) $form['id'],
                'title' => isset($form['title']) ? sanitize_text_field((string) $form['title']) : '',
                'url' => isset($form['url']) ? esc_url_raw((string) $form['url']) : '',
                'host' => $embedHost,
                'kind' => self::formKind($form),
                'submissions' => isset($form['count']) ? absint($form['count']) : 0,
                'updatedAt' => self::formDate($form),
            );
        }

        $response = rest_ensure_response($result);
        if (count($forms) >= $limit) {
            $response->header(self::NEXT_OFFSET_HEADER, (string) ($offset + count($forms)));
        }
        return $response;
    }

    /**
     * @param mixed $form One entry of Jotform's form list.
     */
    private static function isEmbeddable($form) {
        if (!is_array($form) || !isset($form['id']) || !ctype_digit((string) $form['id'])) {
            return false;
        }

        return !isset($form['type']) || in_array($form['type'], self::EMBEDDABLE_TYPES, true);
    }

    /**
     * @return string form, cardForm, paymentForm or paymentCardForm; the picker shows a matching icon.
     */
    private static function formKind(array $form) {
        $isCard = isset($form['type']) && $form['type'] === 'CARD';
        if (!empty($form['paymentProps'])) {
            return $isCard ? 'paymentCardForm' : 'paymentForm';
        }
        return $isCard ? 'cardForm' : 'form';
    }

    /**
     * @return string The day the form was last modified (YYYY-MM-DD), or an empty string.
     */
    private static function formDate(array $form) {
        foreach (array('updated_at', 'created_at') as $field) {
            if (isset($form[$field]) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $form[$field], $match)) {
                return $match[0];
            }
        }
        return '';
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
