<?php
/**
 * LED Product Card Component (Shared & Configurable)
 *
 * @var string $title
 * @var string $description
 * @var string $category
 * @var string $price
 * @var string $permalink
 * @var string $thumbnail
 */

$category     = $category ?? __('Màn hình LED', 'hacoled');
$price        = $price ?? __('Liên hệ', 'hacoled');
$permalink    = $permalink ?? '#';
$thumbnail    = $thumbnail ?? '';
$image_alt    = $image_alt ?? trim($title . ' – ' . $category);
$is_hot       = true; // default
$reviews      = rand(10, 300); // placeholder or fetch if needed
$in_stock     = true; // placeholder

?>
<div class="group pc-root perspective-1000">
  
  <!-- Background chính của thẻ -->
  <div class="pc-bg">
    
    <!-- Lớp điểm nhấn ánh sáng đỏ mượt phía sau thẻ khi hover -->
    <div class="pc-glow"></div>
    
    <!-- Link ẩn bao trọn card -->
    <a href="<?php echo esc_url($permalink); ?>" class="absolute inset-0 z-30" aria-label="<?php echo esc_attr($image_alt); ?>">
      <span class="sr-only"><?php echo esc_html($image_alt); ?></span>
    </a>

    <!-- Layout hiển thị hình ảnh và các tag nổi -->
    <div class="pc-media">
      <div class="pc-media-inner">
          <!-- Họa tiết trống đồng mờ nhạt phía sau sản phẩm -->
          <div class="pc-drum" 
               style="background-image: url('<?php echo get_template_directory_uri(); ?>/assets/images/dongson-optimized.webp'); background-repeat: no-repeat; background-position: center; background-size: contain; filter: url(#to-gold-light);">
          </div>
        
        <!-- Wrapper cho Ảnh và Tag -->
        <div class="pc-imgwrap">
          <?php if (!empty($thumbnail)): ?>
            <img 
              src="<?php echo esc_url($thumbnail); ?>" 
              alt="<?php echo esc_attr($image_alt); ?>"
              class="pc-img"
              loading="lazy"
              decoding="async"
              sizes="(max-width: 767px) 40vw, 25vw"
            />
          <?php else: ?>
            <div class="pc-placeholder">
              <i class="ph-bold ph-monitor-play text-3xl md:text-4xl text-[#D90429]/40 mb-1"></i>
              <span class="text-[9px] md:text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">HacoLED</span>
            </div>
          <?php endif; ?>
        </div>

      </div>
    </div>

    <!-- Bảng thông tin bên dưới -->
    <div class="pc-info">
      <div class="pc-panel">
        
        <!-- Lớp phủ gradient mỏng tạo chiều sâu -->
        <div class="absolute inset-0 bg-gradient-to-t from-white/80 to-transparent pointer-events-none"></div>

        <div class="relative flex flex-col gap-1.5 md:gap-3">
          
          <!-- Các tag tĩnh còn lại -->
          <div class="flex flex-wrap gap-1 md:gap-1.5">
            <!-- Tag Chính Hãng -->
            <span class="pc-tag-hot">
              <i class="ph-bold ph-shield-check"></i> Chính Hãng
            </span>
            <span class="pc-tag">
              <i class="ph-bold ph-check-circle text-amber-500"></i> BH theo HĐ
            </span>
            <span class="pc-tag">
              <i class="ph-bold ph-check-circle text-amber-500"></i> CO/CQ
            </span>
          </div>

          <div class="flex items-start justify-between gap-2 md:gap-4 mt-0.5">
            <div class="flex-1 min-w-0">
              <h3 class="pc-title">
                <?php echo esc_html($title); ?>
              </h3>
              
              <!-- Tag 5 Ngôi sao -->
              <div class="flex items-center gap-0.5 mt-0.5 md:mt-1">
                <?php for($i=1; $i<=5; $i++): ?>
                  <i class="ph-fill ph-star text-[10px] md:text-[13px] text-amber-400"></i>
                <?php endfor; ?>
              </div>

              <!-- Giá sản phẩm hiển thị cố định nằm trên 1 hàng (Đã lọc ẩn text screen-reader) -->
              <div class="mt-1 md:mt-2 transition-all duration-300 w-full overflow-hidden">
                <div class="price-wrapper flex items-baseline gap-1 flex-nowrap whitespace-nowrap overflow-hidden text-ellipsis text-[11px] sm:text-xs md:text-sm lg:text-base [&>del]:text-[9px] md:[&>del]:text-[11px] [&>del]:text-slate-400 [&>del]:line-through [&>del]:font-medium [&>ins]:no-underline [&>ins]:text-[11px] sm:[&>ins]:text-xs md:[&>ins]:text-sm lg:[&>ins]:text-base [&>ins]:font-extrabold [&>ins]:text-[#E3000F] [&>ins]:leading-none [&>.amount]:text-[11px] sm:[&>.amount]:text-xs md:[&>.amount]:text-sm lg:[&>.amount]:text-base [&>.amount]:font-extrabold [&>.amount]:text-[#E3000F] [&>.amount]:leading-none [&_.screen-reader-text]:hidden">
                  <?php echo wp_kses_post($price); ?>
                </div>
              </div>

              <!-- Animation mở rộng mô tả (Chỉ hiển thị trên màn hình lớn) -->
              <div class="pc-desc-wrap">
                <p class="pc-desc">
                  <?php
                  $pc_desc = trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags((string) $description), ENT_QUOTES, 'UTF-8')));
                  echo esc_html($pc_desc !== '' ? wp_trim_words($pc_desc, 28, '…') : 'Giải pháp hiển thị tích hợp hoàn chỉnh.');
                  ?>
                </p>
              </div>
            </div>

            <!-- Nút xem chi tiết -->
            <div class="pc-btn">
              <i class="ph-bold ph-arrow-up-right text-[10px] md:text-lg transition-transform duration-300 group-hover:rotate-12"></i>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
