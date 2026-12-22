<?php
/**
 * Eklenti kaldırıldığında çalışır.
 *
 * Veriler yalnızca yönetici "kaldırırken verileri sil" seçeneğini açtıysa temizlenir.
 *
 * @package AbdullahkiBasitCerezOnay
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Tek bir site için eklenti verilerini temizler.
 *
 * @return void
 */
function abdkco_uninstall_site() {
	$settings = get_option( 'abdkco_settings' );

	// Yönetici veri silme seçeneğini işaretlemediyse hiçbir şeye dokunma.
	if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	global $wpdb;

	$table = $wpdb->prefix . 'abdkco_consent_log';
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tablo adı prefix'ten gelir.

	delete_option( 'abdkco_settings' );
	delete_option( 'abdkco_db_version' );
	wp_clear_scheduled_hook( 'abdkco_cleanup_logs' );
}

if ( is_multisite() ) {
	$abdkco_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $abdkco_site_ids as $abdkco_site_id ) {
		switch_to_blog( $abdkco_site_id );
		abdkco_uninstall_site();
		restore_current_blog();
	}
} else {
	abdkco_uninstall_site();
}
