<?php
/**
 * Etkinleştirme ve devre dışı bırakma işlemleri.
 *
 * @package BasitCerezOnay
 */

namespace BasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * Eklenti yaşam döngüsü işlemleri.
 */
class Activator {

	/**
	 * Etkinleştirmede varsayılan ayarları, tabloyu ve cron görevini hazırlar.
	 *
	 * Çoklu sitede her site için ayrı ayrı hazırlanır.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( is_multisite() ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( $site_id );
				self::activate_site();
				restore_current_blog();
			}

			return;
		}

		self::activate_site();
	}

	/**
	 * Tek bir site için tablo, varsayılan ayar ve cron görevini hazırlar.
	 *
	 * @return void
	 */
	private static function activate_site() {
		Consent_Log::create_table();

		// Varsayılan ayarları yalnızca daha önce kaydedilmemişse ekle.
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}

		if ( ! wp_next_scheduled( 'bco_cleanup_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bco_cleanup_logs' );
		}

		update_option( 'bco_db_version', BASIT_CEREZ_ONAY_VERSION );
	}

	/**
	 * Devre dışı bırakmada cron görevini kaldırır.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'bco_cleanup_logs' );
	}
}
