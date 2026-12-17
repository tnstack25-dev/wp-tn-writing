<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;
$active_page = self::PAGE;
?>
<div class="wrap tnw-admin">
	<?php require __DIR__ . '/header.php'; ?>
	<?php self::notice(); ?>
	<div data-tnw-workspace data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-nonce="<?php echo esc_attr( wp_create_nonce( 'tnw_workspace' ) ); ?>" data-page="<?php echo esc_attr( $page ); ?>"
		data-error="<?php esc_attr_e( 'Không kết nối được với WordPress. Bạn có thể thử lại.', 'tn-writing' ); ?>"
		data-timeout-error="<?php esc_attr_e( 'WordPress phản hồi chậm. Hàng đợi sẽ kiểm tra lại trạng thái.', 'tn-writing' ); ?>"
		data-submission-timeout="<?php esc_attr_e( 'Chưa xác nhận được yêu cầu. Hãy tải lại Hàng đợi để kiểm tra trước khi gửi lại.', 'tn-writing' ); ?>"
		data-loading="<?php esc_attr_e( 'Đang gửi yêu cầu…', 'tn-writing' ); ?>">
		<p class="tnw-feedback" data-tnw-feedback role="status" hidden></p>
		<div class="tnw-workspace-columns">
			<section class="tnw-panel" aria-labelledby="tnw-topic-heading">
				<h2 id="tnw-topic-heading"><?php esc_html_e( 'Tạo dàn ý', 'tn-writing' ); ?></h2>
				<form data-tnw-form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="tnw_enqueue">
					<?php wp_nonce_field( 'tnw_enqueue' ); ?>
					<div class="tnw-field">
						<label for="tnw-keyword"><?php esc_html_e( 'Từ khóa chính', 'tn-writing' ); ?></label>
						<input type="text" id="tnw-keyword" name="keyword" maxlength="200" required>
					</div>
					<div class="tnw-actions">
						<button name="tnw_mode" value="now" type="submit" class="button button-primary"><?php esc_html_e( 'Tạo dàn ý', 'tn-writing' ); ?></button>
					</div>
					<details class="tnw-composer-details">
						<summary><?php esc_html_e( 'Tùy chọn nội dung', 'tn-writing' ); ?></summary>
						<div class="tnw-fields">
							<div class="tnw-field">
								<label for="tnw-topic"><?php esc_html_e( 'Chủ đề', 'tn-writing' ); ?></label>
								<input type="text" id="tnw-topic" name="topic" maxlength="300">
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
							<div class="tnw-field">
								<label for="tnw-provider"><?php esc_html_e( 'Nhà cung cấp AI', 'tn-writing' ); ?></label>
								<select id="tnw-provider" name="provider" required>
									<?php foreach ( $providers as $id => $provider ) : ?>
										<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['provider'], $id ); ?>>
											<?php echo esc_html( $provider['label'] . ( Credentials::get( $id ) ? '' : __( ' (chưa có khóa API)', 'tn-writing' ) ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="tnw-field tnw-full">
								<label for="tnw-brief"><?php esc_html_e( 'Yêu cầu nội dung', 'tn-writing' ); ?></label>
								<textarea id="tnw-brief" name="brief" rows="3" maxlength="12000"></textarea>
							</div>
							<div class="tnw-field">
								<label for="tnw-editor-prompt"><?php esc_html_e( 'Prompt riêng', 'tn-writing' ); ?></label>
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
						<div class="tnw-actions">
							<button name="tnw_mode" value="scheduled" type="submit" class="button"><?php esc_html_e( 'Lên lịch tạo dàn ý', 'tn-writing' ); ?></button>
						</div>
					</details>
					<details class="tnw-composer-details">
						<summary><?php esc_html_e( 'Lên lịch viết bài tự động', 'tn-writing' ); ?></summary>
						<div class="tnw-field">
							<label for="tnw-scheduled-at"><?php printf( esc_html__( 'Ngày giờ bắt đầu (%s)', 'tn-writing' ), esc_html( wp_timezone_string() ) ); ?></label>
							<input id="tnw-scheduled-at" type="datetime-local" name="scheduled_at">
						</div>
						<button name="tnw_mode" value="auto_article" type="submit" class="button button-primary"><?php esc_html_e( 'Lên lịch viết bài', 'tn-writing' ); ?></button>
					</details>
				</form>
				<details class="tnw-composer-details">
					<summary>Lên lịch hàng loạt</summary>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="tnw_batch">
						<?php wp_nonce_field( 'tnw_batch' ); ?>
						<div class="tnw-fields">
							<div class="tnw-field tnw-full"><label for="tnw-keywords">Danh sách từ khóa · mỗi dòng một bài</label><textarea id="tnw-keywords" name="keywords" rows="6" required></textarea></div>
							<div class="tnw-field"><label for="tnw-first-date">Ngày bắt đầu</label><input id="tnw-first-date" type="date" name="start_date" required></div>
							<div class="tnw-field"><label for="tnw-write-time">Giờ viết (<?php echo esc_html( wp_timezone_string() ); ?>)</label><input id="tnw-write-time" type="time" name="write_time" required></div>
							<div class="tnw-field"><label for="tnw-batch-provider">Nhà cung cấp AI</label>
								<select id="tnw-batch-provider" name="provider"><?php foreach ( $providers as $id => $provider ) : ?>
									<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['provider'], $id ); ?>><?php echo esc_html( $provider['label'] ); ?></option>
								<?php endforeach; ?></select></div>
							<div class="tnw-field tnw-full"><label for="tnw-batch-links">Liên kết nội bộ dùng cho các bài trong danh sách</label><textarea id="tnw-batch-links" name="internal_links" rows="3" placeholder="Cụm từ | /duong-dan/"></textarea>
							<p class="description">Để trống để mỗi bài tự tìm liên kết nội bộ theo chủ đề riêng. Chỉ nhập khi muốn dùng chung đích liên kết cho cả lô.</p></div>
						</div>
						<button type="submit" class="button button-primary">Xếp lịch mỗi ngày một bài</button>
					</form>
				</details>
			</section>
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
