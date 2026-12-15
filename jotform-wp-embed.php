<?php
/**
 * Plugin Name:       Online Form Builder by Jotform
 * Description:       Create and embed secure online forms in WordPress using Jotform’s drag-and-drop builder, with PCI and HIPAA compliance and full data-security support.
 * Requires at least: 5.3
 * Requires PHP:      7.4
 * Version:           1.4.2
 * Author:            Jotform
 * Author URI:        https://www.jotform.com
 * License:           GNU General Public License v3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

define('JOTFORM_EMBED_VERSION', '1.4.2');
define('JOTFORM_EMBED_FILE', __FILE__);
define('JOTFORM_EMBED_PATH', plugin_dir_path(__FILE__));

require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-renderer.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-shortcode.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-block.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-classic-editor.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotform-embed-admin-notice.php';
require_once JOTFORM_EMBED_PATH . 'includes/class-jotformwpembed.php';

Jotform_Embed_Shortcode::register();
Jotform_Embed_Block::register();
Jotform_Embed_Classic_Editor::register();
Jotform_Embed_Admin_Notice::register();

$jotformwp = new JotFormWPEmbed();
