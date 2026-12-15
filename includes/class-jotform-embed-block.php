<?php

if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Registers the editor block using APIs available in WordPress 5.3.
 */
class Jotform_Embed_Block {

    const SCRIPT_HANDLE = 'jotform-embed-block-editor';

    public static function register() {
        add_action('init', array(__CLASS__, 'registerBlock'));
    }

    public static function registerBlock() {
        if (!function_exists('register_block_type')) {
            return;
        }

        $assetFile = JOTFORM_EMBED_PATH . 'build/jotform-block.asset.php';
        $scriptFile = JOTFORM_EMBED_PATH . 'build/jotform-block.js';
        if (!file_exists($assetFile) || !file_exists($scriptFile)) {
            return;
        }

        $metadata = json_decode(file_get_contents(JOTFORM_EMBED_PATH . 'src/jotform-block/block.json'), true);
        $asset = require $assetFile;

        wp_register_script(
            self::SCRIPT_HANDLE,
            plugins_url('build/jotform-block.js', JOTFORM_EMBED_FILE),
            $asset['dependencies'],
            $asset['version'],
            true
        );

        // Register by name: WordPress 5.3 cannot register a block.json path.
        register_block_type($metadata['name'], array(
            'editor_script' => self::SCRIPT_HANDLE,
            'supports' => $metadata['supports'],
        ));
    }
}
