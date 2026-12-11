<?php
/**
 * Ön yüz: banner, tercih paneli, script engelleme ve Consent Mode.
 *
 * @package BasitCerezOnay
 */

namespace BasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * Ön yüz bileşeni.
 */
class Frontend {

	/**
	 * Onay çerezinin adı.
	 *
	 * @var string
	 */
	const COOKIE_NAME = 'bco_consent';

	/**
	 * Ayarlar bileşeni.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Arayüzün bu istekte basılıp basılmadığı.
	 *
	 * @var bool
	 */
	private $markup_rendered = false;

	/**
	 * Kurucu.
	 *
	 * @param Settings $settings Ayarlar bileşeni.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Kancaları bağlar.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_head', array( $this, 'print_head_scripts' ), 1 );
		add_action( 'wp_head', array( $this, 'print_head_placeholders' ), 20 );
		add_action( 'wp_body_open', array( $this, 'render_markup' ), 5 );
		add_action( 'wp_footer', array( $this, 'render_markup' ), 5 );
		add_action( 'wp_footer', array( $this, 'print_body_placeholders' ), 30 );
		add_shortcode( 'cerez_tercih_butonu', array( $this, 'shortcode_button' ) );
	}

	/**
	 * Ön yüz çıktısının basılıp basılmayacağını belirler.
	 *
	 * @return bool
	 */
	private function should_output() {
		return ! is_admin() && ! is_feed() && ! is_embed() && ! wp_doing_ajax();
	}

	/**
	 * Stil ve betikleri yükler.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_output() ) {
			return;
		}

		wp_enqueue_style( 'bco-frontend', BASIT_CEREZ_ONAY_URL . 'assets/css/frontend.css', array(), BASIT_CEREZ_ONAY_VERSION );

		wp_enqueue_script( 'bco-frontend', BASIT_CEREZ_ONAY_URL . 'assets/js/frontend.js', array(), BASIT_CEREZ_ONAY_VERSION, true );

		wp_localize_script(
			'bco-frontend',
			'bcoData',
			array(
				'restUrl'        => esc_url_raw( rest_url( 'bco/v1/consent' ) ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
				'cookieName'     => self::COOKIE_NAME,
				'storageKey'     => 'bco_consent_backup',
				'policyVersion'  => (string) $this->settings->get( 'policy_version' ),
				'consentMode'    => (bool) $this->settings->get( 'consent_mode' ),
				'storageBackup'  => (bool) $this->settings->get( 'localstorage_backup' ),
				'logEnabled'     => true,
				'cookiePatterns' => array(
					'analytics' => array( '_ga', '_ga_*', '_gid', '_gat', '_gat_*', '_gcl_au', '_clck', '_clsk', '_hj*', '_pk_*', '_ym_*', '_ym_d', '_ym_uid', '_ym_isad' ),
					'marketing' => array( '_fbp', '_fbc', 'fr', 'IDE', 'test_cookie', 'MUID', '_uetsid', '_uetvid', '_gcl_*', '_scid', 'YSC', 'VISITOR_INFO1_LIVE', 'PREF' ),
				),
				'messages'       => array(
					'saved'     => __( 'Tercihleriniz kaydedildi.', 'basit-cerez-onay' ),
					'withdrawn' => __( 'Onayınız geri çekildi. İlgili çerezler temizlendi.', 'basit-cerez-onay' ),
				),
			)
		);
	}

	/**
	 * Head içine Consent Mode varsayılanları ve erken durum sınıfını basar.
	 *
	 * Sayfa önbelleğiyle uyumludur: çıktı herkese aynıdır, durum tarayıcıda belirlenir.
	 *
	 * @return void
	 */
	public function print_head_scripts() {
		if ( ! $this->should_output() ) {
			return;
		}

		if ( $this->settings->get( 'consent_mode' ) ) {
			?>
			<script>
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('consent','default',{
				ad_storage:'denied',
				ad_user_data:'denied',
				ad_personalization:'denied',
				analytics_storage:'denied',
				functionality_storage:'granted',
				security_storage:'granted',
				wait_for_update:500
			});
			</script>
			<?php
		}

		$version = wp_json_encode( (string) $this->settings->get( 'policy_version' ) );
		?>
		<script>
		(function(){try{var m=document.cookie.match(/(?:^|;\s*)bco_consent=([^;]+)/);if(!m){return;}var d=JSON.parse(decodeURIComponent(m[1]));if(d&&d.cats&&String(d.v)===<?php echo $version; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode ile kaçışlandı. ?>){document.documentElement.classList.add('bco-consent-ok');}}catch(e){}})();
		</script>
		<?php
	}

	/**
	 * Head içine engellenmiş scriptleri basar.
	 *
	 * @return void
	 */
	public function print_head_placeholders() {
		$this->print_placeholders( 'head' );
	}

	/**
	 * Body sonuna engellenmiş scriptleri basar.
	 *
	 * @return void
	 */
	public function print_body_placeholders() {
		$this->print_placeholders( 'body' );
	}

	/**
	 * Kategori bazlı scriptleri type="text/plain" olarak basar.
	 *
	 * @param string $position head veya body.
	 * @return void
	 */
	private function print_placeholders( $position ) {
		if ( ! $this->should_output() ) {
			return;
		}

		foreach ( array( 'functional', 'analytics', 'marketing' ) as $category ) {
			$raw = (string) $this->settings->get( 'script_' . $category . '_' . $position );

			if ( '' === trim( $raw ) ) {
				continue;
			}

			echo "\n<!-- Basit Çerez Onay: " . esc_html( $category . ' (' . $position . ')' ) . " – onaya kadar engellendi -->\n";
			echo $this->prepare_blocked_scripts( $raw, $category ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Kayıt sırasında wp_kses ile temizlendi.
			echo "\n";
		}
	}

	/**
	 * Script bloklarını type="text/plain" ve kategori verisiyle işaretler.
	 *
	 * @param string $raw      Script bloğu.
	 * @param string $category Kategori anahtarı.
	 * @return string
	 */
	private function prepare_blocked_scripts( $raw, $category ) {
		$category = sanitize_key( $category );

		return preg_replace_callback(
			'/<script\b([^>]*)>/i',
			function ( $matches ) use ( $category ) {
				// Mevcut type özniteliğini kaldırıp engelleyici türü ekle.
				$attributes = preg_replace( '/\btype\s*=\s*(["\'])[^"\']*\1/i', '', $matches[1] );

				return '<script type="text/plain" data-cerez-kategori="' . $category . '"' . $attributes . '>';
			},
			$raw
		);
	}

	/**
	 * Banner, sabit buton ve tercih panelini basar.
	 *
	 * @return void
	 */
	public function render_markup() {
		if ( $this->markup_rendered || ! $this->should_output() ) {
			return;
		}

		$this->markup_rendered = true;

		$type     = 'modal' === $this->settings->get( 'banner_type' ) ? 'modal' : 'bar';
		$position = (string) $this->settings->get( 'bar_position' );
		if ( ! in_array( $position, array( 'bottom', 'top', 'left', 'right' ), true ) ) {
			$position = 'bottom';
		}

		$reopen_position = (string) $this->settings->get( 'reopen_position' );
		if ( ! in_array( $reopen_position, array( 'bottom-left', 'bottom-right', 'top-left', 'top-right' ), true ) ) {
			$reopen_position = '';
		}

		$style = sprintf(
			'--bco-bg:%1$s;--bco-text:%2$s;--bco-primary:%3$s;--bco-secondary:%4$s;--bco-radius:%5$dpx;',
			esc_attr( $this->settings->get( 'color_bg' ) ),
			esc_attr( $this->settings->get( 'color_text' ) ),
			esc_attr( $this->settings->get( 'color_primary' ) ),
			esc_attr( $this->settings->get( 'color_secondary' ) ),
			(int) $this->settings->get( 'radius' )
		);
		?>
		<div id="bco-root" class="bco-root" style="<?php echo esc_attr( $style ); ?>">
			<p class="bco-sr-only" role="status" aria-live="polite"></p>

			<div id="bco-banner" class="bco-banner bco-banner--<?php echo esc_attr( $type ); ?> bco-pos-<?php echo esc_attr( $position ); ?>" role="region" aria-label="<?php esc_attr_e( 'Çerez onayı', 'basit-cerez-onay' ); ?>">
				<div class="bco-banner__inner">
					<div class="bco-banner__text">
						<p class="bco-banner__title"><?php echo esc_html( $this->settings->get( 'banner_title' ) ); ?></p>
						<p class="bco-banner__desc"><?php echo wp_kses_post( $this->settings->get( 'banner_description' ) ); ?><?php echo $this->policy_link(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Kendi ürettiğimiz kaçışlı bağlantı. ?></p>
					</div>
					<div class="bco-banner__actions">
						<button type="button" class="bco-btn bco-btn--primary" data-bco-action="accept"><?php echo esc_html( $this->settings->get( 'btn_accept' ) ); ?></button>
						<button type="button" class="bco-btn bco-btn--secondary" data-bco-action="reject"><?php echo esc_html( $this->settings->get( 'btn_reject' ) ); ?></button>
						<button type="button" class="bco-btn bco-btn--link" data-bco-action="open-panel"><?php echo esc_html( $this->settings->get( 'btn_manage' ) ); ?></button>
					</div>
				</div>
			</div>

			<?php if ( '' !== $reopen_position ) : ?>
				<button type="button" class="bco-reopen bco-reopen--<?php echo esc_attr( $reopen_position ); ?>" data-bco-action="open-panel"><?php echo esc_html( $this->settings->get( 'reopen_text' ) ); ?></button>
			<?php endif; ?>

			<div id="bco-panel" class="bco-panel" role="dialog" aria-modal="true" aria-labelledby="bco-panel-title" hidden>
				<div class="bco-panel__overlay" data-bco-action="close-panel"></div>
				<div class="bco-panel__dialog">
					<h2 id="bco-panel-title" class="bco-panel__title" tabindex="-1"><?php echo esc_html( $this->settings->get( 'panel_title' ) ); ?></h2>
					<p class="bco-panel__desc"><?php echo esc_html( $this->settings->get( 'panel_description' ) ); ?></p>
					<ul class="bco-cats">
						<?php
						$this->render_category( 'necessary' );
						$this->render_category( 'functional' );
						$this->render_category( 'analytics' );
						$this->render_category( 'marketing' );
						?>
					</ul>
					<div class="bco-panel__actions">
						<button type="button" class="bco-btn bco-btn--link" data-bco-action="withdraw"><?php echo esc_html( $this->settings->get( 'btn_withdraw' ) ); ?></button>
						<button type="button" class="bco-btn bco-btn--secondary" data-bco-action="close-panel"><?php echo esc_html( $this->settings->get( 'btn_close' ) ); ?></button>
						<button type="button" class="bco-btn bco-btn--primary" data-bco-action="save"><?php echo esc_html( $this->settings->get( 'btn_save' ) ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Tek bir kategori satırı çizer.
	 *
	 * @param string $key Kategori anahtarı.
	 * @return void
	 */
	private function render_category( $key ) {
		$required = 'necessary' === $key;
		?>
		<li class="bco-cat">
			<span class="bco-cat__switch">
				<input type="checkbox" id="bco-cat-<?php echo esc_attr( $key ); ?>" data-bco-cat="<?php echo esc_attr( $key ); ?>" <?php checked( true, $required ); ?> <?php disabled( true, $required ); ?> />
				<span class="bco-cat__track" aria-hidden="true"></span>
			</span>
			<span class="bco-cat__text">
				<label class="bco-cat__name" for="bco-cat-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $this->settings->get( 'cat_' . $key . '_title' ) ); ?></label>
				<span class="bco-cat__desc"><?php echo esc_html( $this->settings->get( 'cat_' . $key . '_desc' ) ); ?></span>
			</span>
		</li>
		<?php
	}

	/**
	 * Politika sayfası bağlantısını üretir.
	 *
	 * @return string Kaçışlanmış HTML veya boş dize.
	 */
	private function policy_link() {
		$page_id = (int) $this->settings->get( 'policy_page_id' );

		if ( $page_id < 1 ) {
			return '';
		}

		$url = get_permalink( $page_id );

		if ( ! $url ) {
			return '';
		}

		return sprintf(
			' <a class="bco-policy-link" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
			esc_url( $url ),
			esc_html( $this->settings->get( 'policy_link_text' ) )
		);
	}

	/**
	 * [cerez_tercih_butonu] shortcode çıktısı.
	 *
	 * @param array $atts Kısa kod öznitelikleri.
	 * @return string
	 */
	public function shortcode_button( $atts ) {
		$atts = shortcode_atts(
			array(
				'metin' => '',
			),
			$atts,
			'cerez_tercih_butonu'
		);

		$label = '' !== $atts['metin'] ? sanitize_text_field( $atts['metin'] ) : $this->settings->get( 'reopen_text' );

		// Buton banner dışında (içerik içinde) basıldığı için renk değişkenlerini kendisi taşır.
		$style = sprintf(
			'--bco-bg:%1$s;--bco-text:%2$s;--bco-primary:%3$s;--bco-secondary:%4$s;--bco-radius:%5$dpx;',
			esc_attr( $this->settings->get( 'color_bg' ) ),
			esc_attr( $this->settings->get( 'color_text' ) ),
			esc_attr( $this->settings->get( 'color_primary' ) ),
			esc_attr( $this->settings->get( 'color_secondary' ) ),
			(int) $this->settings->get( 'radius' )
		);

		return sprintf(
			'<button type="button" class="bco-root bco-btn bco-btn--secondary bco-shortcode-btn" style="%1$s" data-bco-action="open-panel">%2$s</button>',
			esc_attr( $style ),
			esc_html( $label )
		);
	}
}
