<?php
/**
 * Ayar yönetimi: varsayılanlar, Settings API kaydı ve sanitizasyon.
 *
 * @package AbdullahkiBasitCerezOnay
 */

namespace AbdullahkiBasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * Tüm eklenti ayarlarını tek bir option dizisinde yönetir.
 */
class Settings {

	/**
	 * Option adı.
	 *
	 * @var string
	 */
	const OPTION = 'abdkco_settings';

	/**
	 * Ayarların istek içi önbelleği.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Varsayılan ayarlar.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// Genel.
			'banner_type'              => 'bar',
			'bar_position'             => 'bottom',
			'policy_version'           => '1.0',
			'policy_page_id'           => 0,
			'policy_link_text'         => __( 'Çerez Politikası', 'abdullahki-basit-cerez-onay' ),
			'reopen_position'          => 'bottom-left',
			'consent_mode'             => 1,
			'localstorage_backup'      => 0,
			'delete_data_on_uninstall' => 0,

			// Metinler.
			'banner_title'             => __( 'Çerezleri kullanıyoruz', 'abdullahki-basit-cerez-onay' ),
			'banner_description'       => __( 'Sitenin çalışması için zorunlu çerezler kullanılır. Diğer çerezlere izin verip vermemeyi siz seçersiniz. Ayrıntılar için çerez politikamızı inceleyebilirsiniz.', 'abdullahki-basit-cerez-onay' ),
			'btn_accept'               => __( 'Tümünü Kabul Et', 'abdullahki-basit-cerez-onay' ),
			'btn_reject'               => __( 'Tümünü Reddet', 'abdullahki-basit-cerez-onay' ),
			'btn_manage'               => __( 'Tercihleri Yönet', 'abdullahki-basit-cerez-onay' ),
			'btn_save'                 => __( 'Tercihleri Kaydet', 'abdullahki-basit-cerez-onay' ),
			'btn_close'                => __( 'Kapat', 'abdullahki-basit-cerez-onay' ),
			'btn_withdraw'             => __( 'Onayı Geri Çek', 'abdullahki-basit-cerez-onay' ),
			'reopen_text'              => __( 'Çerez Tercihlerini Değiştir', 'abdullahki-basit-cerez-onay' ),
			'panel_title'              => __( 'Çerez Tercihleri', 'abdullahki-basit-cerez-onay' ),
			'panel_description'        => __( 'Hangi çerez kategorilerine izin vereceğinizi seçin. Zorunlu çerezler kapatılamaz.', 'abdullahki-basit-cerez-onay' ),
			'cat_necessary_title'      => __( 'Zorunlu', 'abdullahki-basit-cerez-onay' ),
			'cat_necessary_desc'       => __( 'Sitenin temel işlevleri ve güvenliği için gereklidir; kapatılamaz.', 'abdullahki-basit-cerez-onay' ),
			'cat_functional_title'     => __( 'Fonksiyonel', 'abdullahki-basit-cerez-onay' ),
			'cat_functional_desc'      => __( 'Dil, tema gibi tercihlerinizi hatırlayarak deneyimi iyileştirir.', 'abdullahki-basit-cerez-onay' ),
			'cat_analytics_title'      => __( 'Analitik', 'abdullahki-basit-cerez-onay' ),
			'cat_analytics_desc'       => __( 'Ziyaretleri anonim olarak ölçmemize ve siteyi geliştirmemize yardımcı olur.', 'abdullahki-basit-cerez-onay' ),
			'cat_marketing_title'      => __( 'Pazarlama', 'abdullahki-basit-cerez-onay' ),
			'cat_marketing_desc'       => __( 'Size daha alakalı içerik ve reklam göstermek için kullanılır.', 'abdullahki-basit-cerez-onay' ),

			// Görünüm.
			'color_bg'                 => '#ffffff',
			'color_text'               => '#1f2937',
			'color_primary'            => '#1d4ed8',
			'color_secondary'          => '#e5e7eb',
			'radius'                   => 12,

			// Scriptler.
			'script_functional_head'   => '',
			'script_functional_body'   => '',
			'script_analytics_head'    => '',
			'script_analytics_body'    => '',
			'script_marketing_head'    => '',
			'script_marketing_body'    => '',

			// Kayıtlar.
			'log_retention_months'     => 12,

			// Script alanlarının imzaları (yalnızca unfiltered_html yetkili kayıtlar imzalanır).
			'script_signatures'        => array(),
		);
	}

	/**
	 * Ayarları döndürür. Anahtar verilirse tek değeri döndürür.
	 *
	 * @param string|null $key Ayar anahtarı.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $stored ) ? $stored : array(), self::defaults() );
		}

		if ( null === $key ) {
			return self::$cache;
		}

		return array_key_exists( $key, self::$cache ) ? self::$cache[ $key ] : null;
	}

	/**
	 * İstek içi önbelleği temizler.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Alan tanımları.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'banner_type'              => array(
				'section'     => 'general',
				'type'        => 'select',
				'label'       => __( 'Banner tipi', 'abdullahki-basit-cerez-onay' ),
				'options'     => array(
					'bar'   => __( 'Bar (kenara yapışık)', 'abdullahki-basit-cerez-onay' ),
					'modal' => __( 'Ortada modal', 'abdullahki-basit-cerez-onay' ),
				),
				'description' => __( 'Bar tipi ekranın kenarına yapışır; modal tipi ekranın ortasında karartılmış zeminle görünür.', 'abdullahki-basit-cerez-onay' ),
			),
			'bar_position'             => array(
				'section'     => 'general',
				'type'        => 'select',
				'label'       => __( 'Banner konumu', 'abdullahki-basit-cerez-onay' ),
				'options'     => array(
					'bottom' => __( 'Alt', 'abdullahki-basit-cerez-onay' ),
					'top'    => __( 'Üst', 'abdullahki-basit-cerez-onay' ),
					'left'   => __( 'Sol', 'abdullahki-basit-cerez-onay' ),
					'right'  => __( 'Sağ', 'abdullahki-basit-cerez-onay' ),
				),
				'description' => __( 'Bar tipinde geçerlidir. Modal tipi her zaman ortada açılır.', 'abdullahki-basit-cerez-onay' ),
			),
			'policy_version'           => array(
				'section'     => 'general',
				'type'        => 'text',
				'label'       => __( 'Politika sürümü', 'abdullahki-basit-cerez-onay' ),
				'description' => __( 'Bu değeri değiştirdiğinizde tüm ziyaretçilerden yeniden onay istenir. Örn: 1.0, 2.0.', 'abdullahki-basit-cerez-onay' ),
			),
			'policy_page_id'           => array(
				'section'     => 'general',
				'type'        => 'pages',
				'label'       => __( 'Çerez / gizlilik politikası sayfası', 'abdullahki-basit-cerez-onay' ),
				'description' => __( 'Banner açıklamasının sonuna bu sayfaya bağlantı eklenir.', 'abdullahki-basit-cerez-onay' ),
			),
			'policy_link_text'         => array(
				'section' => 'general',
				'type'    => 'text',
				'label'   => __( 'Politika bağlantı metni', 'abdullahki-basit-cerez-onay' ),
			),
			'reopen_position'          => array(
				'section'     => 'general',
				'type'        => 'select',
				'label'       => __( 'Sabit tercih butonu konumu', 'abdullahki-basit-cerez-onay' ),
				'options'     => array(
					'bottom-left'  => __( 'Sol alt', 'abdullahki-basit-cerez-onay' ),
					'bottom-right' => __( 'Sağ alt', 'abdullahki-basit-cerez-onay' ),
					'top-left'     => __( 'Sol üst', 'abdullahki-basit-cerez-onay' ),
					'top-right'    => __( 'Sağ üst', 'abdullahki-basit-cerez-onay' ),
					'hidden'       => __( 'Gizli', 'abdullahki-basit-cerez-onay' ),
				),
				'description' => __( 'Onay verildikten sonra paneli yeniden açan sabit buton. "Gizli" seçilirse yalnızca shortcode kullanılabilir.', 'abdullahki-basit-cerez-onay' ),
			),
			'consent_mode'             => array(
				'section'          => 'general',
				'type'             => 'checkbox',
				'label'            => __( 'Google Consent Mode v2', 'abdullahki-basit-cerez-onay' ),
				'checkbox_label'   => __( 'gtag için varsayılan "denied" sinyallerini bas ve onaya göre güncelle.', 'abdullahki-basit-cerez-onay' ),
				'description'      => __( 'ad_storage, ad_user_data, ad_personalization ve analytics_storage sinyalleri yönetilir.', 'abdullahki-basit-cerez-onay' ),
			),
			'localstorage_backup'      => array(
				'section'        => 'general',
				'type'           => 'checkbox',
				'label'          => __( 'localStorage yedeği', 'abdullahki-basit-cerez-onay' ),
				'checkbox_label' => __( 'Çerez engellendiğinde tercihi localStorage üzerinden geri yükle.', 'abdullahki-basit-cerez-onay' ),
			),
			'delete_data_on_uninstall' => array(
				'section'        => 'general',
				'type'           => 'checkbox',
				'label'          => __( 'Kaldırırken verileri sil', 'abdullahki-basit-cerez-onay' ),
				'checkbox_label' => __( 'Eklenti kaldırıldığında ayarları ve onay kayıtları tablosunu sil.', 'abdullahki-basit-cerez-onay' ),
				'description'    => __( 'Kapalıysa eklenti kaldırıldığında veriler korunur.', 'abdullahki-basit-cerez-onay' ),
			),

			// Metinler.
			'banner_title'             => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Banner başlığı', 'abdullahki-basit-cerez-onay' ),
			),
			'banner_description'       => array(
				'section' => 'texts',
				'type'    => 'textarea',
				'rows'    => 4,
				'label'   => __( 'Banner açıklaması', 'abdullahki-basit-cerez-onay' ),
			),
			'btn_accept'               => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( '"Tümünü kabul et" butonu', 'abdullahki-basit-cerez-onay' ),
			),
			'btn_reject'               => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( '"Tümünü reddet" butonu', 'abdullahki-basit-cerez-onay' ),
			),
			'btn_manage'               => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( '"Tercihleri yönet" butonu', 'abdullahki-basit-cerez-onay' ),
			),
			'btn_save'                 => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Panel kaydet butonu', 'abdullahki-basit-cerez-onay' ),
			),
			'btn_close'                => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Panel kapat butonu', 'abdullahki-basit-cerez-onay' ),
			),
			'btn_withdraw'             => array(
				'section'     => 'texts',
				'type'        => 'text',
				'label'       => __( 'Onayı geri çek butonu', 'abdullahki-basit-cerez-onay' ),
				'description' => __( 'Tercihleri sıfırlar, ilgili çerezleri siler ve banner\'ı tekrar gösterir.', 'abdullahki-basit-cerez-onay' ),
			),
			'reopen_text'              => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Sabit buton metni', 'abdullahki-basit-cerez-onay' ),
			),
			'panel_title'              => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Panel başlığı', 'abdullahki-basit-cerez-onay' ),
			),
			'panel_description'        => array(
				'section' => 'texts',
				'type'    => 'textarea',
				'rows'    => 3,
				'label'   => __( 'Panel açıklaması', 'abdullahki-basit-cerez-onay' ),
			),
			'cat_necessary_title'      => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Zorunlu kategori başlığı', 'abdullahki-basit-cerez-onay' ),
			),
			'cat_necessary_desc'       => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Zorunlu kategori açıklaması', 'abdullahki-basit-cerez-onay' ),
			),
			'cat_functional_title'     => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Fonksiyonel kategori başlığı', 'abdullahki-basit-cerez-onay' ),
			),
			'cat_functional_desc'      => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Fonksiyonel kategori açıklaması', 'abdullahki-basit-cerez-onay' ),
			),
			'cat_analytics_title'      => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Analitik kategori başlığı', 'abdullahki-basit-cerez-onay' ),
			),
			'cat_analytics_desc'       => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Analitik kategori açıklaması', 'abdullahki-basit-cerez-onay' ),
			),
			'cat_marketing_title'      => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Pazarlama kategori başlığı', 'abdullahki-basit-cerez-onay' ),
			),
			'cat_marketing_desc'       => array(
				'section' => 'texts',
				'type'    => 'text',
				'label'   => __( 'Pazarlama kategori açıklaması', 'abdullahki-basit-cerez-onay' ),
			),

			// Görünüm.
			'color_bg'                 => array(
				'section' => 'appearance',
				'type'    => 'color',
				'label'   => __( 'Arka plan rengi', 'abdullahki-basit-cerez-onay' ),
			),
			'color_text'               => array(
				'section'     => 'appearance',
				'type'        => 'color',
				'label'       => __( 'Metin rengi', 'abdullahki-basit-cerez-onay' ),
				'description' => __( 'Okunabilirlik için arka planla yeterli kontrast seçin (WCAG AA önerilir).', 'abdullahki-basit-cerez-onay' ),
			),
			'color_primary'            => array(
				'section' => 'appearance',
				'type'    => 'color',
				'label'   => __( 'Birincil buton rengi', 'abdullahki-basit-cerez-onay' ),
			),
			'color_secondary'          => array(
				'section' => 'appearance',
				'type'    => 'color',
				'label'   => __( 'İkincil buton rengi', 'abdullahki-basit-cerez-onay' ),
			),
			'radius'                   => array(
				'section'     => 'appearance',
				'type'        => 'number',
				'min'         => 0,
				'max'         => 40,
				'label'       => __( 'Köşe yuvarlaklığı (px)', 'abdullahki-basit-cerez-onay' ),
				'description' => __( '0 ile 40 arasında bir değer girin.', 'abdullahki-basit-cerez-onay' ),
			),

			// Scriptler.
			'script_functional_head'   => array(
				'section' => 'scripts',
				'type'    => 'textarea',
				'rows'    => 5,
				'label'   => __( 'Fonksiyonel – head', 'abdullahki-basit-cerez-onay' ),
			),
			'script_functional_body'   => array(
				'section' => 'scripts',
				'type'    => 'textarea',
				'rows'    => 5,
				'label'   => __( 'Fonksiyonel – body', 'abdullahki-basit-cerez-onay' ),
			),
			'script_analytics_head'    => array(
				'section' => 'scripts',
				'type'    => 'textarea',
				'rows'    => 5,
				'label'   => __( 'Analitik – head', 'abdullahki-basit-cerez-onay' ),
			),
			'script_analytics_body'    => array(
				'section' => 'scripts',
				'type'    => 'textarea',
				'rows'    => 5,
				'label'   => __( 'Analitik – body', 'abdullahki-basit-cerez-onay' ),
			),
			'script_marketing_head'    => array(
				'section' => 'scripts',
				'type'    => 'textarea',
				'rows'    => 5,
				'label'   => __( 'Pazarlama – head', 'abdullahki-basit-cerez-onay' ),
			),
			'script_marketing_body'    => array(
				'section' => 'scripts',
				'type'    => 'textarea',
				'rows'    => 5,
				'label'   => __( 'Pazarlama – body', 'abdullahki-basit-cerez-onay' ),
			),

			// Kayıtlar.
			'log_retention_months'     => array(
				'section'     => 'logs',
				'type'        => 'number',
				'min'         => 1,
				'max'         => 60,
				'label'       => __( 'Saklama süresi (ay)', 'abdullahki-basit-cerez-onay' ),
				'description' => __( 'Bu süreden eski onay kayıtları günlük cron göreviyle silinir.', 'abdullahki-basit-cerez-onay' ),
			),
		);
	}

	/**
	 * Settings API kaydı. Yönetim paneli başlatılırken çağrılır.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::OPTION,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);

		$sections = array(
			'general'    => 'abdkco-general',
			'texts'      => 'abdkco-texts',
			'appearance' => 'abdkco-appearance',
			'scripts'    => 'abdkco-scripts',
			'logs'       => 'abdkco-logs',
		);

		foreach ( $sections as $section_id => $page ) {
			add_settings_section( 'abdkco_section_' . $section_id, '', '__return_false', $page );
		}

		foreach ( self::fields() as $key => $field ) {
			add_settings_field(
				'abdkco_field_' . $key,
				$field['label'],
				array( __CLASS__, 'render_field' ),
				$sections[ $field['section'] ],
				'abdkco_section_' . $field['section'],
				array(
					'key'   => $key,
					'field' => $field,
				)
			);
		}
	}

	/**
	 * Bir ayar alanını çizer.
	 *
	 * @param array $args Alan anahtarı ve tanımı.
	 * @return void
	 */
	public static function render_field( $args ) {
		$key   = $args['key'];
		$field = $args['field'];
		$value = self::get( $key );
		$name  = self::OPTION . '[' . $key . ']';
		$id    = 'abdkco-field-' . $key;

		switch ( $field['type'] ) {
			case 'textarea':
				printf(
					'<textarea id="%1$s" name="%2$s" rows="%3$d" class="large-text code"%5$s>%4$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					(int) ( isset( $field['rows'] ) ? $field['rows'] : 5 ),
					esc_textarea( (string) $value ),
					( 0 === strpos( $key, 'script_' ) && ! current_user_can( 'unfiltered_html' ) ) ? ' readonly="readonly"' : ''
				);
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( $option_value ),
						selected( $value, $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;

			case 'checkbox':
				printf( '<input type="hidden" name="%1$s" value="0" />', esc_attr( $name ) );
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 1, (int) $value, false ),
					esc_html( isset( $field['checkbox_label'] ) ? $field['checkbox_label'] : '' )
				);
				break;

			case 'color':
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="abdkco-color-field" data-default-color="%4$s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					esc_attr( self::defaults()[ $key ] )
				);
				break;

			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" class="small-text" />',
					esc_attr( $id ),
					esc_attr( $name ),
					(int) $value,
					(int) $field['min'],
					(int) $field['max']
				);
				break;

			case 'pages':
				wp_dropdown_pages(
					array(
						'name'             => esc_attr( $name ),
						'id'               => esc_attr( $id ),
						'selected'         => (int) $value,
						'show_option_none' => esc_html__( '— Seçilmedi —', 'abdullahki-basit-cerez-onay' ),
						'option_none_value' => 0,
						'class'            => 'regular-text',
					)
				);
				break;

			default:
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;
		}

		if ( ! empty( $field['description'] ) ) {
			printf( '<p class="abdkco-field-desc">%s</p>', esc_html( $field['description'] ) );
		}
	}

	/**
	 * Kaydedilen ayarları temizler. Diğer sekmelerdeki değerler korunur.
	 *
	 * @param mixed $input Formdan gelen değerler.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$current = self::get();

		if ( ! is_array( $input ) ) {
			return $current;
		}

		$defaults = self::defaults();
		$fields   = self::fields();
		$output   = $current;

		$signatures = ( isset( $current['script_signatures'] ) && is_array( $current['script_signatures'] ) ) ? $current['script_signatures'] : array();

		foreach ( $fields as $key => $field ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}

			// Script alanları yalnızca unfiltered_html yetkisi olan kullanıcılar tarafından değiştirilebilir.
			if ( 0 === strpos( $key, 'script_' ) ) {
				if ( current_user_can( 'unfiltered_html' ) ) {
					$script               = trim( (string) $input[ $key ] );
					$output[ $key ]       = $script;
					$signatures[ $key ]   = self::sign_script( $script );
				}
				continue;
			}

			$default = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
			$output[ $key ] = self::sanitize_field( $key, $field, $input[ $key ], $default );
		}

		$output['script_signatures'] = $signatures;

		self::$cache = $output;

		return $output;
	}

	/**
	 * Tek bir alanı türüne göre temizler.
	 *
	 * @param string $key     Alan anahtarı.
	 * @param array  $field   Alan tanımı.
	 * @param mixed  $raw     Ham değer.
	 * @param mixed  $default Varsayılan değer.
	 * @return mixed
	 */
	private static function sanitize_field( $key, $field, $raw, $default ) {
		switch ( $field['type'] ) {
			case 'checkbox':
				return ( '1' === (string) $raw || 1 === $raw ) ? 1 : 0;

			case 'number':
				$value = absint( $raw );
				$min   = (int) $field['min'];
				$max   = (int) $field['max'];
				if ( $value < $min ) {
					$value = $min;
				}
				if ( $value > $max ) {
					$value = $max;
				}
				return $value;

			case 'color':
				$color = sanitize_hex_color( (string) $raw );
				return $color ? $color : $default;

			case 'select':
				$allowed = array_keys( $field['options'] );
				return in_array( $raw, $allowed, true ) ? $raw : $default;

			case 'pages':
				return absint( $raw );

			case 'textarea':
				if ( 'banner_description' === $key || 'panel_description' === $key ) {
					return wp_kses_post( (string) $raw );
				}
				return sanitize_textarea_field( (string) $raw );

			default:
				$value = sanitize_text_field( (string) $raw );

				if ( 'policy_version' === $key ) {
					// inline JS içinde kullanıldığı için yalnızca güvenli karakterlere izin ver.
					$value = substr( preg_replace( '/[^A-Za-z0-9._-]/', '', $value ), 0, 20 );
					if ( '' === $value ) {
						$value = (string) $default;
					}
				}

				return $value;
		}
	}

	/**
	 * Script içeriği için HMAC imzası üretir.
	 *
	 * @param string $value Script bloğu.
	 * @return string
	 */
	private static function sign_script( $value ) {
		return hash_hmac( 'sha256', (string) $value, wp_salt( 'auth' ) );
	}

	/**
	 * Kayıtlı script alanının güvenilir olup olmadığını denetler.
	 *
	 * Boş alan güvenlidir. Dolu alan, unfiltered_html yetkili bir kullanıcı tarafından
	 * kaydedilip imzalandıysa ve içerik sonradan değiştirilmediyse güvenilirdir.
	 *
	 * @param string $key Script alanı anahtarı.
	 * @return bool
	 */
	public static function script_is_trusted( $key ) {
		$value = (string) self::get( $key );

		if ( '' === trim( $value ) ) {
			return true;
		}

		$signatures = self::get( 'script_signatures' );

		if ( ! is_array( $signatures ) || empty( $signatures[ $key ] ) ) {
			return false;
		}

		return hash_equals( (string) $signatures[ $key ], self::sign_script( $value ) );
	}
}
