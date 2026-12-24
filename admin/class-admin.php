<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

final class Admin {
	const CAPABILITY = 'edit_others_posts';
	const PAGE = 'tn-writing';
	const SETTINGS_PAGE = 'tn-writing-settings';

	private static $page_hooks = array();
	private static $queue_hook = '';
	private static $settings_hook = '';

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_styles' ) );
		add_action( 'admin_init', array( Settings::class, 'register' ) );
		add_action( 'admin_post_tnw_enqueue', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_tnw_batch', array( self::class, 'enqueue_batch' ) );
		add_action( 'admin_post_tnw_manage_schedule', array( self::class, 'manage_schedule' ) );
		add_action( 'admin_post_tnw_change_job', array( self::class, 'change_job' ) );
		add_action( 'admin_post_tnw_review_outline', array( self::class, 'review_outline' ) );
		add_action( 'wp_ajax_tnw_enqueue', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_tnw_review_outline', array( self::class, 'review_outline' ) );
		add_action( 'wp_ajax_tnw_change_job', array( self::class, 'change_job' ) );
		add_action( 'wp_ajax_tnw_workspace_status', array( self::class, 'workspace_status' ) );
		add_action( 'wp_ajax_tnw_run_requested', array( self::class, 'run_requested' ) );
		add_action( 'wp_ajax_tnw_test_api', array( self::class, 'test_api' ) );
		add_action( 'wp_ajax_tnw_update_key', array( self::class, 'update_key' ) );
		add_action( 'admin_post_tnw_test_api', array( self::class, 'test_api' ) );
		add_action( 'admin_post_tnw_update_key', array( self::class, 'update_key' ) );
		add_action( 'add_meta_boxes_post', array( self::class, 'add_review_box' ) );
	}

	public static function menu(): void {
		$queue_hook = add_menu_page( 'TN Writing', 'TN Writing', self::CAPABILITY, self::PAGE, array( self::class, 'queue_page' ), 'dashicons-edit-page', 5.1 );
		self::$queue_hook = $queue_hook;
		add_submenu_page( self::PAGE, __( 'Hàng đợi bài viết', 'tn-writing' ), __( 'Hàng đợi', 'tn-writing' ), self::CAPABILITY, self::PAGE, array( self::class, 'queue_page' ) );
		$settings_hook = add_submenu_page( self::PAGE, __( 'Cài đặt TN Writing', 'tn-writing' ), __( 'Cài đặt', 'tn-writing' ), 'manage_options', self::SETTINGS_PAGE, array( self::class, 'settings_page' ) );
		self::$settings_hook = $settings_hook;
		foreach ( array( $queue_hook, $settings_hook ) as $hook ) {
			if ( $hook ) {
				self::$page_hooks[] = $hook;
			}
		}
	}

	public static function enqueue_styles( string $hook ): void {
		if ( in_array( $hook, self::$page_hooks, true ) ) {
			$path = dirname( __DIR__ ) . '/assets/admin.css';
			wp_enqueue_style( 'tn-writing-admin', plugins_url( 'assets/admin.css', dirname( __DIR__ ) . '/tn-writing.php' ), array(), (string) filemtime( $path ) );
		}
		if ( self::$queue_hook === $hook ) {
			$path = dirname( __DIR__ ) . '/assets/queue.js';
			wp_enqueue_script( 'tn-writing-queue', plugins_url( 'assets/queue.js', dirname( __DIR__ ) . '/tn-writing.php' ), array(), (string) filemtime( $path ), true );
		}
		if ( self::$settings_hook === $hook ) {
			$path = dirname( __DIR__ ) . '/assets/settings.js';
			wp_enqueue_script( 'tn-writing-settings', plugins_url( 'assets/settings.js', dirname( __DIR__ ) . '/tn-writing.php' ), array(), (string) filemtime( $path ), true );
		}
	}

	public static function queue_page(): void {
		self::require_capability( self::CAPABILITY );
		if ( ! Queue::maybe_upgrade() ) {
			wp_die( esc_html__( 'Không thể cập nhật bảng hàng đợi TN Writing.', 'tn-writing' ) );
		}
		$settings  = Settings::get();
		$providers = Settings::providers();
		$author    = self::author_scope();
		$selected = absint( $_GET['tnw_job'] ?? 0 );
		$job = $selected ? Queue::find( $selected, $author ) : null;
		if ( $selected && ! $job ) {
			wp_die( esc_html__( 'Không tìm thấy lượt tạo bài hoặc bạn không có quyền xem.', 'tn-writing' ), '', array( 'response' => 404 ) );
		}
		$page = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$state = $job ? self::job_state( $job, $settings ) : array();
		require __DIR__ . '/views/queue.php';
	}

	private static function status_labels(): array {
		return array(
			'queued'          => __( 'Đang chờ', 'tn-writing' ),
			'running'         => __( 'Đang xử lý', 'tn-writing' ),
			'awaiting_review' => __( 'Chờ duyệt dàn ý', 'tn-writing' ),
			'done'            => __( 'Đã tạo bản nháp', 'tn-writing' ),
			'failed'          => __( 'Lỗi', 'tn-writing' ),
			'cancelled'       => __( 'Đã hủy', 'tn-writing' ),
		);
	}

	private static function render_queue_list( array $settings, int $author, int $page, int $selected ): void {
		$providers = Settings::providers();
		$labels = self::status_labels();
		$daily_limit = Queue::daily_limit_reached( $settings );
		$pages = max( 1, (int) ceil( Queue::count( $author ) / 20 ) );
		$page  = min( $pages, $page );
		$jobs  = Queue::recent( $author, ( $page - 1 ) * 20 );
		require __DIR__ . '/views/queue-list.php';
	}

	private static function render_outline( object $job ): void {
		$labels = self::status_labels();
		$daily_limit = null === $job->result && Queue::daily_limit_reached( Settings::get() );
		require __DIR__ . '/views/outline.php';
	}

	private static function job_label( object $job, array $labels ): string {
		if ( 'queued' === $job->status && ! empty( $job->scheduled_at ) && ! Settings::get()['enabled'] ) {
			return __( 'Lịch tạm dừng', 'tn-writing' );
		}
		if ( Queue::is_backing_off( $job ) ) {
			return __( 'Chờ thử lại', 'tn-writing' );
		}
		if ( 'queued' === $job->status && ( ! $job->requested || ( ! empty( $job->scheduled_at ) && $job->scheduled_at > gmdate( 'Y-m-d H:i:s' ) ) ) ) {
			return __( 'Chờ đến lịch', 'tn-writing' );
		}
		return $labels[ $job->status ] ?? $job->status;
	}

	private static function job_state( object $job, array $settings ): array {
		$start = Queue::can_start_requested( $job, $settings );
		$backoff = Queue::is_backing_off( $job );
		$daily_limit = null === $job->result && Queue::daily_limit_reached( $settings );
		return array(
			'id'      => (int) $job->id,
			'version' => hash( 'sha256', serialize( array( $job->id, $job->stage, $job->status, $job->requested, $job->revision, $job->updated_at, $job->error, $job->post_id, $settings['enabled'], $start, $backoff, $daily_limit ) ) ),
			'poll'    => 'running' === $job->status || ( 'queued' === $job->status && ( $settings['enabled'] || ( $job->requested && empty( $job->scheduled_at ) ) ) ),
			'start'   => $start,
			'delay'   => 'queued' === $job->status && ! $start ? 5000 : 2000,
			'workerTimeout' => ( Provider_Client::timeout_for( $job->provider, $job->stage ) + 20 ) * 1000,
		);
	}

	private static function send_workspace( int $id, string $message = '', string $version = '' ): void {
		$author = self::author_scope();
		$job    = Queue::find( $id, $author );
		if ( ! $job ) {
			wp_send_json_error( array( 'message' => __( 'Không tìm thấy lượt tạo bài hoặc bạn không có quyền xem.', 'tn-writing' ) ), 404 );
		}
		$settings = Settings::get();
		$data     = self::job_state( $job, $settings );
		if ( $data['version'] !== $version ) {
			ob_start();
			self::render_outline( $job );
			$data['outline'] = ob_get_clean();
			ob_start();
			self::render_queue_list( $settings, $author, max( 1, absint( $_POST['paged'] ?? 1 ) ), $id );
			$data['queue'] = ob_get_clean();
		}
		$data['message'] = $message;
		wp_send_json_success( $data );
	}

	public static function workspace_status(): void {
		self::require_capability( self::CAPABILITY );
		check_ajax_referer( 'tnw_workspace' );
		self::send_workspace( absint( $_POST['job_id'] ?? 0 ), '', sanitize_text_field( wp_unslash( $_POST['version'] ?? '' ) ) );
	}

	public static function run_requested(): void {
		self::require_capability( self::CAPABILITY );
		check_ajax_referer( 'tnw_workspace' );
		$id  = absint( $_POST['job_id'] ?? 0 );
		$job = $id ? Queue::find( $id, self::author_scope() ) : null;
		if ( ! $job ) {
			wp_send_json_error( null, 404 );
		}
		if ( ! Queue::can_start_requested( $job, Settings::get() ) ) {
			wp_send_json_success( array( 'dispatched' => false ) );
		}
		if ( 'dispatch' === ( $_POST['mode'] ?? '' ) ) {
			wp_send_json_success( array( 'dispatched' => Queue::dispatch() ) );
		}

		// Finish the browser response before a slow provider call when the server supports it.
		ignore_user_abort( true );
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			add_action( 'shutdown', static function () use ( $id ): void {
				fastcgi_finish_request();
				Queue::run_requested( $id );
			}, 100 );
			wp_send_json_success();
		}
		Queue::run_requested( $id );
		wp_send_json_success();
	}

	public static function settings_page(): void {
		self::require_capability( 'manage_options' );
		$settings  = Settings::get();
		$providers = Settings::providers();
		require __DIR__ . '/views/settings.php';
	}

	public static function manage_schedule(): void {
		self::require_capability( self::CAPABILITY );
		check_admin_referer( 'tnw_manage_schedule' );
		$ids = wp_parse_id_list( (array) ( $_POST['jobs'] ?? array() ) );
		$mode = sanitize_key( $_POST['schedule_action'] ?? '' );
		$result = new \WP_Error( 'tnw_selection', __( 'Chọn một bài để dời lịch hoặc chọn các bài cần hủy.', 'tn-writing' ) );
		$message = '';
		if ( 'move' === $mode && 1 === count( $ids ) ) {
			$result = Queue::reschedule( $ids[0], self::author_scope(), sanitize_text_field( wp_unslash( $_POST['new_time'] ?? '' ) ) );
			$message = __( 'Đã dời lịch viết bài.', 'tn-writing' );
		} elseif ( 'cancel' === $mode && $ids ) {
			$count = 0;
			foreach ( $ids as $id ) {
				$count += (int) Queue::cancel( $id, self::author_scope() );
			}
			$message = sprintf( __( 'Đã hủy %1$d/%2$d bài đã chọn.', 'tn-writing' ), $count, count( $ids ) );
			$result = $count ? true : new \WP_Error( 'tnw_changed', __( 'Các bài đã đổi trạng thái hoặc bạn không có quyền hủy.', 'tn-writing' ) );
		}
		self::redirect_with_notice( self::PAGE, $result, $message, array( 'paged' => max( 1, absint( $_POST['paged'] ?? 1 ) ) ) );
	}

	public static function enqueue_batch(): void {
		self::require_capability( self::CAPABILITY );
		check_admin_referer( 'tnw_batch' );
		$result = Queue::enqueue_batch( wp_unslash( $_POST ), get_current_user_id() );
		self::redirect_with_notice( self::PAGE, $result, is_wp_error( $result ) ? '' : sprintf( __( 'Đã lên lịch %d bài, mỗi ngày một bài.', 'tn-writing' ), $result ) );
	}

	public static function enqueue(): void {
		self::require_capability( self::CAPABILITY );
		check_admin_referer( 'tnw_enqueue' );
		$result = Queue::enqueue( wp_unslash( $_POST ), get_current_user_id(), 'now' === ( $_POST['tnw_mode'] ?? '' ) );
		self::redirect_with_notice(
			self::PAGE,
			$result,
			__( 'Đã đưa yêu cầu tạo dàn ý vào hàng đợi.', 'tn-writing' ),
			is_wp_error( $result ) ? array() : array( 'tnw_job' => $result )
		);
	}

	public static function review_outline(): void {
		self::require_capability( self::CAPABILITY );
		$id = absint( $_POST['job_id'] ?? 0 );
		check_admin_referer( 'tnw_outline_' . $id );
		$action = sanitize_key( wp_unslash( $_POST['review_action'] ?? '' ) );
		$result = Queue::review( $id, self::author_scope(), get_current_user_id(), $action, wp_unslash( $_POST ) );
		$messages = array(
			'save'       => __( 'Đã lưu chỉnh sửa dàn ý.', 'tn-writing' ),
			'regenerate' => __( 'Đã đưa yêu cầu tạo lại dàn ý vào hàng đợi.', 'tn-writing' ),
			'approve'    => __( 'Đã duyệt dàn ý và đưa yêu cầu viết bài vào hàng đợi.', 'tn-writing' ),
		);
		self::redirect_with_notice( self::PAGE, $result, $messages[ $action ] ?? '', array( 'tnw_job' => $id ) );
	}

	public static function change_job(): void {
		self::require_capability( self::CAPABILITY );
		$id = absint( $_POST['job_id'] ?? 0 );
		$mode = sanitize_key( wp_unslash( $_POST['job_mode'] ?? '' ) );
		check_admin_referer( 'tnw_job_' . $id . '_' . $mode );
		$result = false;
		if ( 'cancel' === $mode ) {
			$result = Queue::cancel( $id, self::author_scope() );
		} elseif ( 'retry' === $mode ) {
			$result = Queue::retry( $id, self::author_scope() );
		} elseif ( 'now' === $mode ) {
			$result = Queue::request_now( $id, self::author_scope() );
		}
		if ( ! $result ) {
			$result = new \WP_Error( 'tnw_job', __( 'Lượt tạo bài đã đổi trạng thái hoặc bạn không có quyền xử lý.', 'tn-writing' ) );
		}
		$message = 'cancel' === $mode ? __( 'Đã hủy lượt viết bài.', 'tn-writing' ) : __( 'Đã yêu cầu xử lý lượt tạo bài.', 'tn-writing' );
		self::redirect_with_notice( self::PAGE, $result, $message, array( 'tnw_job' => $id ) );
	}

	public static function test_api(): void {
		self::require_capability( 'manage_options' );
		check_admin_referer( 'tnw_test_api' );
		$id = sanitize_key( wp_unslash( $_POST['provider'] ?? '' ) );
		$provider = Settings::providers()[ $id ] ?? null;
		$result = $provider ? Provider_Client::test( $id ) : new \WP_Error( 'tnw_provider', __( 'Nhà cung cấp AI không hợp lệ.', 'tn-writing' ) );
		self::redirect_with_notice(
			self::SETTINGS_PAGE,
			$result,
			sprintf( __( 'Đã kết nối và nhận phản hồi đúng định dạng từ %s.', 'tn-writing' ), $provider['label'] ?? '' ),
			array( 'tnw_provider' => $id )
		);
	}

	public static function update_key(): void {
		self::require_capability( 'manage_options' );
		$id = sanitize_key( wp_unslash( $_POST['provider'] ?? '' ) );
		check_admin_referer( 'tnw_update_key_' . $id );
		$mode = $_POST['key_mode'] ?? '';
		$args = array( 'tnw_provider' => $id );

		if ( 'remove' === $mode ) {
			self::redirect_with_notice( self::SETTINGS_PAGE, Credentials::remove( $id ), __( 'Đã xóa khóa API.', 'tn-writing' ), $args );
		}
		if ( 'save' !== $mode ) {
			self::redirect_with_notice( self::SETTINGS_PAGE, new \WP_Error( 'tnw_key_action', __( 'Thao tác với khóa API không hợp lệ.', 'tn-writing' ) ), '', $args );
		}

		$value = $_POST['api_key'] ?? '';
		$result = Credentials::save( $id, is_string( $value ) ? wp_unslash( $value ) : '' );
		self::redirect_with_notice( self::SETTINGS_PAGE, $result, __( 'Đã lưu khóa API.', 'tn-writing' ), $args );
	}

	public static function add_review_box( \WP_Post $post ): void {
		if ( get_post_meta( $post->ID, '_tnw_job_id', true ) ) {
			add_meta_box( 'tnw_review', __( 'Ghi chú từ TN Writing', 'tn-writing' ), array( self::class, 'render_review_box' ), 'post', 'side' );
		}
	}

	public static function render_review_box( \WP_Post $post ): void {
		$notes = get_post_meta( $post->ID, '_tnw_review_notes', true );
		$description = get_post_meta( $post->ID, '_tnw_seo_description', true );
		if ( '' !== $notes ) {
			echo wpautop( esc_html( $notes ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Text was escaped above.
		}
		if ( '' !== $description ) {
			echo '<p><strong>' . esc_html__( 'Mô tả SEO đề xuất', 'tn-writing' ) . '</strong><br>' . esc_html( $description ) . '</p>';
		}
	}

	private static function require_capability( string $capability ): void {
		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'tn-writing' ), '', array( 'response' => 403 ) );
		}
	}

	private static function author_scope(): int {
		return current_user_can( 'manage_options' ) ? 0 : get_current_user_id();
	}

	private static function redirect_with_notice( string $page, $result, string $success, array $args = array() ): void {
		if ( wp_doing_ajax() ) {
			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
			}
			if ( self::SETTINGS_PAGE === $page ) {
				wp_send_json_success( array( 'message' => $success ) );
			}
			self::send_workspace( (int) ( $args['tnw_job'] ?? 0 ), $success );
		}
		$token = wp_generate_password( 12, false );
		$key   = 'tnw_notice_' . get_current_user_id() . '_' . $token;
		$error = is_wp_error( $result );
		set_transient( $key, array( 'error' => $error, 'message' => $error ? $result->get_error_message() : $success ), MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( array( 'page' => $page, 'tnw_notice' => $token ) + $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function notice(): void {
		$token = sanitize_text_field( wp_unslash( $_GET['tnw_notice'] ?? '' ) );
		if ( ! preg_match( '/^[a-zA-Z0-9]{12}$/D', $token ) ) {
			return;
		}
		$key = 'tnw_notice_' . get_current_user_id() . '_' . $token;
		$notice = get_transient( $key );
		if ( is_array( $notice ) ) {
			delete_transient( $key );
			printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', $notice['error'] ? 'notice-error' : 'notice-success', esc_html( $notice['message'] ) );
		}
	}

	private static function job_url( int $id, int $page = 1 ): string {
		return add_query_arg( array( 'page' => self::PAGE, 'tnw_job' => $id, 'paged' => $page > 1 ? $page : false ), admin_url( 'admin.php' ) );
	}

	private static function job_button( int $id, string $mode, string $label ): void {
		?>
		<form data-tnw-form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tnw_change_job">
			<input type="hidden" name="job_id" value="<?php echo esc_attr( $id ); ?>">
			<input type="hidden" name="job_mode" value="<?php echo esc_attr( $mode ); ?>">
			<?php wp_nonce_field( 'tnw_job_' . $id . '_' . $mode ); ?>
			<button type="submit" class="button button-small"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}
}
