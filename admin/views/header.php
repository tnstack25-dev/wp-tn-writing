<?php

namespace TNWriting;

defined( 'ABSPATH' ) || exit;

$navigation = array(
	self::PAGE          => __( 'Hàng đợi', 'tn-writing' ),
	self::SETTINGS_PAGE => __( 'Cài đặt', 'tn-writing' ),
);
?>
<header class="tnw-header">
	<div class="tnw-header-title">
		<span class="dashicons dashicons-edit-page" aria-hidden="true"></span>
		<h1><?php esc_html_e( 'TN Writing', 'tn-writing' ); ?></h1>
	</div>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<nav class="tnw-nav" aria-label="<?php esc_attr_e( 'Điều hướng TN Writing', 'tn-writing' ); ?>">
			<?php foreach ( $navigation as $slug => $label ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'page', $slug, admin_url( 'admin.php' ) ) ); ?>" <?php if ( $active_page === $slug ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>
</header>
<hr class="wp-header-end">
