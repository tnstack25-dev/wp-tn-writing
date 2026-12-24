<?php
/**
 * Plugin Name: TN Writing
 * Description: Tạo bài viết theo chủ đề bằng OpenAI, Claude hoặc Gemini.
 * Author: TN Stack
 * Author URI: https://tnstack.com/
 * Version: 1.9.0
 * Update URI: https://github.com/tnstack25-dev/wp-tn-writing
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: tn-writing
 */

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-release-updates.php';
add_filter( 'update_plugins_github.com', array( Release_Updates::class, 'check' ), 10, 3 );

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-credentials.php';
require_once __DIR__ . '/includes/class-anthropic-stream.php';
require_once __DIR__ . '/includes/class-provider-client.php';
require_once __DIR__ . '/includes/class-queue.php';
require_once __DIR__ . '/includes/class-internal-links.php';
require_once __DIR__ . '/admin/class-admin.php';

add_filter( 'cron_schedules', array( Queue::class, 'schedules' ) );
add_action( 'plugins_loaded', array( Queue::class, 'maybe_upgrade' ) );
add_action( Queue::CRON_HOOK, array( Queue::class, 'run' ) );
add_action( Queue::WAKE_HOOK, array( Queue::class, 'run' ) );
add_action( Queue::SCHEDULE_HOOK, array( Queue::class, 'run_requested' ) );
add_action( Queue::RETRY_HOOK, array( Queue::class, 'run' ) );
register_activation_hook( __FILE__, array( Queue::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Queue::class, 'deactivate' ) );

if ( is_admin() ) {
	Admin::register();
}
