<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;
?>
	<section class="tnw-panel" aria-labelledby="tnw-queue-heading">
		<div class="tnw-section-header">
			<div>
				<h2 id="tnw-queue-heading"><?php esc_html_e( 'Hàng đợi bài viết', 'tn-writing' ); ?></h2>
				<p class="description">
					<?php
					if ( $settings['enabled'] ) {
						printf( esc_html__( 'Bắt đầu từ %s theo giờ website.', 'tn-writing' ), esc_html( $settings['start'] ) );
						echo ' ';
					}
						printf( esc_html__( 'Giới hạn %d lượt gọi AI mỗi ngày, gồm cả tạo dàn ý và viết bài.', 'tn-writing' ), (int) $settings['daily'] );
					?>
				</p>
			</div>
			<span class="tnw-status <?php echo $settings['enabled'] ? 'tnw-status--done' : 'tnw-status--queued'; ?>">
				<?php echo $settings['enabled'] ? esc_html__( 'Lịch đang bật', 'tn-writing' ) : esc_html__( 'Lịch tạm dừng', 'tn-writing' ); ?>
			</span>
		</div>
		<?php if ( ! $jobs ) : ?>
			<div class="tnw-empty">
				<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
				<p><?php esc_html_e( 'Hàng đợi chưa có chủ đề.', 'tn-writing' ); ?></p>
			</div>
		<?php else : ?>
			<form id="tnw-manage-schedule" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tnw_manage_schedule">
				<input type="hidden" name="paged" value="<?php echo esc_attr( $page ); ?>">
				<?php wp_nonce_field( 'tnw_manage_schedule' ); ?>
				<label>Ngày giờ mới (<?php echo esc_html( wp_timezone_string() ); ?>) <input type="datetime-local" name="new_time"></label>
				<button class="button" name="schedule_action" value="move">Dời lịch một bài đã chọn</button>
				<button class="button" name="schedule_action" value="cancel">Hủy các bài đã chọn</button>
			</form>
			<div class="tnw-table-wrap" role="region" tabindex="0" aria-labelledby="tnw-queue-heading">
				<table class="widefat tnw-table" aria-labelledby="tnw-queue-heading">
					<thead>
						<tr>
							<th scope="col">Chọn</th>
							<th scope="col"><?php esc_html_e( 'Chủ đề', 'tn-writing' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Nhà cung cấp', 'tn-writing' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Trạng thái', 'tn-writing' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Cập nhật', 'tn-writing' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Thao tác', 'tn-writing' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $jobs as $job ) : ?>
							<tr<?php if ( $selected === (int) $job->id ) : ?> class="tnw-selected-job"<?php endif; ?>>
								<td><?php if ( $job->scheduled_at && Queue::can_cancel( $job ) ) : ?>
									<input type="checkbox" form="tnw-manage-schedule" name="jobs[]" value="<?php echo esc_attr( $job->id ); ?>" aria-label="<?php echo esc_attr( 'Chọn ' . $job->topic ); ?>">
								<?php endif; ?></td>
								<th scope="row"><?php echo esc_html( $job->topic ); ?>
									<?php if ( $job->scheduled_at ) : ?>
										<p class="description"><?php printf( esc_html__( 'Lịch viết tự động · %s', 'tn-writing' ), esc_html( get_date_from_gmt( $job->scheduled_at, get_option( 'date_format' ) . ' H:i' ) ) ); ?></p>
									<?php endif; ?>
								</th>
								<td><?php echo esc_html( $providers[ $job->provider ]['label'] ?? $job->provider ); ?></td>
								<td>
									<?php
									$label = self::job_label( $job, $labels );
									?>
									<span class="tnw-status tnw-status--<?php echo esc_attr( sanitize_key( $job->status ) ); ?>"><?php echo esc_html( $label ); ?></span>
									<?php if ( $daily_limit && 'queued' === $job->status && $job->requested && ! $job->has_result ) : ?>
										<p class="description tnw-stage"><?php esc_html_e( 'Đã hết lượt gọi AI hôm nay.', 'tn-writing' ); ?></p>
									<?php endif; ?>
									<?php if ( 'legacy' !== $job->stage && ! in_array( $job->status, array( 'done', 'awaiting_review' ), true ) ) : ?>
										<p class="description tnw-stage"><?php echo 'outline' === $job->stage ? esc_html__( 'Tạo dàn ý', 'tn-writing' ) : esc_html__( 'Viết theo dàn ý đã duyệt', 'tn-writing' ); ?></p>
									<?php endif; ?>
									<?php if ( $job->error ) : ?>
										<p class="tnw-job-error"><?php echo esc_html( $job->error ); ?></p>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( get_date_from_gmt( $job->updated_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td>
								<td>
									<?php if ( 'done' === $job->status && ( $edit_link = get_edit_post_link( (int) $job->post_id ) ) ) : ?>
										<a class="button button-small" href="<?php echo esc_url( $edit_link ); ?>"><?php esc_html_e( 'Mở bài viết', 'tn-writing' ); ?></a>
									<?php elseif ( 'awaiting_review' === $job->status ) : ?>
										<a class="button button-small button-primary" data-tnw-job="<?php echo esc_attr( $job->id ); ?>" href="<?php echo esc_url( self::job_url( (int) $job->id, $page ) ); ?>"><?php esc_html_e( 'Duyệt dàn ý', 'tn-writing' ); ?></a>
									<?php elseif ( 'failed' === $job->status ) : ?>
										<?php self::job_button( (int) $job->id, 'retry', __( 'Thử lại', 'tn-writing' ) ); ?>
									<?php elseif ( Queue::is_backing_off( $job ) ) : ?>
										<?php self::job_button( (int) $job->id, 'retry', __( 'Thử lại ngay', 'tn-writing' ) ); ?>
									<?php elseif ( 'queued' === $job->status && ! $job->requested ) : ?>
										<?php self::job_button( (int) $job->id, 'now', __( 'Tạo ngay', 'tn-writing' ) ); ?>
									<?php elseif ( 'legacy' !== $job->stage && ! in_array( $job->status, array( 'done', 'cancelled' ), true ) ) : ?>
										<a data-tnw-job="<?php echo esc_attr( $job->id ); ?>" href="<?php echo esc_url( self::job_url( (int) $job->id, $page ) ); ?>"><?php esc_html_e( 'Xem tiến độ', 'tn-writing' ); ?></a>
									<?php endif; ?>
									<?php if ( Queue::can_cancel( $job ) ) : ?>
										<?php self::job_button( (int) $job->id, 'cancel', __( 'Hủy lượt viết', 'tn-writing' ) ); ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
		<?php if ( $pages > 1 ) : ?>
			<nav class="tnw-pagination" aria-label="<?php esc_attr_e( 'Phân trang hàng đợi', 'tn-writing' ); ?>">
				<?php
				$base = str_replace( '999999999', '%#%', self::job_url( $selected, 999999999 ) );
				echo wp_kses_post( paginate_links( array( 'base' => $base, 'format' => '', 'current' => $page, 'total' => $pages ) ) );
				?>
			</nav>
		<?php endif; ?>
	</section>
