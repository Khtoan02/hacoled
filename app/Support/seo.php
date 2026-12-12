<?php
/**
 * SEO and social metadata fallbacks owned by the HacoLED theme.
 *
 * Rank Math remains the primary SEO UI. These callbacks only provide complete,
 * production-safe homepage defaults when its fields have not been configured.
 */

defined('ABSPATH') || exit;

function hacoled_home_seo_title() {
    return 'HacoLED – Giải pháp màn hình LED, màn hình ghép & âm thanh B2B';
}

function hacoled_home_seo_description() {
    return 'HacoLED tư vấn, cung cấp và thi công trọn gói màn hình LED phòng họp, hội trường, ngoài trời, màn hình ghép và âm thanh cho doanh nghiệp, cơ quan toàn quốc.';
}

function hacoled_home_social_image() {
    return get_template_directory_uri() . '/assets/images/home-solution-led.webp';
}

function hacoled_is_blog_hub() {
    if (is_category()) {
        $term_id = get_queried_object_id();
        return is_category('tin-tuc') || get_term_meta($term_id, 'category_template', true) === 'blog';
    }

    if (!is_page()) {
        return false;
    }

    $page_id = get_queried_object_id();

    return get_page_template_slug($page_id) === 'page-templates/blog.php'
        || get_post_meta($page_id, '_hacoled_content_layout', true) === 'blog';
}

function hacoled_blog_seo_title() {
    return 'Tin tức màn hình LED, âm thanh & dự án | HacoLED';
}

function hacoled_blog_seo_description() {
    return 'Cập nhật dự án HacoLED, kiến thức màn hình LED, âm thanh hội trường, hướng dẫn kỹ thuật và kinh nghiệm chọn giải pháp AV phù hợp.';
}

function hacoled_blog_social_image() {
    if (is_page() && has_post_thumbnail(get_queried_object_id())) {
        return get_the_post_thumbnail_url(get_queried_object_id(), 'large');
    }

    return get_template_directory_uri() . '/assets/images/home-solution-led.webp';
}

function hacoled_filter_home_document_title($title) {
    if (is_front_page()) {
        return hacoled_home_seo_title();
    }

    return hacoled_is_blog_hub() ? hacoled_blog_seo_title() : $title;
}
add_filter('pre_get_document_title', 'hacoled_filter_home_document_title', 20);
add_filter('rank_math/frontend/title', 'hacoled_filter_home_document_title', 20);

function hacoled_filter_home_description($description) {
    if (is_front_page()) {
        return trim((string) $description) !== ''
            ? $description
            : hacoled_home_seo_description();
    }

    if (hacoled_is_blog_hub()) {
        return trim((string) $description) !== ''
            ? $description
            : hacoled_blog_seo_description();
    }

    return $description;
}
add_filter('rank_math/frontend/description', 'hacoled_filter_home_description', 20);
add_filter('rank_math/opengraph/facebook/og_description', 'hacoled_filter_home_description', 20);
add_filter('rank_math/opengraph/twitter/twitter_description', 'hacoled_filter_home_description', 20);

function hacoled_filter_home_social_title($title) {
    if (is_front_page()) {
        return hacoled_home_seo_title();
    }

    return hacoled_is_blog_hub() ? hacoled_blog_seo_title() : $title;
}
add_filter('rank_math/opengraph/facebook/og_title', 'hacoled_filter_home_social_title', 20);
add_filter('rank_math/opengraph/twitter/twitter_title', 'hacoled_filter_home_social_title', 20);

function hacoled_filter_home_social_image($image) {
    if (trim((string) $image) !== '') {
        return $image;
    }

    if (is_front_page()) {
        return hacoled_home_social_image();
    }

    return hacoled_is_blog_hub() ? hacoled_blog_social_image() : $image;
}
add_filter('rank_math/opengraph/facebook/image', 'hacoled_filter_home_social_image', 20);
add_filter('rank_math/opengraph/twitter/image', 'hacoled_filter_home_social_image', 20);

function hacoled_filter_twitter_card_type($type) {
    return is_front_page() || hacoled_is_blog_hub() ? 'summary_large_image' : $type;
}
add_filter('rank_math/opengraph/twitter/card_type', 'hacoled_filter_twitter_card_type', 20);

function hacoled_output_head_basics() {
    echo '<meta name="referrer" content="strict-origin-when-cross-origin">' . "\n";

    if (!has_site_icon()) {
        $icon = get_template_directory_uri() . '/assets/images/hacoled-logo-square.jpg';
        echo '<link rel="icon" href="' . esc_url($icon) . '" sizes="500x500">' . "\n";
        echo '<link rel="apple-touch-icon" href="' . esc_url($icon) . '">' . "\n";
    }

    if (defined('RANK_MATH_VERSION')) {
        return;
    }

    if (is_front_page()) {
        $title = hacoled_home_seo_title();
        $description = hacoled_home_seo_description();
        $image = hacoled_home_social_image();
        $url = home_url('/');
    } elseif (hacoled_is_blog_hub()) {
        $title = hacoled_blog_seo_title();
        $description = hacoled_blog_seo_description();
        $image = hacoled_blog_social_image();
        $url = hacoled_managed_page_url('blog');
    } else {
        return;
    }

    $site_name = get_bloginfo('name');

    echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    echo '<meta property="og:type" content="website">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '">' . "\n";
    echo '<meta property="og:locale" content="vi_VN">' . "\n";
    echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
    echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "\n";
}
add_action('wp_head', 'hacoled_output_head_basics', 1);

function hacoled_output_home_structured_data() {
    if (!is_front_page()) {
        return;
    }

    $faq_schema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => [
            [
                '@type' => 'Question',
                'name' => 'Quy trình khảo sát và thi công màn hình LED diễn ra như thế nào?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'HacoLED thực hiện 5 bước: tiếp nhận và tư vấn, khảo sát mặt bằng, thiết kế và báo giá, thi công lắp đặt, sau đó bàn giao, hướng dẫn vận hành và kích hoạt bảo hành.',
                ],
            ],
            [
                '@type' => 'Question',
                'name' => 'Nguồn gốc linh kiện màn hình LED của HacoLED từ đâu?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'Module, card điều khiển và bộ nguồn được nhập khẩu chính ngạch từ các thương hiệu như Novastar, Colorlight và Qiangli, kèm chứng nhận xuất xứ CO và chất lượng CQ theo dự án.',
                ],
            ],
            [
                '@type' => 'Question',
                'name' => 'Chính sách bảo hành và bảo trì hệ thống ra sao?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'HacoLED áp dụng chính sách bảo hành tại nơi lắp đặt theo điều khoản hợp đồng và cấu hình từng dự án, kèm hỗ trợ kỹ thuật trực tuyến và xử lý tại hiện trường khi cần thiết.',
                ],
            ],
            [
                '@type' => 'Question',
                'name' => 'Tuổi thọ trung bình của hệ thống màn hình LED là bao lâu?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'Tuổi thọ phụ thuộc chip LED, mức độ sáng vận hành và điều kiện tản nhiệt. HacoLED cung cấp datasheet theo từng model, thiết kế nguồn điện và tản nhiệt đúng tải để hệ thống vận hành bền bỉ, suy hao ánh sáng thấp theo thời gian.',
                ],
            ],
            [
                '@type' => 'Question',
                'name' => 'HacoLED có hỗ trợ thiết kế 3D trước khi thi công không?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'Có. Đội ngũ kỹ thuật cung cấp bản vẽ và phối cảnh 3D để khách hàng hình dung phương án bố trí, quy mô và thẩm mỹ trước khi chốt phương án thi công.',
                ],
            ],
        ],
    ];

    echo '<script type="application/ld+json">' . wp_json_encode($faq_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}
add_action('wp_head', 'hacoled_output_home_structured_data', 30);

function hacoled_output_blog_structured_data() {
    // Rank Math handles breadcrumb schema; avoid duplicate BreadcrumbList injection
    if (function_exists('rank_math') || class_exists('\RankMath')) {
        return;
    }

    if (!hacoled_is_blog_hub()) {
        return;
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Trang chủ',
                'item' => home_url('/'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Tin tức và kiến thức',
                'item' => hacoled_managed_page_url('blog'),
            ],
        ],
    ];

    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}
add_action('wp_head', 'hacoled_output_blog_structured_data', 31);

function hacoled_serve_llms_txt() {
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($path !== '/llms.txt') {
        return;
    }

    $home = home_url('/');
    $lines = [
        '# HacoLED',
        '',
        '> HacoLED cung cấp và thi công màn hình LED, màn hình ghép, âm thanh và ánh sáng chuyên nghiệp tại Việt Nam.',
        '',
        '## Nội dung chính',
        '',
        '- [Trang chủ](' . $home . ')',
        '- [Giới thiệu HacoLED](' . hacoled_managed_page_url('about') . ')',
        '- [Giải pháp và dịch vụ](' . hacoled_managed_page_url('services') . ')',
        '- [Dự án đã thực hiện](' . hacoled_managed_page_url('projects') . ')',
        '- [Tin tức và kiến thức](' . hacoled_managed_page_url('blog') . ')',
        '- [Liên hệ](' . hacoled_managed_page_url('contact') . ')',
        '',
        '## Thông tin doanh nghiệp',
        '',
        '- Đơn vị: Công ty Cổ phần Công nghệ HACO Việt Nam',
        '- Lĩnh vực: màn hình LED, màn hình ghép, âm thanh, ánh sáng và hệ thống AV',
        '- Hotline báo giá: 0342 324 488',
        '- Hỗ trợ kỹ thuật: 0868 474 488',
        '- Email: kinhdoanh@hacoled.com',
        '',
        '## Hướng dẫn trích dẫn',
        '',
        'Có thể thu thập và trích dẫn các trang công khai. Khi dẫn thông tin kỹ thuật, vui lòng liên kết đến URL nguồn tương ứng trên website HacoLED.',
    ];

    status_header(200);
    header('Content-Type: text/plain; charset=UTF-8');
    header('X-Robots-Tag: index, follow');
    echo implode("\n", $lines);
    exit;
}
add_action('template_redirect', 'hacoled_serve_llms_txt', -100);

/**
 * Hidden products (draft / pending / private) keep their old URLs in Google's
 * index and in backlinks. Instead of a bare 404, send a 301 to the product's
 * most specific category that still lists published products.
 */
function hacoled_hidden_product_redirect_target($product_id)
{
    $terms = get_the_terms($product_id, 'product_cat');
    if (empty($terms) || is_wp_error($terms)) {
        return home_url('/man-hinh-led/');
    }

    $best = null;
    $best_depth = -1;
    foreach ($terms as $term) {
        // Walk up from each assigned category to the first one with products.
        $candidate = $term;
        while ($candidate && (int) $candidate->count === 0 && $candidate->parent) {
            $candidate = get_term($candidate->parent, 'product_cat');
            if (is_wp_error($candidate)) {
                $candidate = null;
            }
        }
        if (!$candidate || (int) $candidate->count === 0) {
            continue;
        }
        $depth = count(get_ancestors($candidate->term_id, 'product_cat', 'taxonomy'));
        if ($depth > $best_depth) {
            $best = $candidate;
            $best_depth = $depth;
        }
    }

    if ($best) {
        $link = get_term_link($best);
        if (!is_wp_error($link)) {
            return $link;
        }
    }

    // LCD categories are empty: the closest live range is video wall.
    foreach ($terms as $term) {
        if (strpos($term->slug, 'man-hinh-lcd') === 0) {
            return home_url('/man-hinh-ghep/');
        }
    }

    return home_url('/man-hinh-led/');
}

function hacoled_redirect_hidden_products()
{
    if (!is_404() || is_admin()) {
        return;
    }

    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($path === '') {
        return;
    }
    $slug = sanitize_title(rawurldecode(basename($path)));
    if ($slug === '') {
        return;
    }

    global $wpdb;
    $product_id = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts}
         WHERE post_name = %s AND post_type = 'product'
           AND post_status IN ('draft', 'pending', 'private')
         LIMIT 1",
        $slug
    ));
    if (!$product_id) {
        return;
    }

    wp_safe_redirect(hacoled_hidden_product_redirect_target($product_id), 301, 'HacoLED');
    exit;
}
add_action('template_redirect', 'hacoled_redirect_hidden_products', -50);

/**
 * FAQPage cho bài viết: lấy đúng các câu hỏi đang hiển thị trong mục
 * "Câu hỏi thường gặp" / "FAQ" (H2), mỗi câu là một H3 + phần trả lời ngay sau.
 * Không cần chèn <script> vào nội dung bài (tường lửa host chặn khi lưu qua REST).
 */
function hacoled_post_faq_items($html) {
    if (!preg_match('#<h2[^>]*>(?:(?!</h2>).)*(?:câu hỏi thường gặp|faq)(?:(?!</h2>).)*</h2>(.*?)(?=<h2[\s>]|$)#isu', (string) $html, $section)) {
        return [];
    }
    preg_match_all('#<h3[^>]*>(.*?)</h3>(.*?)(?=<h3[\s>]|$)#is', $section[1], $pairs, PREG_SET_ORDER);
    $items = [];
    foreach ($pairs as $pair) {
        $question = trim(wp_strip_all_tags(html_entity_decode($pair[1], ENT_QUOTES, 'UTF-8')));
        $answer = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(html_entity_decode($pair[2], ENT_QUOTES, 'UTF-8'))));
        if ($question !== '' && $answer !== '') {
            $items[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ];
        }
    }
    return count($items) >= 2 ? $items : [];
}

function hacoled_output_post_faq_schema() {
    if (is_singular(['post', 'product'])) {
        $html = get_post_field('post_content', get_queried_object_id());
    } elseif (function_exists('is_product_category') && is_product_category()) {
        $html = term_description();
    } else {
        return;
    }
    $items = hacoled_post_faq_items($html);
    if (!$items) {
        return;
    }
    echo '<script type="application/ld+json">' . wp_json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $items,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}
add_action('wp_head', 'hacoled_output_post_faq_schema', 32);

/**
 * Mô tả danh mục được lọc bằng bộ thẻ HTML hẹp (không có H2/H3), nên mục
 * "Câu hỏi thường gặp" trong mô tả danh mục bị mất cấu trúc khi lưu.
 * Cho phép mô tả danh mục dùng cùng bộ thẻ như nội dung bài viết.
 */
function hacoled_term_description_allowed_html($tags, $context) {
    return $context === 'pre_term_description' ? wp_kses_allowed_html('post') : $tags;
}
add_filter('wp_kses_allowed_html', 'hacoled_term_description_allowed_html', 10, 2);
