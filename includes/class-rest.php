<?php
/**
 * Front-end onay kayıtları için REST API uç noktası.
 *
 * @package AbdullahkiBasitCerezOnay
 */

namespace AbdullahkiBasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * POST /wp-json/abdkco/v1/consent
 */
class Rest {

	/**
	 * İzin verilen eylemler.
	 *
	 * @var array
	 */
	const ACTIONS = array( 'kabul_tumu', 'red_tumu', 'ozel', 'geri_cekme' );

	/**
	 * Rate limit: pencere başına en fazla istek.
	 *
	 * @var int
	 */
	const RATE_LIMIT = 20;

	/**
	 * Onay kaydı bileşeni.
	 *
	 * @var Consent_Log
	 */
	private $consent_log;

	/**
	 * Kurucu.
	 *
	 * @param Consent_Log $consent_log Kayıt bileşeni.
	 */
	public function __construct( Consent_Log $consent_log ) {
		$this->consent_log = $consent_log;
	}

	/**
	 * Kancaları bağlar.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * REST rotasını kaydeder.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'abdkco/v1',
			'/consent',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_consent' ),
				// Anonim ziyaretçiler de kayıt gönderebilir; nonce ve rate limit handler içinde doğrulanır.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Onay kaydını işler.
	 *
	 * @param \WP_REST_Request $request İstek.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_consent( \WP_REST_Request $request ) {
		$nonce = (string) $request->get_header( 'x-wp-nonce' );

		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error(
				'abdkco_invalid_nonce',
				__( 'Güvenlik doğrulaması başarısız oldu. Sayfayı yenileyip tekrar deneyin.', 'abdullahki-basit-cerez-onay' ),
				array( 'status' => 403 )
			);
		}

		if ( $this->is_rate_limited() ) {
			return new \WP_Error(
				'abdkco_rate_limited',
				__( 'Çok fazla istek gönderildi. Lütfen biraz sonra tekrar deneyin.', 'abdullahki-basit-cerez-onay' ),
				array( 'status' => 429 )
			);
		}

		$raw_categories = $request->get_param( 'categories' );
		$categories     = array(
			'necessary'  => true,
			'functional' => false,
			'analytics'  => false,
			'marketing'  => false,
		);

		if ( is_array( $raw_categories ) ) {
			foreach ( array( 'functional', 'analytics', 'marketing' ) as $key ) {
				$categories[ $key ] = ! empty( $raw_categories[ $key ] );
			}
		}

		$action = sanitize_key( (string) $request->get_param( 'action' ) );
		if ( ! in_array( $action, self::ACTIONS, true ) ) {
			$action = 'ozel';
		}

		$policy_version = substr( sanitize_text_field( (string) $request->get_param( 'policy_version' ) ), 0, 20 );

		$consent_id = sanitize_text_field( (string) $request->get_param( 'consent_id' ) );
		if ( ! preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $consent_id ) ) {
			$consent_id = wp_generate_uuid4();
		}

		$ip         = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		$row_id = $this->consent_log->insert(
			array(
				'consent_id'     => $consent_id,
				'categories'     => $categories,
				'policy_version' => $policy_version,
				'action'         => $action,
				'ip_hash'        => $this->consent_log->hash_ip( $ip ),
				'user_agent'     => $user_agent,
			)
		);

		return rest_ensure_response(
			array(
				'success'    => true,
				'logged'     => $row_id > 0,
				'consent_id' => $consent_id,
			)
		);
	}

	/**
	 * IP başına basit rate limit uygular.
	 *
	 * @return bool Limit aşıldıysa true.
	 */
	private function is_rate_limited() {
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key  = 'abdkco_rl_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 32 );
		$hits = (int) get_transient( $key );

		if ( $hits >= self::RATE_LIMIT ) {
			return true;
		}

		set_transient( $key, $hits + 1, 10 * MINUTE_IN_SECONDS );

		return false;
	}
}
