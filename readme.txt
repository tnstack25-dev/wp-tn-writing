=== TN Writing ===
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.9.0
License: GPLv2 or later

Tạo bản nháp WordPress từ chủ đề bằng OpenAI, Claude hoặc Gemini.

== Installation ==

1. Kích hoạt TN Writing trong mục Plugin của WordPress. Trên Multisite, kích hoạt riêng ở từng website.
2. Mở TN Writing > Cài đặt, nhập khóa API vào thẻ nhà cung cấp rồi bấm Lưu khóa. Nếu đã dùng phiên bản cũ với khóa trong cấu hình máy chủ, nhập khóa lại tại đây.
3. Chọn nhà cung cấp và model, rồi bấm Lưu thay đổi. Bấm Kiểm tra kết nối trong thẻ nhà cung cấp để xác thực khóa, model và phản hồi. Lượt kiểm tra có thể phát sinh phí.
4. Mở TN Writing > Hàng đợi, nhập từ khóa rồi bấm Tạo dàn ý. Mở Tùy chọn nội dung nếu muốn thêm chủ đề, ý định tìm kiếm, yêu cầu, prompt, tư liệu, dàn ý gợi ý hoặc lên lịch.
5. Dàn ý xuất hiện trong cột bên cạnh ngay khi AI hoàn thành. Có thể sửa tiêu đề và dàn ý rồi bấm Duyệt dàn ý và viết bài tại chỗ. Khi AI viết xong, nút Mở bài viết xuất hiện để mở bản nháp trong WordPress.

Chọn Claude (Nghimmo) để dùng host https://api.nghimmo.com/v1 và model nghi/claude-opus-4.8. Có thể chọn đây làm nhà cung cấp mặc định hoặc chọn riêng khi thêm chủ đề.

== Description ==

Quản trị viên cấu hình API, lịch và giới hạn tạo bài. Biên tập viên có thể thêm chủ đề và xem những lượt mình đã yêu cầu. Plugin lưu bài ở trạng thái bản nháp và thêm ghi chú biên tập vào màn hình sửa bài. Khi Rank Math hoạt động, plugin lưu mô tả SEO và từ khóa chính vào metadata của Rank Math.

Lịch tự động mặc định đang tạm dừng. Khi bật, hàng đợi xử lý một lượt mỗi lần WP-Cron chạy, từ giờ bắt đầu theo múi giờ website đến hết ngày. Tạo dàn ý ngay hoặc duyệt để viết bài đưa lượt lên hàng đợi ưu tiên, kể cả khi lịch tự động tạm dừng. Tắt lịch sẽ tạm dừng cả bài hẹn giờ riêng và các phần chưa bắt đầu của bài hẹn giờ. Khi bật lại, bài hẹn giờ đã đến hạn sẽ tiếp tục ở lần xử lý tiếp theo. Giờ bắt đầu chỉ áp dụng cho lịch chung.

Mặc định mới là 12 lượt AI mỗi ngày, giữ nguyên hạn mức đã lưu. Mỗi bài mới dùng một lượt tạo dàn ý và tối đa 8 lượt viết. Dàn ý dài được gom theo thứ tự. Mỗi lần tạo lại hoặc thử lại cũng dùng một lượt. Kiểm tra kết nối là thao tác riêng ngoài hạn mức hàng đợi.

Model, ngôn ngữ, giọng văn và số từ được lưu theo bài khi xếp hàng. Bài cũ chưa có cấu hình riêng dùng cấu hình tại lần xử lý AI kế tiếp. Khóa API luôn lấy từ cài đặt hiện hành.

WP-Cron thông thường cần lượt truy cập. Khi cần chạy đều, cấu hình cron hệ thống gọi wp-cron.php mỗi 5 phút theo hướng dẫn WordPress: https://developer.wordpress.org/plugins/cron/hooking-wp-cron-into-the-system-task-scheduler/

Plugin mã hóa riêng từng khóa API trong cơ sở dữ liệu bằng khóa dẫn xuất từ WordPress auth salts. Nếu auth salts thay đổi, nhập lại các khóa API. Quản trị viên có thể thay hoặc xóa khóa trong thẻ tương ứng.

API nhận brief, tư liệu, thiết lập viết và dàn ý gợi ý hoặc dàn ý đã duyệt tùy theo bước. Plugin gửi tư liệu dưới dạng văn bản. Dán trích đoạn cần sử dụng nếu tư liệu hiện chỉ có URL.

Khi tắt plugin, lịch xử lý được gỡ. Hàng đợi, cài đặt và các bài viết được giữ lại để có thể tiếp tục khi kích hoạt lại.

== Changelog ==

= 1.9.0 =
* Làm mới trang cài đặt, quản lý khóa API và kiểm tra kết nối tại chỗ.
* Tạm dừng cả lịch riêng khi tắt lịch. Giữ cấu hình viết theo từng bài.
* Gom dàn ý dài thành tối đa 8 phần, điều chỉnh số từ theo tiến độ và bổ sung ngữ cảnh. Hạn mức mặc định mới là 12 lượt/ngày, giữ nguyên hạn mức đã lưu.

= 1.8.0 =
* Nhận bản cập nhật từ GitHub Releases trong màn hình Plugin của WordPress. Để cài tự động, bật tự động cập nhật cho TN Writing trên từng website.

= 1.7.0 =
* Tự tìm bài đã đăng và gắn tối đa ba liên kết trong nội dung khi danh sách liên kết thủ công để trống.

= 1.6.0 =
* Xếp lịch theo danh sách từ khóa, mỗi ngày một bài theo giờ website. Chèn liên kết nội bộ từ các cặp cụm từ và URL.

= 1.5.0 =
* Lên lịch riêng theo ngày giờ website cho từng bài. Khi đến hạn, hàng đợi tự tạo và duyệt dàn ý rồi viết từng mục thành bản nháp.

= 1.4.0 =
* Sau một lần duyệt, AI viết và lưu từng mục. Mỗi mục sử dụng một lượt API. Khi thử lại, hàng đợi tiếp tục từ mục chưa lưu.

= 1.3.2 =
* Nhận phản hồi theo luồng SSE cho Claude qua Nghimmo và dùng thời gian chờ riêng cho dàn ý và bài viết. Hàng đợi hiển thị khi hết lượt gọi API trong ngày.

= 1.3.1 =
* Tách khởi chạy tác vụ khỏi việc theo dõi trạng thái, hiển thị thời điểm thử lại, báo lỗi API hết thời gian chờ và khôi phục lượt xử lý bị gián đoạn.

= 1.3.0 =
* Nhập từ khóa, theo dõi dàn ý và duyệt để viết bài ngay trên trang Hàng đợi.

= 1.2.0 =
* Thêm bước tạo dàn ý từ brief và bước duyệt dàn ý trước khi viết bài.

= 1.1.0 =
* Lưu, thay và xóa khóa API ngay trong WordPress. Khóa được mã hóa trong cơ sở dữ liệu.

= 1.0.1 =
* Thêm Claude (Nghimmo) qua Anthropic Messages với khóa API riêng.

= 1.0.0 =
* Hàng đợi bản nháp, lịch hằng ngày, tích hợp OpenAI, Claude, Gemini và Rank Math.
