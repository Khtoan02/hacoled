<?php
/**
 * Khối nội dung chủ đề cho hub /man-hinh-led/: định nghĩa, cấu tạo, phân loại,
 * chọn điểm ảnh, giá tham khảo, quy trình. Thay cho khối "Tổng quan" bị xoá 29/09/2026
 * (xem CHAN-DOAN-TU-KHOA-MAN-HINH-LED-2026-12-19.md). Chỉ dùng số liệu đang công bố trên site.
 */
$g_url = static function ($path) {
    return esc_url(home_url($path));
};
?>
<section id="huong-dan-chon-man-hinh-led" data-track-section="sec-guide" data-section-name="Hướng dẫn chọn màn hình LED" class="py-12 sm:py-20 lg:py-24 px-4 lg:px-8 bg-white border-b border-slate-200/80 scroll-mt-20">
  <style>
    #led-guide-body h3{font-size:1.125rem;line-height:1.4;font-weight:800;color:#0f172a;margin:2rem 0 .75rem}
    #led-guide-body h3:first-child{margin-top:0}
    #led-guide-body p{font-size:.9375rem;line-height:1.75;color:#334155;margin:0 0 .875rem}
    #led-guide-body ul,#led-guide-body ol{margin:0 0 1rem 1.25rem;color:#334155;font-size:.9375rem;line-height:1.7}
    #led-guide-body ul{list-style:disc}#led-guide-body ol{list-style:decimal}
    #led-guide-body li{margin-bottom:.4rem}
    #led-guide-body a{color:#B31217;font-weight:600;text-decoration:underline;text-underline-offset:3px}
    #led-guide-body strong{color:#0f172a}
    #led-guide-body .tbl{overflow-x:auto;margin:0 0 1rem;border:1px solid #e2e8f0;border-radius:14px}
    #led-guide-body table{width:100%;border-collapse:collapse;font-size:.8125rem;min-width:520px}
    #led-guide-body th{background:#5C0612;color:#fff;text-align:left;font-weight:700;padding:.6rem .75rem}
    #led-guide-body td{padding:.6rem .75rem;border-top:1px solid #e2e8f0;color:#334155;vertical-align:top}
    #led-guide-body tr:nth-child(even) td{background:#f8fafc}
    #led-guide-body .note{font-size:.75rem;color:#64748b}
    @media (max-width:1023px){
      #led-guide-body.is-collapsed{max-height:640px;overflow:hidden;position:relative}
      #led-guide-body.is-collapsed:after{content:"";position:absolute;left:0;right:0;bottom:0;height:140px;background:linear-gradient(to bottom,rgba(255,255,255,0),#fff)}
    }
  </style>

  <div class="max-w-[1240px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
    <aside class="lg:col-span-4">
      <div class="lg:sticky lg:top-28 space-y-5">
        <p class="text-xs font-mono font-bold uppercase tracking-widest text-[#B31217]">Hướng dẫn kỹ thuật</p>
        <h2 class="text-2xl sm:text-4xl font-black uppercase tracking-tight text-slate-900 leading-tight">Màn hình LED: cấu tạo, phân loại và cách chọn</h2>
        <p class="text-sm text-slate-600 leading-relaxed">Tóm tắt những thông số chủ đầu tư cần nắm trước khi lập dự toán màn hình LED cho hội trường, phòng họp, sân khấu hay mặt tiền công trình.</p>
        <ul class="hidden lg:block space-y-2 text-sm font-semibold">
          <li><a href="#led-la-gi" class="text-slate-700 hover:text-[#B31217]">1. Màn hình LED là gì</a></li>
          <li><a href="#led-cau-tao" class="text-slate-700 hover:text-[#B31217]">2. Cấu tạo một hệ thống</a></li>
          <li><a href="#led-phan-loai" class="text-slate-700 hover:text-[#B31217]">3. Phân loại theo không gian</a></li>
          <li><a href="#led-chon-pitch" class="text-slate-700 hover:text-[#B31217]">4. Chọn điểm ảnh theo khoảng cách xem</a></li>
          <li><a href="#led-gia" class="text-slate-700 hover:text-[#B31217]">5. Giá màn hình LED theo m²</a></li>
          <li><a href="#led-quy-trinh" class="text-slate-700 hover:text-[#B31217]">6. Quy trình triển khai</a></li>
        </ul>
        <a href="<?php echo esc_url(hacoled_managed_page_url('contact')); ?>" data-quote-open data-track-cta="btn-guide-quote" class="hidden lg:inline-flex items-center gap-2 bg-[#FBBF24] hover:bg-amber-400 text-[#5C0612] font-black text-xs uppercase px-6 py-4 rounded-xl transition-colors">
          <i class="ph-bold ph-calculator text-base"></i> Nhận dự toán theo kích thước
        </a>
      </div>
    </aside>

    <div class="lg:col-span-8">
      <div id="led-guide-body" class="is-collapsed">

        <h3 id="led-la-gi">1. Màn hình LED là gì?</h3>
        <p><strong>Màn hình LED</strong> là thiết bị hiển thị ghép từ nhiều module, trên mỗi module có các điểm ảnh gồm ba diode phát sáng đỏ, lục, lam. Vì tự phát sáng, màn hình LED đạt độ sáng cao hơn máy chiếu và màn hình LCD, hiển thị tốt cả trong nhà lẫn ngoài trời, và ghép được ở gần như mọi kích thước: từ màn 100 inch trong phòng họp đến bảng quảng cáo hàng trăm mét vuông.</p>
        <p>Khác với màn hình ghép LCD, màn hình LED không có đường viền giữa các tấm, nên phù hợp với hội trường, sân khấu, trung tâm điều hành và mọi không gian cần một mặt hiển thị liền khối.</p>

        <h3 id="led-cau-tao">2. Cấu tạo một hệ thống màn hình LED hoàn chỉnh</h3>
        <ul>
          <li><strong>Module LED:</strong> tấm mạch mang các điểm ảnh, quyết định độ nét (khoảng cách điểm ảnh P), độ sáng và màu sắc. Công nghệ đóng gói phổ biến là SMD và COB.</li>
          <li><strong>Cabinet (khung tủ):</strong> ghép nhiều module thành một khối, đảm bảo mặt phẳng, tản nhiệt và thao tác bảo trì. Cabinet ngoài trời có cấp bảo vệ chống nước, chống bụi.</li>
          <li><strong>Nguồn điện:</strong> chuyển điện lưới sang điện áp thấp cấp cho module; chất lượng nguồn ảnh hưởng trực tiếp đến độ ổn định khi vận hành dài giờ.</li>
          <li><strong>Hệ thống điều khiển:</strong> card nhận tín hiệu trong từng cabinet và bộ phát hoặc bộ xử lý hình ảnh (video processor) nhận tín hiệu từ máy tính, camera, đầu phát rồi chia hình, phóng hình.</li>
          <li><strong>Kết cấu và phụ trợ:</strong> khung thép, giá treo hoặc chân đứng, tủ điện, chống sét, phần mềm quản lý nội dung. Đây là phần thường bị bỏ sót khi so sánh báo giá.</li>
        </ul>

        <h3 id="led-phan-loai">3. Phân loại màn hình LED theo không gian lắp đặt</h3>
        <p><a href="<?php echo $g_url('/man-hinh-led-trong-nha/'); ?>">Màn hình LED trong nhà</a> dùng điểm ảnh nhỏ (thường P0.9 – P4) để xem rõ ở cự ly gần, độ sáng vừa phải để không chói trong không gian kín. Ứng dụng chính: <a href="<?php echo $g_url('/man-hinh-led-hoi-truong/'); ?>">hội trường</a>, <a href="<?php echo $g_url('/man-hinh-led-phong-hop-hoi-truong/'); ?>">phòng họp</a>, giảng đường, <a href="<?php echo $g_url('/man-hinh-led-san-khau/'); ?>">sân khấu</a>, nhà hàng tiệc cưới.</p>
        <p><a href="<?php echo $g_url('/man-hinh-led-ngoai-troi/'); ?>">Màn hình LED ngoài trời</a> dùng điểm ảnh lớn hơn (thường P2.5 – P10), độ sáng cao để nhìn rõ dưới nắng, cabinet chống nước và kết cấu chịu gió theo vị trí lắp đặt. Ứng dụng: mặt tiền cơ quan, <a href="<?php echo $g_url('/man-hinh-led-truong-hoc/'); ?>">sân trường</a>, quảng trường và <a href="<?php echo $g_url('/man-hinh-led-quang-cao/'); ?>">biển quảng cáo</a>.</p>
        <p>Nhóm chuyên biệt gồm <a href="<?php echo $g_url('/man-hinh-led-cong/'); ?>">màn hình LED cong</a> cho cột tròn và mặt dựng uốn lượn, <a href="<?php echo $g_url('/man-hinh-led-film-dan-kinh/'); ?>">LED film dán kính</a> giữ độ trong suốt cho mặt kính showroom, và <a href="<?php echo $g_url('/man-hinh-led-studio/'); ?>">màn hình LED studio</a> cấu hình tần số quét cao để ghi hình không sọc.</p>

        <h3 id="led-chon-pitch">4. Chọn khoảng cách điểm ảnh theo khoảng cách xem</h3>
        <p>Chỉ số P là khoảng cách giữa hai điểm ảnh, tính bằng mm. P càng nhỏ, màn càng nét nhưng đơn giá càng cao. Nguyên tắc thực tế: khoảng cách xem gần nhất (mét) nên lớn hơn hoặc bằng chỉ số P, và khoảng cách xem thoải mái vào khoảng 2 – 3 lần chỉ số P.</p>
        <div class="tbl"><table>
          <thead><tr><th>Điểm ảnh</th><th>Khoảng cách xem gợi ý</th><th>Ứng dụng điển hình</th></tr></thead>
          <tbody>
            <tr><td><a href="<?php echo $g_url('/man-hinh-led-p0-9-trong-nha/'); ?>">P0.9</a> – <a href="<?php echo $g_url('/man-hinh-led-p1-25-trong-nha/'); ?>">P1.25</a></td><td>Từ 1 – 3 m</td><td>Trung tâm điều hành, phòng họp lãnh đạo, hiển thị số liệu chi tiết</td></tr>
            <tr><td><a href="<?php echo $g_url('/man-hinh-led-p1-53-trong-nha/'); ?>">P1.53</a> – <a href="<?php echo $g_url('/man-hinh-led-p1-8-trong-nha/'); ?>">P1.8</a></td><td>Từ 1,5 – 4 m</td><td>Phòng họp trực tuyến, phòng khánh tiết</td></tr>
            <tr><td><a href="<?php echo $g_url('/man-hinh-led-p2-trong-nha/'); ?>">P2</a> – <a href="<?php echo $g_url('/man-hinh-led-p2-5-trong-nha/'); ?>">P2.5</a></td><td>Từ 2 – 7 m</td><td>Hội trường, giảng đường, phòng họp lớn</td></tr>
            <tr><td><a href="<?php echo $g_url('/man-hinh-led-p3-trong-nha/'); ?>">P3</a> – P4 trong nhà</td><td>Từ 3 – 12 m</td><td>Sân khấu, nhà hàng tiệc cưới, sảnh sự kiện</td></tr>
            <tr><td><a href="<?php echo $g_url('/man-hinh-led-p3-ngoai-troi/'); ?>">P3</a> – <a href="<?php echo $g_url('/man-hinh-led-p5-ngoai-troi/'); ?>">P5</a> ngoài trời</td><td>Từ 4 – 15 m</td><td>Mặt tiền cơ quan, sân trường, cổng chào</td></tr>
            <tr><td>P6 – <a href="<?php echo $g_url('/man-hinh-led-p10-ngoai-troi/'); ?>">P10</a> ngoài trời</td><td>Từ 8 m trở lên</td><td>Biển quảng cáo tấm lớn, sân vận động</td></tr>
          </tbody>
        </table></div>
        <p>Ngoài điểm ảnh, cần xét thêm nội dung trình chiếu: màn thường xuyên hiển thị văn bản, bảng tính nên chọn P nhỏ hơn một cấp so với màn chủ yếu chiếu video và hình ảnh.</p>
        <p>Về kích thước, màn hình LED được ghép từ module nên kích thước thực tế luôn là bội số của module và lệch nhẹ so với số inch lý thuyết. Bảng quy đổi các cỡ phổ biến có tại trang <a href="<?php echo $g_url('/man-hinh-led-100-200-300-inch/'); ?>">màn hình LED 100, 200, 300 inch</a>.</p>

        <h3 id="led-gia">5. Giá màn hình LED bao nhiêu tiền 1m²?</h3>
        <p>Đơn giá màn hình LED được tính theo m² và phụ thuộc vào điểm ảnh, môi trường trong nhà hay ngoài trời, công nghệ SMD hay COB, thương hiệu module, IC điều khiển và cấu hình bộ xử lý. Khoảng đơn giá tham khảo HacoLED đang công bố:</p>
        <div class="tbl"><table>
          <thead><tr><th>Dòng màn hình</th><th>Đơn giá tham khảo (triệu VNĐ/m²)</th></tr></thead>
          <tbody>
            <tr><td>P2 trong nhà</td><td>18,9 – 22</td></tr>
            <tr><td>P2.5 trong nhà</td><td>14,5 – 18,8</td></tr>
            <tr><td>P3 trong nhà</td><td>12,8 – 15,5</td></tr>
            <tr><td>P4 trong nhà</td><td>11 – 13,8</td></tr>
            <tr><td>P3 ngoài trời</td><td>23,7 – 26,5</td></tr>
            <tr><td>P5 ngoài trời</td><td>12,7 – 17,5</td></tr>
          </tbody>
        </table></div>
        <p class="note">Khoảng đơn giá theo m², thay đổi theo thương hiệu module và cấu hình. Tổng dự toán còn gồm bộ xử lý hình ảnh, kết cấu khung, điện và thi công, được báo chi tiết sau khảo sát.</p>
        <p>Khi so sánh các báo giá, chủ đầu tư nên đối chiếu cùng một cấu hình: thương hiệu và mã module, tần số quét, loại nguồn, card và bộ xử lý, kết cấu khung, phạm vi thi công, thời hạn bảo hành và hồ sơ CO/CQ. Hai báo giá cùng "P2.5" có thể chênh nhau đáng kể chỉ vì khác các hạng mục này.</p>

        <h3 id="led-quy-trinh">6. Quy trình triển khai màn hình LED tại HacoLED</h3>
        <ol>
          <li><strong>Khảo sát hiện trạng:</strong> đo kích thước, kết cấu tường hoặc mặt dựng, nguồn điện, khoảng cách và góc nhìn của người xem.</li>
          <li><strong>Tư vấn giải pháp:</strong> đề xuất điểm ảnh, kích thước và độ phân giải phù hợp nội dung trình chiếu.</li>
          <li><strong>Thiết kế phương án kỹ thuật:</strong> bản vẽ kết cấu, sơ đồ đấu nối, phối cảnh lắp đặt.</li>
          <li><strong>Báo giá chi tiết:</strong> tách từng hạng mục thiết bị, kết cấu, thi công để chủ đầu tư so sánh minh bạch.</li>
          <li><strong>Thi công lắp đặt:</strong> theo tiến độ thống nhất trong hợp đồng.</li>
          <li><strong>Nghiệm thu, bàn giao:</strong> đối chiếu hồ sơ CO/CQ, hướng dẫn vận hành, bảo hành theo hợp đồng.</li>
        </ol>
        <p>Phạm vi từng hạng mục, khác biệt khi thi công trong nhà và ngoài trời, cùng các khoản chi phí ngoài đơn giá màn được trình bày tại trang <a href="<?php echo $g_url('/lap-dat-man-hinh-led/'); ?>">thi công lắp đặt màn hình LED</a>.</p>
        <p>Từ năm 2019, HacoLED đã triển khai hơn 389 công trình cho cơ quan nhà nước, doanh nghiệp và trường học, trong đó có Tổng Công ty Đường sắt Việt Nam, Kiểm toán Nhà nước, Viettel Data Center và Sân bay Cam Ranh. Văn phòng tại Hà Nội, TP.HCM và Tây Nguyên giúp đội kỹ sư khảo sát và hỗ trợ kỹ thuật trên toàn quốc.</p>
      </div>

      <button type="button" id="led-guide-toggle" class="lg:hidden mt-4 w-full inline-flex items-center justify-center gap-2 border border-slate-300 text-slate-800 font-bold text-sm py-3 rounded-xl" aria-expanded="false" aria-controls="led-guide-body">
        <span>Đọc tiếp hướng dẫn</span> <i class="ph-bold ph-caret-down"></i>
      </button>
      <a href="<?php echo esc_url(hacoled_managed_page_url('contact')); ?>" data-quote-open data-track-cta="btn-guide-quote-mobile" class="lg:hidden mt-3 w-full inline-flex items-center justify-center gap-2 bg-[#FBBF24] text-[#5C0612] font-black text-xs uppercase py-4 rounded-xl">
        <i class="ph-bold ph-calculator text-base"></i> Nhận dự toán theo kích thước
      </a>
    </div>
  </div>
  <script>
    (function(){var b=document.getElementById('led-guide-toggle'),c=document.getElementById('led-guide-body');if(!b||!c)return;b.addEventListener('click',function(){var o=c.classList.toggle('is-collapsed');b.setAttribute('aria-expanded',o?'false':'true');b.querySelector('span').textContent=o?'Đọc tiếp hướng dẫn':'Thu gọn';});})();
  </script>
</section>
