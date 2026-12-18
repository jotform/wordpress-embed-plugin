<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Connects the site to a Jotform account with a Jotform API key.
 */
class Jotform_Embed_Connection {

    const DISCONNECT_ACTION = 'jotform_embed_disconnect';

    const API_KEY_PATTERN = '/^[A-Za-z0-9_-]{16,256}$/D';

    public static function register() {
        add_action('rest_api_init', array(__CLASS__, 'registerRoutes'));
        add_action('admin_post_' . self::DISCONNECT_ACTION, array(__CLASS__, 'disconnect'));
    }

    public static function getClientConfig() {
        return self::clientConfig();
    }

    /** Connection status for editors. Only site administrators receive account details. */
    public static function getStatus() {
        $connection = Jotform_Embed_Token_Store::getConnection();
        if ($connection === null) {
            return array('connected' => false, 'needsReconnect' => false, 'workspaceURL' => '', 'createFormURL' => '');
        }
        $needsReconnect = !empty($connection['needsReconnect']);
        if (!$needsReconnect && Jotform_Embed_Token_Store::getApiKey() === null) {
            Jotform_Embed_Token_Store::markNeedsReconnect();
            $needsReconnect = true;
        }
        $status = array(
            'connected' => true,
            'needsReconnect' => $needsReconnect,
            'workspaceURL' => Jotform_Embed_Servers::workspaceURL($connection['host']),
            'createFormURL' => self::createFormURL($connection),
        );
        if (!$needsReconnect && current_user_can('manage_options')) {
            $status['account'] = self::accountProfile($connection);
        }
        return $status;
    }

    public static function accountProfile(array $connection) {
        return array(
            'username' => $connection['username'],
            'name' => $connection['name'],
            'email' => $connection['email'] ?? null,
        );
    }

    public static function accountEmail(array $user) {
        return isset($user['email']) && is_string($user['email']) ? sanitize_email($user['email']) : '';
    }

    public static function registerRoutes() {
        register_rest_route(Jotform_Embed_REST::NAMESPACE_V1, '/connect/complete', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array(__CLASS__, 'complete'),
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
            'args' => array(
                'key' => array('type' => 'string', 'required' => true),
                'origin' => array('type' => 'string', 'required' => true),
                'placement' => array(
                    'type' => 'string',
                    'enum' => Jotform_Embed_Events::CONNECT_PLACEMENTS,
                    'validate_callback' => 'rest_validate_request_arg',
                ),
            ),
        ));
    }

    /**
     * Settings for the sign-in window script, which the settings page and the Classic Editor form picker share.
     */
    public static function clientConfig() {
        return array(
            'completeURL' => esc_url_raw(rest_url(Jotform_Embed_REST::NAMESPACE_V1 . '/connect/complete')),
            'nonce' => wp_create_nonce('wp_rest'),
            'nonceURL' => self::nonceURL(),
            'entryHost' => Jotform_Embed_Servers::ENTRY_HOST,
            'enterpriseLoginPath' => Jotform_Embed_Servers::ENTERPRISE_LOGIN_PATH,
            'authorizeQuery' => Jotform_Embed_Servers::authorizeQuery(),
            'i18n' => array(
                'popupBlocked' => __('Your browser blocked the Jotform window. Allow pop-ups for this site and try again.', 'embed-form'),
                'denied' => __('The connection was canceled on Jotform.', 'embed-form'),
                'connecting' => __('Connecting…', 'embed-form'),
                'failed' => __('Jotform couldn’t complete the connection. Please try again.', 'embed-form'),
            ),
        );
    }

    /** WordPress's endpoint that issues a fresh REST nonce to the signed-in user. */
    public static function nonceURL() {
        return esc_url_raw(admin_url('admin-ajax.php?action=rest-nonce'));
    }

    /**
     * Checks the key Jotform sent to the settings page and saves the connection.
     *
     * @param WP_REST_Request $request
     */
    public static function complete($request) {
        $apiKey = (string) $request->get_param('key');
        $origin = strtolower((string) $request->get_param('origin'));
        $answeringHost = (string) wp_parse_url($origin, PHP_URL_HOST);
        if (!preg_match(self::API_KEY_PATTERN, $apiKey) || $answeringHost === ''
            || $origin !== 'https://' . $answeringHost) {
            return self::error('failed');
        }

        $server = self::serverFor($answeringHost);
        if ($server === null) {
            return self::error('failed');
        }

        $account = self::verify($apiKey, $server, $answeringHost);
        if (is_wp_error($account)) {
            return $account;
        }

        if (!Jotform_Embed_Token_Store::saveApiKey($apiKey)) {
            return self::error('failed');
        }
        $user = $account['user'];
        $connection = array(
            'server' => $account['server'],
            'host' => $account['host'],
            'username' => sanitize_user((string) $user['username']),
            'name' => isset($user['name']) ? sanitize_text_field((string) $user['name']) : '',
            'email' => self::accountEmail($user),
            'connectedAt' => time(),
            'needsReconnect' => false,
        );
        Jotform_Embed_Token_Store::saveConnection($connection);
        if ($connection['server'] === Jotform_Embed_Servers::ENTERPRISE) {
            Jotform_Embed_Token_Store::rememberEmbedHost($connection['host']);
        }
        $placement = (string) $request->get_param('placement');
        Jotform_Embed_Events::send('account_connected', $placement !== '' ? array('placement' => $placement) : array());

        return rest_ensure_response(array(
            'connected' => true,
            'createFormURL' => self::createFormURL($connection),
        ));
    }

    /**
     * Jotform's create form page on the connected account's domain.
     *
     * @param array|null $connection
     * @return string Empty when the domain isn't known.
     */
    public static function createFormURL($connection) {
        if (empty($connection['host']) || !is_string($connection['host'])) {
            return '';
        }

        return esc_url_raw('https://' . $connection['host'] . '/myforms/?action=createWizard');
    }

    /**
     * @return string|null
     */
    private static function serverFor($host) {
        $answeringHosts = Jotform_Embed_Servers::answeringHosts();
        if (isset($answeringHosts[$host])) {
            return $answeringHosts[$host];
        }
        return Jotform_Embed_Servers::isHostname($host) ? Jotform_Embed_Servers::ENTERPRISE : null;
    }

    /**
     * Loads the account the key belongs to, following the US API once to an EU or HIPAA account.
     *
     * @return array{server: string, host: string, user: array}|WP_Error
     */
    private static function verify($apiKey, $server, $host) {
        $response = Jotform_Embed_API_Client::get($host, '/user', $apiKey);
        if (is_wp_error($response)) {
            return self::error('unreachable');
        }

        $body = $response['body'];
        if ($server === 'us' && is_array($body) && (int) ($body['responseCode'] ?? 0) === 301 && isset($body['location'])) {
            $region = Jotform_Embed_Servers::regionForAPI((string) $body['location']);
            if ($region !== null && $region['server'] !== 'us') {
                return self::verify($apiKey, $region['server'], $region['host']);
            }
        }

        if (!Jotform_Embed_API_Client::isSuccess($response) || !is_array($body['content'])
            || empty($body['content']['username']) || !is_string($body['content']['username'])) {
            return self::error('account');
        }
        return array('server' => $server, 'host' => $host, 'user' => $body['content']);
    }

    /**
     * Deletes the key from this site. Jotform keeps it until the admin deletes it in the account's API settings,
     * which the settings page links to.
     */
    public static function disconnect() {
        check_admin_referer(self::DISCONNECT_ACTION);
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Sorry, you are not allowed to manage the Jotform connection.', 'embed-form'), '', array('response' => 403));
        }

        $notice = self::disconnectAccount() ? 'disconnected' : 'disconnect_failed';
        wp_safe_redirect(add_query_arg('jotform_notice', $notice, Jotform_Embed_Settings_Page::url()));
        exit;
    }

    public static function disconnectAccount() {
        // The event needs the original credentials, but must only be sent after successful cleanup.
        $connection = Jotform_Embed_Token_Store::getConnection();
        $apiKey = Jotform_Embed_Token_Store::getApiKey();
        if (!Jotform_Embed_Token_Store::clear()) {
            return false;
        }
        if ($connection !== null && empty($connection['needsReconnect']) && $apiKey !== null) {
            Jotform_Embed_Events::sendDisconnected($connection['host'], $apiKey);
        }
        return true;
    }

    public static function disconnectErrorMessage() {
        return __('Couldn’t disconnect Jotform. Please try again.', 'embed-form');
    }

    private static function error($code) {
        $errors = array(
            'account' => array(400, __('We couldn’t load your Jotform account. Please try again.', 'embed-form')),
            'unreachable' => array(502, __('Jotform couldn’t be reached. Please try again.', 'embed-form')),
            'failed' => array(400, __('Jotform couldn’t complete the connection. Please try again.', 'embed-form')),
        );
        list($status, $message) = $errors[$code];
        return new WP_Error('jotform_connect_' . $code, $message, array('status' => $status));
    }
}
