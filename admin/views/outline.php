<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;
$is_review = 'outline' === $job->stage && 'awaiting_review' === $job->status;
$label = self::job_label( $job, $labels );
?>
	<section class="tnw-panel" aria-labelledby="tnw-outline-heading">
		<div class="tnw-section-header">
			<div>
				<?php if ( $is_review ) : ?>
					<h2 id="tnw-outline-heading"><?php esc_html_e( 'Bước 2 · Duyệt dàn ý', 'tn-writing' ); ?></h2>
				<?php elseif ( 'outline' === $job->stage ) : ?>
					<h2 id="tnw-outline-heading"><?php esc_html_e( 'Bước 1 · Tạo dàn ý', 'tn-writing' ); ?></h2>
				<?php else : ?>
					<h2 id="tnw-outline-heading"><?php esc_html_e( 'Viết bài', 'tn-writing' ); ?></h2>
				<?php endif; ?>
				<p class="description"><?php echo esc_html( $job->topic ); ?></p>
			</div>
			<span class="tnw-status tnw-status--<?php echo esc_attr( sanitize_key( $job->status ) ); ?>"><?php echo esc_html( $label ); ?></span>
		</div>

		<?php if ( 'article' === $job->stage && 'done' !== $job->status ) : ?>
			<p><?php printf( esc_html__( 'Đã lưu %1$d/%2$d phần viết.', 'tn-writing' ), count( json_decode( $job->sections ?? '[]', true ) ?: array() ), count( Queue::section_plan( $job->outline, json_decode( $job->writing_settings ?? '{}', true )['completed_before_upgrade'] ?? 0 ) ) ); ?></p>
		<?php endif; ?>
		<?php if ( $job->error ) : ?>
			<p class="tnw-job-error"><?php echo esc_html( $job->error ); ?></p>
		<?php endif; ?>
		<?php if ( $is_review ) : ?>
			<form data-tnw-form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tnw_review_outline">
				<input type="hidden" name="job_id" value="<?php echo esc_attr( $job->id ); ?>">
				<input type="hidden" name="revision" value="<?php echo esc_attr( $job->revision ); ?>">
				<?php wp_nonce_field( 'tnw_outline_' . $job->id ); ?>
				<div class="tnw-fields">
					<div class="tnw-field tnw-full">
						<label for="tnw-outline-title"><?php esc_html_e( 'Tiêu đề bài viết', 'tn-writing' ); ?></label>
						<input type="text" id="tnw-outline-title" name="outline_title" value="<?php echo esc_attr( $job->outline_title ); ?>" maxlength="300" required>
					</div>
					<div class="tnw-field tnw-full">
						<label for="tnw-outline"><?php esc_html_e( 'Dàn ý', 'tn-writing' ); ?></label>
						<p class="description"><?php printf( esc_html__( 'Dàn ý hiện đã lưu cần %1$d lượt viết. Các mục liền nhau được gom thành tối đa %2$d phần, chưa tính thử lại.', 'tn-writing' ), count( Queue::section_plan( $job->outline ) ), Queue::MAX_SECTIONS ); ?></p>
						<textarea id="tnw-outline" name="outline" rows="12" maxlength="30000" required><?php echo esc_textarea( $job->outline ); ?></textarea>
					</div>
					<div class="tnw-field tnw-full">
						<label for="tnw-review-prompt"><?php esc_html_e( 'Prompt riêng', 'tn-writing' ); ?></label>
						<textarea id="tnw-review-prompt" name="editor_prompt" rows="4" maxlength="12000" aria-describedby="tnw-review-prompt-help"><?php echo esc_textarea( $job->editor_prompt ); ?></textarea>
						<p class="description" id="tnw-review-prompt-help"><?php esc_html_e( 'Prompt này được dùng khi tạo lại dàn ý hoặc viết bài.', 'tn-writing' ); ?></p>
					</div>
				</div>
				<div class="tnw-actions">
					<button type="submit" name="review_action" value="save" class="button"><?php esc_html_e( 'Lưu chỉnh sửa', 'tn-writing' ); ?></button>
					<button type="submit" name="review_action" value="regenerate" class="button" formnovalidate><?php esc_html_e( 'Tạo lại dàn ý', 'tn-writing' ); ?></button>
					<button type="submit" name="review_action" value="approve" class="button button-primary"><?php esc_html_e( 'Duyệt dàn ý và viết bài', 'tn-writing' ); ?></button>
				</div>
			</form>
		<?php else : ?>
			<?php if ( 'done' === $job->status && ( $edit_link = get_edit_post_link( (int) $job->post_id ) ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( $edit_link ); ?>"><?php esc_html_e( 'Mở bài viết', 'tn-writing' ); ?></a>
			<?php elseif ( 'failed' === $job->status ) : ?>
				<?php self::job_button( (int) $job->id, 'retry', __( 'Thử lại', 'tn-writing' ) ); ?>
			<?php elseif ( 'queued' === $job->status && ! empty( $job->scheduled_at ) && ! Settings::get()['enabled'] ) : ?>
				<p><?php esc_html_e( 'Bài hẹn giờ sẽ tiếp tục khi bật lại xử lý theo lịch và đến hạn.', 'tn-writing' ); ?></p>
			<?php elseif ( Queue::is_backing_off( $job ) ) : ?>
				<p class="description"><?php echo esc_html( sprintf(
					__( 'Dự kiến thử lại lúc %s theo giờ website.', 'tn-writing' ),
					get_date_from_gmt( $job->available_at, get_option( 'date_format' ) . ' H:i:s' )
				) ); ?></p>
				<?php self::job_button( (int) $job->id, 'retry', __( 'Thử lại ngay', 'tn-writing' ) ); ?>
			<?php elseif ( 'queued' === $job->status && $daily_limit ) : ?>
				<p class="description"><?php esc_html_e( 'Đã dùng hết giới hạn gọi AI hôm nay. Lượt này sẽ chờ đến khi có lượt gọi mới.', 'tn-writing' ); ?></p>
			<?php elseif ( 'queued' === $job->status && ! $job->requested ) : ?>
				<?php self::job_button( (int) $job->id, 'now', __( 'Tạo dàn ý ngay', 'tn-writing' ) ); ?>
			<?php elseif ( in_array( $job->status, array( 'queued', 'running' ), true ) ) : ?>
				<p class="description">
					<?php
					if ( 'running' === $job->status ) {
						printf( esc_html__( 'Đang đợi %1$s trả lời. Mỗi yêu cầu API chờ tối đa %2$d giây.', 'tn-writing' ), esc_html( Settings::providers()[ $job->provider ]['label'] ?? $job->provider ), Provider_Client::timeout_for( $job->provider, $job->stage ) );
					} else {
						esc_html_e( 'Đang chờ tiến trình nền tiếp nhận yêu cầu.', 'tn-writing' );
					}
					?>
				</p>
				<noscript><a href="<?php echo esc_url( self::job_url( (int) $job->id ) ); ?>"><?php esc_html_e( 'Cập nhật trạng thái', 'tn-writing' ); ?></a></noscript>
			<?php endif; ?>
			<?php if ( 'article' === $job->stage && $job->outline ) : ?>
				<details class="tnw-brief-details">
					<summary><?php esc_html_e( 'Dàn ý đã duyệt', 'tn-writing' ); ?></summary>
					<p><strong><?php echo esc_html( $job->outline_title ); ?></strong></p>
					<div class="tnw-brief-text"><?php echo esc_html( $job->outline ); ?></div>
				</details>
			<?php endif; ?>
		<?php endif; ?>
	</section>

	<?php
	$brief = array(
		__( 'Từ khóa chính', 'tn-writing' )   => $job->keyword,
		__( 'Ý định tìm kiếm', 'tn-writing' )  => $job->search_intent,
		__( 'Yêu cầu nội dung', 'tn-writing' ) => $job->brief,
		__( 'Dàn ý gợi ý', 'tn-writing' )     => $job->outline_seed,
		__( 'Tư liệu tham khảo', 'tn-writing' ) => $job->reference_text,
	);
	$brief = array_filter( $brief, static function ( $value ): bool {
		return is_string( $value ) && '' !== $value;
	} );
	if ( $brief ) :
		?>
		<details class="tnw-panel tnw-brief-details">
			<summary><?php esc_html_e( 'Xem brief bài viết', 'tn-writing' ); ?></summary>
			<dl>
				<?php foreach ( $brief as $name => $value ) : ?>
					<dt><?php echo esc_html( $name ); ?></dt>
					<dd class="tnw-brief-text"><?php echo esc_html( $value ); ?></dd>
				<?php endforeach; ?>
			</dl>
		</details>
	<?php endif; ?>
