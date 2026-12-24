<?php

if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Loads the shared picker once for both Classic and Gutenberg editors.
 */
class Jotform_Embed_Form_Picker {

    const HANDLE = 'jotform-embed-form-picker';

    public static function enqueue() {
        $assetFile = JOTFORM_EMBED_PATH . 'build/form-picker.asset.php';
        if (wp_script_is(self::HANDLE, 'enqueued') || !file_exists($assetFile)) {
            return;
        }
        $asset = require $assetFile;

        wp_enqueue_script(
            self::HANDLE,
            plugins_url('build/form-picker.js', JOTFORM_EMBED_FILE),
            array_unique(array_merge($asset['dependencies'], array('wp-i18n'))),
            $asset['version'],
            true
        );
        wp_set_script_translations(self::HANDLE, 'embed-form');
        wp_enqueue_style(
            self::HANDLE,
            plugins_url('build/form-picker.css', JOTFORM_EMBED_FILE),
            array(),
            $asset['version']
        );
        wp_add_inline_script(
            self::HANDLE,
            'window.jotformEmbedFormPickerConfig = ' . wp_json_encode(self::formPickerConfig()) . ';',
            'before'
        );
    }

    private static function formPickerConfig() {
        $connection = Jotform_Embed_Token_Store::getConnection();
        $canConnect = current_user_can('manage_options');

        return array(
            'formsURL' => esc_url_raw(rest_url(Jotform_Embed_REST::NAMESPACE_V1 . '/forms')),
            'eventURL' => esc_url_raw(rest_url(Jotform_Embed_REST::NAMESPACE_V1 . '/event')),
            'statusURL' => esc_url_raw(rest_url(Jotform_Embed_REST::NAMESPACE_V1 . '/block/connection')),
            'nonce' => wp_create_nonce('wp_rest'),
            'nonceURL' => Jotform_Embed_Connection::nonceURL(),
            'connected' => $connection !== null && empty($connection['needsReconnect']),
            'canConnect' => $canConnect,
            'connect' => $canConnect ? Jotform_Embed_Connection::clientConfig() : null,
            'createFormURL' => Jotform_Embed_Connection::createFormURL($connection),
        );
    }
}
