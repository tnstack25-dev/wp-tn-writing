<?php
/**
 * Plugin Name: TN Writing
 * Description: Tạo bản nháp WordPress theo chủ đề bằng OpenAI, Claude hoặc Gemini.
 * Version: 1.3.2
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: tn-writing
 */

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-credentials.php';
require_once __DIR__ . '/includes/class-anthropic-stream.php';
require_once __DIR__ . '/includes/class-provider-client.php';
require_once __DIR__ . '/includes/class-queue.php';
require_once __DIR__ . '/admin/class-admin.php';

add_filter( 'cron_schedules', array( Queue::class, 'schedules' ) );
add_action( 'plugins_loaded', array( Queue::class, 'maybe_upgrade' ) );
add_action( Queue::CRON_HOOK, array( Queue::class, 'run' ) );
add_action( Queue::WAKE_HOOK, array( Queue::class, 'run' ) );
add_action( Queue::RETRY_HOOK, array( Queue::class, 'run' ) );
register_activation_hook( __FILE__, array( Queue::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Queue::class, 'deactivate' ) );

if ( is_admin() ) {
	Admin::register();
}
