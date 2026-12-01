<?php
/**
 * Bộ nhớ đệm dữ liệu dựng trang (header, footer, ticker).
 *
 * Header và menu mobile chạy ~20 truy vấn (get_pages theo meta, get_category_by_slug, WP_Query ticker,
 * get_posts tuyển dụng) ở MỌI lượt dựng trang chưa có cache HTML. Gom lại thành vài transient,
 * tự xoá khi lưu/xoá bài viết, trang hoặc chuyên mục.
 */

defined('ABSPATH') || exit;

const HACOLED_RENDER_CACHE_TTL = 12 * HOUR_IN_SECONDS;

function hacoled_render_cache_version() {
    $v = get_option('hacoled_render_cache_ver');
    if (!$v) {
        $v = (string) time();
        update_option('hacoled_render_cache_ver', $v, true);
    }
    return $v;
}

/** Lấy dữ liệu từ transient, nếu chưa có thì tính bằng $build và lưu lại. */
function hacoled_render_cache($key, callable $build, $ttl = HACOLED_RENDER_CACHE_TTL) {
    static $memo = [];
    $tkey = 'hacoled_rc_' . md5($key . '|' . hacoled_render_cache_version());
    if (array_key_exists($tkey, $memo)) {
        return $memo[$tkey];
    }
    $value = get_transient($tkey);
    if ($value === false) {
        $value = $build();
        set_transient($tkey, $value, $ttl);
    }
    return $memo[$tkey] = $value;
}

/** Đổi phiên bản → toàn bộ transient cũ hết hiệu lực (tự hết hạn sau TTL). */
function hacoled_render_cache_flush() {
    update_option('hacoled_render_cache_ver', (string) microtime(true), true);
}
add_action('save_post', 'hacoled_render_cache_flush');
add_action('deleted_post', 'hacoled_render_cache_flush');
add_action('edited_terms', 'hacoled_render_cache_flush');
add_action('created_term', 'hacoled_render_cache_flush');
add_action('delete_term', 'hacoled_render_cache_flush');
add_action('customize_save_after', 'hacoled_render_cache_flush');
add_action('switch_theme', 'hacoled_render_cache_flush');

/** URL trang theo page template (VD 'template-about.php'), 1 truy vấn cho tất cả template. */
function hacoled_template_page_url($template, $fallback) {
    $map = hacoled_render_cache('template_page_urls', static function () {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT pm.meta_value AS tpl, p.ID AS id
               FROM {$wpdb->postmeta} pm
               JOIN {$wpdb->posts} p ON p.ID = pm.post_id
              WHERE pm.meta_key = '_wp_page_template'
                AND p.post_type = 'page' AND p.post_status = 'publish'
              ORDER BY p.menu_order ASC, p.post_title ASC"
        );
        $out = [];
        foreach ((array) $rows as $r) {
            if (!isset($out[$r->tpl])) {
                $out[$r->tpl] = get_permalink((int) $r->id);
            }
        }
        return $out;
    });
    return !empty($map[$template]) ? $map[$template] : $fallback;
}

/** URL chuyên mục theo slug. */
function hacoled_category_url($slug, $fallback) {
    $map = hacoled_render_cache('category_urls', static function () {
        $out = [];
        $terms = get_terms(['taxonomy' => 'category', 'hide_empty' => false]);
        if (!is_wp_error($terms)) {
            foreach ($terms as $t) {
                $out[$t->slug] = get_term_link($t);
            }
        }
        return $out;
    });
    return (!empty($map[$slug]) && is_string($map[$slug])) ? $map[$slug] : $fallback;
}

/** 6 bài mới nhất cho thanh tin chạy trên header. */
function hacoled_ticker_items() {
    return hacoled_render_cache('ticker_items', static function () {
        $items = [];
        $posts = get_posts([
            'post_type'           => 'post',
            'posts_per_page'      => 6,
            'post_status'         => 'publish',
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        ]);
        foreach ($posts as $p) {
            $cats = get_the_category($p->ID);
            $items[] = [
                'title'     => get_the_title($p),
                'permalink' => get_permalink($p),
                'category'  => !empty($cats) ? $cats[0]->name : __('Tin mới', 'hacoled'),
            ];
        }
        return $items;
    });
}
