<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Reports plugin usage events to the connected Jotform account.
 */
class Jotform_Embed_Events {

    const API_PATH = '/wordpress-embed-plugin/event';

    const EDITOR_EVENTS = array('picker_opened', 'form_inserted', 'create_form_clicked');
    const CREATE_FORM_PLACEMENTS = array('toolbar', 'no_forms', 'not_found');
    const CONNECT_PLACEMENTS = array('settings', 'picker', 'block');

    public static function register() {
        add_action('rest_api_init', array(__CLASS__, 'registerRoutes'));
    }

    public static function registerRoutes() {
        register_rest_route(Jotform_Embed_REST::NAMESPACE_V1, '/event', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array(__CLASS__, 'recordEditorEvent'),
            'permission_callback' => function () {
                return current_user_can('edit_posts') || current_user_can('edit_pages');
            },
            'args' => array(
                'event' => array(
                    'type' => 'string',
                    'required' => true,
                    'enum' => self::EDITOR_EVENTS,
                    'validate_callback' => 'rest_validate_request_arg',
                ),
                'formID' => array(
                    'type' => 'string',
                    'validate_callback' => function ($value) {
                        return is_string($value) && preg_match('/^[0-9]{1,20}$/D', $value) === 1;
                    },
                ),
                'placement' => array(
                    'type' => 'string',
                    'enum' => self::CREATE_FORM_PLACEMENTS,
                    'validate_callback' => 'rest_validate_request_arg',
                ),
            ),
        ));
    }

    /**
     * @param WP_REST_Request $request
     */
    public static function recordEditorEvent($request) {
        $data = array();
        foreach (array('formID', 'placement') as $field) {
            $value = $request->get_param($field);
            if (is_string($value) && $value !== '') {
                $data[$field] = $value;
            }
        }
        self::send((string) $request->get_param('event'), $data);
        return rest_ensure_response(array('ok' => true));
    }

    /**
     * @param string $event
     * @param array<string, string> $data formID or placement.
     */
    public static function send($event, $data = array()) {
        Jotform_Embed_API_Client::postWithoutResponse(self::API_PATH, self::eventFields($event, $data));
    }

    public static function sendDisconnected($host, $apiKey) {
        Jotform_Embed_API_Client::postWithKeyWithoutResponse(
            $host,
            self::API_PATH,
            $apiKey,
            self::eventFields('account_disconnected', array())
        );
    }

    private static function eventFields($event, $data) {
        return array_merge($data, array(
            'event' => $event,
            'pluginVersion' => JOTFORM_EMBED_VERSION,
            'wpVersion' => self::wordPressVersion(),
        ));
    }

    /** The release number without development suffixes such as -beta1 or -src. */
    private static function wordPressVersion() {
        return preg_match('/^\d+(?:\.\d+){0,2}/', (string) get_bloginfo('version'), $match) ? $match[0] : '';
    }
}
