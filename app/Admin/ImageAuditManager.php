<?php
namespace HacoLED\Theme\Admin;

defined('ABSPATH') || exit;

/**
 * HacoLED Image Audit & Auto-Fix Manager.
 * Scans all posts, projects, products, pages, and custom post types in AJAX batches
 * to find missing featured images, missing physical files on disk, broken inline <img>,
 * broken WooCommerce gallery images, and oversized images (>300KB).
 * Automatically detects existing replacement files (.avif/.webp/stripped subsize) on disk
 * and provides safe one-click batch auto-fix.
 */
class ImageAuditManager {
    const MENU_SLUG    = 'hacoled-image-audit';
    const NONCE_ACTION = 'hacoled_image_audit_nonce';

    public function register() {
        add_action('admin_menu', [$this, 'addMenuPages'], 20);
        add_action('wp_ajax_hacoled_image_audit_init', [$this, 'handleAjaxInit']);
        add_action('wp_ajax_hacoled_image_audit_batch', [$this, 'handleAjaxBatch']);
        add_action('wp_ajax_hacoled_image_audit_fix_batch', [$this, 'handleAjaxFixBatch']);
    }

    public function addMenuPages() {
        add_submenu_page(
            SiteHealthSpeedManager::MENU_SLUG,
            __('Quét Ảnh Lỗi & Thiếu Ảnh', 'hacoled'),
            __('🖼️ Quét Ảnh Lỗi / Thiếu', 'hacoled'),
            'edit_posts',
            self::MENU_SLUG,
            [$this, 'renderPage']
        );
    }

    /**
     * Return scannable public post types (excluding attachment).
     */
    private function getScannablePostTypes(): array {
        $types = get_post_types(['public' => true], 'objects');
        unset($types['attachment']);
        $result = [];
        foreach ($types as $slug => $obj) {
            $result[$slug] = $obj->labels->singular_name ?: $obj->label;
        }
        return $result;
    }

    /**
     * Try to locate an existing replacement file on disk in the same directory
     * (e.g., .jpg -> .avif/.webp, or -1024x768.jpg -> .avif/.jpg, or -scaled variants).
     */
    private function findReplacementFile(string $missing_abs_path): ?string {
        $dir = dirname($missing_abs_path);
        if (!is_dir($dir)) {
            return null;
        }

        $info = pathinfo($missing_abs_path);
        $stem = $info['filename'] ?? '';
        if ($stem === '') {
            return null;
        }

        $stems = [$stem];

        // Strip WordPress subsize suffix e.g. -1024x768 or -300x300
        $no_subsize = preg_replace('/-\d+x\d+$/', '', $stem);
        if ($no_subsize && $no_subsize !== $stem) {
            $stems[] = $no_subsize;
        }

        // Strip -scaled suffix
        $no_scaled = preg_replace('/-scaled$/', '', $no_subsize ?: $stem);
        if ($no_scaled && !in_array($no_scaled, $stems, true)) {
            $stems[] = $no_scaled;
        }

        // Also try adding -scaled to base stem
        $with_scaled = ($no_scaled ?: $stem) . '-scaled';
        if (!in_array($with_scaled, $stems, true)) {
            $stems[] = $with_scaled;
        }

        $exts = ['avif', 'webp', 'jpg', 'jpeg', 'png'];

        foreach ($stems as $candidate_stem) {
            foreach ($exts as $ext) {
                $candidate = $dir . '/' . $candidate_stem . '.' . $ext;
                if ($candidate !== $missing_abs_path && file_exists($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Map file extension to WordPress MIME type.
     */
    private function mimeFromExtension(string $path): string {
        $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $map = [
            'avif' => 'image/avif',
            'webp' => 'image/webp',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
        ];
        return $map[$ext] ?? 'image/jpeg';
    }

    /**
     * Step 1: Return list of post IDs to scan.
     */
    public function handleAjaxInit() {
        check_ajax_referer(self::NONCE_ACTION, 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'Không có quyền thực hiện.'], 403);
        }

        $allowed   = array_keys($this->getScannablePostTypes());
        $requested = isset($_POST['post_types']) && is_array($_POST['post_types'])
            ? array_values(array_intersect(array_map('sanitize_key', $_POST['post_types']), $allowed))
            : $allowed;

        if (empty($requested)) {
            $requested = $allowed;
        }

        $include_drafts = !empty($_POST['include_drafts']);
        $statuses       = $include_drafts ? ['publish', 'draft', 'pending', 'future', 'private'] : ['publish'];

        $ids = get_posts([
            'post_type'              => $requested,
            'post_status'            => $statuses,
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'orderby'                => 'ID',
            'order'                  => 'DESC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);

        wp_send_json_success([
            'ids'   => array_map('intval', $ids),
            'total' => count($ids),
        ]);
    }

    /**
     * Step 2: Scan a batch of post IDs and return any issues + auto-fix availability.
     */
    public function handleAjaxBatch() {
        check_ajax_referer(self::NONCE_ACTION, 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'Không có quyền thực hiện.'], 403);
        }

        $ids = isset($_POST['ids']) && is_array($_POST['ids'])
            ? array_values(array_filter(array_map('intval', $_POST['ids'])))
            : [];

        $heavy_kb    = isset($_POST['heavy_kb']) ? max(50, intval($_POST['heavy_kb'])) : 300;
        $heavy_bytes = $heavy_kb * 1024;

        if (empty($ids)) {
            wp_send_json_success(['items' => [], 'scanned' => 0]);
        }

        $upload_dir  = wp_upload_dir();
        $base_url    = rtrim((string) ($upload_dir['baseurl'] ?? ''), '/');
        $base_dir    = rtrim((string) ($upload_dir['basedir'] ?? ''), '/');
        $site_host   = wp_parse_url(home_url(), PHP_URL_HOST);
        $type_labels = $this->getScannablePostTypes();

        $posts = get_posts([
            'post_type'              => 'any',
            'post_status'            => 'any',
            'post__in'               => $ids,
            'posts_per_page'         => count($ids),
            'orderby'                => 'post__in',
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
        ]);

        $items = [];

        foreach ($posts as $post) {
            $post_id   = (int) $post->ID;
            $post_type = (string) $post->post_type;
            $group     = $this->resolveGroupLabel($post, $type_labels);
            $issues    = [];
            $fixable   = 0;

            // 1. Check Featured Image (_thumbnail_id)
            $thumb_id = (int) get_post_thumbnail_id($post_id);
            if ($thumb_id <= 0) {
                $issues[] = [
                    'code'    => 'missing_featured',
                    'label'   => 'Thiếu ảnh đại diện',
                    'detail'  => 'Chưa gắn Featured Image',
                    'fixable' => false,
                ];
            } else {
                $attached_file = get_attached_file($thumb_id);
                if (!$attached_file || !file_exists($attached_file)) {
                    $replacement = $attached_file ? $this->findReplacementFile($attached_file) : null;
                    if ($replacement) {
                        $fixable++;
                    }
                    $issues[] = [
                        'code'    => 'broken_featured',
                        'label'   => $replacement ? 'Ảnh đại diện lệch đuôi (tự sửa được)' : 'Ảnh đại diện mất file',
                        'detail'  => $replacement
                            ? basename($attached_file) . ' → ' . basename($replacement)
                            : 'Attachment #' . $thumb_id . ' không tồn tại trên ổ đĩa (' . ($attached_file ? basename($attached_file) : 'trống') . ')',
                        'fixable' => (bool) $replacement,
                    ];
                } else {
                    $size = @filesize($attached_file);
                    if ($size && $size > $heavy_bytes) {
                        $issues[] = [
                            'code'    => 'heavy_img',
                            'label'   => 'Ảnh đại diện nặng',
                            'detail'  => basename($attached_file) . ' (' . round($size / 1024) . ' KB)',
                            'fixable' => false,
                        ];
                    }
                }
            }

            // 2. Check WooCommerce Product Gallery (_product_image_gallery)
            if ($post_type === 'product') {
                $gallery_raw = (string) get_post_meta($post_id, '_product_image_gallery', true);
                if ($gallery_raw !== '') {
                    $gallery_ids = array_filter(array_map('intval', explode(',', $gallery_raw)));
                    $broken_gal  = [];
                    $fixable_gal = 0;
                    foreach ($gallery_ids as $gid) {
                        $gfile = get_attached_file($gid);
                        if (!$gfile || !file_exists($gfile)) {
                            $rep = $gfile ? $this->findReplacementFile($gfile) : null;
                            if ($rep) {
                                $fixable_gal++;
                            }
                            $broken_gal[] = '#' . $gid . ($rep ? '→' . basename($rep) : '');
                        }
                    }
                    if (!empty($broken_gal)) {
                        $fixable += $fixable_gal;
                        $issues[] = [
                            'code'    => 'broken_gallery',
                            'label'   => $fixable_gal > 0 ? 'Ảnh gallery SP lỗi (tự sửa ' . $fixable_gal . ')' : 'Ảnh thư viện SP lỗi',
                            'detail'  => 'Mất file ở ' . count($broken_gal) . ' ảnh gallery: ' . implode(', ', array_slice($broken_gal, 0, 4)),
                            'fixable' => $fixable_gal > 0,
                        ];
                    }
                }
            }

            // 3. Check Inline <img> tags in post_content and post_excerpt
            $html = (string) $post->post_content . "\n" . (string) $post->post_excerpt;
            if (stripos($html, '<img') !== false) {
                $inline_res = $this->auditInlineImages($html, $base_url, $base_dir, (string) $site_host, $heavy_bytes);
                foreach ($inline_res['issues'] as $img_issue) {
                    $issues[] = $img_issue;
                }
                $fixable += $inline_res['fixable_count'];
            }

            if (!empty($issues)) {
                $items[] = [
                    'id'        => $post_id,
                    'title'     => html_entity_decode(get_the_title($post_id) ?: '(Không tiêu đề)', ENT_QUOTES, 'UTF-8'),
                    'post_type' => $post_type,
                    'group'     => $group,
                    'status'    => $post->post_status,
                    'permalink' => get_permalink($post_id),
                    'edit_url'  => get_edit_post_link($post_id, 'raw'),
                    'fixable'   => $fixable,
                    'issues'    => $issues,
                ];
            }
        }

        wp_send_json_success([
            'items'   => $items,
            'scanned' => count($posts),
        ]);
    }

    /**
     * Step 3: Auto-fix a batch of post IDs where verified replacement files exist on disk.
     */
    public function handleAjaxFixBatch() {
        check_ajax_referer(self::NONCE_ACTION, 'nonce');
        if (!current_user_can('edit_others_posts')) {
            wp_send_json_error(['message' => 'Bạn cần quyền Editor/Admin để tự động sửa hàng loạt.'], 403);
        }

        global $wpdb;

        $ids = isset($_POST['ids']) && is_array($_POST['ids'])
            ? array_values(array_filter(array_map('intval', $_POST['ids'])))
            : [];

        if (empty($ids)) {
            wp_send_json_success(['posts_fixed' => 0, 'links_fixed' => 0, 'thumbs_fixed' => 0]);
        }

        $upload_dir    = wp_upload_dir();
        $base_url      = rtrim((string) ($upload_dir['baseurl'] ?? ''), '/');
        $base_dir      = rtrim((string) ($upload_dir['basedir'] ?? ''), '/');
        $base_url_path = (string) wp_parse_url($base_url, PHP_URL_PATH);
        $site_host     = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));

        $posts = get_posts([
            'post_type'      => 'any',
            'post_status'    => 'any',
            'post__in'       => $ids,
            'posts_per_page' => count($ids),
            'orderby'        => 'post__in',
            'no_found_rows'  => true,
        ]);

        $posts_fixed  = 0;
        $links_fixed  = 0;
        $thumbs_fixed = 0;

        foreach ($posts as $post) {
            $post_id      = (int) $post->ID;
            $post_changed = false;

            // A. Fix Featured Image attachment metadata if replacement exists
            $thumb_id = (int) get_post_thumbnail_id($post_id);
            if ($thumb_id > 0 && $this->fixAttachmentFile($thumb_id, $base_dir)) {
                $thumbs_fixed++;
                $post_changed = true;
            }

            // B. Fix WooCommerce Gallery attachments
            if ($post->post_type === 'product') {
                $gallery_raw = (string) get_post_meta($post_id, '_product_image_gallery', true);
                if ($gallery_raw !== '') {
                    foreach (array_filter(array_map('intval', explode(',', $gallery_raw))) as $gid) {
                        if ($this->fixAttachmentFile($gid, $base_dir)) {
                            $thumbs_fixed++;
                            $post_changed = true;
                        }
                    }
                }
            }

            // C. Fix Inline URLs in post_content and post_excerpt
            $new_content = $this->replaceBrokenUrlsInHtml((string) $post->post_content, $base_url, $base_dir, $base_url_path, $site_host, $c_count);
            $new_excerpt = $this->replaceBrokenUrlsInHtml((string) $post->post_excerpt, $base_url, $base_dir, $base_url_path, $site_host, $e_count);

            if ($c_count > 0 || $e_count > 0) {
                $wpdb->update(
                    $wpdb->posts,
                    [
                        'post_content' => $new_content,
                        'post_excerpt' => $new_excerpt,
                    ],
                    ['ID' => $post_id],
                    ['%s', '%s'],
                    ['%d']
                );
                clean_post_cache($post_id);
                $links_fixed += ($c_count + $e_count);
                $post_changed = true;
            }

            if ($post_changed) {
                $posts_fixed++;
            }
        }

        wp_send_json_success([
            'posts_fixed'  => $posts_fixed,
            'links_fixed'  => $links_fixed,
            'thumbs_fixed' => $thumbs_fixed,
        ]);
    }

    /**
     * Repair an attachment's _wp_attached_file and MIME type if a verified replacement exists on disk.
     */
    private function fixAttachmentFile(int $attachment_id, string $base_dir): bool {
        $attached_file = get_attached_file($attachment_id);
        if (!$attached_file || file_exists($attached_file)) {
            return false;
        }

        $replacement = $this->findReplacementFile($attached_file);
        if (!$replacement || strpos($replacement, $base_dir . '/') !== 0) {
            return false;
        }

        $new_rel  = ltrim(substr($replacement, strlen($base_dir)), '/');
        $new_mime = $this->mimeFromExtension($replacement);

        update_post_meta($attachment_id, '_wp_attached_file', $new_rel);

        $meta = wp_get_attachment_metadata($attachment_id);
        if (is_array($meta)) {
            $meta['file'] = $new_rel;
            wp_update_attachment_metadata($attachment_id, $meta);
        }

        wp_update_post([
            'ID'             => $attachment_id,
            'post_mime_type' => $new_mime,
        ]);

        clean_post_cache($attachment_id);
        return true;
    }

    /**
     * Replace broken local upload image URLs inside HTML with verified replacement URLs on disk.
     */
    private function replaceBrokenUrlsInHtml(
        string $html,
        string $base_url,
        string $base_dir,
        string $base_url_path,
        string $site_host,
        &$fixed_count = 0
    ): string {
        $fixed_count = 0;
        if ($html === '' || stripos($html, 'uploads/') === false) {
            return $html;
        }

        $pattern = '#https?://[^\s"\'<>]+/wp-content/uploads/[^\s"\'<>]+\.(?:jpe?g|png|gif|webp|avif)#i';

        return (string) preg_replace_callback($pattern, function ($m) use ($base_url, $base_dir, $base_url_path, $site_host, &$fixed_count) {
            $url    = $m[0];
            $parsed = wp_parse_url($url);
            $host   = strtolower((string) ($parsed['host'] ?? ''));
            $path   = rawurldecode((string) ($parsed['path'] ?? ''));

            if ($host !== $site_host && strpos($host, 'hacoled.com') === false) {
                return $url;
            }
            if ($base_url_path === '' || strpos($path, $base_url_path . '/') !== 0) {
                return $url;
            }

            $rel  = substr($path, strlen($base_url_path));
            $file = $base_dir . $rel;
            if (file_exists($file)) {
                return $url;
            }

            $replacement = $this->findReplacementFile($file);
            if (!$replacement || strpos($replacement, $base_dir . '/') !== 0) {
                return $url;
            }

            $new_rel = substr($replacement, strlen($base_dir));
            $fixed_count++;
            return $base_url . $new_rel;
        }, $html);
    }

    /**
     * Distinguish "Dự án" posts from regular "Bài viết" using categories.
     */
    private function resolveGroupLabel(\WP_Post $post, array $type_labels): string {
        if ($post->post_type === 'post') {
            $cats = get_the_category($post->ID);
            if (!empty($cats) && !is_wp_error($cats)) {
                foreach ($cats as $cat) {
                    $slug = strtolower((string) $cat->slug);
                    $name = mb_strtolower((string) $cat->name, 'UTF-8');
                    if (
                        strpos($slug, 'du-an') !== false ||
                        strpos($slug, 'cong-trinh') !== false ||
                        strpos($name, 'dự án') !== false ||
                        strpos($name, 'công trình') !== false
                    ) {
                        return 'Dự án';
                    }
                }
            }
            return 'Bài viết';
        }
        if ($post->post_type === 'product') {
            return 'Sản phẩm';
        }
        if ($post->post_type === 'page') {
            return 'Trang';
        }
        return $type_labels[$post->post_type] ?? $post->post_type;
    }

    /**
     * Audit all <img src="..."> tags in post HTML against local uploads disk.
     */
    private function auditInlineImages(
        string $html,
        string $base_url,
        string $base_dir,
        string $site_host,
        int $heavy_bytes
    ): array {
        $issues        = [];
        $fixable_count = 0;

        if (!preg_match_all('/<img\b[^>]*>/i', $html, $matches)) {
            return ['issues' => $issues, 'fixable_count' => 0];
        }

        $broken_unfixable = [];
        $broken_fixable   = [];
        $empty_src        = 0;
        $external_stock   = [];
        $heavy_local      = [];

        $base_url_path = (string) wp_parse_url($base_url, PHP_URL_PATH);

        foreach ($matches[0] as $img_tag) {
            $src = '';
            if (preg_match('/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $img_tag, $m)) {
                $src = trim($m[1] !== '' ? $m[1] : ($m[2] !== '' ? $m[2] : ($m[3] ?? '')));
            }

            if ($src === '' || $src === '#' || stripos($src, 'data:image') === 0) {
                if ($src === '' || $src === '#') {
                    $empty_src++;
                }
                continue;
            }

            $parsed = wp_parse_url($src);
            $host   = strtolower((string) ($parsed['host'] ?? ''));
            $path   = rawurldecode((string) ($parsed['path'] ?? ''));

            if ($host !== '' && $host !== strtolower($site_host) && strpos($host, 'hacoled.com') === false) {
                if (preg_match('/(unsplash\.com|pexels\.com|placeholder\.com|via\.placeholder|picsum\.photos|localhost|127\.0\.0\.1)/i', $host)) {
                    $external_stock[] = $src;
                }
                continue;
            }

            if ($base_url_path !== '' && strpos($path, $base_url_path . '/') === 0) {
                $rel  = substr($path, strlen($base_url_path));
                $file = $base_dir . $rel;
                if (!file_exists($file)) {
                    $rep = $this->findReplacementFile($file);
                    if ($rep) {
                        $broken_fixable[] = basename($rel) . ' → ' . basename($rep);
                    } else {
                        $broken_unfixable[] = basename($rel);
                    }
                } else {
                    $size = @filesize($file);
                    if ($size && $size > $heavy_bytes) {
                        $heavy_local[] = basename($rel) . ' (' . round($size / 1024) . ' KB)';
                    }
                }
            }
        }

        if ($empty_src > 0) {
            $issues[] = [
                'code'    => 'broken_content_img',
                'label'   => 'Ảnh nội dung rỗng src',
                'detail'  => $empty_src . ' thẻ <img> không có đường dẫn ảnh',
                'fixable' => false,
            ];
        }

        if (!empty($broken_fixable)) {
            $broken_fixable = array_values(array_unique($broken_fixable));
            $fixable_count += count($broken_fixable);
            $issues[] = [
                'code'    => 'broken_content_img',
                'label'   => 'Ảnh nội dung lệch đuôi (tự sửa được)',
                'detail'  => count($broken_fixable) . ' ảnh: ' . implode(', ', array_slice($broken_fixable, 0, 3)) . (count($broken_fixable) > 3 ? '…' : ''),
                'fixable' => true,
            ];
        }

        if (!empty($broken_unfixable)) {
            $broken_unfixable = array_values(array_unique($broken_unfixable));
            $issues[] = [
                'code'    => 'broken_content_img',
                'label'   => 'Ảnh nội dung mất hẳn file',
                'detail'  => count($broken_unfixable) . ' ảnh: ' . implode(', ', array_slice($broken_unfixable, 0, 4)) . (count($broken_unfixable) > 4 ? '…' : ''),
                'fixable' => false,
            ];
        }

        if (!empty($external_stock)) {
            $issues[] = [
                'code'    => 'external_stock_img',
                'label'   => 'Ảnh ngoài / stock / localhost',
                'detail'  => count($external_stock) . ' ảnh: ' . implode(', ', array_slice($external_stock, 0, 2)),
                'fixable' => false,
            ];
        }

        if (!empty($heavy_local)) {
            $heavy_local = array_values(array_unique($heavy_local));
            $issues[] = [
                'code'    => 'heavy_img',
                'label'   => 'Ảnh nội dung nặng',
                'detail'  => count($heavy_local) . ' ảnh: ' . implode(', ', array_slice($heavy_local, 0, 3)) . (count($heavy_local) > 3 ? '…' : ''),
                'fixable' => false,
            ];
        }

        return ['issues' => $issues, 'fixable_count' => $fixable_count];
    }

    public function renderPage() {
        $post_types = $this->getScannablePostTypes();
        $nonce      = wp_create_nonce(self::NONCE_ACTION);
        ?>
        <div class="wrap hacoled-ia-wrap">
            <h1>🖼️ Quét Ảnh Lỗi, Thiếu Ảnh &amp; Tự Động Khớp File AVIF</h1>
            <p class="description">
                Quét toàn bộ <strong>Bài viết, Dự án, Sản phẩm, Trang, Tuyển dụng</strong> trực tiếp trên ổ đĩa hosting.
                Tự động phát hiện các ảnh bị lệch đuôi (<code>.jpg/.png</code> hoặc <code>-1024x768</code>) có sẵn file <code>.avif/.webp</code> tương ứng trên đĩa để sửa hàng loạt chỉ với 1 nút bấm.
            </p>

            <div class="hacoled-ia-panel">
                <div class="hacoled-ia-controls">
                    <div class="hacoled-ia-group">
                        <strong>Loại nội dung quét:</strong>
                        <?php foreach ($post_types as $slug => $label) : ?>
                            <label class="hacoled-ia-check">
                                <input type="checkbox" class="ia-post-type" value="<?php echo esc_attr($slug); ?>" checked>
                                <?php echo esc_html($label); ?> (<code><?php echo esc_html($slug); ?></code>)
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="hacoled-ia-group">
                        <label class="hacoled-ia-check">
                            <input type="checkbox" id="ia-include-drafts"> Bao gồm cả bản nháp / chờ duyệt
                        </label>
                        <label class="hacoled-ia-check">
                            Cảnh báo ảnh nặng trên:
                            <input type="number" id="ia-heavy-kb" value="300" min="50" max="5000" step="50" style="width:80px;"> KB
                        </label>
                    </div>
                    <div class="hacoled-ia-actions">
                        <button type="button" id="ia-start-btn" class="button button-primary button-large">▶ Bắt đầu Quét Toàn Site</button>
                        <button type="button" id="ia-stop-btn" class="button button-secondary button-large" disabled>⏹ Dừng</button>
                        <button type="button" id="ia-autofix-btn" class="button button-large ia-btn-fix" disabled>🔧 Tự động Sửa Ảnh Lệch Đuôi (0)</button>
                        <button type="button" id="ia-copy-links-btn" class="button button-large" disabled>📋 Copy Danh sách Link</button>
                        <button type="button" id="ia-export-csv-btn" class="button button-large" disabled>⬇ Xuất CSV (Excel)</button>
                    </div>
                </div>

                <div class="hacoled-ia-progress-wrap" id="ia-progress-wrap" style="display:none;">
                    <div class="hacoled-ia-progress-bar"><div id="ia-progress-fill" style="width:0%"></div></div>
                    <div id="ia-progress-text">Đang khởi tạo...</div>
                </div>
            </div>

            <div class="hacoled-ia-stats" id="ia-stats">
                <div class="ia-stat"><span>Đã quét</span><strong id="st-scanned">0</strong></div>
                <div class="ia-stat ia-stat-green"><span>🔧 Tự sửa được (có file AVIF/WebP)</span><strong id="st-fixable">0</strong></div>
                <div class="ia-stat ia-stat-red"><span>Thiếu ảnh đại diện</span><strong id="st-missing">0</strong></div>
                <div class="ia-stat ia-stat-red"><span>Ảnh đại diện / Gallery mất file</span><strong id="st-broken-thumb">0</strong></div>
                <div class="ia-stat ia-stat-orange"><span>Ảnh trong bài lỗi / stock</span><strong id="st-broken-content">0</strong></div>
                <div class="ia-stat ia-stat-yellow"><span>Bài có ảnh nặng</span><strong id="st-heavy">0</strong></div>
            </div>

            <div class="hacoled-ia-filters">
                <select id="ia-filter-group">
                    <option value="">Tất cả loại nội dung</option>
                    <option value="Sản phẩm">Sản phẩm</option>
                    <option value="Dự án">Dự án</option>
                    <option value="Bài viết">Bài viết</option>
                    <option value="Trang">Trang</option>
                </select>
                <select id="ia-filter-issue">
                    <option value="errors_only">Chỉ hiện LỖI &amp; THIẾU ẢNH (ẩn cảnh báo ảnh nặng)</option>
                    <option value="fixable_only">🔧 Chỉ mục TỰ SỬA ĐƯỢC (có file trên đĩa)</option>
                    <option value="unfixable_only">❗ Chỉ mục PHẢI SỬA TAY (mất hẳn file / thiếu ảnh)</option>
                    <option value="">Tất cả (gồm cả ảnh nặng)</option>
                    <option value="missing_featured">Thiếu ảnh đại diện</option>
                    <option value="broken_featured">Ảnh đại diện lỗi</option>
                    <option value="broken_gallery">Ảnh thư viện SP lỗi</option>
                    <option value="broken_content_img">Ảnh trong nội dung lỗi</option>
                    <option value="external_stock_img">Ảnh ngoài / stock / localhost</option>
                    <option value="heavy_img">Chỉ ảnh quá nặng</option>
                </select>
                <input type="search" id="ia-filter-search" placeholder="Tìm theo tiêu đề, URL, tên file..." style="min-width:260px;">
                <span id="ia-visible-count" class="ia-visible-count">Hiển thị: 0 mục</span>
            </div>

            <table class="wp-list-table widefat fixed striped hacoled-ia-table">
                <thead>
                    <tr>
                        <th style="width:65px;">ID</th>
                        <th style="width:105px;">Loại</th>
                        <th style="width:27%;">Tiêu đề &amp; Link</th>
                        <th>Chi tiết lỗi phát hiện</th>
                        <th style="width:210px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="ia-results-body">
                    <tr><td colspan="5" style="text-align:center;padding:24px;color:#646970;">Bấm <strong>"Bắt đầu Quét Toàn Site"</strong> để kiểm tra toàn bộ bài viết, dự án, sản phẩm.</td></tr>
                </tbody>
            </table>
        </div>

        <style>
            .hacoled-ia-wrap { max-width: 1480px; }
            .hacoled-ia-panel { background:#fff; border:1px solid #dcdcde; border-radius:6px; padding:16px 20px; margin:16px 0; }
            .hacoled-ia-group { margin-bottom:12px; display:flex; flex-wrap:wrap; gap:14px; align-items:center; }
            .hacoled-ia-check { display:inline-flex; align-items:center; gap:5px; }
            .hacoled-ia-actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:10px; }
            .ia-btn-fix { background:#00a32a !important; border-color:#008a20 !important; color:#fff !important; }
            .ia-btn-fix:disabled { opacity:.5; }
            .hacoled-ia-progress-wrap { margin-top:14px; }
            .hacoled-ia-progress-bar { height:12px; background:#e5e7eb; border-radius:999px; overflow:hidden; margin-bottom:6px; }
            #ia-progress-fill { height:100%; background:#2271b1; transition:width .2s ease; }
            .hacoled-ia-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(175px,1fr)); gap:12px; margin:14px 0; }
            .ia-stat { background:#fff; border:1px solid #dcdcde; border-left:4px solid #2271b1; border-radius:6px; padding:12px 16px; }
            .ia-stat span { display:block; font-size:12px; color:#646970; margin-bottom:4px; }
            .ia-stat strong { font-size:24px; color:#1d2327; }
            .ia-stat-green { border-left-color:#00a32a; }
            .ia-stat-red { border-left-color:#d63638; }
            .ia-stat-orange { border-left-color:#dba617; }
            .ia-stat-yellow { border-left-color:#3582c4; }
            .hacoled-ia-filters { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin:12px 0; }
            .ia-visible-count { margin-left:auto; font-weight:600; color:#1d2327; }
            .ia-badge { display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:600; background:#f0f0f1; color:#1d2327; }
            .ia-badge-sp { background:#e7f5ff; color:#0b5ed7; }
            .ia-badge-da { background:#fef3c7; color:#92400e; }
            .ia-badge-bv { background:#e6fcf5; color:#087f5b; }
            .ia-issue-pill { display:inline-block; padding:2px 7px; border-radius:4px; font-size:11px; font-weight:600; margin:0 6px 4px 0; }
            .ia-pill-fixable { background:#dcfce7; color:#166534; }
            .ia-code-missing_featured, .ia-code-broken_featured, .ia-code-broken_gallery { background:#fde8e8; color:#b91c1c; }
            .ia-code-broken_content_img, .ia-code-external_stock_img { background:#fef3c7; color:#b45309; }
            .ia-code-heavy_img { background:#e0f2fe; color:#0369a1; }
            .ia-issue-line { margin-bottom:4px; line-height:1.45; }
            .ia-url-sub { display:block; font-size:11px; color:#646970; word-break:break-all; margin-top:2px; }
        </style>

        <script>
        (function() {
            const ajaxUrl = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
            const nonce   = <?php echo wp_json_encode($nonce); ?>;
            const BATCH_SIZE = 40;

            let allItems = [];
            let stopRequested = false;
            let scannedCount = 0;

            const $ = (id) => document.getElementById(id);
            const esc = (s) => String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

            function updateStats() {
                $('st-scanned').textContent = scannedCount;
                let missing = 0, brokenThumb = 0, brokenContent = 0, heavy = 0, fixablePosts = 0;
                allItems.forEach(item => {
                    if (item.fixable > 0) fixablePosts++;
                    const codes = new Set(item.issues.map(i => i.code));
                    if (codes.has('missing_featured')) missing++;
                    if (codes.has('broken_featured') || codes.has('broken_gallery')) brokenThumb++;
                    if (codes.has('broken_content_img') || codes.has('external_stock_img')) brokenContent++;
                    if (codes.has('heavy_img')) heavy++;
                });
                $('st-fixable').textContent = fixablePosts;
                $('st-missing').textContent = missing;
                $('st-broken-thumb').textContent = brokenThumb;
                $('st-broken-content').textContent = brokenContent;
                $('st-heavy').textContent = heavy;

                const fixBtn = $('ia-autofix-btn');
                fixBtn.textContent = '🔧 Tự động Sửa Ảnh Lệch Đuôi (' + fixablePosts + ')';
                fixBtn.disabled = fixablePosts === 0;
            }

            function getFilteredItems() {
                const group  = $('ia-filter-group').value;
                const issue  = $('ia-filter-issue').value;
                const search = $('ia-filter-search').value.trim().toLowerCase();

                return allItems.filter(item => {
                    if (group && item.group !== group) return false;
                    const codes = item.issues.map(i => i.code);
                    if (issue === 'errors_only') {
                        if (!codes.some(c => c !== 'heavy_img')) return false;
                    } else if (issue === 'fixable_only') {
                        if (!(item.fixable > 0)) return false;
                    } else if (issue === 'unfixable_only') {
                        if (!item.issues.some(i => i.code !== 'heavy_img' && !i.fixable)) return false;
                    } else if (issue) {
                        if (!codes.includes(issue)) return false;
                    }
                    if (search) {
                        const hay = (item.title + ' ' + item.permalink + ' ' + item.issues.map(i => i.label + ' ' + i.detail).join(' ')).toLowerCase();
                        if (!hay.includes(search)) return false;
                    }
                    return true;
                });
            }

            function renderTable() {
                const filtered = getFilteredItems();
                $('ia-visible-count').textContent = 'Hiển thị: ' + filtered.length + ' mục';
                $('ia-copy-links-btn').disabled = filtered.length === 0;
                $('ia-export-csv-btn').disabled = filtered.length === 0;

                const tbody = $('ia-results-body');
                if (filtered.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:24px;color:#087f5b;">Không có mục nào khớp bộ lọc hiện tại.</td></tr>';
                    return;
                }

                const issueFilter = $('ia-filter-issue').value;
                tbody.innerHTML = filtered.map(item => {
                    const badgeCls = item.group === 'Sản phẩm' ? 'ia-badge-sp' : (item.group === 'Dự án' ? 'ia-badge-da' : 'ia-badge-bv');
                    const shownIssues = issueFilter === 'errors_only'
                        ? item.issues.filter(i => i.code !== 'heavy_img')
                        : item.issues;
                    const issuesHtml = shownIssues.map(i => {
                        const pillCls = i.fixable ? 'ia-pill-fixable' : ('ia-code-' + esc(i.code));
                        return '<div class="ia-issue-line"><span class="ia-issue-pill ' + pillCls + '">' + esc(i.label) + '</span> ' + esc(i.detail) + '</div>';
                    }).join('');

                    const fixOneBtn = item.fixable > 0
                        ? '<button type="button" class="button button-small ia-btn-fix ia-fix-one" data-id="' + item.id + '">🔧 Sửa</button> '
                        : '';

                    return '<tr>' +
                        '<td>#' + item.id + '</td>' +
                        '<td><span class="ia-badge ' + badgeCls + '">' + esc(item.group) + '</span></td>' +
                        '<td><strong>' + esc(item.title) + '</strong><a class="ia-url-sub" href="' + esc(item.permalink) + '" target="_blank" rel="noopener">' + esc(item.permalink) + '</a></td>' +
                        '<td>' + issuesHtml + '</td>' +
                        '<td>' +
                            fixOneBtn +
                            '<a class="button button-small" href="' + esc(item.permalink) + '" target="_blank" rel="noopener">👁 Xem</a> ' +
                            '<a class="button button-primary button-small" href="' + esc(item.edit_url) + '" target="_blank" rel="noopener">✏️ Sửa tay</a>' +
                        '</td>' +
                    '</tr>';
                }).join('');
            }

            async function postForm(action, params) {
                const body = new URLSearchParams();
                body.append('action', action);
                body.append('nonce', nonce);
                Object.entries(params || {}).forEach(([k, v]) => {
                    if (Array.isArray(v)) v.forEach(val => body.append(k + '[]', val));
                    else body.append(k, v);
                });
                const res = await fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
                return res.json();
            }

            $('ia-start-btn').addEventListener('click', async () => {
                const selectedTypes = Array.from(document.querySelectorAll('.ia-post-type:checked')).map(c => c.value);
                if (!selectedTypes.length) { alert('Vui lòng chọn ít nhất 1 loại nội dung.'); return; }

                allItems = [];
                scannedCount = 0;
                stopRequested = false;
                updateStats();
                renderTable();

                $('ia-start-btn').disabled = true;
                $('ia-stop-btn').disabled = false;
                $('ia-autofix-btn').disabled = true;
                $('ia-progress-wrap').style.display = 'block';
                $('ia-progress-fill').style.width = '0%';
                $('ia-progress-text').textContent = 'Đang lấy danh sách bài viết / sản phẩm / dự án...';

                try {
                    const initRes = await postForm('hacoled_image_audit_init', {
                        post_types: selectedTypes,
                        include_drafts: $('ia-include-drafts').checked ? '1' : '0'
                    });
                    if (!initRes.success) throw new Error(initRes.data?.message || 'Lỗi khởi tạo');

                    const ids = initRes.data.ids || [];
                    const total = ids.length;
                    const heavyKb = $('ia-heavy-kb').value || '300';

                    if (total === 0) {
                        $('ia-progress-text').textContent = 'Không tìm thấy nội dung nào để quét.';
                        return;
                    }

                    for (let i = 0; i < total; i += BATCH_SIZE) {
                        if (stopRequested) {
                            $('ia-progress-text').textContent = 'Đã tạm dừng ở ' + scannedCount + ' / ' + total + ' mục.';
                            break;
                        }
                        const chunk = ids.slice(i, i + BATCH_SIZE);
                        const batchRes = await postForm('hacoled_image_audit_batch', { ids: chunk, heavy_kb: heavyKb });
                        if (batchRes.success && batchRes.data) {
                            scannedCount += batchRes.data.scanned || chunk.length;
                            if (Array.isArray(batchRes.data.items)) {
                                allItems.push(...batchRes.data.items);
                            }
                            const pct = Math.min(100, Math.round((scannedCount / total) * 100));
                            $('ia-progress-fill').style.width = pct + '%';
                            $('ia-progress-text').textContent = 'Đang quét: ' + scannedCount + ' / ' + total + ' (' + pct + '%) — phát hiện ' + allItems.length + ' mục có vấn đề';
                            updateStats();
                            renderTable();
                        }
                    }

                    if (!stopRequested) {
                        $('ia-progress-fill').style.width = '100%';
                        $('ia-progress-text').textContent = '✅ Hoàn tất quét ' + scannedCount + ' mục! Phát hiện ' + allItems.length + ' mục cần chú ý.';
                    }
                } catch (err) {
                    $('ia-progress-text').textContent = '❌ Lỗi: ' + err.message;
                } finally {
                    $('ia-start-btn').disabled = false;
                    $('ia-stop-btn').disabled = true;
                    updateStats();
                }
            });

            async function runFixIds(targetIds) {
                if (!targetIds.length) return;
                $('ia-start-btn').disabled = true;
                $('ia-autofix-btn').disabled = true;
                $('ia-progress-wrap').style.display = 'block';
                $('ia-progress-fill').style.width = '0%';

                let totalPostsFixed = 0, totalLinksFixed = 0, totalThumbsFixed = 0;
                const FIX_BATCH = 25;

                try {
                    for (let i = 0; i < targetIds.length; i += FIX_BATCH) {
                        const chunk = targetIds.slice(i, i + FIX_BATCH);
                        const res = await postForm('hacoled_image_audit_fix_batch', { ids: chunk });
                        if (res.success && res.data) {
                            totalPostsFixed  += res.data.posts_fixed || 0;
                            totalLinksFixed  += res.data.links_fixed || 0;
                            totalThumbsFixed += res.data.thumbs_fixed || 0;
                        }
                        const done = Math.min(targetIds.length, i + FIX_BATCH);
                        const pct  = Math.round((done / targetIds.length) * 100);
                        $('ia-progress-fill').style.width = pct + '%';
                        $('ia-progress-text').textContent = '🔧 Đang tự sửa: ' + done + ' / ' + targetIds.length + ' bài (' + totalThumbsFixed + ' ảnh đại diện/gallery, ' + totalLinksFixed + ' link trong nội dung)...';
                    }

                    // Mark fixed issues in local state
                    const fixedSet = new Set(targetIds);
                    allItems = allItems.map(item => {
                        if (!fixedSet.has(item.id)) return item;
                        const remaining = item.issues.filter(i => !i.fixable);
                        return Object.assign({}, item, { fixable: 0, issues: remaining });
                    }).filter(item => item.issues.length > 0);

                    updateStats();
                    renderTable();
                    $('ia-progress-text').textContent = '✅ Đã tự động sửa xong ' + totalPostsFixed + ' mục (' + totalThumbsFixed + ' ảnh đại diện/gallery + ' + totalLinksFixed + ' ảnh nội dung)!';
                } catch (err) {
                    $('ia-progress-text').textContent = '❌ Lỗi khi tự sửa: ' + err.message;
                } finally {
                    $('ia-start-btn').disabled = false;
                    updateStats();
                }
            }

            $('ia-autofix-btn').addEventListener('click', () => {
                const fixableIds = allItems.filter(i => i.fixable > 0).map(i => i.id);
                if (!fixableIds.length) return;
                if (!confirm('Tự động cập nhật đường dẫn sang file .avif/.webp đang tồn tại trên đĩa cho ' + fixableIds.length + ' bài viết/sản phẩm?')) return;
                runFixIds(fixableIds);
            });

            $('ia-results-body').addEventListener('click', (e) => {
                const btn = e.target.closest('.ia-fix-one');
                if (!btn) return;
                const id = parseInt(btn.dataset.id, 10);
                if (id > 0) runFixIds([id]);
            });

            $('ia-stop-btn').addEventListener('click', () => { stopRequested = true; });
            $('ia-filter-group').addEventListener('change', renderTable);
            $('ia-filter-issue').addEventListener('change', renderTable);
            $('ia-filter-search').addEventListener('input', renderTable);

            $('ia-copy-links-btn').addEventListener('click', async () => {
                const filtered = getFilteredItems();
                const lines = filtered.map(item =>
                    '[' + item.group + '] ' + item.title + '\n  Xem: ' + item.permalink + '\n  Sửa: ' + item.edit_url + '\n  Lỗi: ' + item.issues.map(i => i.label + ' (' + i.detail + ')').join(' | ')
                ).join('\n\n');
                try {
                    await navigator.clipboard.writeText(lines);
                    alert('Đã copy ' + filtered.length + ' mục vào clipboard!');
                } catch (e) {
                    prompt('Copy danh sách bên dưới:', lines);
                }
            });

            $('ia-export-csv-btn').addEventListener('click', () => {
                const filtered = getFilteredItems();
                const csvEsc = (v) => '"' + String(v || '').replace(/"/g, '""') + '"';
                const rows = [['ID', 'Loại', 'Tiêu đề', 'Tự sửa được?', 'Link Xem', 'Link Sửa WP Admin', 'Chi tiết lỗi']];
                filtered.forEach(item => {
                    rows.push([
                        item.id,
                        item.group,
                        item.title,
                        item.fixable > 0 ? 'Có (' + item.fixable + ')' : 'Sửa tay',
                        item.permalink,
                        item.edit_url,
                        item.issues.map(i => i.label + ': ' + i.detail).join(' ; ')
                    ]);
                });
                const csv = '\uFEFF' + rows.map(r => r.map(csvEsc).join(',')).join('\r\n');
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'hacoled-anh-loi-' + new Date().toISOString().slice(0, 10) + '.csv';
                a.click();
            });
        })();
        </script>
        <?php
    }
}
