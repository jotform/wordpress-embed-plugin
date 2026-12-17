<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Builds every Jotform URL the plugin calls.
 */
class Jotform_Embed_Servers {

    /** Jotform shows this name on the consent page and names the API key it creates after it. */
    const APP_NAME = 'Online Form Builder - Survey, Payment and Contact Forms';

    const ENTRY_HOST = 'www.jotform.com';

    /** Opened by "Login with Enterprise" in the sign-in window. */
    const ENTERPRISE_LOGIN_PATH = '/platform/auth';

    /** Web host and API base of each region. */
    const REGIONS = array(
        'us' => array('web' => 'www.jotform.com', 'api' => 'https://api.jotform.com'),
        'eu' => array('web' => 'eu.jotform.com', 'api' => 'https://eu-api.jotform.com'),
        'hipaa' => array('web' => 'hipaa.jotform.com', 'api' => 'https://hipaa-api.jotform.com'),
    );

    const ENTERPRISE = 'enterprise';

    /** Query of the sign-in window. Editing form properties needs a full-access key. */
    public static function authorizeQuery() {
        return array(
            'registrationType' => 'oauth',
            'client_id' => self::APP_NAME,
            'access_type' => 'full',
            'auth_type' => 'login',
            'integration_auth' => '1',
            'isNewLoginFlow' => '1',
            'isNewConsentFlow' => '1',
            'wpPlugin' => '1',
            'source' => 'wordpress-embed-plugin',
        );
    }

    /**
     * @return array<string, string> Host => server.
     */
    public static function answeringHosts() {
        $hosts = array();
        foreach (self::REGIONS as $server => $region) {
            $hosts[$region['web']] = $server;
        }
        return $hosts;
    }

    public static function apiBase($host) {
        foreach (self::REGIONS as $region) {
            if ($host === $region['web']) {
                return $region['api'];
            }
        }
        return 'https://' . $host . '/API';
    }

    /**
     * The region whose API is at $apiURL, for following the US API to an EU or HIPAA account.
     *
     * @return array{server: string, host: string}|null
     */
    public static function regionForAPI($apiURL) {
        $base = 'https://' . strtolower((string) wp_parse_url($apiURL, PHP_URL_HOST));
        foreach (self::REGIONS as $server => $region) {
            if ($base === $region['api']) {
                return array('server' => $server, 'host' => $region['web']);
            }
        }
        return null;
    }

    public static function workspaceURL($host) {
        return 'https://' . $host . '/workspace/';
    }

    /** Where the account's API keys are listed, so the admin can revoke the plugin's key. */
    public static function apiKeysURL($host) {
        return 'https://' . $host . '/myaccount/api';
    }

    public static function label($server, $host) {
        switch ($server) {
            case 'us':
                return __('Jotform (US)', 'embed-form');
            case 'eu':
                return __('Jotform EU', 'embed-form');
            case 'hipaa':
                return __('Jotform HIPAA', 'embed-form');
            case self::ENTERPRISE:
                /* translators: %s: the Jotform Enterprise domain, for example forms.example.com. */
                return sprintf(__('Jotform Enterprise (%s)', 'embed-form'), $host);
            default:
                return $host;
        }
    }

    /** A hostname such as forms.example.com. */
    public static function isHostname($host) {
        return is_string($host)
            && strlen($host) <= 253
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host) === 1;
    }
}
