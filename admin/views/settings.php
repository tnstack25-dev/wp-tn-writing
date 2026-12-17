<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;
$active_page = self::SETTINGS_PAGE;
?>
<div class="wrap tnw-admin">
	<?php require __DIR__ . '/header.php'; ?>
	<?php self::notice(); ?>
	<?php settings_errors(); ?>
	<form id="tnw-test-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="tnw_test_api">
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'tnw_test_api' ) ); ?>">
	</form>
	<?php foreach ( $providers as $id => $provider ) : ?>
		<form id="tnw-key-form-<?php echo esc_attr( $id ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tnw_update_key">
			<input type="hidden" name="provider" value="<?php echo esc_attr( $id ); ?>">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'tnw_update_key_' . $id ) ); ?>">
		</form>
	<?php endforeach; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'tnw_settings' ); ?>
		<section class="tnw-panel" aria-labelledby="tnw-connections-heading">
			<div class="tnw-section-header">
				<div>
					<h2 id="tnw-connections-heading"><?php esc_html_e( 'Kết nối AI', 'tn-writing' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Lưu khóa API và model trước khi kiểm tra kết nối.', 'tn-writing' ); ?></p>
				</div>
				<div class="tnw-field tnw-default-provider">
					<label for="tnw-default-provider"><?php esc_html_e( 'Nhà cung cấp mặc định', 'tn-writing' ); ?></label>
					<select id="tnw-default-provider" name="tnw_settings[provider]">
						<?php foreach ( $providers as $id => $provider ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['provider'], $id ); ?>><?php echo esc_html( $provider['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
			<div class="tnw-provider-grid">
				<?php foreach ( $providers as $id => $provider ) : ?>
					<?php
					$has_key = '' !== Credentials::get( $id );
					$has_record = $has_key || Credentials::has_record( $id );
					$key_status = $has_key ? __( 'Đã lưu khóa', 'tn-writing' ) : __( 'Chưa lưu khóa', 'tn-writing' );
					if ( $has_record && ! $has_key ) {
						$key_status = __( 'Cần nhập lại khóa', 'tn-writing' );
					}
					$form_id = 'tnw-key-form-' . $id;
					$model_pattern = 'nghimmo' === $id ? 'nghi\/claude-[A-Za-z0-9][A-Za-z0-9._\-]{0,86}' : '[A-Za-z0-9][A-Za-z0-9._\-]{0,99}';
					?>
					<div class="tnw-provider">
						<div class="tnw-provider-header">
							<h3><?php echo esc_html( $provider['label'] ); ?></h3>
							<span class="tnw-status <?php echo $has_key ? 'tnw-status--done' : 'tnw-status--queued'; ?>">
								<?php echo esc_html( $key_status ); ?>
							</span>
						</div>
						<div class="tnw-field">
							<label for="tnw-model-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Model', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span></label>
							<input type="text" class="code" id="tnw-model-<?php echo esc_attr( $id ); ?>" name="tnw_settings[models][<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $settings['models'][ $id ] ); ?>" pattern="<?php echo esc_attr( $model_pattern ); ?>" required>
							<?php if ( 'nghimmo' === $id ) : ?>
								<p class="description"><?php esc_html_e( 'API Host', 'tn-writing' ); ?> <code><?php echo esc_html( Provider_Client::NGHIMMO_HOST ); ?></code></p>
							<?php endif; ?>
						</div>
						<div class="tnw-field">
							<label for="tnw-api-key-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Khóa API', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span></label>
							<input type="password" form="<?php echo esc_attr( $form_id ); ?>" id="tnw-api-key-<?php echo esc_attr( $id ); ?>" name="api_key" maxlength="2048" autocomplete="new-password" spellcheck="false" required>
						</div>
						<div class="tnw-provider-actions">
							<button type="submit" form="<?php echo esc_attr( $form_id ); ?>" class="button" name="key_mode" value="save">
								<?php echo $has_record ? esc_html__( 'Thay khóa', 'tn-writing' ) : esc_html__( 'Lưu khóa', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span>
							</button>
							<button type="submit" form="tnw-test-form" class="button" name="provider" value="<?php echo esc_attr( $id ); ?>" aria-describedby="tnw-test-help" <?php disabled( ! $has_key ); ?>>
								<?php esc_html_e( 'Kiểm tra kết nối', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span>
							</button>
							<?php if ( $has_record ) : ?>
								<button type="submit" form="<?php echo esc_attr( $form_id ); ?>" class="button-link-delete" name="key_mode" value="remove" formnovalidate>
									<?php esc_html_e( 'Xóa khóa', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span>
								</button>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="description tnw-caption" id="tnw-test-help"><?php esc_html_e( 'Kiểm tra dùng model đã lưu và có thể phát sinh phí API.', 'tn-writing' ); ?></p>
		</section>

		<div class="tnw-settings-grid">
			<section class="tnw-panel" aria-labelledby="tnw-content-settings">
				<h2 id="tnw-content-settings"><?php esc_html_e( 'Nội dung', 'tn-writing' ); ?></h2>
				<div class="tnw-fields">
					<div class="tnw-field">
						<label for="tnw-language"><?php esc_html_e( 'Ngôn ngữ', 'tn-writing' ); ?></label>
						<input type="text" id="tnw-language" name="tnw_settings[language]" value="<?php echo esc_attr( $settings['language'] ); ?>" required>
					</div>
					<div class="tnw-field">
						<label for="tnw-words"><?php esc_html_e( 'Số từ mục tiêu', 'tn-writing' ); ?></label>
						<input type="number" id="tnw-words" name="tnw_settings[words]" min="200" max="2000" value="<?php echo esc_attr( $settings['words'] ); ?>" required>
					</div>
					<div class="tnw-field tnw-full">
						<label for="tnw-voice"><?php esc_html_e( 'Giọng văn', 'tn-writing' ); ?></label>
						<textarea id="tnw-voice" name="tnw_settings[voice]" rows="3"><?php echo esc_textarea( $settings['voice'] ); ?></textarea>
					</div>
				</div>
			</section>

			<section class="tnw-panel" aria-labelledby="tnw-schedule-settings">
				<h2 id="tnw-schedule-settings"><?php esc_html_e( 'Lịch và giới hạn', 'tn-writing' ); ?></h2>
				<div class="tnw-fields">
					<label class="tnw-checkbox tnw-full" for="tnw-enabled">
						<input type="checkbox" id="tnw-enabled" name="tnw_settings[enabled]" value="1" <?php checked( $settings['enabled'], 1 ); ?>>
						<?php esc_html_e( 'Xử lý chủ đề theo lịch hằng ngày', 'tn-writing' ); ?>
					</label>
					<div class="tnw-field">
						<label for="tnw-start"><?php esc_html_e( 'Giờ bắt đầu', 'tn-writing' ); ?></label>
						<input type="time" id="tnw-start" name="tnw_settings[start]" value="<?php echo esc_attr( $settings['start'] ); ?>" aria-describedby="tnw-start-help" required>
						<p class="description" id="tnw-start-help"><?php echo esc_html( sprintf( __( 'Múi giờ website (%s).', 'tn-writing' ), wp_timezone_string() ) ); ?></p>
					</div>
					<div class="tnw-field">
						<label for="tnw-daily"><?php esc_html_e( 'Giới hạn mỗi ngày', 'tn-writing' ); ?></label>
						<input type="number" id="tnw-daily" name="tnw_settings[daily]" min="1" max="100" value="<?php echo esc_attr( $settings['daily'] ); ?>" aria-describedby="tnw-daily-help" required>
						<p id="tnw-daily-help" class="description"><?php esc_html_e( 'Tính lượt tạo dàn ý, viết bài và thử lại.', 'tn-writing' ); ?></p>
					</div>
				</div>
			</section>
		</div>
		<div class="tnw-actions">
			<?php submit_button( __( 'Lưu cài đặt', 'tn-writing' ), 'primary', 'submit', false ); ?>
		</div>
	</form>
</div>
