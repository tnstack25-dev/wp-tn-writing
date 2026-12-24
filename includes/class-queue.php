<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

final class Queue {
	const CRON_HOOK = 'tnw_process_queue';
	const WAKE_HOOK = 'tnw_process_requested';
	const SCHEDULE_HOOK = 'tnw_start_scheduled_article';
	const RETRY_HOOK = 'tnw_retry_queue';
	private const INTERVAL = 'tnw_five_minutes';
	private const USAGE = 'tnw_daily_usage';
	private const SCHEMA_OPTION = 'tnw_queue_schema';
	private const SCHEMA_VERSION = '6';
	public const MAX_SECTIONS = 8;

	private static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'tnw_jobs';
	}

	public static function schedules( array $schedules ): array {
		$schedules[ self::INTERVAL ] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => __( 'Mỗi 5 phút (TN Writing)', 'tn-writing' ),
		);
		return $schedules;
	}

	public static function activate( bool $network_wide = false ): void {
		if ( $network_wide ) {
			wp_die( esc_html__( 'Hãy kích hoạt TN Writing riêng trên từng website.', 'tn-writing' ) );
		}
		if ( ! self::maybe_upgrade() ) {
			wp_die( esc_html__( 'Không thể cập nhật bảng hàng đợi TN Writing.', 'tn-writing' ) );
		}
		if ( ! wp_next_scheduled( self::CRON_HOOK ) && ! wp_schedule_event( time() + MINUTE_IN_SECONDS, self::INTERVAL, self::CRON_HOOK ) ) {
			wp_die( esc_html__( 'Không thể đăng ký lịch xử lý TN Writing.', 'tn-writing' ) );
		}
	}

	public static function maybe_upgrade(): bool {
		if ( self::SCHEMA_VERSION === get_option( self::SCHEMA_OPTION ) ) {
			return true;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = self::table();
		$collation = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			token char(36) NOT NULL,
			topic text NOT NULL,
			keyword text NOT NULL,
			search_intent text NULL,
			brief longtext NOT NULL,
			reference_text longtext NOT NULL,
			editor_prompt longtext NULL,
			outline_seed longtext NULL,
			outline_title text NULL,
			outline longtext NULL,
			category_id bigint(20) unsigned NOT NULL DEFAULT 0,
			author_id bigint(20) unsigned NOT NULL,
			provider varchar(20) NOT NULL,
			stage varchar(20) NOT NULL DEFAULT 'legacy',
			revision bigint(20) unsigned NOT NULL DEFAULT 0,
			approved_at datetime NULL,
			approved_by bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'queued',
			requested tinyint(1) unsigned NOT NULL DEFAULT 0,
			attempts smallint(5) unsigned NOT NULL DEFAULT 0,
			post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			available_at datetime NOT NULL,
			scheduled_at datetime NULL,
			internal_links longtext NULL,
			updated_at datetime NOT NULL,
			result longtext NULL,
			sections longtext NULL,
			writing_settings longtext NULL,
			error text NULL,
			PRIMARY KEY  (id),
			KEY queue (status,requested,available_at,id)
		) {$collation};" );
		$required = array( 'scheduled_at', 'sections', 'search_intent', 'editor_prompt', 'outline_seed', 'outline_title', 'outline', 'stage', 'revision', 'approved_at', 'approved_by' );
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}" );
		if ( array_diff( array_merge( $required, array( 'internal_links', 'writing_settings' ) ), $columns ) ) {
			return false;
		}
		// An older job with a saved article can still finish without another API call.
		$migrated = $wpdb->query( "UPDATE {$table} SET stage = 'outline', attempts = 0
			WHERE stage = 'legacy' AND status IN ('queued', 'failed') AND post_id = 0 AND result IS NULL" );
		if ( false === $migrated ) {
			return false;
		}
		update_option( self::SCHEMA_OPTION, self::SCHEMA_VERSION, false );
		return true;
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::CRON_HOOK );
		wp_clear_scheduled_hook( self::WAKE_HOOK );
		wp_unschedule_hook( self::RETRY_HOOK );
		wp_unschedule_hook( self::SCHEDULE_HOOK );
	}

	private static function snapshot( string $provider, int $completed = 0 ): string {
		$settings = Settings::get();
		return wp_json_encode( array(
			'models'   => array( $provider => $settings['models'][ $provider ] ),
			'voice'    => $settings['voice'],
			'language' => $settings['language'],
			'words'    => $settings['words'],
			'completed_before_upgrade' => $completed,
		), JSON_UNESCAPED_UNICODE );
	}

	public static function enqueue( array $input, int $author, bool $requested ) {
		global $wpdb;
		if ( ! self::maybe_upgrade() ) {
			return new \WP_Error( 'tnw_database', __( 'Không thể cập nhật bảng hàng đợi TN Writing.', 'tn-writing' ) );
		}
		$topic    = sanitize_text_field( $input['topic'] ?? '' );
		$keyword  = sanitize_text_field( $input['keyword'] ?? '' );
		$topic    = '' === $topic ? $keyword : $topic;
		$provider = sanitize_key( $input['provider'] ?? '' );
		$category = absint( $input['category_id'] ?? 0 );
		if ( '' === $topic || ! isset( Settings::providers()[ $provider ] ) || ( $category && ! term_exists( $category, 'category' ) ) ) {
			return new \WP_Error( 'tnw_topic', __( 'Hãy nhập từ khóa hoặc chủ đề và chọn nhà cung cấp, chuyên mục hợp lệ.', 'tn-writing' ) );
		}
		if ( '' === Credentials::get( $provider ) ) {
			return new \WP_Error( 'tnw_key', __( 'Hãy cấu hình khóa API cho nhà cung cấp đã chọn.', 'tn-writing' ) );
		}
		$content = array(
			'keyword'        => $keyword,
			'search_intent'  => sanitize_text_field( $input['search_intent'] ?? '' ),
			'brief'          => sanitize_textarea_field( $input['brief'] ?? '' ),
			'reference_text' => sanitize_textarea_field( $input['reference_text'] ?? '' ),
			'editor_prompt'  => sanitize_textarea_field( $input['editor_prompt'] ?? '' ),
			'outline_seed'   => sanitize_textarea_field( $input['outline_seed'] ?? '' ),
		);
		$limits = array( 'topic' => 300, 'keyword' => 200, 'search_intent' => 500, 'brief' => 12000, 'reference_text' => 20000, 'editor_prompt' => 12000, 'outline_seed' => 30000 );
		foreach ( array( 'topic' => $topic ) + $content as $field => $value ) {
			if ( mb_strlen( $value ) > $limits[ $field ] ) {
				return new \WP_Error( 'tnw_brief_length', __( 'Một trường trong brief vượt quá độ dài cho phép.', 'tn-writing' ) );
			}
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$links = Internal_Links::parse( (string) ( $input['internal_links'] ?? '' ) );
		if ( is_wp_error( $links ) ) {
			return $links;
		}
		$scheduled = null;
		if ( 'auto_article' === ( $input['tnw_mode'] ?? '' ) ) {
			$value = $input['scheduled_at'] ?? '';
			$date = is_string( $value ) && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value )
				? \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() ) : false;
			if ( ! $date || $date->format( 'Y-m-d\TH:i' ) !== $value || $date->getTimestamp() <= time() ) {
				return new \WP_Error( 'tnw_schedule_date', __( 'Hãy chọn ngày và giờ bắt đầu trong tương lai theo múi giờ website.', 'tn-writing' ) );
			}
			$scheduled = gmdate( 'Y-m-d H:i:s', $date->getTimestamp() );
			$requested = true;
		}
		$saved = $wpdb->insert( self::table(), $content + array(
			'token'          => wp_generate_uuid4(),
			'topic'          => $topic,
			'category_id'    => $category,
			'author_id'      => $author,
			'provider'       => $provider,
			'writing_settings' => self::snapshot( $provider ),
			'stage'          => 'outline',
			'requested'      => (int) $requested,
			'scheduled_at'   => $scheduled,
			'internal_links' => wp_json_encode( $links ),
			'available_at'   => $scheduled ?? $now,
			'updated_at'     => $now,
		) );
		if ( ! $saved ) {
			return new \WP_Error( 'tnw_database', __( 'Không thể lưu chủ đề vào hàng đợi.', 'tn-writing' ) );
		}
		$id = (int) $wpdb->insert_id;
		if ( $scheduled ) {
			wp_schedule_single_event( $date->getTimestamp(), self::SCHEDULE_HOOK, array( $id ) );
		} elseif ( $requested ) {
			self::wake();
		}
		return $id;
	}

	public static function enqueue_batch( array $input, int $author ) {
		global $wpdb;
		$keywords = array_values( array_filter( array_map( 'sanitize_text_field', preg_split( '/\R/u', (string) ( $input['keywords'] ?? '' ) ) ), 'strlen' ) );
		if ( ! $keywords || max( array_map( 'mb_strlen', $keywords ) ) > 200 ) {
			return new \WP_Error( 'tnw_keywords', __( 'Nhập mỗi dòng một từ khóa, tối đa 200 ký tự cho mỗi từ khóa.', 'tn-writing' ) );
		}
		$provider = sanitize_key( $input['provider'] ?? '' );
		if ( ! isset( Settings::providers()[ $provider ] ) || '' === Credentials::get( $provider ) ) {
			return new \WP_Error( 'tnw_key', __( 'Hãy chọn nhà cung cấp đã cấu hình khóa API.', 'tn-writing' ) );
		}
		$links = Internal_Links::parse( (string) ( $input['internal_links'] ?? '' ) );
		if ( is_wp_error( $links ) ) {
			return $links;
		}
		$start = ( $input['start_date'] ?? '' ) . 'T' . ( $input['write_time'] ?? '' );
		$date = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $start )
			? \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $start, wp_timezone() ) : false;
		if ( ! $date || $date->format( 'Y-m-d\TH:i' ) !== $start || $date->getTimestamp() <= time() ) {
			return new \WP_Error( 'tnw_date', __( 'Hãy chọn ngày giờ bắt đầu hợp lệ trong tương lai.', 'tn-writing' ) );
		}
		if ( ! self::maybe_upgrade() ) {
			return new \WP_Error( 'tnw_database', __( 'Không thể cập nhật bảng hàng đợi.', 'tn-writing' ) );
		}
		$snapshot = self::snapshot( $provider );
		$rows = array();
		$times = array();
		$category = absint( $input['category_id'] ?? 0 );
		if ( $category && ! term_exists( $category, 'category' ) ) {
			return new \WP_Error( 'tnw_category', __( 'Chuyên mục không hợp lệ.', 'tn-writing' ) );
		}
		$details = array();
		foreach ( array( 'topic' => 300, 'brief' => 12000, 'reference_text' => 20000, 'editor_prompt' => 12000, 'search_intent' => 500, 'outline_seed' => 30000 ) as $field => $limit ) {
			$details[ $field ] = in_array( $field, array( 'topic', 'search_intent' ), true )
				? sanitize_text_field( $input[ $field ] ?? '' ) : sanitize_textarea_field( $input[ $field ] ?? '' );
			if ( mb_strlen( $details[ $field ] ) > $limit ) {
				return new \WP_Error( 'tnw_brief_length', __( 'Một trường trong brief vượt quá độ dài cho phép.', 'tn-writing' ) );
			}
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		foreach ( $keywords as $offset => $keyword ) {
			$day = $date->modify( '+' . $offset . ' days' );
			if ( $day->format( 'H:i' ) !== $date->format( 'H:i' ) ) {
				return new \WP_Error( 'tnw_dst', __( 'Giờ này không tồn tại vào một ngày trong lịch do chuyển múi giờ. Hãy chọn giờ khác.', 'tn-writing' ) );
			}
			$times[] = $day->getTimestamp();
			$utc = gmdate( 'Y-m-d H:i:s', $day->getTimestamp() );
			$rows[] = $wpdb->prepare( "(%s,%s,%s,%s,%s,%d,%s,'outline',1,%s,%s,%s,%s,%d,%s,%s,%s,%s)",
				wp_generate_uuid4(), '' === $details['topic'] ? $keyword : $details['topic'], $keyword, $details['brief'], $details['reference_text'],
				$author, $provider, $utc, $utc, $now, wp_json_encode( $links ), $category, $details['editor_prompt'], $details['search_intent'], $details['outline_seed'], $snapshot );
		}
		// Insert the entire calendar together so a rejected row cannot leave a partial batch.
		$table = self::table();
		if ( false === $wpdb->query( "INSERT INTO {$table} (token,topic,keyword,brief,reference_text,author_id,provider,stage,requested,scheduled_at,available_at,updated_at,internal_links,category_id,editor_prompt,search_intent,outline_seed,writing_settings) VALUES " . implode( ',', $rows ) ) ) {
			return new \WP_Error( 'tnw_database', __( 'Không thể lưu lịch viết hàng loạt.', 'tn-writing' ) );
		}
		foreach ( $times as $time ) {
			if ( ! wp_get_scheduled_event( self::RETRY_HOOK, array( 'batch', $time ), $time ) ) {
				wp_schedule_single_event( $time, self::RETRY_HOOK, array( 'batch', $time ) );
			}
		}
		return count( $keywords );
	}

	private static function wake(): void {
		if ( ! wp_next_scheduled( self::WAKE_HOOK ) ) {
			wp_schedule_single_event( time(), self::WAKE_HOOK );
		}
	}

	public static function dispatch(): bool {
		self::wake();
		return ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) && spawn_cron();
	}

	public static function is_backing_off( object $job ): bool {
		return 'queued' === $job->status && ! empty( $job->error ) && $job->available_at > gmdate( 'Y-m-d H:i:s' );
	}

	public static function reschedule( int $id, int $author, string $value ) {
		global $wpdb;
		$date = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value )
			? \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() ) : false;
		if ( ! $date || $date->format( 'Y-m-d\TH:i' ) !== $value || $date->getTimestamp() <= time() ) {
			return new \WP_Error( 'tnw_date', __( 'Chọn ngày giờ mới trong tương lai theo giờ website.', 'tn-writing' ) );
		}
		$job = self::find( $id, $author );
		if ( ! $job || ! $job->scheduled_at || 'queued' !== $job->status || 'outline' !== $job->stage || $job->attempts || null !== $job->result ) {
			return new \WP_Error( 'tnw_started', __( 'Chỉ có thể dời lịch bài chưa bắt đầu tạo dàn ý.', 'tn-writing' ) );
		}
		$utc = gmdate( 'Y-m-d H:i:s', $date->getTimestamp() );
		$where = array( 'id' => $id, 'status' => 'queued', 'stage' => 'outline', 'attempts' => 0, 'scheduled_at' => $job->scheduled_at, 'result' => null );
		if ( $author ) {
			$where['author_id'] = $author;
		}
		if ( 1 !== $wpdb->update( self::table(), array( 'scheduled_at' => $utc, 'available_at' => $utc, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ), $where ) ) {
			return new \WP_Error( 'tnw_changed', __( 'Lịch chưa thay đổi. Hãy kiểm tra lại thời điểm và trạng thái bài.', 'tn-writing' ) );
		}
		wp_unschedule_event( strtotime( $job->scheduled_at . ' UTC' ), self::SCHEDULE_HOOK, array( $id ) );
		wp_schedule_single_event( $date->getTimestamp(), self::SCHEDULE_HOOK, array( $id ) );
		return true;
	}

	public static function can_cancel( object $job ): bool {
		return ! $job->post_id && empty( $job->has_result ) && null === ( $job->result ?? null )
			&& in_array( $job->status, array( 'queued', 'running', 'awaiting_review', 'failed' ), true );
	}

	public static function cancel( int $id, int $author ): bool {
		global $wpdb;
		$job = self::find( $id, $author );
		if ( ! $job || ! self::can_cancel( $job ) ) {
			return false;
		}
		// Once the final result is saved the worker may already be inserting the draft.
		$table = self::table();
		$changed = $wpdb->query( $wpdb->prepare(
			"UPDATE {$table} SET status = 'cancelled', requested = 0, error = NULL, updated_at = %s
			 WHERE id = %d AND (%d = 0 OR author_id = %d) AND post_id = 0 AND result IS NULL
			 AND status IN ('queued', 'running', 'awaiting_review', 'failed')",
			gmdate( 'Y-m-d H:i:s' ), $id, $author, $author
		) );
		if ( 1 === $changed ) {
			wp_clear_scheduled_hook( self::SCHEDULE_HOOK, array( $id ) );
			wp_clear_scheduled_hook( self::RETRY_HOOK, array( $id ) );
		}
		return 1 === $changed;
	}

	public static function retry( int $id, int $author ): bool {
		global $wpdb;
		$job = self::find( $id, $author );
		if ( ! $job || ( 'failed' !== $job->status && ! self::is_backing_off( $job ) ) ) {
			return false;
		}
		$where = array( 'id' => $id, 'status' => $job->status, 'available_at' => $job->available_at );
		if ( $author ) {
			$where['author_id'] = $author;
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$changed = $wpdb->update(
			self::table(),
			array( 'status' => 'queued', 'requested' => 1, 'attempts' => 0, 'error' => null, 'available_at' => $now, 'updated_at' => $now ),
			$where
		);
		if ( $changed ) {
			self::wake();
		}
		return 1 === $changed;
	}

	public static function request_now( int $id, int $author ): bool {
		global $wpdb;
		$where = array( 'id' => $id, 'status' => 'queued', 'requested' => 0 );
		if ( $author ) {
			$where['author_id'] = $author;
		}
		$changed = $wpdb->update( self::table(), array( 'requested' => 1 ), $where );
		if ( $changed ) {
			self::wake();
		}
		return 1 === $changed;
	}

	public static function count( int $author ): int {
		global $wpdb;
		$table = self::table();
		if ( $author ) {
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE author_id = %d", $author ) );
		}
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	public static function recent( int $author, int $offset ): array {
		global $wpdb;
		$table = self::table();
		$columns = 'id, topic, provider, stage, status, requested, post_id, error, scheduled_at, available_at, updated_at, result IS NOT NULL AS has_result';
		if ( $author ) {
			return $wpdb->get_results( $wpdb->prepare( "SELECT {$columns} FROM {$table} WHERE author_id = %d ORDER BY id DESC LIMIT 20 OFFSET %d", $author, $offset ) );
		}
		return $wpdb->get_results( $wpdb->prepare( "SELECT {$columns} FROM {$table} ORDER BY id DESC LIMIT 20 OFFSET %d", $offset ) );
	}

	public static function find( int $id, int $author ): ?object {
		global $wpdb;
		$table = self::table();
		if ( $author ) {
			return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d AND author_id = %d", $id, $author ) );
		}
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function can_start_requested( object $job, array $settings ): bool {
		if ( ! $job->requested || ( ! empty( $job->scheduled_at ) && ! $settings['enabled'] ) ) {
			return false;
		}
		if ( 'running' === $job->status ) {
			return null !== $job->result || $job->updated_at <= self::stale_cutoff( $job->provider, $job->stage );
		}
		return 'queued' === $job->status
			&& $job->available_at <= gmdate( 'Y-m-d H:i:s' )
			&& ( null !== $job->result || ! self::daily_limit_reached( $settings ) );
	}

	public static function daily_limit_reached( array $settings ): bool {
		return self::used_today( current_datetime()->format( 'Y-m-d' ) ) >= $settings['daily'];
	}

	private static function stale_cutoff( string $provider, string $stage ): string {
		return gmdate( 'Y-m-d H:i:s', time() - Provider_Client::timeout_for( $provider, $stage ) - 30 );
	}

	private static function used_today( string $date ): int {
		$usage = get_option( self::USAGE, array() );
		return $date === ( $usage['date'] ?? '' ) ? (int) $usage['count'] : 0;
	}

	public static function review( int $id, int $author, int $reviewer, string $action, array $input ) {
		global $wpdb;
		$title   = sanitize_text_field( $input['outline_title'] ?? '' );
		$outline = str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( $input['outline'] ?? '' ) );
		$prompt  = sanitize_textarea_field( $input['editor_prompt'] ?? '' );
		if ( ! in_array( $action, array( 'save', 'regenerate', 'approve' ), true ) ) {
			return new \WP_Error( 'tnw_review_action', __( 'Thao tác với dàn ý không hợp lệ.', 'tn-writing' ) );
		}
		if ( 'regenerate' !== $action && ( '' === $title || '' === $outline ) ) {
			return new \WP_Error( 'tnw_review_empty', __( 'Hãy nhập tiêu đề và nội dung dàn ý trước khi lưu hoặc duyệt.', 'tn-writing' ) );
		}
		if ( mb_strlen( $title ) > 300 || mb_strlen( $outline ) > 30000 || mb_strlen( $prompt ) > 12000 ) {
			return new \WP_Error( 'tnw_review_length', __( 'Tiêu đề, dàn ý hoặc prompt vượt quá độ dài cho phép.', 'tn-writing' ) );
		}

		$revision = absint( $input['revision'] ?? 0 );
		$where = array( 'id' => $id, 'stage' => 'outline', 'status' => 'awaiting_review', 'revision' => $revision );
		if ( $author ) {
			$where['author_id'] = $author;
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$fields = array(
			'outline_title' => $title,
			'outline'       => $outline,
			'editor_prompt' => $prompt,
			'revision'      => $revision + 1,
			'updated_at'    => $now,
			'error'         => null,
		);
		if ( 'save' !== $action ) {
			$fields += array( 'status' => 'queued', 'requested' => 1, 'attempts' => 0, 'available_at' => $now, 'result' => null );
		}
		if ( 'approve' === $action ) {
			$fields += array( 'stage' => 'article', 'approved_at' => $now, 'approved_by' => $reviewer );
		}
		if ( 1 !== $wpdb->update( self::table(), $fields, $where ) ) {
			return new \WP_Error( 'tnw_review_changed', __( 'Dàn ý đã thay đổi hoặc bạn không có quyền duyệt. Hãy mở lại dàn ý để xem bản mới nhất.', 'tn-writing' ) );
		}
		if ( 'save' !== $action ) {
			self::wake();
		}
		return true;
	}

	public static function run(): void {
		self::work( 0 );
	}

	public static function run_requested( int $id ): void {
		self::work( $id );
	}

	private static function work( int $requested_id ): void {
		global $wpdb;
		if ( ! self::maybe_upgrade() ) {
			return;
		}
		// A site-wide database lock serializes workers and releases if PHP loses its connection.
		$lock = 'tnw_' . md5( DB_NAME . ':' . self::table() );
		if ( 1 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) {
			return;
		}
		try {
			self::process_next( $lock, $requested_id );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private static function process_next( string $lock, int $requested_id ): void {
		global $wpdb;
		$table = self::table();
		$settings = Settings::get();
		$now = current_datetime();
		$today = $now->format( 'Y-m-d' );
		$used = self::used_today( $today );
		$auto = $settings['enabled'] && $now->format( 'H:i' ) >= $settings['start'];
		$utc = gmdate( 'Y-m-d H:i:s' );

		// Resume stored results even if the daily API limit has already been reached.
		$job = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table}
			 WHERE ((status = 'queued' AND available_at <= %s) OR (status = 'running' AND (
			   result IS NOT NULL OR updated_at <= CASE
			     WHEN provider = 'nghimmo' AND stage = 'outline' THEN %s
			     WHEN provider = 'nghimmo' THEN %s
			     ELSE %s
			   END
			 )))
			 AND (scheduled_at IS NULL OR %d = 1)
			 AND (requested = 1 OR %d = 1)
			 AND (%d = 0 OR (id = %d AND requested = 1))
			 AND (result IS NOT NULL OR %d < %d OR status = 'running')
			 ORDER BY requested DESC, available_at ASC, id ASC LIMIT 1",
			$utc,
			self::stale_cutoff( 'nghimmo', 'outline' ),
			self::stale_cutoff( 'nghimmo', 'article' ),
			self::stale_cutoff( '', '' ),
			(int) $settings['enabled'],
			(int) $auto,
			$requested_id,
			$requested_id,
			$used,
			$settings['daily']
		) );
		if ( ! $job ) {
			return;
		}
		// A stale job can be recovered only after acquiring the site-wide lock.
		if ( 'running' === $job->status && null === $job->result ) {
			self::fail( $job, new \WP_Error( 'tnw_worker_interrupted', __( 'Tiến trình trước đã dừng khi chờ API. Bạn có thể thử lại lượt này.', 'tn-writing' ) ) );
			return;
		}
		$claim = array( 'status' => 'running', 'error' => null );
		if ( 'legacy' === $job->stage && null === $job->result ) {
			// A worker from before the upgrade may have stopped before saving its response.
			$job->stage = 'outline';
			$job->attempts = 0;
			$claim += array( 'stage' => 'outline', 'attempts' => 0 );
		}
		if ( ! self::update( (int) $job->id, $claim, $job->status, array( 'available_at' => $job->available_at ) ) ) {
			return;
		}

		try {
			if ( ! user_can( (int) $job->author_id, 'edit_others_posts' ) ) {
				self::fail( $job, new \WP_Error( 'tnw_author', __( 'Tác giả của lượt tạo bài không còn quyền sửa bài viết.', 'tn-writing' ) ) );
				return;
			}
			if ( 'article' === $job->stage && ( ! $job->approved_at || ! $job->approved_by || '' === (string) $job->outline || '' === (string) $job->outline_title ) ) {
				self::fail( $job, new \WP_Error( 'tnw_approval', __( 'Cần có dàn ý đã duyệt trước khi viết bài.', 'tn-writing' ) ) );
				return;
			}
			$result = self::load_result( $job, $today, $used, $lock );
			if ( null === $result ) {
				return;
			}
			if ( is_wp_error( $result ) ) {
				self::fail( $job, $result );
				return;
			}
			if ( 'outline' === $job->stage ) {
				$fields = array(
					'status'        => 'awaiting_review',
					'outline_title' => $result['title'],
					'outline'       => $result['outline'],
					'result'        => null,
				);
				if ( ! empty( $job->scheduled_at ) ) {
					$approved = gmdate( 'Y-m-d H:i:s' );
					$fields['status'] = 'queued';
					$fields += array( 'stage' => 'article', 'attempts' => 0, 'approved_by' => $job->author_id,
						'approved_at' => $approved, 'available_at' => $approved, 'revision' => $job->revision + 1 );
				}
				if ( self::update( (int) $job->id, $fields ) && 'queued' === $fields['status'] ) {
					self::wake();
				}
				return;
			}
			$post = self::save_draft( $job, $result );
			if ( is_wp_error( $post ) ) {
				self::fail( $job, $post );
				return;
			}
			self::update( (int) $job->id, array( 'status' => 'done', 'post_id' => $post, 'result' => null ) );
		} catch ( \Throwable $error ) {
			self::fail( $job, new \WP_Error( 'tnw_unexpected', __( 'WordPress gặp lỗi khi xử lý lượt tạo bài.', 'tn-writing' ) ) );
		}
	}

	public static function section_plan( string $outline, int $completed = 0 ): array {
		$parts = self::split_outline( $outline );
		if ( count( $parts ) <= self::MAX_SECTIONS ) {
			return $parts;
		}
		// Keep checkpoints from the previous version aligned with the original outline.
		$plan = array_slice( $parts, 0, $completed );
		$remaining = count( $parts ) - $completed;
		$groups = min( $remaining, max( 1, self::MAX_SECTIONS - $completed ) );
		for ( $i = 0; $i < $groups; ++$i ) {
			$start = intdiv( $remaining * $i, $groups );
			$end = intdiv( $remaining * ( $i + 1 ), $groups );
			$plan[] = implode( "\n", array_slice( $parts, $completed + $start, $end - $start ) );
		}
		return $plan;
	}

	private static function split_outline( string $outline ): array {
		$outline = trim( $outline );
		foreach ( array( '/^(?=[ \t]*##[ \t]+)/m', '/^(?=[ \t]*#{1,3}[ \t]+)/m', '/^(?=(?:\d+[.)]|[-*])[ \t]+)/m' ) as $separator ) {
			if ( preg_match( $separator, $outline ) ) {
				return array_values( array_filter( array_map( 'trim', preg_split( $separator, $outline ) ), 'strlen' ) );
			}
		}
		return preg_split( '/\s*\n\s*/', $outline, -1, PREG_SPLIT_NO_EMPTY );
	}

	private static function load_result( object $job, string $today, int $used, string $lock ) {
		global $wpdb;
		if ( null !== $job->result ) {
			$saved = json_decode( $job->result, true );
			if ( is_array( $saved ) ) {
				return $saved;
			}
			return new \WP_Error( 'tnw_saved_result', __( 'Không thể đọc bản nháp đã lưu trong hàng đợi.', 'tn-writing' ) );
		}
		if ( '' === Credentials::get( $job->provider ) ) {
			return new \WP_Error( 'tnw_key', __( 'Khóa API cho nhà cung cấp đã chọn chưa được cấu hình.', 'tn-writing' ) );
		}
		$sections = json_decode( $job->sections ?? '[]', true );
		if ( ! is_array( $sections ) ) {
			return new \WP_Error( 'tnw_sections', __( 'Không thể đọc tiến độ các mục đã lưu.', 'tn-writing' ) );
		}
		if ( null === $job->writing_settings ) {
			$job->writing_settings = self::snapshot( $job->provider, count( $sections ) );
			if ( ! self::update( (int) $job->id, array( 'writing_settings' => $job->writing_settings ) ) ) {
				return new \WP_Error( 'tnw_snapshot', __( 'Không thể lưu cấu hình bài viết.', 'tn-writing' ) );
			}
		}
		$settings = json_decode( $job->writing_settings, true );
		if ( ! isset( $settings['models'][ $job->provider ], $settings['voice'], $settings['words'], $settings['language'] ) ) {
			return new \WP_Error( 'tnw_snapshot', __( 'Không thể đọc cấu hình bài viết.', 'tn-writing' ) );
		}
		if ( 'article' === $job->stage ) {
			$plan = self::section_plan( $job->outline, $settings['completed_before_upgrade'] ?? 0 );
			if ( ! isset( $plan[ count( $sections ) ] ) ) {
				return new \WP_Error( 'tnw_sections', __( 'Không thể đọc tiến độ các mục đã lưu.', 'tn-writing' ) );
			}
		}
		++$job->attempts;
		if ( ! update_option( self::USAGE, array( 'date' => $today, 'count' => $used + 1 ), false )
			|| ! self::update( (int) $job->id, array( 'attempts' => $job->attempts ) ) ) {
			return new \WP_Error( 'tnw_usage', __( 'Không thể ghi nhận lượt gọi API.', 'tn-writing' ) );
		}

		if ( 'article' === $job->stage ) {
			$result = Provider_Client::section( $job, $settings, $plan, $sections );
		} else {
			$result = Provider_Client::outline( $job, $settings );
		}
		// WordPress can reconnect after a network call. Confirm we still own the lock before writing.
		if ( 1 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s) = CONNECTION_ID()', $lock ) ) ) {
			return new \WP_Error( 'tnw_lock_lost' );
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$fields = array();
		if ( 'article' === $job->stage ) {
			$sections[] = $result;
			$fields['sections'] = wp_json_encode( $sections, JSON_UNESCAPED_UNICODE );
			if ( count( $sections ) < count( $plan ) ) {
				$fields += array( 'status' => 'queued', 'attempts' => 0, 'available_at' => gmdate( 'Y-m-d H:i:s' ) );
				if ( ! self::update( (int) $job->id, $fields ) ) {
					return new \WP_Error( 'tnw_checkpoint', __( 'Không thể lưu mục vừa viết.', 'tn-writing' ) );
				}
				self::wake();
				return null;
			}
			$result = $sections[0];
			$result['content'] = implode( "\n", array_column( $sections, 'content' ) );
			$result['review_notes'] = implode( "\n", array_filter( array_column( $sections, 'review_notes' ) ) );
		}
		$fields['result'] = wp_json_encode( $result, JSON_UNESCAPED_UNICODE );
		if ( ! self::update( (int) $job->id, $fields ) ) {
			return new \WP_Error( 'tnw_result', __( 'Không thể lưu kết quả AI vào hàng đợi.', 'tn-writing' ) );
		}
		return $result;
	}

	private static function save_draft( object $job, array $article ) {
		global $wpdb;
		$guid = 'urn:uuid:' . $job->token;
		if ( null !== $job->result ) {
			// Recover a post inserted just before a previous worker stopped.
			$existing = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE guid = %s AND post_type = 'post' LIMIT 1",
				$guid
			) );
			if ( $existing ) {
				return $existing;
			}
		}
		$meta = array( '_tnw_job_id' => (int) $job->id, '_tnw_review_notes' => $article['review_notes'] );
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$meta['rank_math_description'] = $article['seo_description'];
			if ( '' !== $job->keyword ) {
				$meta['rank_math_focus_keyword'] = $job->keyword;
			}
		}
		$meta['_tnw_seo_description'] = $article['seo_description'];

		$category = (int) $job->category_id;
		$post = wp_insert_post( wp_slash( array(
			'post_type'     => 'post',
			'post_status'   => 'draft',
			'post_author'   => (int) $job->author_id,
			'post_title'    => $article['title'],
			'post_content'  => Internal_Links::for_draft( $article['content'], $job ),
			'post_excerpt'  => $article['excerpt'],
			'post_category' => $category && term_exists( $category, 'category' ) ? array( $category ) : array(),
			'guid'          => $guid,
			'meta_input'    => $meta,
		) ), true );
		if ( ! $post || is_wp_error( $post ) ) {
			return new \WP_Error( 'tnw_post', __( 'WordPress không thể lưu bản nháp. Có thể thử lại mà không cần gọi AI lần nữa.', 'tn-writing' ) );
		}
		return $post;
	}

	private static function fail( object $job, \WP_Error $error ): void {
		if ( 'tnw_lock_lost' === $error->get_error_code() ) {
			return;
		}
		$retry = 'tnw_temporary' === $error->get_error_code() && $job->attempts < 3;
		$status = $retry ? 'queued' : 'failed';
		if ( ! $retry && 'outline' === $job->stage && '' !== (string) $job->outline ) {
			$status = 'awaiting_review';
		}
		$data = $error->get_error_data();
		$retry_at = time();
		if ( $retry ) {
			$retry_at += max( 20 * max( 1, (int) $job->attempts ), (int) ( $data['retry_delay'] ?? 0 ) );
		}
		$saved = self::update( (int) $job->id, array(
			'status'       => $status,
			'error'        => $error->get_error_message(),
			'available_at' => gmdate( 'Y-m-d H:i:s', $retry_at ),
		) );
		if ( $saved && $retry ) {
			wp_schedule_single_event( $retry_at, self::RETRY_HOOK, array( (int) $job->id ) );
		}
	}

	private static function update( int $id, array $fields, string $expected = 'running', array $where = array() ): bool {
		global $wpdb;
		$fields['updated_at'] = gmdate( 'Y-m-d H:i:s' );
		$changed = $wpdb->update( self::table(), $fields, array( 'id' => $id, 'status' => $expected ) + $where );
		if ( 0 === $changed ) {
			// An unchanged recovery claim is valid, but a cancelled worker must stop.
			$table = self::table();
			return $expected === ( $fields['status'] ?? $expected )
				&& $expected === $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table} WHERE id = %d", $id ) );
		}
		return false !== $changed;
	}
}
