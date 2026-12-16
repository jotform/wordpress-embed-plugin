<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Suggests connecting a Jotform account on the Dashboard and Plugins screens. It waits until the AI Chatbot
 * notice is dismissed, so admins see at most one Jotform notice, and it never appears in the editor.
 */
class Jotform_Embed_Connect_Notice {

    const DISMISSED_META = 'jotform_embed_connect_notice_dismissed';
    const DISMISS_ACTION = 'jotform_embed_dismiss_connect_notice';
    const SCREENS = array('dashboard', 'plugins');

    public static function register() {
        add_action('admin_notices', array(__CLASS__, 'render'));
        add_action('admin_post_' . self::DISMISS_ACTION, array(__CLASS__, 'dismiss'));
    }

    private static function shouldShow() {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        return $screen !== null
            && in_array($screen->id, self::SCREENS, true)
            && current_user_can('manage_options')
            && get_option(Jotform_Embed_Admin_Notice::DISMISSED_OPTION)
            && !get_user_meta(get_current_user_id(), self::DISMISSED_META, true)
            && Jotform_Embed_Token_Store::getConnection() === null;
    }

    public static function render() {
        if (!self::shouldShow()) {
            return;
        }

        $dismissURL = wp_nonce_url(admin_url('admin-post.php?action=' . self::DISMISS_ACTION), self::DISMISS_ACTION);
        ?>
        <div class="notice notice-info">
            <p>
                <?php esc_html_e('Connect your Jotform account to use it from WordPress. Your embedded forms keep working either way.', 'embed-form'); ?>
                <a href="<?php echo esc_url(Jotform_Embed_Settings_Page::url()); ?>"><?php esc_html_e('Connect to Jotform', 'embed-form'); ?></a>
                &nbsp;|&nbsp;
                <a href="<?php echo esc_url($dismissURL); ?>"><?php esc_html_e('Dismiss', 'embed-form'); ?></a>
            </p>
        </div>
        <?php
    }

    public static function dismiss() {
        check_admin_referer(self::DISMISS_ACTION);
        if (!current_user_can('manage_options')) {
            wp_die('', '', array('response' => 403));
        }

        update_user_meta(get_current_user_id(), self::DISMISSED_META, '1');
        wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url());
        exit;
    }
}
