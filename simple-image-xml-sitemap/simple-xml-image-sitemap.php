<?php
/*
 * Plugin Name: Simple Image XML Sitemap
 * Description: The Simple Image XML Sitemap plugin will generate an XML Sitemap for all images. Open the <a href="tools.php?page=simple-xml-image-sitemap">Tools</a> page to create your image sitemap.
 * Author: blapps
 * Version: 3.6
 * Tested up to: 7.2
 * Text Domain: simple-xml-image-sitemap
 * Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit;
}

function sixs_load_plugin_textdomain()
{
    load_plugin_textdomain('simple-xml-image-sitemap', FALSE, basename(dirname(__FILE__)) . '/languages/');
}

add_action('plugins_loaded', 'sixs_load_plugin_textdomain');

add_action('admin_menu', 'sixs_image_sitemap_page');
function sixs_image_sitemap_page()
{
    if (function_exists('add_submenu_page')) {
        add_submenu_page(
            'tools.php',
            __('Simple Image XML Sitemap'),
            __('Simple Image XML Sitemap'),
            'manage_options',
            'simple-xml-image-sitemap',
            'sixs_image_sitemap_generate'
        );
    }
}

function sixs_seo_plugin_check()
{
    if (!function_exists('is_plugin_active')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    return is_plugin_active('simple-seo-criteria-check/simple-seo-criteria-check.php') ? 1 : 0;
}


/**
 * Name of an active SEO plugin that already adds images to its own sitemap ('' if none).
 */
function sixs_active_seo_plugin()
{
    if (defined('RANK_MATH_VERSION') || class_exists('RankMath')) {
        return 'Rank Math';
    }

    if (defined('WPSEO_VERSION')) {
        return 'Yoast SEO';
    }

    if (defined('AIOSEO_VERSION') || function_exists('aioseo')) {
        return 'All in One SEO';
    }

    return '';
}

function sixs_plugin_action_links($links, $file)
{
    if ($file == plugin_basename(dirname(__FILE__) . '/simple-xml-image-sitemap.php')) {
        $links[] = '<a href="' . admin_url('tools.php?page=simple-xml-image-sitemap') . '">' . __('Generate Image Sitemap', 'simple-xml-image-sitemap') . '</a>';
        $links[] = '<a href="' . admin_url('options-general.php?page=plugin_sixs') . '">' . __('Go to Settings', 'simple-xml-image-sitemap') . '</a>';
    }
    return $links;
}

add_filter('plugin_action_links', 'sixs_plugin_action_links', 10, 2);

require_once dirname(__FILE__) . '/sixs_functions.php';

function sixs_sitemap_path()
{
    return ABSPATH . 'sitemap-images.xml';
}

function sixs_escape_xml_entities($xml)
{
    return str_replace(
        array('&', '<', '>', '\'', '"'),
        array('&amp;', '&lt;', '&gt;', '&apos;', '&quot;'),
        $xml
    );
}

/**
 * Fields that can be used as image caption / title.
 * Note: for attachments "content" and "description" are the same field (post_content).
 */
function sixs_field_choices()
{
    return array('excerpt', 'content', 'title', 'alt_tag', 'description');
}

/**
 * Returns the selected field of a "choice" option (stored as array by the settings form),
 * or $fallback if nothing valid is stored.
 */
function sixs_get_choice($option_name, $fallback)
{
    $value = get_option($option_name);

    if (is_array($value)) {
        $value = reset($value);
    }

    return (is_string($value) && in_array($value, sixs_field_choices(), true)) ? $value : $fallback;
}

/**
 * Parent post types whose images are listed in the sitemap.
 */
function sixs_get_post_types()
{
    $types = get_option('sixs_posttypes_option_name');
    $types = is_array($types) ? array_diff(array_filter($types), array('attachment')) : array();

    return $types ? array_values($types) : array('post', 'page');
}

/**
 * Plain text value of an attachment field, ready to be escaped for XML.
 */
function sixs_attachment_text($attachment, $choice)
{
    switch ($choice) {
        case 'excerpt':
            $text = $attachment->post_excerpt;
            break;
        case 'title':
            $text = $attachment->post_title;
            break;
        case 'alt_tag':
            $text = get_post_meta($attachment->ID, '_wp_attachment_image_alt', true);
            break;
        case 'content':
        case 'description':
        default:
            $text = $attachment->post_content;
    }

    return trim(html_entity_decode(wp_strip_all_tags((string) $text), ENT_QUOTES, 'UTF-8'));
}

function sixs_image_sitemap_generate()
{
    $result = null;

    // handle the form BEFORE any output (and without exit, so the admin footer is rendered)
    if (isset($_POST['submit']) && isset($_POST['nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'sixs_image_sitemap_generate')) {
        $result = sixs_image_sitemap_create();
    }

    echo '<div class="wrap">';

    echo '<h2>Simple XML Image Sitemap</h2>';

    if ($result !== null) {
        switch ($result) {
            case -1:
                // An error occurred
                echo '<div class="notice notice-error"><h2>' . __('Error') . '</h2>';
                echo '<p>' . __('The image sitemap could not be saved to your wordpress folder.', 'simple-xml-image-sitemap') . '</p>';
                echo '<p>' . __('Please make sure the folder has the appropriate permissions.', 'simple-xml-image-sitemap') . '</p>';
                echo '<p>' . __('If you are not able to change those permissions, contact your web host.', 'simple-xml-image-sitemap') . '</p>';
                echo '</div>';
                break;
            case 0:
                // Nothing to do
                echo '<div class="notice notice-error"><h2>' . __('Nothing to display', 'simple-xml-image-sitemap') . '</h2>';
                echo '<p>' . __('No image sitemap was saved, because no images could be found.', 'simple-xml-image-sitemap') . '</p>';
                echo '</div>';
                break;
            default:
                // A bunch of images were written to the sitemap file
                $url = home_url('sitemap-images.xml');
                echo '<div class="notice notice-success">';
                echo '<h2>' . __('The image sitemap was generated successfully.', 'simple-xml-image-sitemap') . '</h2>';
                echo '<p>' . __('You can find the file here:', 'simple-xml-image-sitemap') . ' <a href="' . esc_url($url) . '" target="_blank">' . esc_html($url) . '</a></p>';
                echo '</div>';
        }
    }

    $seo_plugin = sixs_active_seo_plugin();
    if ($seo_plugin !== '') {
        echo '<div class="notice notice-info inline"><p>' . esc_html(sprintf(
            /* translators: %s: name of the active SEO plugin */
            __('Your SEO plugin (%s) already adds images to its own sitemap. A separate image sitemap may not be necessary.', 'simple-xml-image-sitemap'),
            $seo_plugin
        )) . '</p></div>';
    }

    echo '<p>' . __('Image sitemaps can be used to inform search engines about the images on your website.', 'simple-xml-image-sitemap') . '</p>';
    echo '<p>' . __('You can create or re-create the sitemap file by clicking the following button.', 'simple-xml-image-sitemap') . '</p>';

    if (sixs_seo_plugin_check()) {
        echo '<p><div style="color:red">' . __('Here you can <a href="tools.php?page=sscc_images">check images for meta information</a> for XML Image Sitemap', 'simple-xml-image-sitemap') . '</div></p>';
    } else {
        echo '<p><div style="color:red">' . __('We recommend to use the Plugin <a href="https://de.wordpress.org/plugins/simple-seo-criteria-check/" target="_Blank">Simple SEO Criteria Checklist</a> to check completeness of image meta information for XML Image Sitemap', 'simple-xml-image-sitemap') . '</div></p>';
    }

    echo '<form method="post" action="">';
    echo '<input type="submit" class="button-primary" name="submit" value="' . esc_attr__('Generate Image Sitemap', 'simple-xml-image-sitemap') . '" />';
    wp_nonce_field('sixs_image_sitemap_generate', 'nonce');
    echo '</form>';

    echo '<p>' . __('After the sitemap has been created, you can submit it using', 'simple-xml-image-sitemap') . ' <a href="https://search.google.com/search-console" target="_blank">Google Search Console</a></p>';

    echo '<p><a href="options-general.php?page=plugin_sixs">' . __('Settings for XML Image Sitemap', 'simple-xml-image-sitemap') . '</a></p>';

    echo '</div>';
}

/**
 * Creates sitemap-images.xml.
 * Returns the number of listed pages, 0 if there is nothing to list, -1 if the file can't be written.
 */
function sixs_image_sitemap_create()
{
    global $wpdb;

    // all images that are attached to a post/page: ONE query (no per-image queries)
    $attachments = $wpdb->get_results(
        "SELECT ID, post_parent, post_title, post_excerpt, post_content
         FROM {$wpdb->posts}
         WHERE post_type = 'attachment'
           AND post_status = 'inherit'
           AND post_parent <> 0
           AND post_mime_type LIKE 'image/%'
         ORDER BY post_date DESC"
    );

    if (empty($attachments)) {
        return 0;
    }

    $by_parent = array();
    foreach ($attachments as $attachment) {
        $by_parent[(int) $attachment->post_parent][] = $attachment;
    }

    // published parents of the selected post types (also respects the "Post Types" setting)
    $parents = get_posts(array(
        'post__in'         => array_keys($by_parent),
        'post_type'        => sixs_get_post_types(),
        'post_status'      => 'publish',
        'posts_per_page'   => -1,
        'orderby'          => 'post__in',
        'no_found_rows'    => true,
        'suppress_filters' => true,
    ));

    if (empty($parents)) {
        return 0;
    }

    // load all alt texts at once
    update_meta_cache('post', wp_list_pluck($attachments, 'ID'));

    // read the settings once, not per image
    $caption_1 = sixs_get_choice('sixs_caption_1_option_name', 'excerpt');
    $caption_2 = sixs_get_choice('sixs_caption_2_option_name', 'excerpt');
    $title_1   = sixs_get_choice('sixs_title_1_option_name', 'content');
    $title_2   = sixs_get_choice('sixs_title_2_option_name', 'content');

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

    $count = 0;

    foreach ($parents as $parent) {
        $img = '';

        foreach ($by_parent[$parent->ID] as $attachment) {
            $image_url = wp_get_attachment_url($attachment->ID);

            if (!$image_url) {
                continue;
            }

            $img_caption = sixs_attachment_text($attachment, $caption_1);
            if ($img_caption === '') {
                $img_caption = sixs_attachment_text($attachment, $caption_2);
            }

            $img_title = sixs_attachment_text($attachment, $title_1);
            if ($img_title === '') {
                $img_title = sixs_attachment_text($attachment, $title_2);
            }

            $img .= "\t<image:image>\n";
            $img .= "\t\t<image:loc>" . sixs_escape_xml_entities($image_url) . "</image:loc>\n";
            if ($img_caption !== '') {
                $img .= "\t\t<image:caption>" . sixs_escape_xml_entities($img_caption) . "</image:caption>\n"; // text below picture
            }
            if ($img_title !== '') {
                $img .= "\t\t<image:title>" . sixs_escape_xml_entities($img_title) . "</image:title>\n"; // meta data image title
            }
            $img .= "\t</image:image>\n";
        }

        $permalink = get_permalink($parent);

        if ($img !== '' && !empty($permalink)) {
            $xml .= "<url>\n";
            $xml .= "\t<loc>" . sixs_escape_xml_entities($permalink) . "</loc>\n";
            $xml .= $img;
            $xml .= "</url>\n";
            $count++;
        }
    }

    $xml .= "</urlset>\n";

    if ($count === 0) {
        return 0;
    }

    $path = sixs_sitemap_path();
    $writable = file_exists($path) ? is_writable($path) : is_writable(ABSPATH);

    if ($writable && file_put_contents($path, $xml) !== false) {
        return $count;
    }

    // Return an error
    return -1;
}

/**
 * Autosave: regenerate the sitemap in the background (once per minute at most),
 * not on every save_post (which also fires for autosaves, revisions and drafts).
 */
function sixs_schedule_sitemap_update()
{
    if (!get_option('sixs_xml_autosave_option_name')) {
        return;
    }

    // only update a sitemap that has once been created
    if (!file_exists(sixs_sitemap_path())) {
        return;
    }

    if (!wp_next_scheduled('sixs_regenerate_sitemap')) {
        wp_schedule_single_event(time() + 60, 'sixs_regenerate_sitemap');
    }
}

function sixs_on_transition_post_status($new_status, $old_status, $post)
{
    if ($new_status === 'publish' || $old_status === 'publish') {
        sixs_schedule_sitemap_update();
    }
}

add_action('transition_post_status', 'sixs_on_transition_post_status', 10, 3);
add_action('add_attachment', 'sixs_schedule_sitemap_update');
add_action('edit_attachment', 'sixs_schedule_sitemap_update');
add_action('sixs_regenerate_sitemap', 'sixs_image_sitemap_create');

/**
 * Announce the image sitemap in the virtual robots.txt, as soon as the file exists
 * (works with every SEO plugin; has no effect if a physical robots.txt file exists).
 */
function sixs_robots_txt($output, $public)
{
    $url = home_url('sitemap-images.xml');

    if ($public && file_exists(sixs_sitemap_path()) && strpos($output, $url) === false) {
        $output = rtrim($output) . "\n\nSitemap: " . esc_url_raw($url) . "\n";
    }

    return $output;
}

add_filter('robots_txt', 'sixs_robots_txt', 20, 2);
