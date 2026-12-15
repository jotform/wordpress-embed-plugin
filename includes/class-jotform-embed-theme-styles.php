<?php

if (!defined('ABSPATH')) {
    exit(0);
}

class Jotform_Embed_Theme_Styles {

    public static function register() {
        add_action('rest_api_init', array(__CLASS__, 'registerRoute'));
    }

    public static function registerRoute() {
        register_rest_route('jotform-embed/v1', '/theme-styles', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'getThemeStyles'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route('jotform-embed/v1', '/forms/(?P<form_id>[0-9]{15,19})/theme-styles/apply', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array(__CLASS__, 'applyThemeStyles'),
            'permission_callback' => array(__CLASS__, 'canApplyThemeStyles'),
        ));
        register_rest_route('jotform-embed/v1', '/forms/(?P<form_id>[0-9]{15,19})/theme-styles/restore', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array(__CLASS__, 'restoreThemeStyles'),
            'permission_callback' => array(__CLASS__, 'canApplyThemeStyles'),
        ));
    }

    public static function getThemeStyles() {
        return rest_ensure_response(array('properties' => (object) self::getFormProperties()));
    }

    public static function canApplyThemeStyles() {
        // The OAuth connection belongs to the site and can edit forms in the connected account.
        return current_user_can('manage_options');
    }

    public static function applyThemeStyles(WP_REST_Request $request) {
        $formId = $request->get_url_params()['form_id'];
        $properties = self::getFormProperties();
        if (!$properties) {
            return new WP_Error('jotform_no_theme_styles', __('This theme has no supported global styles.', 'embed-form'), array('status' => 422));
        }

        return self::updateFormTheme('/wordpress-embed-plugin/forms/' . $formId . '/theme-styles', $properties, false);
    }

    public static function restoreThemeStyles(WP_REST_Request $request) {
        $formId = $request->get_url_params()['form_id'];
        return self::updateFormTheme('/wordpress-embed-plugin/forms/' . $formId . '/theme-styles/restore', array(), true);
    }

    private static function updateFormTheme($path, array $properties, $restore) {
        $result = self::requestOAuthThemeUpdate($path, $properties);

        if (is_wp_error($result)) {
            return $result;
        }
        if (!is_array($result) || !is_bool($result['applied'] ?? null) || (!$restore && !$result['applied'])) {
            return new WP_Error(
                'jotform_theme_update_failed',
                $restore
                    ? __('Jotform could not restore the previous form styles.', 'embed-form')
                    : __('Jotform could not apply theme styles to this form.', 'embed-form'),
                array('status' => 502)
            );
        }

        return rest_ensure_response($result);
    }

    private static function requestOAuthThemeUpdate($path, array $properties) {
        if (!class_exists('Jotform_Embed_API_Client') || !class_exists('Jotform_Embed_Token_Store')) {
            return self::connectionError();
        }

        $connection = Jotform_Embed_Token_Store::getConnection();
        if (!$connection || !empty($connection['needsReconnect'])) {
            return self::connectionError();
        }

        $result = Jotform_Embed_API_Client::request($path, $properties, 'POST');
        if (!is_wp_error($result)) {
            return $result;
        }
        if (in_array($result->get_error_code(), array('jotform_not_connected', 'jotform_needs_reconnect'), true)) {
            return self::connectionError();
        }

        // Preserve diagnostic status codes without exposing the upstream body or key.
        $data = (array) $result->get_error_data();
        $codes = array($data['api_status'] ?? 0, $data['api_response_code'] ?? 0);
        if (in_array(404, $codes, true)) {
            return new WP_Error(
                'jotform_theme_styles_unavailable',
                __('Jotform could not find the form or theme styles endpoint. Check that the form is still available and that your Jotform server supports theme styles.', 'embed-form'),
                array_merge($data, array('status' => 502))
            );
        }
        if (in_array(401, $codes, true) || in_array(403, $codes, true)) {
            return new WP_Error(
                'jotform_theme_styles_forbidden',
                __('The connected Jotform account does not have permission to change this form’s theme styles.', 'embed-form'),
                array_merge($data, array('status' => 403))
            );
        }

        return new WP_Error(
            'jotform_theme_update_failed',
            $result->get_error_code() === 'jotform_unreachable'
                ? __('Jotform could not be reached. Please try applying theme styles again.', 'embed-form')
                : __('Jotform rejected the theme style update. Please try again.', 'embed-form'),
            array_merge($data, array('status' => 502))
        );
    }

    private static function connectionError() {
        return new WP_Error(
            'jotform_connection_required',
            __('Connect or reconnect your Jotform account to apply theme styles.', 'embed-form'),
            array('status' => 409)
        );
    }

    private static function getFormProperties() {
        if (!function_exists('wp_get_global_styles')) {
            return array();
        }

        $styles = wp_get_global_styles(array(), array('transforms' => array('resolve-variables')));
        // WordPress applies Button block styles over the shared button element defaults.
        $button = array_replace(
            $styles['elements']['button']['color'] ?? array(),
            $styles['blocks']['core/button']['color'] ?? array()
        );
        $heading = array_replace_recursive(
            $styles['elements']['heading'] ?? array(),
            $styles['blocks']['core/heading'] ?? array(),
            $styles['elements']['h2'] ?? array()
        );
        $pageColor = self::normalizeColor($styles['color']['background'] ?? '');

        return array_filter(array(
            'font' => self::normalizeFont($styles['typography']['fontFamily'] ?? ''),
            'headerFont' => self::normalizeFont($heading['typography']['fontFamily'] ?? ''),
            'fontsize' => self::normalizeFontSize($styles['typography']['fontSize'] ?? ''),
            'fontcolor' => self::normalizeColor($styles['color']['text'] ?? ''),
            'headerColor' => self::normalizeColor($heading['color']['text'] ?? ''),
            'pageColor' => $pageColor,
            'background' => self::normalizeColor($styles['blocks']['jotform/form']['color']['background'] ?? '') ?: $pageColor,
            'buttonBg' => self::normalizeColor($button['background'] ?? ''),
            'buttonText' => self::normalizeColor($button['text'] ?? ''),
        ));
    }

    private static function resolvePreset($value, $category, $settingsPath, $field) {
        if (!is_string($value)) {
            return '';
        }

        // Global Styles could return preset references before WordPress 6.3 added resolve-variables.
        $value = trim($value);
        $pattern = '/^(?:var:preset\|' . $category . '\|([a-z0-9-]+)|var\(\s*--wp--preset--' . $category . '--([a-z0-9-]+)\s*\))$/D';
        if (!preg_match($pattern, $value, $matches)) {
            return $value;
        }

        $slug = $matches[1] !== '' ? $matches[1] : $matches[2];
        $presets = wp_get_global_settings($settingsPath);
        foreach (array('custom', 'theme', 'default') as $origin) {
            foreach ($presets[$origin] ?? array() as $preset) {
                if (($preset['slug'] ?? '') === $slug) {
                    return is_string($preset[$field] ?? null) ? $preset[$field] : '';
                }
            }
        }

        return '';
    }

    private static function normalizeFont($value) {
        $value = self::resolvePreset($value, 'font-family', array('typography', 'fontFamilies'), 'fontFamily');
        $family = trim(explode(',', $value, 2)[0], " \t\n\r\"'");
        $generic = array('serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui', 'ui-sans-serif', 'ui-serif', 'ui-monospace', 'ui-rounded', 'emoji', 'math', 'fangsong', 'inherit', 'initial', 'unset', 'revert', 'revert-layer');

        return preg_match('/^[a-z0-9][a-z0-9 ._-]{0,79}$/iD', $family) && !in_array(strtolower($family), $generic, true) ? $family : '';
    }

    private static function normalizeFontSize($value) {
        $value = self::resolvePreset($value, 'font-size', array('typography', 'fontSizes'), 'size');
        if (!preg_match('/^(\d+(?:\.\d+)?)(px|rem)$/iD', $value, $matches)) {
            return '';
        }
        // Jotform expects pixels. Use the browser default root size for relative presets.
        $pixels = round((float) $matches[1] * (strtolower($matches[2]) === 'rem' ? 16 : 1));
        return $pixels >= 1 && $pixels <= 200 ? (string) $pixels : '';
    }

    private static function normalizeColor($value) {
        $value = self::resolvePreset($value, 'color', array('color', 'palette'), 'color');
        $hex = sanitize_hex_color($value);
        if ($hex) {
            $hex = strtolower($hex);
            return strlen($hex) === 4 ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
        }

        $commaSeparated = '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*1(?:\.0+)?)?\s*\)$/iD';
        $spaceSeparated = '/^rgba?\(\s*(\d{1,3})\s+(\d{1,3})\s+(\d{1,3})(?:\s*\/\s*1(?:\.0+)?)?\s*\)$/iD';
        if (!preg_match($commaSeparated, $value, $matches) && !preg_match($spaceSeparated, $value, $matches)) {
            return '';
        }

        $channels = array((int) $matches[1], (int) $matches[2], (int) $matches[3]);
        return max($channels) <= 255 ? sprintf('#%02x%02x%02x', ...$channels) : '';
    }
}
