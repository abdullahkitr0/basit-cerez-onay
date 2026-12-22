<?php
/**
 * Etkinleştirme ve devre dışı bırakma işlemleri.
 *
 * @package AbdullahkiBasitCerezOnay
 */

namespace AbdullahkiBasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * Eklenti yaşam döngüsü işlemleri.
 */
class Activator {

	/**
	 * Etkinleştirmede mevcut site için tabloyu, varsayılan ayarları ve cron görevini hazırlar.
	 *
	 * Çoklu sitede yalnızca etkinleştirmenin yapıldığı site hazırlanır. Ağ genelinde
	 * etkinleştirmede diğer siteler ilk istekte Plugin::maybe_upgrade() ile hazırlanır.
	 *
	 * @return void
	 */
	public static function activate() {
		self::setup_site();
	}

	/**
	 * Mevcut site için tablo, varsayılan ayar ve cron görevini hazırlar.
	 *
	 * @return void
	 */
	public static function setup_site() {
		Consent_Log::create_table();

		// Varsayılan ayarları yalnızca daha önce kaydedilmemişse ekle.
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}

		if ( ! wp_next_scheduled( 'abdkco_cleanup_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'abdkco_cleanup_logs' );
		}

		update_option( 'abdkco_db_version', ABDKCO_VERSION );
	}

	/**
	 * Devre dışı bırakmada cron görevini kaldırır.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'abdkco_cleanup_logs' );
	}
}
