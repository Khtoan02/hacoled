<?php
/**
 * Meta Pixel (Facebook) cho hacoled.com.
 *
 * - PageView: mọi trang, để lưu tệp người đã vào website.
 * - Contact: bấm hotline (tel:) hoặc Zalo.
 * - DocKy: xem trang đủ 45 giây VÀ đã cuộn tới phần báo giá (trang không có phần báo giá: nửa trang).
 * - Lead: form gửi thành công, do hacoledTrackLead() trong lead-tracking.php bắn.
 *
 * Thư viện của Facebook chỉ tải sau khi trang hiện xong; sự kiện trước đó nằm trong hàng đợi.
 * Không gửi tên, số điện thoại hay nội dung khách nhập. autoConfig tắt để Pixel không tự
 * thu thập nút bấm và nội dung trang.
 * Không đo nhân viên đang đăng nhập có quyền sửa bài.
 */

defined('ABSPATH') || exit;

function hacoled_output_facebook_pixel() {
    $pixel_id = preg_replace('/\D/', '', (string) apply_filters('hacoled_facebook_pixel_id', '1901234797570553'));
    $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    if ($pixel_id === '' || is_admin() || is_preview() || current_user_can('edit_posts')
        || !in_array($host, ['hacoled.com', 'www.hacoled.com'], true)) {
        return;
    }
    ?>
<script id="hacoled-facebook-pixel">
(function (w, d) {
  if (w.fbq) return;
  var n = w.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
  if (!w._fbq) w._fbq = n;
  n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
  var id = '<?php echo esc_js($pixel_id); ?>';
  w.fbq('set', 'autoConfig', false, id);
  w.fbq('init', id);
  w.fbq('track', 'PageView');

  function load() {
    var s = d.createElement('script');
    s.async = true;
    s.src = 'https://connect.facebook.net/en_US/fbevents.js';
    d.head.appendChild(s);
  }
  function later() { w.requestIdleCallback ? w.requestIdleCallback(load, { timeout: 2000 }) : setTimeout(load, 500); }
  if (d.readyState === 'complete') later(); else w.addEventListener('load', later, { once: true });

  d.addEventListener('click', function (ev) {
    var a = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '';
    var kind = href.indexOf('tel:') === 0 ? 'goi_dien' : /zalo\.me\//i.test(href) ? 'zalo' : '';
    if (kind) w.fbq('track', 'Contact', { content_category: kind });
  }, true);

  var seconds = 0, reached = false;
  function checkReached() {
    if (reached) return;
    var price = d.querySelector('[id^="bao-gia"]');
    reached = price && price.getClientRects().length
      ? price.getBoundingClientRect().top < w.innerHeight
      : w.scrollY + w.innerHeight >= d.documentElement.scrollHeight / 2;
  }
  w.addEventListener('scroll', checkReached, { passive: true });
  var timer = setInterval(function () {
    if (d.visibilityState !== 'visible') return;
    seconds++;
    if (seconds < 45) return;
    checkReached();
    if (reached) { clearInterval(timer); w.fbq('trackCustom', 'DocKy'); }
  }, 1000);
})(window, document);
</script>
    <?php
}
add_action('wp_footer', 'hacoled_output_facebook_pixel', 4);
