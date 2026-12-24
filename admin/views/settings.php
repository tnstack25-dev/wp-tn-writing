<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;
$provider_order = array( 'openai', 'gemini', 'claude', 'nghimmo' );
$provider_icons = array( 'openai' => 'admin-generic', 'gemini' => 'star-filled', 'claude' => 'lightbulb', 'nghimmo' => 'editor-code' );
$sections = array(
	'general'     => array( 'admin-home', __( 'Cài đặt chung', 'tn-writing' ) ),
	'connections' => array( 'admin-plugins', __( 'Kết nối AI (API)', 'tn-writing' ) ),
	'content'     => array( 'media-document', __( 'Cấu hình nội dung', 'tn-writing' ) ),
	'schedule'    => array( 'calendar-alt', __( 'Lịch và giới hạn', 'tn-writing' ) ),
);
$queue_url = admin_url( 'admin.php?page=' . self::PAGE );
$current_provider = sanitize_key( wp_unslash( $_GET['tnw_provider'] ?? '' ) );
$current_provider = isset( $providers[ $current_provider ] ) ? $current_provider : $settings['provider'];
?>
<div class="wrap tnw-admin tnw-settings">
	<header class="tnw-settings-hero">
		<div>
			<h1><?php esc_html_e( 'Cài đặt cấu hình', 'tn-writing' ); ?></h1>
			<p><?php esc_html_e( 'Thiết lập kết nối AI, nội dung và lịch xử lý bài viết của TN Writing.', 'tn-writing' ); ?></p>
		</div>
		<div class="tnw-settings-hero-actions">
			<label class="tnw-settings-switch">
				<input type="checkbox" role="switch" form="tnw-settings-form" name="tnw_settings[enabled]" value="1" <?php checked( $settings['enabled'], 1 ); ?>>
				<?php esc_html_e( 'Xử lý theo lịch', 'tn-writing' ); ?>
			</label>
			<a class="button" href="<?php echo esc_url( $queue_url ); ?>"><span class="dashicons dashicons-list-view" aria-hidden="true"></span><?php esc_html_e( 'Hàng đợi bài viết', 'tn-writing' ); ?></a>
		</div>
	</header>
	<hr class="wp-header-end">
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
	<form id="tnw-settings-form" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'tnw_settings' ); ?>
		<div class="tnw-settings-layout">
		<nav class="tnw-settings-nav" aria-label="<?php esc_attr_e( 'Mục cài đặt', 'tn-writing' ); ?>">
			<?php foreach ( $sections as $id => list( $icon, $label ) ) : ?>
				<a href="#tnw-setting-<?php echo esc_attr( $id ); ?>" <?php if ( 'general' === $id ) : ?>aria-current="location"<?php endif; ?>>
					<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span><?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<div class="tnw-settings-panels">
		<section id="tnw-setting-general" class="tnw-panel" aria-labelledby="tnw-general-heading">
			<header class="tnw-settings-card-heading">
				<span class="dashicons dashicons-admin-home" aria-hidden="true"></span>
				<div><h2 id="tnw-general-heading"><?php esc_html_e( 'Cài đặt chung', 'tn-writing' ); ?></h2><p><?php esc_html_e( 'Thiết lập thông tin cơ bản cho bài viết.', 'tn-writing' ); ?></p></div>
			</header>
			<div class="tnw-fields tnw-settings-card-body">
				<div class="tnw-field">
					<label for="tnw-language"><?php esc_html_e( 'Ngôn ngữ tạo nội dung', 'tn-writing' ); ?></label>
					<input type="text" id="tnw-language" name="tnw_settings[language]" value="<?php echo esc_attr( $settings['language'] ); ?>" required>
				</div>
				<div class="tnw-field">
					<span class="tnw-setting-label"><?php esc_html_e( 'Múi giờ website', 'tn-writing' ); ?></span>
					<span class="tnw-setting-value"><?php echo esc_html( wp_timezone_string() ); ?></span>
				</div>
				<div class="tnw-field">
					<label for="tnw-default-provider"><?php esc_html_e( 'Nhà cung cấp mặc định', 'tn-writing' ); ?></label>
					<select id="tnw-default-provider" name="tnw_settings[provider]">
						<?php foreach ( $providers as $id => $provider ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['provider'], $id ); ?>><?php echo esc_html( $provider['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="tnw-field">
					<span class="tnw-setting-label"><?php esc_html_e( 'Trạng thái bài viết khi tạo', 'tn-writing' ); ?></span>
					<span class="tnw-setting-value"><?php esc_html_e( 'Bản nháp', 'tn-writing' ); ?></span>
				</div>
			</div>
		</section>
		<section id="tnw-setting-connections" class="tnw-panel" aria-labelledby="tnw-connections-heading">
			<header class="tnw-settings-card-heading">
				<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
				<div><h2 id="tnw-connections-heading"><?php esc_html_e( 'Kết nối AI (API)', 'tn-writing' ); ?></h2><p><?php esc_html_e( 'Quản lý model và khóa API của từng nhà cung cấp.', 'tn-writing' ); ?></p></div>
			</header>
			<div class="tnw-settings-card-body">
			<div class="tnw-settings-providers" hidden data-active="<?php echo esc_attr( $current_provider ); ?>" role="group" aria-label="<?php esc_attr_e( 'Nhà cung cấp AI', 'tn-writing' ); ?>">
				<?php foreach ( $provider_order as $id ) : ?>
					<button type="button" class="button" aria-controls="tnw-provider-<?php echo esc_attr( $id ); ?>" aria-pressed="false">
						<span class="dashicons dashicons-<?php echo esc_attr( $provider_icons[ $id ] ); ?>" aria-hidden="true"></span><?php echo esc_html( $providers[ $id ]['label'] ); ?>
					</button>
				<?php endforeach; ?>
			</div>
			<p id="tnw-api-feedback" role="status" hidden></p>
			<div class="tnw-settings-provider-panels">
				<?php foreach ( $provider_order as $id ) : ?>
					<?php
					$provider = $providers[ $id ];
					$has_key = '' !== Credentials::get( $id );
					$has_record = $has_key || Credentials::has_record( $id );
					$key_status = $has_key ? __( 'Đã lưu khóa', 'tn-writing' ) : __( 'Chưa lưu khóa', 'tn-writing' );
					if ( $has_record && ! $has_key ) {
						$key_status = __( 'Cần nhập lại khóa', 'tn-writing' );
					}
					$form_id = 'tnw-key-form-' . $id;
					$model_pattern = 'nghimmo' === $id ? 'nghi\/claude-[A-Za-z0-9][A-Za-z0-9._\-]{0,86}' : '[A-Za-z0-9][A-Za-z0-9._\-]{0,99}';
					?>
					<div class="tnw-provider" id="tnw-provider-<?php echo esc_attr( $id ); ?>">
						<div class="tnw-provider-header">
							<h3><?php echo esc_html( $provider['label'] ); ?></h3>
							<span class="tnw-status <?php echo $has_key ? 'tnw-status--done' : 'tnw-status--queued'; ?>">
								<?php echo esc_html( $key_status ); ?>
							</span>
						</div>
						<div class="tnw-field">
							<label for="tnw-api-key-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Khóa API', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span></label>
							<input type="password" form="<?php echo esc_attr( $form_id ); ?>" id="tnw-api-key-<?php echo esc_attr( $id ); ?>" name="api_key" maxlength="2048" autocomplete="new-password" spellcheck="false" <?php if ( $has_key ) : ?>placeholder="••••••••••••••••"<?php endif; ?> required>
						</div>
						<div class="tnw-field">
							<label for="tnw-model-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Model', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span></label>
							<input type="text" class="code" id="tnw-model-<?php echo esc_attr( $id ); ?>" name="tnw_settings[models][<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $settings['models'][ $id ] ); ?>" pattern="<?php echo esc_attr( $model_pattern ); ?>" required>
							<?php if ( 'nghimmo' === $id ) : ?>
								<p class="description"><?php esc_html_e( 'API Host', 'tn-writing' ); ?> <code><?php echo esc_html( Provider_Client::NGHIMMO_HOST ); ?></code></p>
							<?php endif; ?>
						</div>
						<div class="tnw-provider-actions">
							<button type="submit" form="<?php echo esc_attr( $form_id ); ?>" class="button" name="key_mode" value="save">
								<?php echo $has_record ? esc_html__( 'Thay khóa', 'tn-writing' ) : esc_html__( 'Lưu khóa', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span>
							</button>
							<button type="submit" form="tnw-test-form" class="button" name="provider" value="<?php echo esc_attr( $id ); ?>" aria-describedby="tnw-test-help" <?php disabled( ! $has_key ); ?>>
								<?php esc_html_e( 'Kiểm tra kết nối', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span>
							</button>
							<button type="submit" form="<?php echo esc_attr( $form_id ); ?>" class="button-link-delete" name="key_mode" value="remove" formnovalidate <?php if ( ! $has_record ) : ?>hidden<?php endif; ?>>
								<?php esc_html_e( 'Xóa khóa', 'tn-writing' ); ?><span class="screen-reader-text"> <?php echo esc_html( $provider['label'] ); ?></span>
							</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="description tnw-caption" id="tnw-test-help"><?php esc_html_e( 'Kiểm tra dùng model đã lưu, có thể phát sinh phí API ngoài hạn mức hàng đợi.', 'tn-writing' ); ?></p>
			</div>
		</section>

			<section id="tnw-setting-content" class="tnw-panel" aria-labelledby="tnw-content-settings">
				<header class="tnw-settings-card-heading tnw-settings-card-heading--purple">
					<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
					<div><h2 id="tnw-content-settings"><?php esc_html_e( 'Cấu hình nội dung', 'tn-writing' ); ?></h2><p><?php esc_html_e( 'Thiết lập độ dài và giọng văn cho bài viết.', 'tn-writing' ); ?></p></div>
				</header>
				<div class="tnw-fields tnw-settings-card-body">
					<div class="tnw-field">
						<label for="tnw-words"><?php esc_html_e( 'Số từ mục tiêu', 'tn-writing' ); ?></label>
						<input type="number" id="tnw-words" name="tnw_settings[words]" min="200" max="2000" value="<?php echo esc_attr( $settings['words'] ); ?>" required>
					</div>
					<div class="tnw-field">
						<label for="tnw-voice"><?php esc_html_e( 'Giọng văn', 'tn-writing' ); ?></label>
						<input type="text" id="tnw-voice" name="tnw_settings[voice]" value="<?php echo esc_attr( $settings['voice'] ); ?>">
					</div>
				</div>
			</section>

			<section id="tnw-setting-schedule" class="tnw-panel" aria-labelledby="tnw-schedule-settings">
				<header class="tnw-settings-card-heading">
					<span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
					<div><h2 id="tnw-schedule-settings"><?php esc_html_e( 'Lịch và giới hạn', 'tn-writing' ); ?></h2><p><?php esc_html_e( 'Tắt lịch sẽ tạm dừng cả bài hẹn giờ riêng. Giờ bắt đầu chỉ áp dụng cho lịch chung.', 'tn-writing' ); ?></p></div>
				</header>
				<div class="tnw-fields tnw-settings-card-body">
					<div class="tnw-field">
						<label for="tnw-start"><?php esc_html_e( 'Giờ bắt đầu', 'tn-writing' ); ?></label>
						<input type="time" id="tnw-start" name="tnw_settings[start]" value="<?php echo esc_attr( $settings['start'] ); ?>" aria-describedby="tnw-start-help" required>
						<p class="description" id="tnw-start-help"><?php echo esc_html( sprintf( __( 'Múi giờ website (%s).', 'tn-writing' ), wp_timezone_string() ) ); ?></p>
					</div>
					<div class="tnw-field">
						<label for="tnw-daily"><?php esc_html_e( 'Giới hạn mỗi ngày', 'tn-writing' ); ?></label>
						<input type="number" id="tnw-daily" name="tnw_settings[daily]" min="1" max="100" value="<?php echo esc_attr( $settings['daily'] ); ?>" aria-describedby="tnw-daily-help" required>
						<p id="tnw-daily-help" class="description"><?php esc_html_e( 'Mặc định 12 lượt/ngày. Mỗi bài cần 1 lượt dàn ý và tối đa 8 lượt viết. Thử lại tính riêng trong hạn mức.', 'tn-writing' ); ?></p>
					</div>
				</div>
			</section>
		</div>
		</div>
		<footer class="tnw-settings-footer">
			<button type="button" class="button" id="tnw-settings-defaults" hidden data-defaults="<?php echo esc_attr( wp_json_encode( Settings::defaults() ) ); ?>"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span><?php esc_html_e( 'Khôi phục mặc định', 'tn-writing' ); ?></button>
			<span role="status" id="tnw-settings-reset-status" data-message="<?php esc_attr_e( 'Đã điền giá trị mặc định. Chọn Lưu thay đổi để áp dụng.', 'tn-writing' ); ?>"></span>
			<button type="submit" name="submit" class="button button-primary"><span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Lưu thay đổi', 'tn-writing' ); ?></button>
		</footer>
	</form>
</div>
