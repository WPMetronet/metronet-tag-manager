<?php
/**
 * Tabbed settings UI for Metronet Tag Manager 2.0.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin assets and tab helpers.
 */
class MTM_Admin {

	/**
	 * Settings tabs.
	 *
	 * @return array
	 */
	public static function tabs() {
		return array(
			'general'     => __( 'General', 'metronet-tag-manager' ),
			'events'      => __( 'Events & DataLayer', 'metronet-tag-manager' ),
			'woocommerce' => __( 'WooCommerce', 'metronet-tag-manager' ),
			'consent'     => __( 'Consent Mode', 'metronet-tag-manager' ),
			'ai'          => __( 'AI Assistant', 'metronet-tag-manager' ),
			'health'      => __( 'Health Check', 'metronet-tag-manager' ),
			'import'      => __( 'Import/Export', 'metronet-tag-manager' ),
		);
	}

	/**
	 * Current tab slug.
	 *
	 * @return string
	 */
	public static function current_tab() {
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tabs = self::tabs();
		return isset( $tabs[ $tab ] ) ? $tab : 'general';
	}

	/**
	 * Hook admin assets.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Enqueue settings CSS and JS.
	 *
	 * @param string $hook Current admin hook.
	 */
	public static function enqueue( $hook ) {
		if ( false === strpos( $hook, 'metronet-tag-manager' ) ) {
			return;
		}
		wp_enqueue_style(
			'mtm-admin',
			Metronet_Tag_Manager::get_plugin_url( 'css/mtm-admin.css' ),
			array(),
			METRONET_TAG_MANAGER_VERISON
		);
		wp_enqueue_script(
			'mtm-admin',
			Metronet_Tag_Manager::get_plugin_url( 'js/mtm-admin.js' ),
			array( 'jquery' ),
			METRONET_TAG_MANAGER_VERISON,
			true
		);
		wp_localize_script(
			'mtm-admin',
			'mtmAdminUi',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'scanNonce'    => wp_create_nonce( 'mtm_ai_scan' ),
				'suggestNonce' => wp_create_nonce( 'mtm_ai_suggest' ),
				'scanning'     => __( 'Scanning the site…', 'metronet-tag-manager' ),
				'suggesting'   => __( 'Asking the AI provider…', 'metronet-tag-manager' ),
			)
		);
	}

	/**
	 * Print tab navigation.
	 *
	 * @param string $base_url Settings page URL without tab.
	 */
	public static function render_tabs( $base_url ) {
		$current = self::current_tab();
		echo '<nav class="nav-tab-wrapper mtm-tabs">';
		foreach ( self::tabs() as $slug => $label ) {
			$url   = add_query_arg( 'tab', $slug, $base_url );
			$class = 'nav-tab' . ( $current === $slug ? ' nav-tab-active' : '' );
			echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
	}

	/**
	 * Render the tabbed settings page.
	 *
	 * @param Metronet_Tag_Manager $plugin  Plugin instance.
	 * @param array                $options Current options.
	 */
	public static function render_settings_page( $plugin, $options ) {
		$tab      = self::current_tab();
		$base_url = $plugin->get_public_settings_page_url();
		$roles    = function_exists( 'wp_roles' ) ? wp_roles()->roles : array();
		?>
		<div class="wrap">
		<h1><?php esc_html_e( 'Metronet Tag Manager', 'metronet-tag-manager' ); ?></h1>
		<?php
		if ( isset( $_GET['mtm_import'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$import_status = sanitize_key( wp_unslash( $_GET['mtm_import'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'success' === $import_status ) {
				echo '<div class="updated"><p>' . esc_html__( 'Settings imported.', 'metronet-tag-manager' ) . '</p></div>';
			} elseif ( in_array( $import_status, array( 'error', 'invalid' ), true ) ) {
				echo '<div class="error"><p>' . esc_html__( 'Settings import failed. Upload a JSON file exported from this plugin.', 'metronet-tag-manager' ) . '</p></div>';
			}
		}
		$plugin->render_public_course_callout();
		self::render_tabs( $base_url );

		if ( 'health' === $tab ) {
			self::render_health_tab();
			echo '</div>';
			return;
		}
		if ( 'import' === $tab ) {
			self::render_import_tab();
			echo '</div>';
			return;
		}
		?>
		<form action="<?php echo esc_url( $plugin->get_public_settings_page_url( array( 'tab' => $tab ) ) ); ?>" method="post">
		<input type="hidden" name="action" value="save" />
		<input type="hidden" name="mtm_tab" value="<?php echo esc_attr( $tab ); ?>" />
		<?php wp_nonce_field( 'save_metronet_settings_tags', '_metronet' ); ?>

		<?php if ( 'general' === $tab ) : ?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Container ID', 'metronet-tag-manager' ); ?></th>
				<td>
					<input type="text" class="regular-text" name="container_id" value="<?php echo esc_attr( isset( $options['container_id'] ) ? $options['container_id'] : '' ); ?>" placeholder="GTM-XXXXXXX" />
					<p class="description"><?php esc_html_e( 'Optional. When this is set and the snippet boxes are empty, the plugin prints the standard GTM head and body snippets.', 'metronet-tag-manager' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Server-side GTM domain', 'metronet-tag-manager' ); ?></th>
				<td>
					<input type="text" class="regular-text" name="sgtm_domain" value="<?php echo esc_attr( isset( $options['sgtm_domain'] ) ? $options['sgtm_domain'] : '' ); ?>" placeholder="sgtm.example.com" />
					<p class="description"><?php esc_html_e( 'Optional HTTPS hostname for your tagging server. Leave blank to load GTM from Google.', 'metronet-tag-manager' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Google Tag Manager Code', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><?php esc_html_e( 'Existing custom snippets stay in use. Leave these blank if you entered a Container ID.', 'metronet-tag-manager' ); ?></p>
					<p><em><?php esc_html_e( 'Head snippet', 'metronet-tag-manager' ); ?></em></p>
					<p><textarea name="gtm-code-head" class="large-text code" rows="8"><?php echo esc_textarea( wp_unslash( $options['code_head'] ) ); ?></textarea></p>
					<p><em><?php esc_html_e( 'Body snippet', 'metronet-tag-manager' ); ?></em></p>
					<p><textarea name="gtm-code" class="large-text code" rows="6"><?php echo esc_textarea( wp_unslash( $options['code'] ) ); ?></textarea></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Other Options', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><input type="hidden" value="off" name="is_post_enabled" /><label><input type="checkbox" name="is_post_enabled" value="on" <?php checked( $options['is_post_enabled'], 'on' ); ?> /> <?php esc_html_e( 'Enable data layer variables on post types?', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="enable_tiny_mce" /><label><input type="checkbox" name="enable_tiny_mce" value="on" <?php checked( $options['enable_tiny_mce'], 'on' ); ?> /> <?php esc_html_e( 'Enable TinyMCE buttons for inserting data layer variables?', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="enable_gutenberg" /><label><input type="checkbox" name="enable_gutenberg" value="on" <?php checked( $options['enable_gutenberg'], 'on' ); ?> /> <?php esc_html_e( 'Enable Gutenberg formatting option for inserting data layer variables?', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="enable_login_page" /><label><input type="checkbox" name="enable_login_page" value="on" <?php checked( $options['enable_login_page'], 'on' ); ?> /> <?php esc_html_e( 'Enable GTM output on the login page?', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="csp_nonce" /><label><input type="checkbox" name="csp_nonce" value="on" <?php checked( isset( $options['csp_nonce'] ) ? $options['csp_nonce'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Add a CSP nonce to inline scripts. Provide the nonce with the metronet_tag_manager_csp_nonce filter.', 'metronet-tag-manager' ); ?></label></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Loading controls', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><input type="hidden" value="off" name="exclude_logged_in" /><label><input type="checkbox" name="exclude_logged_in" value="on" <?php checked( $options['exclude_logged_in'], 'on' ); ?> /> <?php esc_html_e( 'Exclude logged-in users from GTM tracking', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="exclude_mobile" /><label><input type="checkbox" name="exclude_mobile" value="on" <?php checked( $options['exclude_mobile'], 'on' ); ?> /> <?php esc_html_e( 'Exclude mobile devices from GTM tracking', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="skip_staging" /><label><input type="checkbox" name="skip_staging" value="on" <?php checked( isset( $options['skip_staging'] ) ? $options['skip_staging'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Skip tracking on local, development, and staging environments', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="block_custom_html" /><label><input type="checkbox" name="block_custom_html" value="on" <?php checked( isset( $options['block_custom_html'] ) ? $options['block_custom_html'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Ask GTM to block Custom HTML and custom script tags (gtm.blocklist)', 'metronet-tag-manager' ); ?></label></p>
					<p><?php esc_html_e( 'Exclude tracking for these roles:', 'metronet-tag-manager' ); ?></p>
					<div class="mtm-role-list">
					<?php
					$excluded = isset( $options['exclude_roles'] ) && is_array( $options['exclude_roles'] ) ? $options['exclude_roles'] : array();
					foreach ( $roles as $role_key => $role ) :
						?>
						<label><input type="checkbox" name="exclude_roles[]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( in_array( $role_key, $excluded, true ) ); ?> /> <?php echo esc_html( translate_user_role( $role['name'] ) ); ?></label>
					<?php endforeach; ?>
					</div>
					<p class="description"><?php esc_html_e( 'You can also turn GTM off on a single post or page from the editor.', 'metronet-tag-manager' ); ?></p>
				</td>
			</tr>
		</table>
		<?php elseif ( 'events' === $tab ) : ?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Automatic events', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><?php esc_html_e( 'These events send form IDs, titles, and link URLs. They do not send form field values or other personal data.', 'metronet-tag-manager' ); ?></p>
					<p><input type="hidden" value="off" name="event_forms" /><label><input type="checkbox" name="event_forms" value="on" <?php checked( isset( $options['event_forms'] ) ? $options['event_forms'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Contact Form 7, WPForms, and Gravity Forms submissions', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="event_outbound" /><label><input type="checkbox" name="event_outbound" value="on" <?php checked( isset( $options['event_outbound'] ) ? $options['event_outbound'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Outbound link clicks', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="event_downloads" /><label><input type="checkbox" name="event_downloads" value="on" <?php checked( isset( $options['event_downloads'] ) ? $options['event_downloads'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'File downloads', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="event_phone" /><label><input type="checkbox" name="event_phone" value="on" <?php checked( isset( $options['event_phone'] ) ? $options['event_phone'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Phone link clicks', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="event_email" /><label><input type="checkbox" name="event_email" value="on" <?php checked( isset( $options['event_email'] ) ? $options['event_email'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Email link clicks', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="debug_panel" /><label><input type="checkbox" name="debug_panel" value="on" <?php checked( isset( $options['debug_panel'] ) ? $options['debug_panel'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Show the admin-only dataLayer debug panel on the front end', 'metronet-tag-manager' ); ?></label></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Post/Page Variables', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><?php esc_html_e( 'Add global variables and set defaults to show on posts, pages, and custom post types. You can configure or overwrite these on a per-post basis by viewing a post.', 'metronet-tag-manager' ); ?></p>
					<?php $plugin->render_variables_editor( $options['variables'], 'tag_manager' ); ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'External Variables', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><?php esc_html_e( 'Add global variables that will show on all pages except posts, pages, or custom post types.', 'metronet-tag-manager' ); ?></p>
					<?php $plugin->render_variables_editor( $options['external_variables'], 'external_tag_manager' ); ?>
				</td>
			</tr>
		</table>
		<?php elseif ( 'woocommerce' === $tab ) : ?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'WooCommerce events', 'metronet-tag-manager' ); ?></th>
				<td>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
						<p><?php esc_html_e( 'WooCommerce is active. Turn this on to send GA4 ecommerce events for classic and block cart and checkout pages.', 'metronet-tag-manager' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'WooCommerce is not active. You can still save this setting. Events start when WooCommerce is active.', 'metronet-tag-manager' ); ?></p>
					<?php endif; ?>
					<p><input type="hidden" value="off" name="woo_events" /><label><input type="checkbox" name="woo_events" value="on" <?php checked( isset( $options['woo_events'] ) ? $options['woo_events'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Send view_item, view_item_list, add_to_cart, remove_from_cart, begin_checkout, and purchase', 'metronet-tag-manager' ); ?></label></p>
					<p class="description"><?php esc_html_e( 'Purchase events are stored on the order so a thank-you page reload does not send the same purchase twice. Customer names, emails, and addresses are not sent.', 'metronet-tag-manager' ); ?></p>
				</td>
			</tr>
		</table>
		<?php elseif ( 'consent' === $tab ) : ?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Google Consent Mode v2', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><?php esc_html_e( 'Print gtag consent defaults before the GTM snippet. Checked means granted. Unchecked means denied. A consent banner still needs to send the visitor choice. These settings do not by themselves make a site legally compliant.', 'metronet-tag-manager' ); ?></p>
					<p><input type="hidden" value="off" name="consent_mode" /><label><input type="checkbox" name="consent_mode" value="on" <?php checked( $options['consent_mode'], 'on' ); ?> /> <?php esc_html_e( 'Enable Consent Mode v2', 'metronet-tag-manager' ); ?></label></p>
					<?php
					foreach ( MTM_Consent::keys() as $ck ) :
						$current = isset( $options[ 'consent_' . $ck ] ) ? $options[ 'consent_' . $ck ] : 'denied';
						?>
						<p><label><input type="checkbox" name="consent_<?php echo esc_attr( $ck ); ?>" value="granted" <?php checked( $current, 'granted' ); ?> /> <?php echo esc_html( $ck ); ?></label></p>
					<?php endforeach; ?>
					<p><label><?php esc_html_e( 'wait_for_update (milliseconds)', 'metronet-tag-manager' ); ?> <input type="number" min="0" max="10000" name="consent_wait_for_update" value="<?php echo esc_attr( isset( $options['consent_wait_for_update'] ) ? (string) $options['consent_wait_for_update'] : '500' ); ?>" /></label></p>
					<p><input type="hidden" value="off" name="consent_region_defaults" /><label><input type="checkbox" name="consent_region_defaults" value="on" <?php checked( isset( $options['consent_region_defaults'] ) ? $options['consent_region_defaults'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Also print the same defaults for specific regions', 'metronet-tag-manager' ); ?></label></p>
					<p><label><?php esc_html_e( 'Region codes', 'metronet-tag-manager' ); ?> <input type="text" class="regular-text" name="consent_region" value="<?php echo esc_attr( isset( $options['consent_region'] ) ? $options['consent_region'] : '' ); ?>" placeholder="US, EU, GB" /></label></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Cookie consent platform', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><?php esc_html_e( 'Choose the consent tool this site uses. These settings help GTM receive the visitor choice. They do not make a site legally compliant.', 'metronet-tag-manager' ); ?></p>
					<p>
						<label for="consent_cmp"><?php esc_html_e( 'Consent platform', 'metronet-tag-manager' ); ?></label><br />
						<select name="consent_cmp" id="consent_cmp">
							<?php
							$platforms   = array(
								'auto'           => __( 'Auto-detect active consent plugins', 'metronet-tag-manager' ),
								'onetrust'       => 'OneTrust',
								'cookiebot'      => 'Cookiebot',
								'cookieyes'      => 'CookieYes',
								'complianz'      => 'Complianz',
								'wp_consent_api' => 'WP Consent API',
								'custom'         => __( 'Custom / Other CMP', 'metronet-tag-manager' ),
							);
							$current_cmp = isset( $options['consent_cmp'] ) ? MTM_Helpers::sanitize_cmp_platform( $options['consent_cmp'] ) : 'auto';
							foreach ( $platforms as $slug => $label ) :
								?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current_cmp, $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p class="description"><?php esc_html_e( 'Custom covers tools such as Usercentrics, Termly, Osano, Didomi, Iubenda, and TrustArc.', 'metronet-tag-manager' ); ?></p>
					<p>
						<label><?php esc_html_e( 'Consent updates', 'metronet-tag-manager' ); ?></label><br />
						<?php $update_mode = isset( $options['consent_update_mode'] ) ? MTM_Helpers::sanitize_consent_update_mode( $options['consent_update_mode'] ) : 'send'; ?>
						<label><input type="radio" name="consent_update_mode" value="send" <?php checked( $update_mode, 'send' ); ?> /> <?php esc_html_e( 'Send consent updates from MetroNet', 'metronet-tag-manager' ); ?></label><br />
						<label><input type="radio" name="consent_update_mode" value="defaults_only" <?php checked( $update_mode, 'defaults_only' ); ?> /> <?php esc_html_e( 'Only set default state / let CMP handle updates', 'metronet-tag-manager' ); ?></label>
					</p>
					<p class="description"><?php esc_html_e( 'Use the second choice when OneTrust, Cookiebot, CookieYes, or Complianz already sends Consent Mode v2 updates.', 'metronet-tag-manager' ); ?></p>
					<p><input type="hidden" value="off" name="consent_cmp_ignore" /><label><input type="checkbox" name="consent_cmp_ignore" value="on" <?php checked( isset( $options['consent_cmp_ignore'] ) ? $options['consent_cmp_ignore'] : 'on', 'on' ); ?> /> <?php esc_html_e( 'Add the CMP ignore attribute to the GTM loader so Consent Mode can still send cookieless pings', 'metronet-tag-manager' ); ?></label></p>
					<div class="mtm-cmp-fields mtm-cmp-onetrust">
						<p><label><?php esc_html_e( 'OneTrust analytics category', 'metronet-tag-manager' ); ?> <input type="text" name="consent_ot_analytics" value="<?php echo esc_attr( isset( $options['consent_ot_analytics'] ) ? $options['consent_ot_analytics'] : 'C0002' ); ?>" /></label></p>
						<p><label><?php esc_html_e( 'OneTrust functional category', 'metronet-tag-manager' ); ?> <input type="text" name="consent_ot_functional" value="<?php echo esc_attr( isset( $options['consent_ot_functional'] ) ? $options['consent_ot_functional'] : 'C0003' ); ?>" /></label></p>
						<p><label><?php esc_html_e( 'OneTrust advertising category', 'metronet-tag-manager' ); ?> <input type="text" name="consent_ot_ads" value="<?php echo esc_attr( isset( $options['consent_ot_ads'] ) ? $options['consent_ot_ads'] : 'C0004' ); ?>" /></label></p>
						<p class="description"><?php esc_html_e( 'Defaults: C0002 maps to analytics_storage, C0003 maps to functionality_storage and personalization_storage, C0004 maps to ad_storage, ad_user_data, and ad_personalization. security_storage stays granted.', 'metronet-tag-manager' ); ?></p>
					</div>
					<div class="mtm-cmp-fields mtm-cmp-custom">
						<p><label><?php esc_html_e( 'Custom browser event name', 'metronet-tag-manager' ); ?> <input type="text" class="regular-text" name="consent_custom_event" value="<?php echo esc_attr( isset( $options['consent_custom_event'] ) ? $options['consent_custom_event'] : '' ); ?>" placeholder="my_cmp_consent_update" /></label></p>
						<p><label><?php esc_html_e( 'Custom script attribute', 'metronet-tag-manager' ); ?> <input type="text" class="regular-text" name="consent_custom_attr" value="<?php echo esc_attr( isset( $options['consent_custom_attr'] ) ? $options['consent_custom_attr'] : '' ); ?>" placeholder="data-cmp-ignore" /></label></p>
						<p class="description"><?php esc_html_e( 'A custom CMP can call window.mtmUpdateConsent({ analytics_storage: "granted", ad_storage: "denied" }) after the visitor chooses.', 'metronet-tag-manager' ); ?></p>
					</div>
				</td>
			</tr>
		</table>
		<?php elseif ( 'ai' === $tab ) : ?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'AI Tracking Assistant', 'metronet-tag-manager' ); ?></th>
				<td>
					<p><?php esc_html_e( 'Optional. Uses your own API key. The key is stored separately and is never exported.', 'metronet-tag-manager' ); ?></p>
					<p><input type="hidden" value="off" name="ai_enabled" /><label><input type="checkbox" name="ai_enabled" value="on" <?php checked( isset( $options['ai_enabled'] ) ? $options['ai_enabled'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Enable the AI assistant', 'metronet-tag-manager' ); ?></label></p>
					<p><label><?php esc_html_e( 'Provider', 'metronet-tag-manager' ); ?>
						<select name="ai_provider">
							<?php
							$providers        = array(
								'openai'       => 'OpenAI',
								'anthropic'    => 'Anthropic',
								'gemini'       => 'Google Gemini',
								'wp_ai_client' => __( 'WordPress AI Client', 'metronet-tag-manager' ),
							);
							$current_provider = isset( $options['ai_provider'] ) ? $options['ai_provider'] : 'openai';
							foreach ( $providers as $slug => $label ) :
								?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current_provider, $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label></p>
					<p><label><?php esc_html_e( 'API key', 'metronet-tag-manager' ); ?> <input type="password" class="regular-text" name="ai_api_key" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( MTM_Loader::get_ai_api_key() ? __( 'Key saved. Leave blank to keep it.', 'metronet-tag-manager' ) : '' ); ?>" /></label></p>
					<p><label><input type="checkbox" name="ai_clear_key" value="1" /> <?php esc_html_e( 'Remove the saved API key', 'metronet-tag-manager' ); ?></label></p>
					<p><input type="hidden" value="off" name="ai_share_scan" /><label><input type="checkbox" name="ai_share_scan" value="on" <?php checked( isset( $options['ai_share_scan'] ) ? $options['ai_share_scan'] : 'off', 'on' ); ?> /> <?php esc_html_e( 'Allow sending the local site scan (plugin names and page counts, no form values) to the selected AI provider', 'metronet-tag-manager' ); ?></label></p>
				</td>
			</tr>
		</table>
		<p>
			<button type="button" class="button" id="mtm-ai-scan"><?php esc_html_e( 'Scan site', 'metronet-tag-manager' ); ?></button>
		</p>
		<pre class="mtm-ai-result" id="mtm-ai-scan-result"></pre>
		<p><label><?php esc_html_e( 'Describe the tracking you want', 'metronet-tag-manager' ); ?><br />
			<textarea id="mtm-ai-request" class="large-text" rows="4" placeholder="<?php esc_attr_e( 'Track contact form submissions and clicks on the Book a call button.', 'metronet-tag-manager' ); ?>"></textarea>
		</label></p>
		<p><button type="button" class="button" id="mtm-ai-suggest"><?php esc_html_e( 'Suggest events', 'metronet-tag-manager' ); ?></button></p>
		<pre class="mtm-ai-result" id="mtm-ai-suggest-result"></pre>
		<p id="mtm-ai-download" style="display:none;"><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-ajax.php?action=mtm_download_container&source=ai' ), 'mtm_download_container' ) ); ?>"><?php esc_html_e( 'Download GTM container draft', 'metronet-tag-manager' ); ?></a></p>
		<?php endif; ?>

		<?php if ( 'ai' !== $tab ) : ?>
		<p class="submit"><?php submit_button( esc_html__( 'Save Changes', 'metronet-tag-manager' ), 'primary', 'submit', false ); ?></p>
		<?php else : ?>
		<p class="submit"><?php submit_button( esc_html__( 'Save Changes', 'metronet-tag-manager' ), 'primary', 'submit', false ); ?></p>
		<?php endif; ?>
		<?php if ( 'general' === $tab ) : ?>
		<p><?php submit_button( esc_html__( 'Reset to Defaults', 'metronet-tag-manager' ), 'delete', 'reset', false ); ?></p>
		<?php endif; ?>
		</form>
		</div>
		<?php
	}

	/**
	 * Health Check tab.
	 */
	private static function render_health_tab() {
		$report = MTM_Health::run();
		echo '<h2>' . esc_html__( 'Tracking health check', 'metronet-tag-manager' ) . '</h2>';
		echo '<p>' . esc_html__( 'These checks run on this site. A blocked loopback request is marked unknown, not failed.', 'metronet-tag-manager' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Check', 'metronet-tag-manager' ) . '</th><th>' . esc_html__( 'Status', 'metronet-tag-manager' ) . '</th><th>' . esc_html__( 'Detail', 'metronet-tag-manager' ) . '</th></tr></thead><tbody>';
		foreach ( $report['checks'] as $check ) {
			$status = isset( $check['status'] ) ? $check['status'] : 'unknown';
			echo '<tr><td>' . esc_html( $check['label'] ) . '</td><td class="mtm-health-' . esc_attr( $status ) . '">' . esc_html( $status ) . '</td><td>' . esc_html( $check['message'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Import / Export tab.
	 */
	private static function render_import_tab() {
		?>
		<h2><?php esc_html_e( 'Import / Export Settings', 'metronet-tag-manager' ); ?></h2>
		<p><?php esc_html_e( 'Export plugin settings as a JSON file or import a previously exported file. API keys are not included.', 'metronet-tag-manager' ); ?></p>
		<p>
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-ajax.php?action=mtm_export_settings' ), 'mtm_export_settings' ) ); ?>" class="button button-secondary">
				<?php esc_html_e( 'Export Settings', 'metronet-tag-manager' ); ?>
			</a>
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-ajax.php?action=mtm_download_container' ), 'mtm_download_container' ) ); ?>" class="button button-secondary">
				<?php esc_html_e( 'Download GTM container JSON', 'metronet-tag-manager' ); ?>
			</a>
		</p>
		<p class="description"><?php esc_html_e( 'Importing the GTM file can duplicate tags if the container already has the same names. After import, replace G-XXXXXXXX with your GA4 Measurement ID.', 'metronet-tag-manager' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="mtm_import_settings" />
			<?php wp_nonce_field( 'mtm_import_settings', 'mtm_import_nonce' ); ?>
			<p>
				<input type="file" name="mtm_import_file" accept=".json,application/json" />
				<input type="submit" class="button button-secondary" value="<?php esc_attr_e( 'Import Settings', 'metronet-tag-manager' ); ?>" />
			</p>
		</form>
		<?php
	}

	/**
	 * Merge posted 2.0 fields into options for the current tab.
	 *
	 * Existing keys that were not posted stay unchanged so saving one tab
	 * does not reset another tab.
	 *
	 * @param array  $options Current options.
	 * @param array  $post    Unslashed POST data.
	 * @param string $tab    Tab slug.
	 * @return array
	 */
	public static function merge_posted_options( $options, $post, $tab ) {
		$toggle_fields = array(
			'general'     => array( 'is_post_enabled', 'enable_tiny_mce', 'enable_gutenberg', 'enable_login_page', 'exclude_logged_in', 'exclude_mobile', 'csp_nonce', 'skip_staging', 'block_custom_html' ),
			'events'      => array( 'event_forms', 'event_outbound', 'event_downloads', 'event_phone', 'event_email', 'debug_panel' ),
			'woocommerce' => array( 'woo_events' ),
			'consent'     => array( 'consent_mode', 'consent_region_defaults', 'consent_cmp_ignore' ),
			'ai'          => array( 'ai_enabled', 'ai_share_scan' ),
		);

		if ( isset( $toggle_fields[ $tab ] ) ) {
			foreach ( $toggle_fields[ $tab ] as $field ) {
				$options[ $field ] = isset( $post[ $field ] ) ? MTM_Helpers::sanitize_on_off( $post[ $field ] ) : 'off';
			}
		}

		if ( 'general' === $tab ) {
			$options['container_id']  = isset( $post['container_id'] ) ? MTM_Helpers::sanitize_container_id( $post['container_id'] ) : '';
			$options['sgtm_domain']   = isset( $post['sgtm_domain'] ) ? MTM_Helpers::normalize_sgtm_host( $post['sgtm_domain'] ) : '';
			$roles                    = isset( $post['exclude_roles'] ) ? $post['exclude_roles'] : array();
			$options['exclude_roles'] = array();
			if ( is_array( $roles ) ) {
				foreach ( $roles as $role ) {
					$role = sanitize_key( $role );
					if ( '' !== $role ) {
						$options['exclude_roles'][] = $role;
					}
				}
			}
		}

		if ( 'consent' === $tab ) {
			$options['consent_wait_for_update'] = isset( $post['consent_wait_for_update'] ) ? MTM_Helpers::sanitize_wait_for_update( $post['consent_wait_for_update'] ) : 0;
			$options['consent_region']          = isset( $post['consent_region'] ) ? MTM_Helpers::sanitize_region_list( $post['consent_region'] ) : '';
			foreach ( MTM_Consent::keys() as $ck ) {
				$options[ 'consent_' . $ck ] = isset( $post[ 'consent_' . $ck ] ) ? 'granted' : 'denied';
			}
			MTM_Consent::sanitize_into( $post, $options );
		}

		if ( 'ai' === $tab ) {
			$allowed                = array( 'openai', 'anthropic', 'gemini', 'wp_ai_client' );
			$provider               = isset( $post['ai_provider'] ) ? sanitize_key( $post['ai_provider'] ) : 'openai';
			$options['ai_provider'] = in_array( $provider, $allowed, true ) ? $provider : 'openai';

			if ( ! empty( $post['ai_clear_key'] ) ) {
				MTM_Loader::delete_ai_api_key();
			} elseif ( isset( $post['ai_api_key'] ) ) {
				$key = trim( (string) $post['ai_api_key'] );
				if ( '' !== $key ) {
					MTM_Loader::save_ai_api_key( $key );
				}
			}
		}

		return $options;
	}

	/**
	 * Sanitize imported 2.0 keys onto a defaults array.
	 *
	 * @param array $imported Imported settings.
	 * @param array $merged   Settings being built.
	 * @return array
	 */
	public static function sanitize_imported( $imported, $merged ) {
		$imported = MTM_Helpers::strip_secrets( $imported );
		MTM_Container::sanitize_into( $imported, $merged );
		MTM_Consent::sanitize_into( $imported, $merged );
		MTM_Events::sanitize_into( $imported, $merged );
		MTM_AI::sanitize_into( $imported, $merged );
		if ( isset( $imported['consent_wait_for_update'] ) ) {
			$merged['consent_wait_for_update'] = MTM_Helpers::sanitize_wait_for_update( $imported['consent_wait_for_update'] );
		}
		return $merged;
	}
}
