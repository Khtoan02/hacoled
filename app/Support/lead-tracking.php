<?php
/**
 * Đo lường chuyển đổi B2B dùng chung toàn site.
 *
 * - window.hacoledTrackLead(source, interest): gọi sau khi form gửi lead THÀNH CÔNG.
 *   → GA4 (gtag trực tiếp): generate_lead
 *   → dataLayer (GTM / Google Ads): hacoled_generate_lead
 *   → Facebook Pixel: Lead (nếu có)
 * - Tự bắt lượt bấm hotline (tel:) và Zalo (zalo.me) trên mọi trang:
 *   → GA4: click_to_call / click_zalo, dataLayer: hacoled_click_to_call / hacoled_click_zalo
 *
 * Không gửi số điện thoại hay tên khách lên GA4 (chỉ nguồn form, nhóm sản phẩm, đường dẫn trang).
 */

defined('ABSPATH') || exit;

function hacoled_output_lead_tracking_script() {
    if (is_admin()) {
        return;
    }
    ?>
<script id="hacoled-lead-tracking">
(function () {
  var w = window;
  w.dataLayer = w.dataLayer || [];
  function ga(name, params) {
    params = params || {};
    params.page_path = location.pathname;
    if (typeof w.gtag === 'function') { try { w.gtag('event', name, params); } catch (e) {} }
    var dl = { event: 'hacoled_' + name };
    for (var k in params) { if (Object.prototype.hasOwnProperty.call(params, k)) dl[k] = params[k]; }
    w.dataLayer.push(dl);
  }
  w.hacoledTrackLead = function (source, interest) {
    ga('generate_lead', { lead_source: source || 'website', lead_category: interest || '', currency: 'VND', value: 1 });
    if (typeof w.fbq === 'function') { try { w.fbq('track', 'Lead', { content_name: interest || source || 'website' }); } catch (e) {} }
  };
  document.addEventListener('click', function (ev) {
    var a = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '';
    var area = a.closest('header, #site-header') ? 'header'
      : a.closest('footer') ? 'footer'
      : a.closest('.hotline-premium-card, .widget-container, [class*="fixed"]') ? 'floating'
      : 'content';
    if (href.indexOf('tel:') === 0) {
      ga('click_to_call', { link_area: area });
    } else if (/zalo\.me\//i.test(href)) {
      ga('click_zalo', { link_area: area });
    }
  }, true);
})();
</script>
    <?php
}
add_action('wp_footer', 'hacoled_output_lead_tracking_script', 5);
