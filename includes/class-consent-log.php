<?php
/**
 * Onay kayıtları: tablo yönetimi, kayıt ekleme, sorgulama ve temizlik.
 *
 * @package AbdullahkiBasitCerezOnay
 */

namespace AbdullahkiBasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * Onay logu veri katmanı.
 */
class Consent_Log {

	/**
	 * Tablo adı soneki.
	 *
	 * @var string
	 */
	const TABLE = 'abdkco_consent_log';

	/**
	 * Ayarlar bileşeni.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Kurucu.
	 *
	 * @param Settings $settings Ayarlar bileşeni.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Tam tablo adını döndürür.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;

		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Tabloyu dbDelta ile oluşturur veya günceller.
	 *
	 * @return void
	 */
	public static function create_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table_name();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			consent_id VARCHAR(36) NOT NULL DEFAULT '',
			categories LONGTEXT NULL,
			policy_version VARCHAR(20) NOT NULL DEFAULT '',
			ip_hash CHAR(64) NOT NULL DEFAULT '',
			user_agent VARCHAR(255) NOT NULL DEFAULT '',
			action VARCHAR(20) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY consent_id (consent_id),
			KEY created_at (created_at)
		) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * Bir onay kaydı ekler.
	 *
	 * @param array $data Kayıt verisi.
	 * @return int Eklenen satırın id'si, hata durumunda 0.
	 */
	public function insert( array $data ) {
		global $wpdb;

		$data = wp_parse_args(
			$data,
			array(
				'consent_id'     => '',
				'categories'     => array(),
				'policy_version' => '',
				'action'         => 'ozel',
				'ip_hash'        => '',
				'user_agent'     => '',
			)
		);

		$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom consent log table.
			self::table_name(),
			array(
				'consent_id'     => substr( sanitize_text_field( (string) $data['consent_id'] ), 0, 36 ),
				'categories'     => wp_json_encode( $data['categories'] ),
				'policy_version' => substr( sanitize_text_field( (string) $data['policy_version'] ), 0, 20 ),
				'action'         => sanitize_key( (string) $data['action'] ),
				'ip_hash'        => substr( (string) $data['ip_hash'], 0, 64 ),
				'user_agent'     => substr( sanitize_text_field( (string) $data['user_agent'] ), 0, 255 ),
				'created_at'     => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * IP adresini tuzlu SHA-256 hash'e dönüştürür. Ham IP saklanmaz.
	 *
	 * @param string $ip Ham IP adresi.
	 * @return string
	 */
	public function hash_ip( $ip ) {
		return hash( 'sha256', (string) $ip . wp_salt( 'auth' ) );
	}

	/**
	 * Kayıtları sorgular.
	 *
	 * @param array $args from, to, orderby, order, per_page, page.
	 * @return array
	 */
	public function get_rows( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'from'     => '',
				'to'       => '',
				'orderby'  => 'created_at',
				'order'    => 'DESC',
				'per_page' => 20,
				'page'     => 1,
			)
		);

		$table  = self::table_name();
		$where  = ' WHERE 1=1';
		$params = array();

		if ( $this->is_valid_date( $args['from'] ) ) {
			$where   .= ' AND created_at >= %s';
			$params[] = $args['from'] . ' 00:00:00';
		}

		if ( $this->is_valid_date( $args['to'] ) ) {
			$where   .= ' AND created_at <= %s';
			$params[] = $args['to'] . ' 23:59:59';
		}

		$orderby = in_array( $args['orderby'], array( 'created_at', 'action', 'policy_version' ), true ) ? $args['orderby'] : 'created_at';
		$order   = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';

		$limit = '';
		if ( (int) $args['per_page'] > 0 ) {
			$limit    = ' LIMIT %d OFFSET %d';
			$params[] = (int) $args['per_page'];
			$params[] = max( 0, ( (int) $args['page'] - 1 ) * (int) $args['per_page'] );
		}

		$sql = "SELECT * FROM {$table}{$where} ORDER BY {$orderby} {$order}{$limit}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Tablo/sıra adları sabit listeden gelir.

		if ( $params ) {
			$sql = $wpdb->prepare( $sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Parametreler yukarıda hazırlandı.
		}

		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Özel tablo; sorgu yukarıda prepare edildi.
	}

	/**
	 * Filtreye uyan kayıt sayısını döndürür.
	 *
	 * @param string $from Başlangıç tarihi (Y-m-d).
	 * @param string $to   Bitiş tarihi (Y-m-d).
	 * @return int
	 */
	public function count_rows( $from = '', $to = '' ) {
		global $wpdb;

		$table  = self::table_name();
		$where  = ' WHERE 1=1';
		$params = array();

		if ( $this->is_valid_date( $from ) ) {
			$where   .= ' AND created_at >= %s';
			$params[] = $from . ' 00:00:00';
		}

		if ( $this->is_valid_date( $to ) ) {
			$where   .= ' AND created_at <= %s';
			$params[] = $to . ' 23:59:59';
		}

		$sql = "SELECT COUNT(*) FROM {$table}{$where}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $params ) {
			$sql = $wpdb->prepare( $sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Özel tablo; sorgu yukarıda prepare edildi.
	}

	/**
	 * Saklama süresinden eski kayıtları siler. wp-cron ile çağrılır.
	 *
	 * @return void
	 */
	public function cleanup_old_logs() {
		global $wpdb;

		$months = (int) $this->settings->get( 'log_retention_months' );
		if ( $months < 1 ) {
			$months = 12;
		}

		$threshold = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months', time() ) );
		$table     = self::table_name();

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $threshold ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Y-m-d biçimini doğrular.
	 *
	 * @param string $date Tarih.
	 * @return bool
	 */
	private function is_valid_date( $date ) {
		return is_string( $date ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date );
	}
}
