<?php

if (!defined('ABSPATH')) {
    exit;
}

// Sanitize callbacks (were referenced as "sixs_callback" but never defined)
function sixs_sanitize_autosave($value)
{
    return $value ? '1' : '';
}

function sixs_sanitize_choice($value)
{
    if (is_array($value)) {
        $value = reset($value);
    }

    return (is_string($value) && in_array($value, sixs_field_choices(), true)) ? array($value) : array();
}

function sixs_sanitize_posttypes($value)
{
    return array_values(array_intersect((array) $value, get_post_types()));
}

function sixs_register_settings()
{
    register_setting('sixs_options_group', 'sixs_xml_autosave_option_name', array('sanitize_callback' => 'sixs_sanitize_autosave'));
    register_setting('sixs_options_group', 'sixs_caption_1_option_name', array('sanitize_callback' => 'sixs_sanitize_choice'));
    register_setting('sixs_options_group', 'sixs_caption_2_option_name', array('sanitize_callback' => 'sixs_sanitize_choice'));
    register_setting('sixs_options_group', 'sixs_title_1_option_name', array('sanitize_callback' => 'sixs_sanitize_choice'));
    register_setting('sixs_options_group', 'sixs_title_2_option_name', array('sanitize_callback' => 'sixs_sanitize_choice'));
    register_setting('sixs_options_group', 'sixs_posttypes_option_name', array('sanitize_callback' => 'sixs_sanitize_posttypes'));

    add_option('sixs_xml_autosave_option_name', '1');
    add_option('sixs_title_1_option_name', array('content'));
    add_option('sixs_caption_1_option_name', array('excerpt'));
    add_option('sixs_posttypes_option_name', array('post', 'attachment'));

}

add_action('admin_init', 'sixs_register_settings');

function sixs_register_options_page()
{
    add_options_page('Simple XML Image Sitemap', 'Simple XML Image Sitemap', 'manage_options', 'plugin_sixs', 'sixs_options_page');
}

add_action('admin_menu', 'sixs_register_options_page');

function sixs_render_select($option_name, $current)
{
    ?>
    <select name="<?php echo esc_attr($option_name); ?>[]" id="<?php echo esc_attr($option_name); ?>">
        <?php foreach (sixs_field_choices() as $doption) { ?>
            <option value="<?php echo esc_attr($doption); ?>" <?php selected($doption, $current); ?>><?php echo esc_html($doption); ?></option>
        <?php } ?>
    </select>
    <?php
}

function sixs_options_page()
{
    ?>

    <div class="wrap">
        <h2><?= __('Plugin Settings for Simple XML Image Sitemap', 'simple-xml-image-sitemap')?></h2>
        <form method="post" action="options.php">
            <?php settings_fields('sixs_options_group'); ?>

            <div style="background:#fff; border: 1px; padding: 5px;">
                <b><?=__('Available Post & Image Fields:', 'simple-xml-image-sitemap')?></b>
                <ul>
                    <li><code>excerpt</code> (<?=__('Default for Caption', 'simple-xml-image-sitemap')?>)</li>
                    <li><code>content</code> (<?=__('Default for Title', 'simple-xml-image-sitemap')?>)</li>
                    <li><code>title</code></li>
                    <li><code>description</code></li>
                    <li><code>alt tag</code></li>
                </ul>
            </div>

            <?php
            $postypes = get_post_types();
            $current_ptype = (array) get_option('sixs_posttypes_option_name');
            ?>
            <table>
                <tr valign="top">
                    <th scope="row"><label for="sixs_xml_autosave_option_name"><?=__('Autosave:', 'simple-xml-image-sitemap')?></label></th>
                    <td>
                        <input name="sixs_xml_autosave_option_name" type="checkbox"
                               value="1" <?php checked('1', get_option('sixs_xml_autosave_option_name')); ?> />
                        <?=__('Sitemap (XML File) will be updated automatically with saving post after editing.', 'simple-xml-image-sitemap')?>
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row"><label for="sixs_caption_1_option_name"><?=__('Caption', 'simple-xml-image-sitemap')?> 1:</label></th>
                    <td><?php sixs_render_select('sixs_caption_1_option_name', sixs_get_choice('sixs_caption_1_option_name', 'excerpt')); ?></td>

                    <th scope="row"><label for="sixs_caption_2_option_name"><?=__('Caption', 'simple-xml-image-sitemap')?> 2:</label></th>
                    <td>
                        <?php sixs_render_select('sixs_caption_2_option_name', sixs_get_choice('sixs_caption_2_option_name', 'excerpt')); ?>
                        <i>(<?= __('If Caption is empty', 'simple-xml-image-sitemap')?>)</i>
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row"><label for="sixs_title_1_option_name"><?=__('Title', 'simple-xml-image-sitemap')?> 1:</label></th>
                    <td><?php sixs_render_select('sixs_title_1_option_name', sixs_get_choice('sixs_title_1_option_name', 'content')); ?></td>

                    <th scope="row"><label for="sixs_title_2_option_name"><?=__('Title', 'simple-xml-image-sitemap')?> 2:</label></th>
                    <td>
                        <?php sixs_render_select('sixs_title_2_option_name', sixs_get_choice('sixs_title_2_option_name', 'content')); ?>
                        <i>(<?= __('If Title is empty', 'simple-xml-image-sitemap')?>)</i>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row"><label for="sixs_posttypes_option_name">Post Types</label></th>
                    <td>
                        <select name="sixs_posttypes_option_name[]" id="sixs_posttypes_option_name" multiple>
                            <?php foreach ($postypes as $ptype) { ?>
                                <option value="<?php echo esc_attr($ptype); ?>" <?php selected(in_array($ptype, $current_ptype, true)); ?>><?php echo esc_html($ptype); ?></option>
                            <?php } ?>
                        </select>
                    </td>
                </tr>

            </table>

            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
