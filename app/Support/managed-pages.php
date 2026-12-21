<?php
/**
 * URL helpers for pages managed by the HacoLED theme.
 */

defined('ABSPATH') || exit;

/**
 * Resolve a managed page URL from its tracked ID or configured slug.
 */
function hacoled_managed_page_url($page_key) {
    $page_key = sanitize_key($page_key);
    $managed_ids = get_option('hacoled_managed_page_ids', []);

    if (is_array($managed_ids) && !empty($managed_ids[$page_key])) {
        $page = get_post(absint($managed_ids[$page_key]));

        if ($page instanceof WP_Post && $page->post_type === 'page' && $page->post_status !== 'trash') {
            return apply_filters('hacoled_managed_page_url', get_permalink($page), $page_key, $page);
        }
    }

    $definitions = require get_template_directory() . '/app/Config/pages.php';
    $stored_slugs = get_option('hacoled_managed_page_slugs', []);
    $slug = '';

    $default_slug = !empty($definitions[$page_key]['slug']) ? sanitize_title($definitions[$page_key]['slug']) : '';

    if (is_array($stored_slugs) && !empty($stored_slugs[$page_key]) && is_string($stored_slugs[$page_key])) {
        $slug = sanitize_title($stored_slugs[$page_key]);
        // A stale stored slug (page renamed or removed) would print a 404 link in the menu.
        if ($slug !== $default_slug && $default_slug && !get_page_by_path($slug)) {
            $slug = $default_slug;
        }
    } else {
        $slug = $default_slug;
    }

    $url = $slug ? home_url('/' . $slug . '/') : home_url('/');

    return apply_filters('hacoled_managed_page_url', $url, $page_key, null);
}

/**
 * Hub Công trình là chuyên mục /hang-muc-da-thi-cong/ (quyết định 12/12/2026); trang /du-an/ đã bỏ.
 * Mọi chỗ gọi hacoled_managed_page_url('projects') (header, footer, trang chủ, llms.txt) trỏ về chuyên mục này.
 */
function hacoled_projects_hub_url($url, $page_key) {
    if ($page_key !== 'projects') {
        return $url;
    }
    $term = get_category_by_slug('hang-muc-da-thi-cong');
    $link = $term ? get_category_link($term->term_id) : '';
    return ($link && !is_wp_error($link)) ? $link : home_url('/hang-muc-da-thi-cong/');
}
add_filter('hacoled_managed_page_url', 'hacoled_projects_hub_url', 10, 2);

/**
 * Danh mục /dich-vu/ đã bỏ (21/12/2026), URL cũ 301 về /lap-dat-man-hinh-led/.
 * Mọi chỗ gọi hacoled_managed_page_url('services') (menu, llms.txt) trỏ thẳng về trang thi công trọn gói.
 */
function hacoled_services_hub_url($url, $page_key) {
    return $page_key === 'services' ? home_url('/lap-dat-man-hinh-led/') : $url;
}
add_filter('hacoled_managed_page_url', 'hacoled_services_hub_url', 10, 2);
