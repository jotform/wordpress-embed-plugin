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
        add_action('enqueue_block_editor_assets', array(__CLASS__, 'enqueueEditorSettings'));
        add_action('rest_api_init', array(__CLASS__, 'registerRoutes'));
    }

    public static function registerBlock() {
        if (!function_exists('register_block_type')) {
            return;
        }

        $assetFile = JOTFORM_EMBED_PATH . 'build/jotform-block.asset.php';
        $scriptFile = JOTFORM_EMBED_PATH . 'build/jotform-block.js';
        $viewAssetFile = JOTFORM_EMBED_PATH . 'build/jotform-embed-view.asset.php';
        $viewScriptFile = JOTFORM_EMBED_PATH . 'build/jotform-embed-view.js';
        if (!file_exists($assetFile) || !file_exists($scriptFile) || !file_exists($viewAssetFile) || !file_exists($viewScriptFile)) {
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

        wp_register_style(
            self::SCRIPT_HANDLE,
            plugins_url('build/jotform-block.css', JOTFORM_EMBED_FILE),
            array('wp-components'),
            $asset['version']
        );

        $viewAsset = require $viewAssetFile;
        wp_register_script(
            'jotform-embed-block-view',
            plugins_url('build/jotform-embed-view.js', JOTFORM_EMBED_FILE),
            $viewAsset['dependencies'],
            $viewAsset['version'],
            true
        );

        // Register by name: WordPress 5.3 cannot register a block.json path.
        register_block_type($metadata['name'], array(
            'editor_script' => self::SCRIPT_HANDLE,
            'editor_style' => self::SCRIPT_HANDLE,
            'supports' => $metadata['supports'],
            'attributes' => $metadata['attributes'],
            'render_callback' => array(__CLASS__, 'render'),
        ));
    }

    public static function registerRoutes() {
        register_rest_route(Jotform_Embed_REST::NAMESPACE_V1, '/block/connection', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => function () {
                return rest_ensure_response(Jotform_Embed_Connection::getStatus());
            },
            'permission_callback' => function () {
                return current_user_can('edit_posts') || current_user_can('edit_pages');
            },
        ));
        register_rest_route(Jotform_Embed_REST::NAMESPACE_V1, '/block/preview/(?P<formId>[0-9]+)', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array(__CLASS__, 'getPreview'),
            'permission_callback' => function () {
                return current_user_can('edit_posts') || current_user_can('edit_pages');
            },
            'args' => array(
                'formHost' => array('type' => 'string', 'default' => ''),
                'formTitle' => array('type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field'),
                'showBackground' => array('type' => 'boolean', 'default' => true),
            ),
        ));
    }

    public static function getPreview($request) {
        $markup = self::renderForm($request['formId'], $request['showBackground'], array(
            'formHost' => $request['formHost'],
            'formTitle' => $request['formTitle'],
        ));
        return rest_ensure_response(array('markup' => $markup));
    }

    public static function enqueueEditorSettings() {
        if (!wp_script_is(self::SCRIPT_HANDLE, 'registered')) {
            return;
        }
        $pickerAssetFile = JOTFORM_EMBED_PATH . 'build/form-picker.asset.php';
        if (file_exists($pickerAssetFile)) {
            $pickerAsset = require $pickerAssetFile;
            wp_enqueue_style('jotform-embed-block-picker', plugins_url('build/form-picker.css', JOTFORM_EMBED_FILE), array(), $pickerAsset['version']);
        }
        wp_localize_script(self::SCRIPT_HANDLE, 'jotformBlockSettings', array(
            'formPicker' => array(
                'formsURL' => esc_url_raw(rest_url(Jotform_Embed_REST::NAMESPACE_V1 . '/forms')),
                'nonce' => wp_create_nonce('wp_rest'),
                'nonceURL' => Jotform_Embed_Connection::nonceURL(),
            ),
            'connection' => Jotform_Embed_Connection::getStatus(),
            'canConnect' => current_user_can('manage_options'),
            'connect' => current_user_can('manage_options') ? Jotform_Embed_Connection::getClientConfig() : null,
            'statusURL' => esc_url_raw(rest_url(Jotform_Embed_REST::NAMESPACE_V1 . '/block/connection')),
            'contentSize' => self::getContentSize(),
            'canApplyThemeStyles' => Jotform_Embed_Theme_Styles::canApplyThemeStyles(),
            'formsPath' => '/' . Jotform_Embed_REST::NAMESPACE_V1 . '/forms',
            'previewPath' => '/' . Jotform_Embed_REST::NAMESPACE_V1 . '/block/preview',
        ));
    }

    public static function render($attributes) {
        $formID = isset($attributes['formId']) ? $attributes['formId'] : '';
        $showBackground = !isset($attributes['showBackground']) || $attributes['showBackground'] !== false;
        $form = self::renderForm($formID, $showBackground, $attributes);
        if ($form === '') {
            return '';
        }

        $isCustom = isset($attributes['align']) && $attributes['align'] === 'full';
        $customWidth = isset($attributes['customWidth']) && is_numeric($attributes['customWidth']) ? max(1, min(10000, (int) $attributes['customWidth'])) . 'px' : self::getContentSize();
        $width = $isCustom ? $customWidth : '100%';
        $height = isset($attributes['height']) && is_numeric($attributes['height']) ? max(200, min(3000, (int) $attributes['height'])) : 640;
        $fitToForm = empty($attributes['align']);
        $autoHeight = $fitToForm || !isset($attributes['height']);
        $margin = isset($attributes['verticalMargin']) && is_numeric($attributes['verticalMargin']) ? max(0, min(300, (int) $attributes['verticalMargin'])) : 32;
        $alignment = isset($attributes['alignment']) ? $attributes['alignment'] : 'center';
        $left = $isCustom && $alignment === 'left' ? '0' : 'auto';
        $right = $isCustom && $alignment === 'right' ? '0' : 'auto';
        $style = 'width:' . $width . ';max-width:100%;margin:' . $margin . 'px ' . $right . ' ' . $margin . 'px ' . $left . ';';
        $formWidth = isset($attributes['formWidth']) && is_numeric($attributes['formWidth']) && (int) $attributes['formWidth'] > 0 ? min(10000, (int) $attributes['formWidth']) . 'px' : '100%';
        $frameStyle = 'width:100%;max-width:' . ($fitToForm ? $formWidth : '100%') . ';height:' . $height . 'px;margin:0 ' . $right . ' 0 ' . $left . ';';
        if ($autoHeight) {
            wp_enqueue_script('jotform-embed-block-view');
        }
        $classes = 'wp-block-jotform-form';
        if (isset($attributes['align']) && in_array($attributes['align'], array('wide', 'full'), true)) {
            $classes .= ' align' . $attributes['align'];
        }

        // Leave the outer block width to the theme's content layout, as in the editor.
        return '<div class="' . esc_attr($classes) . '"><div class="jotform-form-embed" style="' . esc_attr($style) . '"><div class="jotform-block-frame" data-fit-to-form="' . ($autoHeight ? 'true' : 'false') . '" style="' . esc_attr($frameStyle) . '">' . $form . '</div></div></div>';
    }

    private static function renderForm($formID, $showBackground, $attributes) {
        return Jotform_Embed_Renderer::render($formID, array(
            'host' => isset($attributes['formHost']) ? $attributes['formHost'] : '',
            'format' => 'iframe',
            'title' => isset($attributes['formTitle']) && $attributes['formTitle'] !== '' ? $attributes['formTitle'] : __('Jotform form', 'embed-form'),
            'iframe_embed' => !$showBackground,
        ));
    }

    private static function getContentSize() {
        if (function_exists('wp_get_global_settings')) {
            $contentSize = wp_get_global_settings(array('layout', 'contentSize'));
            if (is_string($contentSize) && $contentSize !== '') {
                return $contentSize;
            }
        }

        // Older themes can declare their content width without theme.json.
        return !empty($GLOBALS['content_width']) ? absint($GLOBALS['content_width']) . 'px' : '640px';
    }
}
