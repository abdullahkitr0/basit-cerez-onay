<?php
/**
 * Eklenti kaldırıldığında çalışır.
 *
 * Veriler yalnızca yönetici "kaldırırken verileri sil" seçeneğini açtıysa temizlenir.
 *
 * @package BasitCerezOnay
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Tek bir site için eklenti verilerini temizler.
 *
 * @return void
 */
function bco_uninstall_site() {
	$settings = get_option( 'bco_settings' );

	// Yönetici veri silme seçeneğini işaretlemediyse hiçbir şeye dokunma.
	if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	global $wpdb;

	$table = $wpdb->prefix . 'bco_consent_log';
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Tablo adı prefix'ten gelir.

	delete_option( 'bco_settings' );
	delete_option( 'bco_db_version' );
	wp_clear_scheduled_hook( 'bco_cleanup_logs' );
}

if ( is_multisite() ) {
	$bco_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $bco_site_ids as $bco_site_id ) {
		switch_to_blog( $bco_site_id );
		bco_uninstall_site();
		restore_current_blog();
	}
} else {
	bco_uninstall_site();
}
