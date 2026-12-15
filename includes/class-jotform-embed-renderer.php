<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Builds the embed markup for a Jotform form. Shortcodes, blocks and page builder widgets
 * must all render through this class so every embed produces the same output.
 */
class Jotform_Embed_Renderer {

    const DEFAULT_HOST = 'www.jotform.com';

    const ALLOWED_HOSTS = array(
        'www.jotform.com',
        'eu.jotform.com',
        'hipaa.jotform.com',
    );

    /**
     * @param string|int $formID Numeric Jotform form ID.
     * @param array{host?: string, format?: string, title?: string, iframe_embed?: bool} $args Optional settings. The host must be a Jotform host or the connected
     *                                   Enterprise domain; anything else falls back to www.jotform.com.
     * @return string Embed markup, or an empty string when the form ID is not numeric.
     */
    public static function render($formID, $args = array()) {
        $formID = is_scalar($formID) ? (string) $formID : '';
        if (!ctype_digit($formID)) {
            return '';
        }

        $host = self::resolveHost(isset($args['host']) ? $args['host'] : '');

        // Blocks use an iframe so their preview and configured height work without executing scripts in React.
        if (isset($args['format']) && $args['format'] === 'iframe') {
            $title = isset($args['title']) ? $args['title'] : __('Jotform form', 'embed-form');
            $url = 'https://' . $host . '/' . $formID;
            if (!empty($args['iframe_embed'])) {
                $url = add_query_arg('wpEmbedForm', '1', $url);
                $url = add_query_arg('transparentBackground', '1', $url);
            }
            return '<iframe title="' . esc_attr($title) . '" src="' . esc_url($url) . '" style="display:block;width:100%;height:100%;border:0;" allowfullscreen></iframe>';
        }

        $url = '//' . $host . '/jsform/' . $formID . '?redirect=1';

        // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
        return '<script type="text/javascript" src="' . esc_url($url) . '"></script>';
    }

    /**
     * The host embeds of the connected account load from.
     *
     * @param array|null $connection Jotform_Embed_Token_Store::getConnection()
     */
    public static function embedHostFor($connection) {
        return self::servesOwnForms($connection) ? $connection['host'] : self::DEFAULT_HOST;
    }

    /**
     * @param array|null $connection Jotform_Embed_Token_Store::getConnection()
     */
    private static function servesOwnForms($connection) {
        return is_array($connection)
            && $connection['server'] === Jotform_Embed_Servers::ENTERPRISE;
    }

    private static function resolveHost($host) {
        $host = strtolower(trim((string) $host));
        if ($host === '' || in_array($host, self::ALLOWED_HOSTS, true)) {
            return $host === '' ? self::DEFAULT_HOST : $host;
        }

        // Only reached for a host other than the defaults, so 1.4.2 shortcodes never read the options.
        $connection = Jotform_Embed_Token_Store::getConnection();
        if (self::servesOwnForms($connection) && $host === $connection['host']) {
            return $host;
        }
        return in_array($host, Jotform_Embed_Token_Store::getEmbedHosts(), true) ? $host : self::DEFAULT_HOST;
    }
}
