<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * The [jotform id="..."] shortcode. Existing posts depend on it, so its attributes and output must not change.
 * The optional host="..." attribute embeds from an Enterprise domain the site has connected; without it the output
 * is the same as in 1.4.2.
 */
class Jotform_Embed_Shortcode {

    const TAG = 'jotform';

    public static function register() {
        add_shortcode(self::TAG, array(__CLASS__, 'render'));
    }

    /**
     * @param array|string $atts Shortcode attributes; WordPress passes an empty string when there are none.
     * @return string
     */
    public static function render($atts) {
        if (!is_array($atts) || !isset($atts['id'])) {
            return '';
        }

        return Jotform_Embed_Renderer::render($atts['id'], isset($atts['host']) ? array('host' => $atts['host']) : array());
    }
}
