<?php
/**
 * Plugin Name: Simple Member Directory
 * Description: Demo plugin: custom MySQL table, admin add form and searchable [member_directory] shortcode.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function smd_table() {
	global $wpdb;
	return $wpdb->prefix . 'smd_members';
}

// Create the table on activation.
register_activation_hook( __FILE__, function () {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = smd_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		name varchar(100) NOT NULL,
		company varchar(100) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY city (city),
		KEY name (name)
	) $charset;" );
} );

// Admin screen: add a member.
add_action( 'admin_menu', function () {
	add_menu_page( 'Members', 'Members', 'manage_options', 'smd-members', 'smd_admin_page', 'dashicons-groups' );
} );

function smd_admin_page() {
	?>
	<div class="wrap">
		<h1>Add member</h1>
		<?php if ( isset( $_GET['added'] ) ) : ?>
			<div class="notice notice-success"><p>Member added.</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="smd_add">
			<?php wp_nonce_field( 'smd_add' ); ?>
			<p><label>Name<br><input name="smd_name" maxlength="100" required></label></p>
			<p><label>Company<br><input name="smd_company" maxlength="100"></label></p>
			<p><label>City<br><input name="smd_city" maxlength="100"></label></p>
			<?php submit_button( 'Add member' ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_smd_add', function () {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'smd_add' );

	$data = array();
	foreach ( array( 'name', 'company', 'city' ) as $field ) {
		$data[ $field ] = sanitize_text_field( wp_unslash( $_POST[ "smd_$field" ] ?? '' ) );
	}
	if ( '' === $data['name'] || false === $wpdb->insert( smd_table(), $data, array( '%s', '%s', '%s' ) ) ) {
		wp_die( 'Could not save the member.' );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=smd-members&added=1' ) );
	exit;
} );

// Front end: [member_directory]
add_shortcode( 'member_directory', function () {
	global $wpdb;
	$table  = smd_table();
	$search = sanitize_text_field( wp_unslash( $_GET['member_search'] ?? '' ) );
	$like   = '%' . $wpdb->esc_like( $search ) . '%';
	$rows   = $wpdb->get_results( $wpdb->prepare(
		"SELECT name, company, city FROM $table
		 WHERE name LIKE %s OR company LIKE %s OR city LIKE %s
		 ORDER BY name LIMIT 50",
		$like, $like, $like
	) );

	ob_start();
	?>
	<form method="get">
		<input type="search" name="member_search" value="<?php echo esc_attr( $search ); ?>" placeholder="Search members">
		<button type="submit">Search</button>
	</form>
	<?php if ( $rows ) : ?>
		<ul>
			<?php foreach ( $rows as $row ) : ?>
				<li><?php echo esc_html( implode( ', ', array_filter( array( $row->name, $row->company, $row->city ) ) ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p>No members found.</p>
	<?php endif; ?>
	<?php
	return ob_get_clean();
} );
