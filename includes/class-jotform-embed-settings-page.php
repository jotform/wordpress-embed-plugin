<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * The top-level Jotform admin page where a site admin connects or disconnects a Jotform account.
 */
class Jotform_Embed_Settings_Page {

    const SLUG = 'jotform-embed';
    const SCRIPT_HANDLE = 'jotform-embed-connect';

    public static function register() {
        add_action('admin_menu', array(__CLASS__, 'addMenu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueueScript'));
        add_action('admin_head', array(__CLASS__, 'hideMenu'));
    }

    public static function url() {
        return admin_url('admin.php?page=' . self::SLUG);
    }

    public static function addMenu() {
        add_menu_page(
            __('Jotform', 'embed-form'),
            __('Jotform', 'embed-form'),
            'manage_options',
            self::SLUG,
            array(__CLASS__, 'render')
        );
    }

    public static function hideMenu() {
        // WordPress has resolved the page and checked access by this point.
        remove_menu_page(self::SLUG);
    }

    public static function enqueueScript($hookSuffix) {
        if ($hookSuffix !== 'toplevel_page_' . self::SLUG || !current_user_can('manage_options')) {
            return;
        }

        $assetFile = JOTFORM_EMBED_PATH . 'build/connect.asset.php';
        if (!file_exists($assetFile)) {
            return;
        }
        $asset = require $assetFile;

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            plugins_url('build/connect.js', JOTFORM_EMBED_FILE),
            $asset['dependencies'],
            $asset['version'],
            true
        );
        wp_add_inline_script(
            self::SCRIPT_HANDLE,
            'window.jotformEmbedConnect = ' . wp_json_encode(array_merge(Jotform_Embed_Connection::clientConfig(), array(
                'connectedURL' => add_query_arg('jotform_notice', 'connected', self::url()),
            ))) . ';',
            'before'
        );
    }

    public static function render() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $connection = Jotform_Embed_Token_Store::getConnection();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only; matched against fixed keys.
        $notice = isset($_GET['jotform_notice']) && is_string($_GET['jotform_notice'])
            ? sanitize_key(wp_unslash($_GET['jotform_notice'])) : '';
        if ($notice === 'disconnected' && !Jotform_Embed_Token_Store::isCleared()) {
            $notice = 'disconnect_failed';
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Jotform', 'embed-form'); ?></h1>
            <?php
            self::renderMessages($notice);
            if ($connection !== null) {
                self::renderConnection($connection, $notice === 'disconnect_failed');
            } elseif ($notice === 'disconnect_failed') {
                // Verification can fail even after the account record was removed.
                self::renderDisconnectForm();
            } else {
                ?>
                <p><?php esc_html_e('Your forms keep working without a connection. Connecting lets this site use your Jotform account from WordPress.', 'embed-form'); ?></p>
                <?php
                self::renderConnectForm(null);
            }
            ?>
        </div>
        <?php
    }

    private static function renderConnection(array $connection, $disconnectFailed) {
        // A partial disconnect needs a retry, even if the key has already been removed.
        $showReconnect = !$disconnectFailed && !empty($connection['needsReconnect']);
        if (!$disconnectFailed && !$showReconnect && Jotform_Embed_Token_Store::getApiKey() === null) {
            Jotform_Embed_Token_Store::markNeedsReconnect();
            $showReconnect = true;
        }
        $account = $connection['name'] !== '' ? $connection['name'] . ' (' . $connection['username'] . ')' : $connection['username'];
        ?>
        <h2><?php esc_html_e('Connection', 'embed-form'); ?></h2>
        <?php if ($showReconnect) : ?>
            <div class="notice notice-warning inline">
                <p><?php esc_html_e('Jotform no longer accepts this connection. Reconnect to keep using your account from WordPress. Embedded forms are not affected.', 'embed-form'); ?></p>
            </div>
        <?php endif; ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e('Account', 'embed-form'); ?></th>
                <td><?php echo esc_html($account); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Server', 'embed-form'); ?></th>
                <td><?php echo esc_html(Jotform_Embed_Servers::label($connection['server'], $connection['host'])); ?></td>
            </tr>
        </table>

        <?php
        if ($showReconnect) {
            self::renderConnectForm($connection);
        }
        self::renderDisconnectForm();
        ?>
        <p class="description">
            <?php
            printf(
                /* translators: 1: the API key name, which is the plugin name. 2: link to the Jotform API settings. */
                esc_html__('Disconnecting removes the API key from this site. To revoke it, delete the “%1$s” key in your %2$s.', 'embed-form'),
                esc_html(Jotform_Embed_Servers::APP_NAME),
                '<a href="' . esc_url(Jotform_Embed_Servers::apiKeysURL($connection['host'])) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Jotform API settings', 'embed-form') . '</a>'
            );
            ?>
        </p>
        <?php
    }

    private static function renderDisconnectForm() {
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top: 24px;">
            <input type="hidden" name="action" value="<?php echo esc_attr(Jotform_Embed_Connection::DISCONNECT_ACTION); ?>" />
            <?php wp_nonce_field(Jotform_Embed_Connection::DISCONNECT_ACTION); ?>
            <?php submit_button(__('Disconnect', 'embed-form'), 'delete', 'submit', false); ?>
        </form>
        <?php
    }

    /**
     * @param array|null $connection The existing connection when reconnecting.
     */
    private static function renderConnectForm($connection) {
        ?>
        <div id="jotform-embed-connect">
            <p class="description"><?php esc_html_e('You’ll sign in on Jotform in a new window and allow this site to access your Jotform account. EU, HIPAA and Jotform Enterprise accounts are supported.', 'embed-form'); ?></p>
            <p class="submit">
                <button type="button" class="button button-primary" id="jotform-embed-connect-button">
                    <?php echo esc_html($connection === null ? __('Connect to Jotform', 'embed-form') : __('Reconnect', 'embed-form')); ?>
                </button>
            </p>
            <div id="jotform-embed-connect-status" class="notice inline" role="status" hidden><p></p></div>
        </div>
        <?php
    }

    private static function renderMessages($notice) {
        $notices = array(
            'connected' => __('Your Jotform account is connected.', 'embed-form'),
            'disconnected' => __('Your Jotform account is disconnected.', 'embed-form'),
        );

        if ($notice === 'disconnect_failed') {
            printf('<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html(Jotform_Embed_Connection::disconnectErrorMessage()));
        } elseif (isset($notices[$notice])) {
            printf('<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html($notices[$notice]));
        }
    }
}
