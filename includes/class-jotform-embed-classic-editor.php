<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Form picker button for the Classic Editor (TinyMCE).
 *
 * The button opens the plugin's form picker, which lists the connected account's forms through jotform/v1/forms. When
 * the site isn't connected, it opens the Jotform sign-in window for admins instead.
 */
class Jotform_Embed_Classic_Editor {

    const TINYMCE_PLUGIN = 'JotFormWPEmbed';
    const FORM_PICKER_HANDLE = 'jotform-embed-form-picker';

    public static function register() {
        add_action('init', array(__CLASS__, 'addButton'));
    }

    public static function addButton() {
        if ((current_user_can('edit_posts') || current_user_can('edit_pages')) && get_user_option('rich_editing')) {
            add_filter('mce_external_plugins', array(__CLASS__, 'addTinyMCEPlugin'));
            add_filter('mce_buttons', array(__CLASS__, 'registerFormPicker'));
        }
    }

    public static function registerFormPicker($buttons) {
        self::enqueueFormPicker();
        array_push($buttons, '|', self::TINYMCE_PLUGIN);
        return $buttons;
    }

    public static function addTinyMCEPlugin($pluginArray) {
        // TinyMCE appends the WordPress version; also vary the URL when our button code changes.
        $pluginArray[self::TINYMCE_PLUGIN] = add_query_arg(
            'ver',
            md5_file(JOTFORM_EMBED_PATH . 'jotform-wp-embed.js'),
            plugins_url('jotform-wp-embed.js', JOTFORM_EMBED_FILE)
        );
        return $pluginArray;
    }

    /**
     * mce_buttons runs once per editor, so the script and its settings are added only the first time.
     */
    private static function enqueueFormPicker() {
        $assetFile = JOTFORM_EMBED_PATH . 'build/form-picker.asset.php';
        if (wp_script_is(self::FORM_PICKER_HANDLE, 'enqueued') || !file_exists($assetFile)) {
            return;
        }
        $asset = require $assetFile;

        wp_enqueue_script(
            self::FORM_PICKER_HANDLE,
            plugins_url('build/form-picker.js', JOTFORM_EMBED_FILE),
            array_unique(array_merge($asset['dependencies'], array('wp-i18n'))),
            $asset['version'],
            true
        );
        wp_set_script_translations(self::FORM_PICKER_HANDLE, 'embed-form');
        wp_enqueue_style(
            self::FORM_PICKER_HANDLE,
            plugins_url('build/form-picker.css', JOTFORM_EMBED_FILE),
            array(),
            $asset['version']
        );
        wp_add_inline_script(
            self::FORM_PICKER_HANDLE,
            'window.jotformEmbedFormPickerConfig = ' . wp_json_encode(self::formPickerConfig()) . ';',
            'before'
        );
    }

    private static function formPickerConfig() {
        $connection = Jotform_Embed_Token_Store::getConnection();
        $canConnect = current_user_can('manage_options');

        return array(
            'formsURL' => esc_url_raw(rest_url(Jotform_Embed_REST::NAMESPACE_V1 . '/forms')),
            'nonce' => wp_create_nonce('wp_rest'),
            'nonceURL' => Jotform_Embed_Connection::nonceURL(),
            'connected' => $connection !== null && empty($connection['needsReconnect']),
            'canConnect' => $canConnect,
            'connect' => $canConnect ? Jotform_Embed_Connection::clientConfig() : null,
            'createFormURL' => Jotform_Embed_Connection::createFormURL($connection),
        );
    }
}
