<?php
/**
 * Plugin Name:       Online Form Builder - Survey, Payment and Contact Forms
 * Description:       Create and embed secure online forms in WordPress using Jotform’s drag-and-drop builder, with PCI and HIPAA compliance and full data-security support.
 * Requires at least: 5.3
 * Requires PHP:      7.4
 * Version:           1.4.4
 * Author:            Jotform
 * Author URI:        https://www.jotform.com
 * License:           GNU General Public License v3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

define('JOTFORM_EMBED_VERSION', '1.4.4');
define('JOTFORM_EMBED_FILE', __FILE__);
define('JOTFORM_EMBED_PATH', plugin_dir_path(__FILE__));

require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-servers.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-token-store.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-api-client.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-events.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-connection.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-settings-page.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-rest.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-renderer.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-shortcode.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-form-picker.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-block.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-theme-styles.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-classic-editor.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-admin-notice.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-connect-notice.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotformwpembed.php';

Jotform_Embed_Shortcode::register();
Jotform_Embed_Block::register();
Jotform_Embed_Theme_Styles::register();
Jotform_Embed_Classic_Editor::register();
Jotform_Embed_Admin_Notice::register();
Jotform_Embed_Connect_Notice::register();
Jotform_Embed_Connection::register();
Jotform_Embed_Settings_Page::register();
Jotform_Embed_REST::register();
Jotform_Embed_Events::register();

$jotformwp = new JotFormWPEmbed();
