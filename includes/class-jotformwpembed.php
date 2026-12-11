<?php

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit(0);
}

/**
 * Public API of versions up to 1.4.2, kept for themes and snippets that call the global $jotformwp.
 * Hooks are registered by the component classes; these methods only delegate to them.
 */
class JotFormWPEmbed {

    public function showNewPluginNotification() {
        Jotform_Embed_Admin_Notice::render();
    }

    public function dismissNewPluginNotification() {
        Jotform_Embed_Admin_Notice::dismiss();
    }

    public function addTinyMCEButton() {
        Jotform_Embed_Classic_Editor::addButton();
    }

    public function registerFormPicker($buttons) {
        return Jotform_Embed_Classic_Editor::registerFormPicker($buttons);
    }

    public function addTinyMCEPlugin($plugin_array) {
        return Jotform_Embed_Classic_Editor::addTinyMCEPlugin($plugin_array);
    }

    public function replaceTags($matches) {
        return Jotform_Embed_Renderer::render(isset($matches['formID']) ? $matches['formID'] : '');
    }

    public function apiEmbedHandler($args) {
        return Jotform_Embed_Shortcode::render($args);
    }
}
