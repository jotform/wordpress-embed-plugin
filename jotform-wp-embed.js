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

(function() {
    tinymce.create('tinymce.plugins.JotFormWPEmbed', {
        init : function(ed, url) {
            ed.addButton('JotFormWPEmbed', {
                title : 'Jotform',
                image : url+'/jotform.png',
                onclick : function(event) {
                    event.preventDefault();
                    if (!window.jotformEmbedFormPicker) {
                        return;
                    }
                    window.jotformEmbedFormPicker.open({
                        onSelect: function(shortcode) {
                            ed.focus();
                            ed.execCommand('mceInsertContent', 0, shortcode);
                        },
                        onCancel: function() {
                            ed.focus();
                        }
                    });
                }
            });
        },
        createControl : function(n, cm) {
            return null;
        },
        getInfo : function() {
            return {
                longname : "Online Form Builder - Survey, Payment and Contact Forms",
                author : 'Jotform',
                authorurl : 'https://www.jotform.com',
                version : "1.4.4"
            };
        }
    });
    tinymce.PluginManager.add('JotFormWPEmbed', tinymce.plugins.JotFormWPEmbed);
})();
