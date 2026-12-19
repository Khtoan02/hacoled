<?php
/**
 * Lightweight, high-performance HTML File Cache & LiteSpeed Server Accelerator.
 *
 * Built directly into the theme for maximum efficiency without external plugins.
 * Works seamlessly with LiteSpeed Enterprise Web Server via native headers,
 * while maintaining a local SSD file cache fallback.
 */

defined('ABSPATH') || exit;

const HACOLED_PAGE_CACHE_TTL   = 24 * HOUR_IN_SECONDS; // Cache for 24 hours
const HACOLED_PAGE_CACHE_GROUP = 'hacoled-cache-v70';
const HACOLED_PAGE_CACHE_DIR   = 'cache/hacoled-page-cache';

/**
 * Check if the current request is eligible for caching.
 */
function hacoled_page_cache_can_run() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return false;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return false;
    }

    if (is_user_logged_in()) {
        return false;
    }

    // The response carrying a deploy purge must itself be uncacheable,
    // otherwise LiteSpeed/QUIC.cloud ignore the purge header.
    if (!empty($GLOBALS['hacoled_page_cache_purging'])) {
        return false;
    }

    // Do not cache search queries or WooCommerce dynamic customer sessions
    if (!empty($_GET['s']) || isset($_GET['add-to-cart'])) {
        return false;
    }

    $blocked_cookies = [
        'wordpress_logged_in_',
        'woocommerce_items_in_cart',
        'wp_woocommerce_session_',
        'woocommerce_cart_hash',
        'comment_author_',
    ];

    foreach (array_keys($_COOKIE) as $cookie_name) {
        foreach ($blocked_cookies as $blocked_cookie) {
            if (strpos($cookie_name, $blocked_cookie) === 0) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Check if the current route is a public cacheable page.
 */
function hacoled_page_cache_is_cacheable_request() {
    if (!hacoled_page_cache_can_run()) {
        return false;
    }

    if (is_404() || is_search() || is_feed() || is_trackback()) {
        return false;
    }

    // Never cache dynamic WooCommerce checkout/cart/account
    if (function_exists('is_cart') && is_cart()) return false;
    if (function_exists('is_checkout') && is_checkout()) return false;
    if (function_exists('is_account_page') && is_account_page()) return false;

    // Cache all public viewable pages: Home, Pages, Single posts/products, Archives & Taxonomies
    return (
        is_front_page()
        || is_home()
        || is_singular()
        || is_archive()
        || is_tax()
        || is_category()
        || is_tag()
        || is_page()
    );
}

/**
 * Drop ad/analytics tracking parameters from the cache key so visitors coming
 * from Google Ads, Facebook or Zalo links (utm_*, gclid, fbclid...) are served
 * the same cached page instead of forcing a 1-3s PHP render every time.
 * The parameters stay in the browser URL, so GA4 attribution is unaffected.
 */
function hacoled_page_cache_normalize_uri($uri) {
    $parts = explode('?', $uri, 2);
    if (count($parts) < 2 || $parts[1] === '') {
        return $parts[0];
    }
    $kept = [];
    foreach (explode('&', $parts[1]) as $pair) {
        $name = strtolower(urldecode(strtok($pair, '=')));
        if ($name === '' || strpos($name, 'utm_') === 0
            || in_array($name, ['gclid', 'gbraid', 'wbraid', 'gad_source', 'gad_campaignid', 'fbclid', 'msclkid', 'zarsrc', '_gl', 'srsltid', 'ttclid', 'mc_cid', 'mc_eid'], true)) {
            continue;
        }
        $kept[] = $pair;
    }
    return $kept ? $parts[0] . '?' . implode('&', $kept) : $parts[0];
}

/**
 * Generate a unique cache key based on URL, scheme and device type.
 */
function hacoled_page_cache_key() {
    $scheme = is_ssl() ? 'https' : 'http';
    $host   = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $uri    = hacoled_page_cache_normalize_uri((string) ($_SERVER['REQUEST_URI'] ?? '/'));
    $device = wp_is_mobile() ? 'mobile' : 'desktop';

    return HACOLED_PAGE_CACHE_GROUP . ':' . md5($scheme . '://' . $host . $uri . '|' . $device);
}

/**
 * File path on SSD for the cached HTML.
 */
function hacoled_page_cache_file_path() {
    $dir = WP_CONTENT_DIR . '/' . HACOLED_PAGE_CACHE_DIR;
    return $dir . '/' . str_replace(':', '-', hacoled_page_cache_key()) . '.html';
}

/**
 * Try to serve cached HTML instantly from disk, or instruct LiteSpeed Server.
 */
function hacoled_page_cache_try_serve() {
    if (!hacoled_page_cache_is_cacheable_request()) {
        return;
    }

    $file = hacoled_page_cache_file_path();

    // 1. Check if cached file exists on disk and is still fresh
    if (file_exists($file) && (time() - filemtime($file)) < HACOLED_PAGE_CACHE_TTL) {
        // Send LiteSpeed Server Cache Headers
        header('X-LiteSpeed-Cache-Control: no-cache'); // LSCache replays HTML without our Cache-Control, so .htaccess ExpiresDefault (1 month) leaks to browsers
        header('X-LiteSpeed-Tag: hacoled_page,hacoled_html');
        header('Cache-Control: public, max-age=3600, stale-while-revalidate=86400');
        header('X-HacoLED-Page-Cache: HIT (File)');

        // Stream file directly with 0ms memory overhead
        readfile($file);
        exit;
    }

    // 2. Cache MISS: Hook buffer to capture and store HTML
    header('X-LiteSpeed-Cache-Control: no-cache'); // LSCache replays HTML without our Cache-Control, so .htaccess ExpiresDefault (1 month) leaks to browsers
    header('X-LiteSpeed-Tag: hacoled_page,hacoled_html');
    header('Cache-Control: public, max-age=3600, stale-while-revalidate=86400');

    ob_start('hacoled_page_cache_store');
}
add_action('template_redirect', 'hacoled_page_cache_try_serve', 0);

/**
 * Light HTML minifier for cached pages: drops developer comments and collapses
 * whitespace (~18% smaller HTML). <script>, <style>, <pre> and <textarea>
 * blocks are left byte-for-byte untouched. Returns the input on any failure.
 */
function hacoled_page_cache_minify_html($html) {
    $parts = preg_split('#(<(script|style|pre|textarea)\b[^>]*>.*?</\2\s*>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return $html;
    }
    $out = '';
    $count = count($parts);
    for ($i = 0; $i < $count; $i++) {
        // preg_split yields: text, full protected block, tag name, text, ...
        if ($i % 3 === 1) {
            $out .= $parts[$i];
            continue;
        }
        if ($i % 3 === 2) {
            continue;
        }
        $chunk = preg_replace('/<!--(?!\s*\[|\s*<!|\s*noindex|\s*\/noindex).*?-->/s', '', $parts[$i]);
        // Keep one newline where a run had one: inline Alpine attributes (x-data,
        // x-init) may hold `//` comments that would swallow code on a single line.
        $chunk = is_string($chunk) ? preg_replace_callback('/\s{2,}/', static function ($m) {
            return strpbrk($m[0], "\r\n") !== false ? "\n" : ' ';
        }, $chunk) : null;
        if (!is_string($chunk)) {
            return $html;
        }
        $out .= $chunk;
    }
    return (strlen($out) > 0 && stripos($out, '</html>') !== false) ? $out : $html;
}

/**
 * Save rendered HTML to SSD cache file.
 */
function hacoled_page_cache_store($html) {
    if (!hacoled_page_cache_is_cacheable_request()) {
        return $html;
    }

    if (http_response_code() !== 200) {
        return $html;
    }

    if (!is_string($html) || stripos($html, '</html>') === false) {
        return $html;
    }

    $html = hacoled_page_cache_minify_html($html);

    // Ensure cache directory exists
    $cache_dir = WP_CONTENT_DIR . '/' . HACOLED_PAGE_CACHE_DIR;
    if (wp_mkdir_p($cache_dir) && is_writable($cache_dir)) {
        file_put_contents(hacoled_page_cache_file_path(), $html, LOCK_EX);
    }

    // Ensure LiteSpeed & Browser headers are emitted on fresh HTML output
    if (!headers_sent()) {
        header('X-LiteSpeed-Cache-Control: no-cache'); // LSCache replays HTML without our Cache-Control, so .htaccess ExpiresDefault (1 month) leaks to browsers
        header('X-LiteSpeed-Tag: hacoled_page,hacoled_html');
        header('Cache-Control: public, max-age=3600, stale-while-revalidate=86400');
    }

    return $html;
}

/**
 * Flush all cached files when content is updated.
 */
function hacoled_page_cache_flush() {
    $cache_dir = WP_CONTENT_DIR . '/' . HACOLED_PAGE_CACHE_DIR;
    if (is_dir($cache_dir)) {
        $files = glob($cache_dir . '/*.html');
        if (is_array($files)) {
            foreach ($files as $cache_file) {
                if (is_file($cache_file)) {
                    @unlink($cache_file);
                }
            }
        }
    }

    // Purge LiteSpeed Server Cache via header hook if on LiteSpeed
    if (!headers_sent()) {
        header('X-LiteSpeed-Purge: *');
    }
}

add_action('save_post', 'hacoled_page_cache_flush');
add_action('deleted_post', 'hacoled_page_cache_flush');
add_action('edited_terms', 'hacoled_page_cache_flush');
add_action('customize_save_after', 'hacoled_page_cache_flush');
add_action('switch_theme', 'hacoled_page_cache_flush');

/**
 * Deploys (WP Pusher) replace theme files but never trigger save_post, so the
 * file cache, the LiteSpeed server cache and the QUIC.cloud edge would keep
 * serving the previous HTML for days. WP Pusher re-extracts every file, so the
 * mtime of functions.php changes on each deploy: use it as a fingerprint and
 * purge everything once on the first PHP request after a deploy.
 * No LiteSpeed Cache plugin or QUIC.cloud account is needed: both LiteSpeed
 * and QUIC.cloud act on the X-LiteSpeed-Purge response header.
 */
function hacoled_page_cache_purge_on_deploy() {
    $fingerprint = (string) @filemtime(get_template_directory() . '/functions.php');
    if ($fingerprint === '') {
        return;
    }
    if (get_option('hacoled_deploy_fingerprint') !== $fingerprint) {
        update_option('hacoled_deploy_fingerprint', $fingerprint, true);
        update_option('hacoled_deploy_purge_until', time() + 120, true);
        hacoled_page_cache_flush();
        if (function_exists('hacoled_render_cache_flush')) {
            hacoled_render_cache_flush();
        }
    }
    // The first request after a deploy may reach the origin directly (WP-Cron
    // loopback, monitoring), so its purge header never passes QUIC.cloud. For
    // two minutes, every external request re-sends the purge on an uncacheable
    // response so at least one of them reaches the CDN edge.
    if (time() > (int) get_option('hacoled_deploy_purge_until', 0)) {
        return;
    }
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if ($remote === '' || in_array($remote, ['127.0.0.1', '::1', (string) ($_SERVER['SERVER_ADDR'] ?? '')], true)) {
        return;
    }
    $GLOBALS['hacoled_page_cache_purging'] = true;
    if (!headers_sent()) {
        header('X-LiteSpeed-Cache-Control: no-cache');
        header('Cache-Control: no-store, max-age=0');
        header('X-LiteSpeed-Purge: *');
    }
}
add_action('init', 'hacoled_page_cache_purge_on_deploy', 1);

/**
 * Manual purge for administrators: "Xoá cache trang" in the admin bar.
 */
function hacoled_page_cache_admin_bar($bar) {
    if (!current_user_can('manage_options')) {
        return;
    }
    $bar->add_node([
        'id'    => 'hacoled-purge-cache',
        'title' => 'Xoá cache trang',
        'href'  => wp_nonce_url(add_query_arg('hacoled_purge_cache', '1', admin_url('index.php')), 'hacoled_purge_cache'),
    ]);
}
add_action('admin_bar_menu', 'hacoled_page_cache_admin_bar', 100);

function hacoled_page_cache_handle_manual_purge() {
    if (empty($_GET['hacoled_purge_cache']) || !current_user_can('manage_options')) {
        return;
    }
    check_admin_referer('hacoled_purge_cache');
    hacoled_page_cache_flush();
    if (function_exists('hacoled_render_cache_flush')) {
        hacoled_render_cache_flush();
    }
    add_action('admin_notices', static function () {
        echo '<div class="notice notice-success is-dismissible"><p>Đã xoá cache trang (theme, LiteSpeed, QUIC.cloud).</p></div>';
    });
}
add_action('admin_init', 'hacoled_page_cache_handle_manual_purge');
