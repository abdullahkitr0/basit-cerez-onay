<?php
/**
 * Onay kayıtlarını yönetim panelinde listeleyen tablo.
 *
 * @package AbdullahkiBasitCerezOnay
 */

namespace AbdullahkiBasitCerezOnay;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * WP_List_Table alt sınıfı.
 */
class Consent_List_Table extends \WP_List_Table {

	/**
	 * Kayıt veri katmanı.
	 *
	 * @var Consent_Log
	 */
	private $log;

	/**
	 * Kurucu.
	 *
	 * @param Consent_Log $log Kayıt veri katmanı.
	 */
	public function __construct( Consent_Log $log ) {
		$this->log = $log;

		parent::__construct(
			array(
				'singular' => 'abdkco_consent',
				'plural'   => 'abdkco_consents',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Sütun başlıkları.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'created_at'     => __( 'Tarih (UTC)', 'abdullahki-basit-cerez-onay' ),
			'action'         => __( 'Eylem', 'abdullahki-basit-cerez-onay' ),
			'categories'     => __( 'Kategoriler', 'abdullahki-basit-cerez-onay' ),
			'policy_version' => __( 'Politika Sürümü', 'abdullahki-basit-cerez-onay' ),
			'consent_id'     => __( 'Onay Kimliği', 'abdullahki-basit-cerez-onay' ),
			'ip_hash'        => __( 'IP Hash', 'abdullahki-basit-cerez-onay' ),
			'user_agent'     => __( 'Tarayıcı', 'abdullahki-basit-cerez-onay' ),
		);
	}

	/**
	 * Sıralanabilir sütunlar.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array(
			'created_at'     => array( 'created_at', true ),
			'action'         => array( 'action', false ),
			'policy_version' => array( 'policy_version', false ),
		);
	}

	/**
	 * Toplu işlem yok.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array();
	}

	/**
	 * Veriyi hazırlar.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$per_page = 20;
		$paged    = $this->get_pagenum();

		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'created_at'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Salt okunur liste görünümü.
		$order   = isset( $_GET['order'] ) && 'asc' === strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ) ? 'ASC' : 'DESC'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$from    = isset( $_GET['abdkco_from'] ) ? sanitize_text_field( wp_unslash( $_GET['abdkco_from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$to      = isset( $_GET['abdkco_to'] ) ? sanitize_text_field( wp_unslash( $_GET['abdkco_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$total = $this->log->count_rows( $from, $to );

		$this->items = $this->log->get_rows(
			array(
				'from'     => $from,
				'to'       => $to,
				'orderby'  => $orderby,
				'order'    => $order,
				'per_page' => $per_page,
				'page'     => $paged,
			)
		);

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total / $per_page ),
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
	}

	/**
	 * Kayıt yoksa gösterilecek metin.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'Henüz onay kaydı yok.', 'abdullahki-basit-cerez-onay' );
	}

	/**
	 * Tarih sütunu.
	 *
	 * @param object $item Satır.
	 * @return string
	 */
	public function column_created_at( $item ) {
		return esc_html( get_date_from_gmt( $item->created_at, 'd.m.Y H:i' ) );
	}

	/**
	 * Eylem sütunu.
	 *
	 * @param object $item Satır.
	 * @return string
	 */
	public function column_action( $item ) {
		$labels = array(
			'kabul_tumu' => __( 'Tümünü kabul', 'abdullahki-basit-cerez-onay' ),
			'red_tumu'   => __( 'Tümünü reddet', 'abdullahki-basit-cerez-onay' ),
			'ozel'       => __( 'Özel seçim', 'abdullahki-basit-cerez-onay' ),
			'geri_cekme' => __( 'Geri çekme', 'abdullahki-basit-cerez-onay' ),
		);

		$label = isset( $labels[ $item->action ] ) ? $labels[ $item->action ] : $item->action;

		return '<span class="abdkco-badge">' . esc_html( $label ) . '</span>';
	}

	/**
	 * Kategoriler sütunu.
	 *
	 * @param object $item Satır.
	 * @return string
	 */
	public function column_categories( $item ) {
		$categories = json_decode( (string) $item->categories, true );

		if ( ! is_array( $categories ) ) {
			return '—';
		}

		$names = array(
			'necessary'  => __( 'Zorunlu', 'abdullahki-basit-cerez-onay' ),
			'functional' => __( 'Fonksiyonel', 'abdullahki-basit-cerez-onay' ),
			'analytics'  => __( 'Analitik', 'abdullahki-basit-cerez-onay' ),
			'marketing'  => __( 'Pazarlama', 'abdullahki-basit-cerez-onay' ),
		);

		$output = array();

		foreach ( $names as $key => $label ) {
			if ( ! empty( $categories[ $key ] ) ) {
				$output[] = '<span class="abdkco-badge abdkco-badge--granted">' . esc_html( $label ) . '</span>';
			}
		}

		return $output ? implode( ' ', $output ) : '—';
	}

	/**
	 * Politika sürümü sütunu.
	 *
	 * @param object $item Satır.
	 * @return string
	 */
	public function column_policy_version( $item ) {
		return esc_html( $item->policy_version );
	}

	/**
	 * Onay kimliği sütunu.
	 *
	 * @param object $item Satır.
	 * @return string
	 */
	public function column_consent_id( $item ) {
		return '<code>' . esc_html( $item->consent_id ) . '</code>';
	}

	/**
	 * IP hash sütunu.
	 *
	 * @param object $item Satır.
	 * @return string
	 */
	public function column_ip_hash( $item ) {
		return '<code>' . esc_html( substr( (string) $item->ip_hash, 0, 12 ) ) . '…</code>';
	}

	/**
	 * Tarayıcı sütunu.
	 *
	 * @param object $item Satır.
	 * @return string
	 */
	public function column_user_agent( $item ) {
		$agent = (string) $item->user_agent;

		if ( function_exists( 'mb_substr' ) ) {
			$agent = mb_substr( $agent, 0, 60 );
		} else {
			$agent = substr( $agent, 0, 60 );
		}

		return esc_html( $agent );
	}

	/**
	 * Varsayılan sütun çıktısı.
	 *
	 * @param object $item        Satır.
	 * @param string $column_name Sütun adı.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		return isset( $item->$column_name ) ? esc_html( $item->$column_name ) : '';
	}
}
