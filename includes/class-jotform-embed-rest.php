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
        register_rest_route(self::NAMESPACE_V1, '/connection', array(
            'methods' => WP_REST_Server::DELETABLE,
            'callback' => array(__CLASS__, 'disconnect'),
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
        ));

        register_rest_route(self::NAMESPACE_V1, '/forms', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'getForms'),
            'permission_callback' => function () {
                return current_user_can('edit_posts') || current_user_can('edit_pages');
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

        register_rest_route(self::NAMESPACE_V1, '/forms/(?P<form_id>[0-9]+)', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'getForm'),
            'permission_callback' => function () {
                return current_user_can('edit_posts') || current_user_can('edit_pages');
            },
        ));
    }

    public static function getConnection() {
        $connection = Jotform_Embed_Token_Store::getConnection();
        if ($connection === null) {
            return rest_ensure_response(array('connected' => false));
        }

        $account = Jotform_Embed_Connection::accountProfile($connection);
        if ($account['email'] === null && empty($connection['needsReconnect'])) {
            // Existing connections may predate the stored email. Fetch it on demand for administrators.
            $user = Jotform_Embed_API_Client::request('/user');
            if (is_array($user) && ($user['username'] ?? '') === $connection['username']) {
                $account['email'] = Jotform_Embed_Connection::accountEmail($user);
            }
        }

        return rest_ensure_response(array(
            'connected' => true,
            'needsReconnect' => !empty($connection['needsReconnect']),
            'server' => $connection['server'],
            'host' => $connection['host'],
            'account' => $account,
        ));
    }

    public static function disconnect() {
        if (!Jotform_Embed_Connection::disconnectAccount()) {
            return new WP_Error('jotform_disconnect_failed', Jotform_Embed_Connection::disconnectErrorMessage(), array('status' => 500));
        }
        return rest_ensure_response(array('connected' => false));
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

    public static function getForm($request) {
        // Only the route parameter is constrained to digits by the route pattern.
        $formId = $request->get_url_params()['form_id'];
        $form = Jotform_Embed_API_Client::request('/form/' . $formId);
        if (is_wp_error($form)) {
            return self::error($form->get_error_code());
        }
        if (!self::isForm($form) || (string) $form['id'] !== $formId) {
            return new WP_Error('jotform_form_unavailable', __('This form is no longer available. Choose another form.', 'embed-form'), array('status' => 404));
        }
        $connection = Jotform_Embed_Token_Store::getConnection();
        $result = self::summarizeForm($form, $connection);
        $properties = Jotform_Embed_API_Client::request('/form/' . $formId . '/properties');
        if (is_wp_error($properties) && in_array($properties->get_error_code(), array('jotform_not_connected', 'jotform_needs_reconnect'), true)) {
            return self::error($properties->get_error_code());
        }
        $width = is_array($properties) && isset($properties['formWidth']) ? $properties['formWidth'] : null;
        $result['width'] = is_numeric($width) && (int) $width > 0 ? min(10000, (int) $width) : null;
        $args = array('host' => $result['host'], 'format' => 'iframe', 'title' => $result['title']);
        $result['markup'] = Jotform_Embed_Renderer::render($formId, $args);
        $result['transparentMarkup'] = Jotform_Embed_Renderer::render($formId, array_merge($args, array('iframe_embed' => true)));
        return rest_ensure_response($result);
    }

    private static function isForm($form) {
        return is_array($form) && isset($form['id']) && ctype_digit((string) $form['id'])
            && (!isset($form['status']) || $form['status'] !== 'DELETED');
    }

    private static function summarizeForm($form, $connection) {
        $id = (string) $form['id'];
        $host = $connection['host'];
        return array(
            'id' => $id,
            'title' => isset($form['title']) ? sanitize_text_field((string) $form['title']) : '',
            'url' => isset($form['url']) ? esc_url_raw((string) $form['url']) : '',
            'host' => Jotform_Embed_Renderer::embedHostFor($connection),
            'submissionCount' => isset($form['count']) && is_numeric($form['count']) ? max(0, (int) $form['count']) : null,
            'editUrl' => 'https://' . $host . '/build/' . $id,
            'submissionsUrl' => 'https://' . $host . '/tables/' . $id,
        );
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
