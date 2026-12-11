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

    /**
     * The embed script is loaded from this host, so only Jotform hosts are accepted.
     */
    const ALLOWED_HOSTS = array(
        'www.jotform.com',
        'eu.jotform.com',
        'hipaa.jotform.com',
    );

    /**
     * @param string|int $formID Numeric Jotform form ID.
     * @param array{host?: string} $args Optional settings. An unknown host falls back to www.jotform.com.
     * @return string Embed markup, or an empty string when the form ID is not numeric.
     */
    public static function render($formID, $args = array()) {
        $formID = is_scalar($formID) ? (string) $formID : '';
        if (!ctype_digit($formID)) {
            return '';
        }

        $host = self::resolveHost(isset($args['host']) ? $args['host'] : '');
        $url = '//' . $host . '/jsform/' . $formID . '?redirect=1';

        // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
        return '<script type="text/javascript" src="' . esc_url($url) . '"></script>';
    }

    private static function resolveHost($host) {
        $host = strtolower(trim((string) $host));
        return in_array($host, self::ALLOWED_HOSTS, true) ? $host : self::DEFAULT_HOST;
    }
}
