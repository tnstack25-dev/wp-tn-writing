<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;
$active_page = self::PAGE;
?>
<div class="wrap tnw-admin tnw-studio">
	<?php require __DIR__ . '/header.php'; ?>
	<?php self::notice(); ?>
	<section class="tnw-hero">
		<div><h2>Viết bài tự động bằng AI</h2><p>Tạo dàn ý từ từ khóa, duyệt nội dung hoặc hẹn lịch viết bản nháp cho website.</p></div>
		<div class="tnw-hero-art" aria-hidden="true"><i></i><b>AI</b><span class="dashicons dashicons-edit"></span></div>
	</section>
	<div data-tnw-workspace data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-nonce="<?php echo esc_attr( wp_create_nonce( 'tnw_workspace' ) ); ?>" data-page="<?php echo esc_attr( $page ); ?>"
		data-error="<?php esc_attr_e( 'Không kết nối được với WordPress. Bạn có thể thử lại.', 'tn-writing' ); ?>"
		data-timeout-error="<?php esc_attr_e( 'WordPress phản hồi chậm. Hàng đợi sẽ kiểm tra lại trạng thái.', 'tn-writing' ); ?>"
		data-submission-timeout="<?php esc_attr_e( 'Chưa xác nhận được yêu cầu. Hãy tải lại Hàng đợi để kiểm tra trước khi gửi lại.', 'tn-writing' ); ?>"
		data-loading="<?php esc_attr_e( 'Đang gửi yêu cầu…', 'tn-writing' ); ?>">
		<p class="tnw-feedback" data-tnw-feedback role="status" hidden></p>
		<div class="tnw-workspace-columns">
			<section class="tnw-panel" aria-labelledby="tnw-topic-heading">
				<h2 id="tnw-topic-heading"><span class="dashicons dashicons-edit"></span> Tạo bài viết mới</h2>
				<div class="tnw-mode-switch" aria-label="Chế độ soạn bài" role="group" hidden>
					<button type="button" class="button" aria-pressed="true" data-compose="now">Tạo dàn ý</button>
					<button type="button" class="button" aria-pressed="false" data-compose="schedule">Hẹn lịch viết</button>
				</div>
				<form id="tnw-compose" data-tnw-form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-batch-nonce="<?php echo esc_attr( wp_create_nonce( 'tnw_batch' ) ); ?>">
					<input type="hidden" name="action" value="tnw_enqueue">
					<?php wp_nonce_field( 'tnw_enqueue' ); ?>
					<div class="tnw-field">
						<label for="tnw-keywords" id="tnw-keyword-label">Từ khóa chính</label>
						<textarea id="tnw-keywords" name="keyword" placeholder="Nhập từ khóa chính" rows="1" maxlength="200" required></textarea>
					</div>
					<div data-schedule-fields hidden>
						<p class="description">Mỗi dòng một bài. Khi bật xử lý theo lịch, AI tự duyệt dàn ý và viết bản nháp vào ngày đã hẹn.</p>
						<div class="tnw-fields">
							<div class="tnw-field"><label for="tnw-first-date">Ngày bắt đầu</label><input id="tnw-first-date" type="date" name="start_date" disabled></div>
							<div class="tnw-field"><label for="tnw-write-time">Giờ viết (<?php echo esc_html( wp_timezone_string() ); ?>)</label><input id="tnw-write-time" type="time" name="write_time" disabled></div>
						</div>
					</div>


						<div class="tnw-fields">
							<div class="tnw-field tnw-full"><label for="tnw-topic"><?php esc_html_e( 'Chủ đề', 'tn-writing' ); ?></label>
								<input type="text" id="tnw-topic" name="topic" placeholder="Nhập chủ đề bài viết" maxlength="300">
							</div>
							<div class="tnw-field">
								<label for="tnw-intent"><?php esc_html_e( 'Ý định tìm kiếm', 'tn-writing' ); ?></label>
								<input type="text" id="tnw-intent" name="search_intent" maxlength="500" placeholder="<?php esc_attr_e( 'So sánh giá trước khi mua', 'tn-writing' ); ?>">
							</div>
							<div class="tnw-field">
								<label for="tnw-category"><?php esc_html_e( 'Chuyên mục', 'tn-writing' ); ?></label>
								<?php wp_dropdown_categories( array(
									'id' => 'tnw-category', 'name' => 'category_id', 'hide_empty' => false, 'hierarchical' => true,
									'show_option_none' => __( 'Dùng chuyên mục mặc định', 'tn-writing' ), 'option_none_value' => '0',
								) ); ?>
							</div>

							<div class="tnw-field tnw-full">
								<label for="tnw-brief"><?php esc_html_e( 'Yêu cầu nội dung', 'tn-writing' ); ?></label>
								<textarea id="tnw-brief" name="brief" placeholder="Nhập yêu cầu về độc giả, phong cách hoặc thông điệp chính" rows="3" maxlength="12000"></textarea>
							</div>
							</div>
					<details class="tnw-composer-details" open>
						<summary>Tùy chọn nâng cao</summary>
						<div class="tnw-fields">
							<div class="tnw-field"><label for="tnw-editor-prompt"><?php esc_html_e( 'Prompt riêng', 'tn-writing' ); ?></label>
								<textarea id="tnw-editor-prompt" name="editor_prompt" rows="4" maxlength="12000" placeholder="<?php esc_attr_e( 'Giọng văn, độc giả, điểm cần nhấn hoặc điều cần tránh', 'tn-writing' ); ?>"></textarea>
							</div>
							<div class="tnw-field">
								<label for="tnw-outline-seed"><?php esc_html_e( 'Dàn ý gợi ý', 'tn-writing' ); ?></label>
								<textarea id="tnw-outline-seed" name="outline_seed" rows="4" maxlength="30000" placeholder="<?php esc_attr_e( 'Dán các đề mục hoặc ý chính bạn muốn AI triển khai', 'tn-writing' ); ?>"></textarea>
							</div>
							<div class="tnw-field tnw-full">
								<label for="tnw-references"><?php esc_html_e( 'Tư liệu tham khảo', 'tn-writing' ); ?></label>
								<textarea id="tnw-references" name="reference_text" rows="4" maxlength="20000" aria-describedby="tnw-references-help"></textarea>
								<p class="description" id="tnw-references-help"><?php esc_html_e( 'Dán đoạn trích và URL nguồn. Plugin gửi yêu cầu và tư liệu đến nhà cung cấp đã chọn.', 'tn-writing' ); ?></p>
							</div>
							<div class="tnw-field tnw-full">
								<label for="tnw-links">Liên kết nội bộ</label>
								<textarea id="tnw-links" name="internal_links" rows="3" placeholder="Cụm từ | /duong-dan/"></textarea>
								<p class="description">Để trống để tự tìm bài đã đăng và chèn tối đa 3 liên kết phù hợp. Nếu muốn chọn đích cụ thể, nhập mỗi dòng một liên kết.</p>
							</div>
						</div>
						<div class="tnw-actions" data-outline-only>
							<button name="tnw_mode" value="scheduled" type="submit" class="button">Tạo dàn ý theo lịch chung</button>
						</div>
					</details>
						<div id="tnw-calendar-preview" hidden>
							<h3>Lịch dự kiến</h3>
							<table class="widefat striped"><thead><tr><th>Ngày giờ viết</th><th>Từ khóa</th><th>Thao tác</th></tr></thead><tbody></tbody></table>
						</div>
					<div class="tnw-actions">
						<button name="tnw_mode" value="now" type="submit" class="button button-primary" data-outline-only>Tạo dàn ý</button>
						<button type="submit" class="button button-primary" id="tnw-confirm-calendar" disabled hidden>Xác nhận lịch viết</button>
					</div>
				</form>
			</section>
			<aside class="tnw-panel tnw-ai-panel">
				<h2><span class="dashicons dashicons-admin-settings"></span> Cài đặt AI</h2>
				<div class="tnw-field">
								<label for="tnw-provider"><?php esc_html_e( 'Nhà cung cấp AI', 'tn-writing' ); ?></label>
								<select form="tnw-compose" id="tnw-provider" name="provider" required>
									<?php foreach ( $providers as $id => $provider ) : ?>
										<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['provider'], $id ); ?>>
											<?php echo esc_html( $provider['label'] . ( Credentials::get( $id ) ? '' : __( ' (chưa có khóa API)', 'tn-writing' ) ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
				<dl class="tnw-ai-defaults">
					<dt>Giọng văn</dt><dd><?php echo esc_html( $settings['voice'] ); ?></dd>
					<dt>Ngôn ngữ</dt><dd><?php echo esc_html( $settings['language'] ); ?></dd>
					<dt>Độ dài mục tiêu</dt><dd><?php echo esc_html( number_format_i18n( $settings['words'] ) ); ?> từ</dd>
				</dl>
				<?php if ( current_user_can( 'manage_options' ) ) : ?><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SETTINGS_PAGE ) ); ?>">Chỉnh cài đặt mặc định</a><?php endif; ?>
				<div class="tnw-suggestions"><h3><span class="dashicons dashicons-lightbulb"></span> Gợi ý nhanh</h3>
					<?php foreach ( array( 'Bài so sánh' => 'So sánh các lựa chọn theo tiêu chí cụ thể và gợi ý trường hợp phù hợp.', 'Bài hướng dẫn' => 'Trình bày các bước thực hiện theo thứ tự, kèm ví dụ minh họa.', 'Bài giới thiệu dịch vụ' => 'Giới thiệu dịch vụ, đối tượng phù hợp và quy trình thực hiện.', 'Câu hỏi thường gặp' => 'Triển khai dưới dạng câu hỏi thường gặp và trả lời ngắn gọn.' ) as $label => $hint ) : ?>
						<button type="button" class="button" data-tnw-hint="<?php echo esc_attr( $hint ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
			</aside>
			<div class="tnw-workspace-preview" data-tnw-preview
				data-id="<?php echo esc_attr( $state['id'] ?? 0 ); ?>"
				data-version="<?php echo esc_attr( $state['version'] ?? '' ); ?>"
				data-poll="<?php echo empty( $state['poll'] ) ? '0' : '1'; ?>"
				data-delay="<?php echo esc_attr( $state['delay'] ?? 2000 ); ?>"
				data-worker-timeout="<?php echo esc_attr( $state['workerTimeout'] ?? 0 ); ?>"
				data-start="<?php echo empty( $state['start'] ) ? '0' : '1'; ?>">
				<?php if ( $job ) : ?>
					<?php self::render_outline( $job ); ?>
				<?php else : ?>
					<section class="tnw-panel" aria-labelledby="tnw-outline-heading">
						<h2 id="tnw-outline-heading"><?php esc_html_e( 'Dàn ý', 'tn-writing' ); ?></h2>
						<div class="tnw-empty">
							<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
							<p><?php esc_html_e( 'Dàn ý sẽ xuất hiện ở đây sau khi AI tạo xong.', 'tn-writing' ); ?></p>
						</div>
					</section>
				<?php endif; ?>
			</div>
		</div>
		<div data-tnw-queue>
			<?php self::render_queue_list( $settings, $author, $page, $selected ); ?>
		</div>
	</div>
</div>
