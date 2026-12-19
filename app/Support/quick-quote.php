<?php
/**
 * Form báo giá nhanh dùng chung (3 trường: tên, SĐT/Zalo, nhu cầu).
 *
 * - hacoled_render_quick_quote_form($source, $variant): in form (variant 'inline' | 'modal').
 * - Popup toàn site (mobile + nút "Nhận báo giá" có data-quote-open) in ở wp_footer.
 * - Mọi form[data-quick-quote] gửi tới admin-ajax `hacoled_submit_lead` (cùng luồng với /lien-he/)
 *   và gọi window.hacoledTrackLead(source, interest) khi thành công (GA4 generate_lead).
 */

defined('ABSPATH') || exit;

function hacoled_quick_quote_hotline() {
    return '0342324488';
}

function hacoled_render_quick_quote_form($source = 'form_nhanh', $variant = 'inline', $interest_default = '') {
    static $n = 0;
    $n++;
    $id = 'hq-form-' . $n;
    $field = 'w-full px-4 py-3 rounded-xl bg-white border border-slate-300 text-slate-900 placeholder-slate-400 text-sm focus:outline-none focus:border-[#D90429] focus:ring-1 focus:ring-[#D90429]';
    ?>
    <form id="<?php echo esc_attr($id); ?>" data-quick-quote data-source="<?php echo esc_attr($source); ?>" class="space-y-3" novalidate>
      <input type="text" name="website_hp" value="" style="display:none !important;" tabindex="-1" autocomplete="off" aria-hidden="true">
      <div class="grid grid-cols-1 <?php echo $variant === 'inline' ? 'sm:grid-cols-2' : ''; ?> gap-3">
        <label class="block">
          <span class="sr-only">Họ và tên</span>
          <input type="text" name="name" autocomplete="name" placeholder="Họ và tên" class="<?php echo esc_attr($field); ?>">
        </label>
        <label class="block">
          <span class="sr-only">Số điện thoại / Zalo</span>
          <input type="tel" name="phone" required inputmode="tel" autocomplete="tel" placeholder="Số điện thoại / Zalo *" class="<?php echo esc_attr($field); ?>">
        </label>
      </div>
      <label class="block">
        <span class="sr-only">Nhu cầu</span>
        <textarea name="product_interest" rows="2" maxlength="500" placeholder="Không gian, kích thước dự kiến (VD: hội trường 200 chỗ, màn 5×3 m)" class="<?php echo esc_attr($field); ?>"><?php echo esc_textarea($interest_default); ?></textarea>
      </label>
      <p class="hq-msg hidden text-sm font-semibold" role="status" aria-live="polite"></p>
      <button type="submit" class="w-full py-3.5 rounded-xl bg-[#D90429] hover:bg-[#b90323] text-white font-extrabold text-sm uppercase tracking-wider transition-colors">
        Nhận báo giá &amp; dự toán
      </button>
      <p class="text-[11px] text-slate-500 text-center">Kỹ sư HacoLED gọi lại trong giờ làm việc. Thông tin chỉ dùng để tư vấn.</p>
    </form>
    <?php
}

function hacoled_output_quick_quote_modal() {
    if (is_admin()) {
        return;
    }
    ?>
<style id="hacoled-mobile-chat-fix">
@media (max-width:1023px){
  /* Subiz: ẩn bong bóng chào + nút gợi ý tự bật (che nửa màn hình điện thoại); vẫn giữ nút chat */
  .widget-layout .widget-preview-new-wrapper:not(#hq-none){display:none!important}
}
</style>
<div id="hq-modal" style="z-index:2147483000" class="fixed inset-0 hidden items-end sm:items-center justify-center bg-black/60 p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="hq-modal-title">
  <div class="w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl p-5 pb-8 shadow-2xl relative">
    <button type="button" data-quote-close class="absolute top-3 right-3 w-9 h-9 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center" aria-label="Đóng"><i class="ph-bold ph-x"></i></button>
    <p id="hq-modal-title" class="text-base font-extrabold text-slate-900 uppercase tracking-wide pr-10">Nhận báo giá màn hình LED</p>
    <p class="text-xs text-slate-500 mt-1 mb-4">Để lại số điện thoại/Zalo, kỹ sư gửi dự toán theo kích thước công trình.</p>
    <?php hacoled_render_quick_quote_form('popup_bao_gia', 'modal'); ?>
  </div>
</div>
<script id="hacoled-quick-quote">
(function () {
  var modal = document.getElementById('hq-modal');
  function open() { if (!modal) return false; modal.classList.remove('hidden'); modal.classList.add('flex'); var f = modal.querySelector('input[name="phone"]'); if (f) setTimeout(function () { f.focus(); }, 50); return true; }
  function close() { if (!modal) return; modal.classList.add('hidden'); modal.classList.remove('flex'); }
  window.hacoledOpenQuote = open;
  document.addEventListener('click', function (ev) {
    var t = ev.target && ev.target.closest ? ev.target : null;
    if (!t) return;
    if (t.closest('[data-quote-open]')) { if (open()) ev.preventDefault(); return; }
    if (t.closest('[data-quote-close]') || t === modal) close();
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') close(); });

  var ajax = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
  document.querySelectorAll('form[data-quick-quote]').forEach(function (form) {
    var msg = form.querySelector('.hq-msg');
    var btn = form.querySelector('button[type="submit"]');
    var label = btn ? btn.innerHTML : '';
    var started = false;
    function show(text, ok) { msg.textContent = text; msg.className = 'hq-msg text-sm font-semibold ' + (ok ? 'text-emerald-700' : 'text-[#D90429]'); }
    form.addEventListener('focusin', function () {
      if (started) return; started = true;
      if (typeof window.gtag === 'function') { try { window.gtag('event', 'form_start', { form_id: form.id, lead_source: form.dataset.source }); } catch (e) {} }
    });
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var fd = new FormData(form);
      var phone = String(fd.get('phone') || '').replace(/[^0-9]/g, '');
      if (phone.length < 9) { show('Vui lòng nhập số điện thoại hoặc Zalo hợp lệ.', false); return; }
      var h1 = document.querySelector('h1');
      var pageName = (h1 ? h1.textContent : document.title).trim().slice(0, 120);
      var note = String(fd.get('product_interest') || '').trim();
      var interest = (note ? note + ' | ' : '') + 'Trang: ' + pageName;
      fd.set('product_interest', interest.slice(0, 500));
      var q = new URLSearchParams(location.search);
      fd.append('action', 'hacoled_submit_lead');
      fd.append('page_url', location.href);
      fd.append('utm_source', q.get('utm_source') || (document.referrer ? 'Referrer: ' + document.referrer : 'Trực tiếp / Website'));
      btn.disabled = true; btn.textContent = 'Đang gửi...';
      fetch(ajax, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d && d.success) {
            show('Đã nhận yêu cầu. Kỹ sư HacoLED sẽ liên hệ lại sớm.', true);
            form.reset();
            if (typeof window.hacoledTrackLead === 'function') window.hacoledTrackLead(form.dataset.source || 'form_nhanh', pageName);
          } else {
            show(d && d.data && d.data.message ? d.data.message : 'Chưa gửi được, vui lòng gọi 034.232.4488.', false);
          }
        })
        .catch(function () { show('Chưa gửi được, vui lòng gọi 034.232.4488.', false); })
        .finally(function () { btn.disabled = false; btn.innerHTML = label; });
    });
  });
})();
</script>
    <?php
}
add_action('wp_footer', 'hacoled_output_quick_quote_modal', 6);
