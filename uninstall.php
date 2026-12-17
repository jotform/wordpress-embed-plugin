<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

if (!defined("WP_UNINSTALL_PLUGIN")) {
    exit(0);
}

require_once __DIR__ . '/includes/class-jotform-embed-token-store.php';
require_once __DIR__ . '/includes/class-jotform-embed-connect-notice.php';

/**
 * Each site of a network stores its own connection, so every site is cleaned up.
 */
function jotform_embed_uninstall_site() {
    Jotform_Embed_Token_Store::clear();
    delete_option(Jotform_Embed_Token_Store::EMBED_HOSTS_OPTION);
    delete_option('jotform-ai-chatbot_admin_notice_dismissed');
}

if (is_multisite()) {
    foreach (get_sites(array('fields' => 'ids', 'number' => 0)) as $jotform_embed_site_id) {
        switch_to_blog($jotform_embed_site_id);
        jotform_embed_uninstall_site();
        restore_current_blog();
    }
} else {
    jotform_embed_uninstall_site();
}

delete_metadata('user', 0, Jotform_Embed_Connect_Notice::DISMISSED_META, '', true);
