<?php
namespace HacoLED\Theme\Controllers;

use HacoLED\Theme\Core\Controller;

/**
 * Controller for HacoLED custom page templates.
 *
 * Generic WordPress pages are handled by PageController. This controller owns
 * only the explicitly selected marketing, blog, project and career templates.
 */
class TemplateController extends Controller {
    /**
     * Show single static page
     */
    public function show() {
        global $post;
        
        $page_data = [];
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                $page_data = [
                    'id'        => get_the_ID(),
                    'title'     => get_the_title(),
                    'content'   => get_the_content(),
                    'thumbnail' => get_the_post_thumbnail_url(get_the_ID(), 'full') ?: ''
                ];
            }
        } else {
            $page_data = [
                'id'        => 0,
                'title'     => __('Trang Chi Tiết', 'hacoled'),
                'content'   => __('Nội dung đang được cập nhật...', 'hacoled'),
                'thumbnail' => ''
            ];
        }

        $this->render($this->resolveLayoutView($page_data['id'], 'common/page'), [
            'page'        => $page_data,
            'header_type' => 'default', // Standard solid header
            'footer_type' => 'default'
        ]);
    }

    /**
     * About Page Template handler
     */
    public function about() {
        global $post;
        
        $page_data = $this->get_current_page_data(__('Giới thiệu về HacoLED', 'hacoled'));
        
        // Mock about stats & values
        $values = [
            [
                'title' => __('Chất lượng hàng đầu', 'hacoled'),
                'desc'  => __('Cam kết linh kiện chính hãng CO/CQ đầy đủ, kiểm định nghiêm ngặt.', 'hacoled')
            ],
            [
                'title' => __('Giải pháp tối ưu', 'hacoled'),
                'desc'  => __('Tư vấn thiết kế bản vẽ kỹ thuật chi tiết phù hợp với ngân sách của bạn.', 'hacoled')
            ],
            [
                'title' => __('Dịch vụ tận tâm', 'hacoled'),
                'desc'  => __('Hỗ trợ kỹ thuật 24/7, xử lý sự cố nhanh chóng, bảo hành vàng theo hợp đồng.', 'hacoled')
            ]
        ];

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/about'), [
            'page'        => $page_data,
            'values'      => $values,
            'header_type' => 'default',
            'footer_type' => 'default'
        ]);
    }

    /**
     * Services Page Template handler
     */
    public function services() {
        $page_data = $this->get_current_page_data(__('Dịch vụ chuyên nghiệp', 'hacoled'));

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/services'), [
            'page'        => $page_data,
            'header_type' => 'default',
            'footer_type' => 'default'
        ]);
    }

    /**
     * Contact Page Template handler
     */
    public function contact() {
        $page_data = $this->get_current_page_data(__('Liên hệ HacoLED', 'hacoled'));

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/contact'), [
            'page'        => $page_data,
            'header_type' => 'default',
            'footer_type' => 'default'
        ]);
    }

    /**
     * Service Quality Commitment Page Template handler
     */
    public function commitment() {
        $page_data = $this->get_current_page_data(__('Cam kết chất lượng', 'hacoled'));

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/commitment'), [
            'page'        => $page_data,
            'header_type' => 'default',
            'footer_type' => 'default'
        ]);
    }

    /**
     * Careers Page Template handler
     */
    public function careers() {
        $page_data = $this->get_current_page_data(__('Tuyển dụng HacoLED', 'hacoled'));

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/careers'), [
            'page'        => $page_data,
            'header_type' => 'default',
            'footer_type' => 'default'
        ]);
    }

    /**
     * Job Detail Page Template handler
     */
    public function jobDetail() {
        $page_data = $this->get_current_page_data(__('Chi tiết tuyển dụng', 'hacoled'));

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/job-detail'), [
            'page'        => $page_data,
            'header_type' => 'default',
            'footer_type' => 'default'
        ]);
    }

    /**
     * Helper to query posts by category slug
     */
    private function get_posts_by_category($slug, $count = 4) {
        $args = [
            'post_type'      => 'post',
            'posts_per_page' => $count,
            'category_name'  => $slug,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC'
        ];
        
        $query = new \WP_Query($args);
        $posts = [];
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $categories = get_the_category();
                $cat_names = [];
                if (!empty($categories)) {
                    foreach ($categories as $cat) {
                        $cat_names[] = $cat->name;
                    }
                }
                $content = trim(wp_strip_all_tags(strip_shortcodes(get_the_content())));
                $words = $content === ''
                    ? 0
                    : count(preg_split('/\s+/u', $content, -1, PREG_SPLIT_NO_EMPTY));
                $reading_time_min = (int) ceil($words / 200);
                $reading_time = max(1, $reading_time_min) . ' ' . __('phút đọc', 'hacoled');
                $thumbnail_id = get_post_thumbnail_id(get_the_ID());
                $thumbnail_alt = $thumbnail_id
                    ? trim((string) get_post_meta($thumbnail_id, '_wp_attachment_image_alt', true))
                    : '';

                $excerpt = trim((string) get_the_excerpt());
                if ($excerpt === '') {
                    $excerpt = wp_trim_words($content, 32, '…');
                }

                $posts[] = [
                    'id'           => get_the_ID(),
                    'title'        => get_the_title(),
                    'excerpt'      => $excerpt,
                    'permalink'    => get_permalink(),
                    'date'         => get_the_date(),
                    'author'       => get_the_author(),
                    'thumbnail'    => get_the_post_thumbnail_url(get_the_ID(), 'large') ?: '',
                    'thumbnail_alt' => $thumbnail_alt ?: get_the_title(),
                    'thumbnail_srcset' => $thumbnail_id ? (wp_get_attachment_image_srcset($thumbnail_id, 'large') ?: '') : '',
                    'category'     => implode(', ', $cat_names) ?: __('Tin tức', 'hacoled'),
                    'reading_time' => $reading_time
                ];
            }
            wp_reset_postdata();
        }
        return $posts;
    }

    /**
     * News & Blog Page Template handler
     */
    public function blog() {
        $page_data = $this->get_current_page_data(__('Tin tức & Blog HacoLED', 'hacoled'));
        
        $categories_slugs = [
            'press'    => get_theme_mod('hacoled_blog_cat_press', 'bao-chi-noi-ve-hacoled'),
            'audio'    => get_theme_mod('hacoled_blog_cat_audio', 'blog-am-thanh'),
            'led'      => get_theme_mod('hacoled_blog_cat_led', 'blog-man-hinh-led'),
            'tech'     => get_theme_mod('hacoled_blog_cat_tech', 'huong-dan-ky-thuat'),
            'events'   => get_theme_mod('hacoled_blog_cat_events', 'su-kien-hacoled'),
            'news'     => get_theme_mod('hacoled_blog_cat_news', 'tin-tuc'),
            'jobs'     => get_theme_mod('hacoled_blog_cat_jobs', 'tuyen-dung'),
            'projects' => get_theme_mod('hacoled_blog_cat_projects', 'du-an')
        ];
        
        $sections = [];
        foreach ($categories_slugs as $key => $slug) {
            $sections[$key] = [];
        }

        $sections = [];
        foreach ($categories_slugs as $key => $slug) {
            // Chỉ dùng bài viết thật. Không còn lấp bài mẫu (link '#', ảnh Unsplash) khi chuyên mục trống.
            $sections[$key] = $this->get_posts_by_category($slug, 6) ?: [];
        }

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/blog'), [
            'page'             => $page_data,
            'sections'         => $sections,
            'categories_slugs' => $categories_slugs,
            'header_type'      => 'default',
            'footer_type'      => 'default'
        ]);
    }

    /**
     * Projects List Page Template handler
     */
    public function projects() {
        $page_data = $this->get_current_page_data(__('Dự án tiêu biểu HacoLED', 'hacoled'));

        $projects_cat_slug = get_theme_mod('hacoled_projects_cat_slug', 'du-an') ?: 'du-an';

        // Query standard WP posts belonging to project category or custom query
        $args = [
            'post_type'      => 'post',
            'posts_per_page' => -1, // get all projects
            'category_name'  => $projects_cat_slug,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC'
        ];

        $query = new \WP_Query($args);
        
        // If category doesn't exist, search generally or fall back
        if (!$query->have_posts()) {
            $args['category_name'] = 'projects';
            $query = new \WP_Query($args);
        }

        $projects = [];
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $categories = get_the_category();
                $cat_name = !empty($categories) ? $categories[0]->name : __('Dự án', 'hacoled');
                
                $tech_specs = get_post_meta(get_the_ID(), '_project_tech_specs', true);
                if (empty($tech_specs)) {
                    $tech_specs = 'LED P3.0 | 4K UHD';
                }

                $projects[] = [
                    'id'         => get_the_ID(),
                    'title'      => get_the_title(),
                    'category'   => $cat_name,
                    'excerpt'    => get_the_excerpt(),
                    'permalink'  => get_permalink(),
                    'thumbnail'  => get_the_post_thumbnail_url(get_the_ID(), 'large') ?: '',
                    'tech_specs' => $tech_specs,
                    'year'       => get_the_date('Y'),
                    'client'     => get_post_meta(get_the_ID(), '_project_client', true) ?: __('Chủ đầu tư HacoLED', 'hacoled')
                ];
            }
            wp_reset_postdata();
        }

        // If no projects exist in the database, fall back to the premium mock projects list
        if (empty($projects)) {
            $projects = [
                [
                    'id'         => 201,
                    'title'      => __('Lắp đặt màn hình LED P3 trong nhà tại Phố Xanh Building', 'hacoled'),
                    'category'   => __('Dự án trong nhà', 'hacoled'),
                    'excerpt'    => __('Thi công lắp đặt màn hình LED P3 trong nhà độ sắc nét cao phục vụ hội thảo và trình chiếu nội dung truyền thông cho Phố Xanh Building.', 'hacoled'),
                    'permalink'  => '#',
                    'thumbnail'  => 'https://images.unsplash.com/photo-1517604931442-7e0c8ed2963c?q=80&w=800&auto=format&fit=crop',
                    'tech_specs' => 'LED P3.0 | 1800Hz | 35m²',
                    'year'       => '2026',
                    'client'     => 'Phố Xanh Building'
                ],
                [
                    'id'         => 202,
                    'title'      => __('Lắp đặt màn hình LED P1.5 trong nhà tại CT Cổ Phần Đầu Tư FORTUNE', 'hacoled'),
                    'category'   => __('Dự án trong nhà', 'hacoled'),
                    'excerpt'    => __('Giải pháp hiển thị cực nét với pixel pitch siêu nhỏ P1.5, phục vụ họp trực tuyến và trưng bày sản phẩm sang trọng tại văn phòng Fortune.', 'hacoled'),
                    'permalink'  => '#',
                    'thumbnail'  => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?q=80&w=800&auto=format&fit=crop',
                    'tech_specs' => 'LED P1.53 | COB | 18m²',
                    'year'       => '2026',
                    'client'     => 'CT Cổ Phần Đầu Tư FORTUNE'
                ],
                [
                    'id'         => 203,
                    'title'      => __('Lắp đặt màn hình LED P3.91 cho Trường THPT FPT Tây Hà Nội', 'hacoled'),
                    'category'   => __('Dự án ngoài trời', 'hacoled'),
                    'excerpt'    => __('Màn hình LED ngoài trời chịu nước bụi IP65, độ sáng >5500 nits, phục vụ các hoạt động chào cờ, thể thao ngoài trời của nhà trường.', 'hacoled'),
                    'permalink'  => '#',
                    'thumbnail'  => 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?q=80&w=800&auto=format&fit=crop',
                    'tech_specs' => 'LED P3.91 Outdoor | IP65 | 50m²',
                    'year'       => '2026',
                    'client'     => 'Trường THPT FPT Tây Hà Nội'
                ],
                [
                    'id'         => 204,
                    'title'      => __('Lắp đặt màn hình LED P3 trong nhà tại thôn Ngọc – Hưng Yên', 'hacoled'),
                    'category'   => __('Dự án trong nhà', 'hacoled'),
                    'excerpt'    => __('Lắp đặt màn hình LED P3 phục vụ các sự kiện, đại hội chính trị xã hội và văn nghệ quần chúng tại Nhà văn hóa thôn Ngọc.', 'hacoled'),
                    'permalink'  => '#',
                    'thumbnail'  => 'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?q=80&w=800&auto=format&fit=crop',
                    'tech_specs' => 'LED P3.0 | 3840Hz | 24m²',
                    'year'       => '2026',
                    'client'     => 'Nhà văn hóa thôn Ngọc – Hưng Yên'
                ],
                [
                    'id'         => 205,
                    'title'      => __('Lắp đặt màn hình LED P2 trong nhà tại Học Viện Kỹ Thuật Mật Mã', 'hacoled'),
                    'category'   => __('Dự án trong nhà', 'hacoled'),
                    'excerpt'    => __('Hệ thống màn hình LED phòng họp trực tuyến độ nét cao, tương thích trực tiếp các thiết bị truyền hình hội nghị chuyên dụng.', 'hacoled'),
                    'permalink'  => '#',
                    'thumbnail'  => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?q=80&w=800&auto=format&fit=crop',
                    'tech_specs' => 'LED P2.0 | High Refresh | 15m²',
                    'year'       => '2026',
                    'client'     => 'Học Viện Kỹ Thuật Mật Mã'
                ],
                [
                    'id'         => 206,
                    'title'      => __('Lắp đặt màn hình LED P2 trong nhà tại Công Ty TNHH MTV Cao Su 75', 'hacoled'),
                    'category'   => __('Dự án trong nhà', 'hacoled'),
                    'excerpt'    => __('Trang bị màn hình LED P2 cho hội trường lớn phục vụ hội nghị tổng kết, giao ban định kỳ của ban lãnh đạo và đối tác.', 'hacoled'),
                    'permalink'  => '#',
                    'thumbnail'  => 'https://images.unsplash.com/photo-1492619375914-88005aa9e8fb?q=80&w=800&auto=format&fit=crop',
                    'tech_specs' => 'LED P2.0 | Ultra Flat | 28m²',
                    'year'       => '2026',
                    'client'     => 'Công Ty TNHH MTV Cao Su 75'
                ],
                [
                    'id'         => 207,
                    'title'      => __('Hệ thống âm thanh hội trường & Ánh sáng sân khấu tại Trung tâm Hội nghị Quốc gia', 'hacoled'),
                    'category'   => __('Âm thanh & Ánh sáng', 'hacoled'),
                    'excerpt'    => __('Đồng bộ toàn diện hệ thống âm thanh loa Array từ các hãng danh tiếng châu Âu phối hợp với đèn Moving Head, đèn Par LED cao cấp.', 'hacoled'),
                    'permalink'  => '#',
                    'thumbnail'  => 'https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?q=80&w=800&auto=format&fit=crop',
                    'tech_specs' => 'Loa Array | Mixer Midas | 24 Cặp',
                    'year'       => '2025',
                    'client'     => 'Trung tâm Hội nghị Quốc gia'
                ],
                [
                    'id'         => 208,
                    'title'      => __('Lắp đặt màn hình ghép LCD 3x2 tại Tổng Cục Kỹ Thuật – Bộ Quốc Phòng', 'hacoled'),
                    'category'   => __('Màn hình Ghép', 'hacoled'),
                    'excerpt'    => __('Hệ thống màn hình ghép Video Wall LG viền ghép siêu mỏng 0.88mm hoạt động 24/7 phục vụ giám sát và chỉ huy tác chiến.', 'hacoled'),
                    'permalink'  => '#',
                    'thumbnail'  => 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?q=80&w=800&auto=format&fit=crop',
                    'tech_specs' => 'LCD 55" | Bezel 0.88mm | 3x2 Matrix',
                    'year'       => '2025',
                    'client'     => 'Tổng Cục Kỹ Thuật – Bộ Quốc Phòng'
                ]
            ];
        }

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/projects'), [
            'page'        => $page_data,
            'projects'    => $projects,
            'header_type' => 'default',
            'footer_type' => 'default'
        ]);
    }

    public function buildingLed() {
        $page_data = $this->get_current_page_data(__('LED trang trí tòa nhà HacoLED', 'hacoled'));

        // Query actual products
        $products = [];
        if (class_exists('HacoLED\Theme\Models\LedScreenModel')) {
            $products = \HacoLED\Theme\Models\LedScreenModel::get_products(8);
        }

        // Fetch custom building LED projects uploaded via admin metabox
        $projects = [];
        if ($page_data['id'] > 0) {
            $custom_projects_json = get_post_meta($page_data['id'], '_building_led_projects', true);
            if (!empty($custom_projects_json)) {
                $projects = json_decode($custom_projects_json, true);
            }
        }

        // If no custom projects are configured, fallback to default mock projects (diverse ratios for Masonry)
        if (empty($projects) || !is_array($projects)) {
            $projects = [
                [
                    'title'      => __('Chiếu sáng mỹ thuật tòa nhà Geleximco Building Láng Hạ', 'hacoled'),
                    'client'     => __('Tập đoàn Geleximco', 'hacoled'),
                    'tech_specs' => 'LED Linear RGB | DMX512',
                    'year'       => '2026',
                    'image'      => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?q=80&w=800&auto=format&fit=crop',
                ],
                [
                    'title'      => __('Thi công màn hình LED lưới ngoài trời tại Vietcombank Tower TP.HCM', 'hacoled'),
                    'client'     => __('Vietcombank', 'hacoled'),
                    'tech_specs' => 'LED Mesh P16-32 | 8000 nits',
                    'year'       => '2026',
                    'image'      => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?q=80&w=800&auto=format&fit=crop',
                ],
                [
                    'title'      => __('Hệ thống LED viền chạy hiệu ứng tòa nhà VPBank Tower Hà Nội', 'hacoled'),
                    'client'     => __('VPBank', 'hacoled'),
                    'tech_specs' => 'LED Linear DMX | IP68',
                    'year'       => '2026',
                    'image'      => 'https://images.unsplash.com/photo-1517604931442-7e0c8ed2963c?q=80&w=800&auto=format&fit=crop',
                ],
                [
                    'title'      => __('LED trang trí kiến trúc mặt dựng tòa nhà Discovery Complex', 'hacoled'),
                    'client'     => __('Kinh Đô TCI Group', 'hacoled'),
                    'tech_specs' => 'LED Pixel Dot 50mm | RGB',
                    'year'       => '2025',
                    'image'      => 'https://images.unsplash.com/photo-1507608869274-d3177c8bb4c7?q=80&w=800&auto=format&fit=crop',
                ],
                [
                    'title'      => __('Lắp đặt LED chiếu rọi mặt dựng Landmark 81', 'hacoled'),
                    'client'     => __('Vingroup', 'hacoled'),
                    'tech_specs' => 'LED Wall Washer 48W | RGBW',
                    'year'       => '2026',
                    'image'      => 'https://images.unsplash.com/photo-1565814636199-ae8133055c1c?q=80&w=800&auto=format&fit=crop',
                ]
            ];
        }

        $this->render($this->resolveLayoutView($page_data['id'], 'pages/building-led'), [
            'page'        => $page_data,
            'products'    => $products,
            'projects'    => $projects,
            'header_type' => 'default',
            'footer_type' => 'default'
        ]);
    }

    /**
     * Private helper to fetch active page content or return fallback
     */
    private function get_current_page_data($fallback_title) {
        $page_data = [];
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                $page_data = [
                    'id'        => get_the_ID(),
                    'title'     => get_the_title(),
                    'content'   => get_the_content(),
                    'thumbnail' => get_the_post_thumbnail_url(get_the_ID(), 'full') ?: ''
                ];
            }
        } else {
            $page_data = [
                'id'        => 0,
                'title'     => $fallback_title,
                'content'   => __('Nội dung đang được soạn thảo...', 'hacoled'),
                'thumbnail' => ''
            ];
        }
        return $page_data;
    }
}
