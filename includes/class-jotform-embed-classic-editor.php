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
    const FORM_PICKER_HANDLE = Jotform_Embed_Form_Picker::HANDLE;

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
        Jotform_Embed_Form_Picker::enqueue();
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

}
