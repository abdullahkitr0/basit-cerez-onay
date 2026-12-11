<?php
/**
 * Eklenti çekirdeği: bileşenleri oluşturur ve kancaları bağlar.
 *
 * @package BasitCerezOnay
 */

namespace BasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * Tek örnekli (singleton) eklenti yöneticisi.
 */
final class Plugin {

	/**
	 * Tek örnek.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Ayarlar bileşeni.
	 *
	 * @var Settings
	 */
	public $settings;

	/**
	 * Onay kaydı bileşeni.
	 *
	 * @var Consent_Log
	 */
	public $consent_log;

	/**
	 * Ön yüz bileşeni.
	 *
	 * @var Frontend
	 */
	public $frontend;

	/**
	 * REST bileşeni.
	 *
	 * @var Rest
	 */
	public $rest;

	/**
	 * Yönetim paneli bileşeni (yalnızca admin tarafında).
	 *
	 * @var Admin|null
	 */
	public $admin = null;

	/**
	 * Örneği döndürür, yoksa oluşturur.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Bileşenleri hazırlar ve kancaları bağlar.
	 */
	private function __construct() {
		$this->settings    = new Settings();
		$this->consent_log = new Consent_Log( $this->settings );
		$this->rest        = new Rest( $this->consent_log );
		$this->frontend    = new Frontend( $this->settings );

		$this->rest->hooks();
		$this->frontend->hooks();

		if ( is_admin() ) {
			$this->admin = new Admin( $this->settings, $this->consent_log );
			$this->admin->hooks();
		}

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'maybe_schedule_cleanup' ) );
		add_action( 'bco_cleanup_logs', array( $this->consent_log, 'cleanup_old_logs' ) );
		add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
		add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );
	}

	/**
	 * Sürüm değiştiyse veritabanı şemasını günceller.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		if ( get_option( 'bco_db_version' ) !== BASIT_CEREZ_ONAY_VERSION ) {
			Consent_Log::create_table();
			update_option( 'bco_db_version', BASIT_CEREZ_ONAY_VERSION );
		}
	}

	/**
	 * Çeviri dosyalarını yükler.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'basit-cerez-onay', false, dirname( BASIT_CEREZ_ONAY_BASENAME ) . '/languages' );
	}

	/**
	 * Temizlik görevi zamanlanmamışsa zamanlar.
	 *
	 * @return void
	 */
	public function maybe_schedule_cleanup() {
		if ( ! wp_next_scheduled( 'bco_cleanup_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bco_cleanup_logs' );
		}
	}

	/**
	 * Gizlilik politikası öneri metnini ekler.
	 *
	 * @return void
	 */
	public function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p>' . __( 'Bu eklenti, çerez tercihlerinizi hatırlamak için tarayıcınızda first-party bir çerez (bco_consent) saklar. Onay verdiğinizde, tercih ettiğiniz kategoriler ve politika sürümü sitenin veritabanına kaydedilir. Kayıtlarda ham IP adresi tutulmaz; IP adresi tuzlanmış SHA-256 hash olarak saklanır ve kayıtlar yöneticinin belirlediği saklama süresi sonunda otomatik olarak silinir.', 'basit-cerez-onay' ) . '</p>';
		wp_add_privacy_policy_content( 'Basit Çerez Onay', wp_kses_post( $content ) );
	}
}
