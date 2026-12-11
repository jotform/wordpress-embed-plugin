<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Dismissible admin notice that promotes the Jotform AI Chatbot plugin.
 * The option and AJAX action names are shared with earlier versions, so users who dismissed the notice keep it dismissed.
 */
class Jotform_Embed_Admin_Notice {

    const DISMISSED_OPTION = 'jotform-ai-chatbot_admin_notice_dismissed';
    const DISMISS_ACTION = 'jotform-ai-chatbot_dismiss_notice';
    const SCRIPT_HANDLE = 'jotform-embed-admin-notice';
    const PROMOTED_PLUGIN_SLUG = 'jotform-ai-chatbot';

    public static function register() {
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueueScript'));
        add_action('admin_notices', array(__CLASS__, 'render'));
        add_action('wp_ajax_' . self::DISMISS_ACTION, array(__CLASS__, 'dismiss'));
    }

    private static function shouldShow() {
        return current_user_can('manage_options') && !get_option(self::DISMISSED_OPTION);
    }

    public static function enqueueScript() {
        if (!self::shouldShow()) {
            return;
        }

        $assetFile = JOTFORM_EMBED_PATH . 'build/admin-notice.asset.php';
        if (!file_exists($assetFile)) {
            return;
        }
        $asset = require $assetFile;

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            plugins_url('build/admin-notice.js', JOTFORM_EMBED_FILE),
            $asset['dependencies'],
            $asset['version'],
            true
        );
        wp_add_inline_script(
            self::SCRIPT_HANDLE,
            'window.jotformEmbedAdminNotice = ' . wp_json_encode(array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'action' => self::DISMISS_ACTION,
                'nonce' => wp_create_nonce(self::DISMISS_ACTION),
            )) . ';',
            'before'
        );
    }

    public static function render() {
        if (!self::shouldShow()) {
            return;
        }

        $pluginURL = 'plugin-install.php?tab=plugin-information&plugin=' . self::PROMOTED_PLUGIN_SLUG . '&TB_iframe=true&width=600&height=550';
        add_thickbox();
        ?>
        <div class="notice notice-info is-dismissible" id="jotform-ai-chatbot-admin-notice">
            <p>🚀 <strong>Meet Jotform AI Chatbot!</strong> Automate support, boost engagement & generate leads. No coding needed. <a href="<?php echo esc_url($pluginURL); ?>" class="thickbox">Try it now!</a> 🤖✨</p>
        </div>
        <?php
    }

    public static function dismiss() {
        check_ajax_referer(self::DISMISS_ACTION, 'nonce');
        if (!current_user_can('manage_options')) {
            wp_die('', '', array('response' => 403));
        }

        update_option(self::DISMISSED_OPTION, true);
        wp_die();
    }
}
