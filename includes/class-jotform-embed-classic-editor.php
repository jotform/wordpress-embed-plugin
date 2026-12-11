<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Form picker button for the Classic Editor (TinyMCE).
 */
class Jotform_Embed_Classic_Editor {

    const TINYMCE_PLUGIN = 'JotFormWPEmbed';
    const PICKER_SCRIPT_HANDLE = 'jotform-wp-embed-fp-wrapper';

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
        wp_enqueue_script(
            self::PICKER_SCRIPT_HANDLE,
            plugins_url('jotform-wp-embed-fp-wrapper.js', JOTFORM_EMBED_FILE),
            array('jquery'),
            JOTFORM_EMBED_VERSION,
            true
        );
        array_push($buttons, '|', self::TINYMCE_PLUGIN);
        return $buttons;
    }

    public static function addTinyMCEPlugin($pluginArray) {
        $pluginArray[self::TINYMCE_PLUGIN] = plugins_url('jotform-wp-embed.js', JOTFORM_EMBED_FILE);
        return $pluginArray;
    }
}
