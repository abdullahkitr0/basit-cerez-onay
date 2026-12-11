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
function basit_cerez_onay_uninstall_site() {
	$settings = get_option( 'bco_settings' );

	// Yönetici veri silme seçeneğini işaretlemediyse hiçbir şeye dokunma.
	if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	global $wpdb;

	$table = $wpdb->prefix . 'bco_consent_log';
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tablo adı prefix'ten gelir.

	delete_option( 'bco_settings' );
	delete_option( 'bco_db_version' );
	wp_clear_scheduled_hook( 'bco_cleanup_logs' );
}

if ( is_multisite() ) {
	$basit_cerez_onay_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $basit_cerez_onay_site_ids as $basit_cerez_onay_site_id ) {
		switch_to_blog( $basit_cerez_onay_site_id );
		basit_cerez_onay_uninstall_site();
		restore_current_blog();
	}
} else {
	basit_cerez_onay_uninstall_site();
}
