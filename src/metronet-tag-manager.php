<?php
/**
 * Plugin Name: Metronet Tag Manager
 * Plugin URI: https://wordpress.org/plugins/metronet-tag-manager/
 * Description: Add Google Tag Manager tracking and declare Data Layer variables
 * Author: Ronald Huereca
 * Version: 2.0.0
 * Requires at least: 5.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author URI: https://mediaron.com
 * Text Domain: metronet-tag-manager
 * Domain Path: /languages
 * Contributors: ronalfy,pereirinha
 * Credits: Ronald Huereca, Marco Pereirinha
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

define( 'METRONET_TAG_MANAGER_VERISON', '2.0.0' );

require_once __DIR__ . '/includes/class-mtm-loader.php';

class Metronet_Tag_Manager {
	private static $instance = null;
	private $admin_options   = array();

	// Singleton
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	} //end get_instance

	/**
	 * __construct
	 *
	 * @return void
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'init' ) );
		$this->admin_options = $this->get_admin_options();
		if ( 'on' === $this->admin_options['enable_gutenberg'] ) {
			include_once self::get_plugin_dir( '/gutenberg/class-gutenberg.php' );
			new Metronet_Tag_Manager_Gutenberg();
		}
	} //end construct

	/**
	 * admin_menu_init()
	 *
	 * Initialize admin menus and provide callback methods
	 */
	public function admin_menu_init() {
		$pagename     = $this->is_multisite() ? 'settings.php' : 'options-general.php';
		$capabilities = $this->is_multisite() ? 'manage_network' : 'manage_options';

		$page_hook = add_submenu_page( $pagename, 'Metronet Tag Manager', 'Metronet Tag Manager', $capabilities, 'metronet-tag-manager', array( $this, 'settings_page' ) );
		add_action( 'admin_print_scripts-' . $page_hook, array( $this, 'print_scripts_settings' ) );
	} //end admin_menu_init


	/**
	 * add_settings_link
	 *
	 * @param mixed $links
	 * @return void
	 */
	public function add_settings_link( $links ) {
		$admin_uri = add_query_arg( array( 'page' => 'metronet-tag-manager' ), admin_url( 'options-general.php' ) );
		array_push( $links, sprintf( '<a href="%s">%s</a>', esc_url( $admin_uri ), esc_html__( 'Settings', 'metronet-tag-manager' ) ) );
		return $links;
	} //end add_settings_link

	// Add a settings link for multisite
	public function add_settings_link_multisite( $links ) {
		$admin_uri = add_query_arg( array( 'page' => 'metronet-tag-manager' ), network_admin_url( 'settings.php' ) );
		array_push( $links, sprintf( '<a href="%s">%s</a>', esc_url( $admin_uri ), esc_html__( 'Settings', 'metronet-tag-manager' ) ) );
		return $links;
	} //end add_settings_link_multisite

	/**
	 * Output the TinyMCE popup.
	 */
	public function ajax_tinymce_popup() {
		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'metronet-tag-manager' ), 403 );
		}
		check_ajax_referer( 'mtm_addparams' );
		include rtrim( plugin_dir_path( __FILE__ ), '/' ) . '/tinyMCE/addparams.php';
		exit;
	} //end ajax_tiny_mce

	/* Filters for dataLayer values */
	public function filter_post_title( $total_match, $match, $post_id ) {
		return get_the_title( $post_id );
	} //end filter_post_title
	public function filter_author_name( $total_match, $match, $post_id ) {
		$author_id    = get_post_field( 'post_author', $post_id );
		$display_name = get_the_author_meta( 'display_name', $author_id );
		return $display_name;
	} //end filter_author_name
	public function filter_wordcount( $total_match, $match, $post_id ) {
		$post_content = get_post_field( 'post_content', $post_id );
		return str_word_count( wp_strip_all_tags( $post_content ) );
	} //end filter_wordcount
	public function filter_logged_in( $total_match, $match, $post_id ) {
		if ( is_user_logged_in() ) {
			return 'true';
		} else {
			return 'false';
		}
	} //end filter_logged_in
	public function filter_page_id( $total_match, $match, $post_id ) {
		return $post_id;
	} //end filter_page_id
	public function filter_post_date( $total_match, $match, $post_id ) {
		$post_date = get_post_field( 'post_date', $post_id );
		return $post_date;
	} //end filter_post_date
	public function filter_post_type( $total_match, $match, $post_id ) {
		return get_post_type();
	} //end filter_post_type
	public function filter_category( $total_match, $match, $post_id ) {
		$categories = get_the_category( $post_id );
		if ( ! empty( $categories ) ) {
			return $categories[0]->slug;
		}
		return '';
	} //end filter_category
	public function filter_tags( $total_match, $match, $post_id ) {
		$tags = get_the_tags( $post_id );
		if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) {
			return implode( ',', wp_list_pluck( $tags, 'slug' ) );
		}
		return '';
	} //end filter_tags
	public function filter_post_id( $total_match, $match, $post_id ) {
		return (int) $post_id;
	} //end filter_post_id
	public function filter_permalink( $total_match, $match, $post_id ) {
		return get_permalink( $post_id );
	} //end filter_permalink
	public function filter_language( $total_match, $match, $post_id ) {
		return get_locale();
	} //end filter_language

	private function get_admin_options() {
		if ( empty( $this->admin_options ) ) {
			$admin_options = $this->get_default_options();

			$options = $this->is_multisite() ? get_site_option( 'metronet_tag_manager' ) : get_option( 'metronet_tag_manager' );
			if ( ! $options ) {
				$options = array();
			}
			if ( ! empty( $options ) ) {
				foreach ( $options as $key => $option ) {
					if ( array_key_exists( $key, $admin_options ) ) {
						$admin_options[ $key ] = $option;
					}
				} //end foreach $options
			} //end if empty options
			$this->admin_options = $admin_options;

			if ( $this->admin_options !== $options ) {
				$this->save_admin_options();
			}
		} //end load default options
		return $this->admin_options;
	} //end get_admin_options

	private function get_default_options() {
		$defaults = array(
			'code'                            => '',
			'code_head'                       => '',
			'variables'                       => array(
				0 => array(
					'name'  => 'title',
					'value' => '%post_title%',
				),
				1 => array(
					'name'  => 'author',
					'value' => '%author_name%',
				),
				2 => array(
					'name'  => 'wordcount',
					'value' => '%wordcount%',
				),
				3 => array(
					'name'  => 'logged_in',
					'value' => '%logged_in%',
				),
				4 => array(
					'name'  => 'page_id',
					'value' => '%page_id%',
				),
				5 => array(
					'name'  => 'post_date',
					'value' => '%post_date%',
				),
				6 => array(
					'name'  => 'post_type',
					'value' => '%post_type%',
				),
			),
			'external_variables'              => array(),
			'is_post_enabled'                 => 'on',
			'enable_tiny_mce'                 => 'on',
			'enable_gutenberg'                => 'on',
			'enable_login_page'               => 'off',
			'exclude_logged_in'               => 'off',
			'exclude_mobile'                  => 'off',
			'consent_mode'                    => 'off',
			'consent_analytics_storage'       => 'denied',
			'consent_ad_storage'              => 'denied',
			'consent_ad_user_data'            => 'denied',
			'consent_ad_personalization'      => 'denied',
			'consent_functionality_storage'   => 'denied',
			'consent_personalization_storage' => 'denied',
			'consent_security_storage'        => 'granted',
		);
		if ( class_exists( 'MTM_Loader' ) ) {
			$defaults = array_merge( $defaults, MTM_Loader::default_options() );
		}
		return $defaults;
	} //end get_default_options

	/**
	 * is_multisite()
	 *
	 * @desc - Returns a boolean if the site is multisite or not
	 *
	 * @returns true if plugin is network activated, false if not
	 */
	public function is_public_multisite() {
		return $this->is_multisite();
	}

	/**
	 * Public options accessor for 2.0 modules.
	 *
	 * @return array
	 */
	public function get_public_options() {
		return $this->get_admin_options();
	}

	/**
	 * Public settings capability accessor.
	 *
	 * @return string
	 */
	public function get_public_settings_capability() {
		return $this->get_settings_capability();
	}

	/**
	 * Main plugin file path.
	 *
	 * @return string
	 */
	public function get_plugin_file() {
		return __FILE__;
	}

	/**
	 * is_multisite()
	 *
	 * @desc - Returns a boolean if the site is multisite or not
	 *
	 * @returns true if plugin is network activated, false if not
	 */
	private function is_multisite() {
		$multisite_network = false;
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . '/wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active_for_network( plugin_basename( __FILE__ ) ) ) {
			$multisite_network = true;
		}
		return $multisite_network;
	} //end is_multisite

	/**
	 * Return the absolute path to an asset.
	 *
	 * Return the absolute path to an asset based on a relative argument.
	 *
	 * @param string $path Relative path to the asset.
	 *
	 * @since  5.0.0
	 * @access static
	 *
	 * @return string Absolute path to the relative asset.
	 */
	public static function get_plugin_dir( $path = '' ) {
		$dir = rtrim( plugin_dir_path( __FILE__ ), '/' );
		if ( ! empty( $path ) && is_string( $path ) ) {
			$dir .= '/' . ltrim( $path, '/' );
		}
		return $dir;
	}

	/**
	 * Return the web path to an asset.
	 *
	 * Return the web path to an asset based on a relative argument.
	 *
	 * @since 2.0.0
	 * @access static
	 *
	 * @param string $path Relative path to the asset.
	 * @return string Web path to the relative asset.
	 */
	public static function get_plugin_url( $path = '' ) {
		$dir = rtrim( plugin_dir_url( __FILE__ ), '/' );
		if ( ! empty( $path ) && is_string( $path ) ) {
			$dir .= '/' . ltrim( $path, '/' );
		}
		return $dir;
	}

	/**
	 * init()
	 *
	 * Initializes plugin localization, post types, updaters, plugin info, and adds actions/filters
	 */
	public function init() {

		// Get admin options
		$this->admin_options = $this->get_admin_options();

		// * Localization Code */
		load_plugin_textdomain( 'metronet-tag-manager', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );

		// Admin Menu
		if ( $this->is_multisite() ) {
			add_action( 'network_admin_menu', array( $this, 'admin_menu_init' ) );
		} else {
			add_action( 'admin_menu', array( $this, 'admin_menu_init' ) );
		}

		// For the plugin settings link
		if ( $this->is_multisite() ) {
			add_filter( 'network_admin_plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_settings_link_multisite' ), 5 );
		} else {
			add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_settings_link' ), 5 );
		}

		// Print post scripts
		add_action( 'admin_print_scripts-post.php', array( $this, 'print_scripts_settings' ) );
		add_action( 'admin_print_scripts-post-new.php', array( $this, 'print_scripts_settings' ) );

		if ( 'on' === $this->admin_options['is_post_enabled'] ) {
			// Plugin meta box
			add_action( 'add_meta_boxes', array( $this, 'meta_box_init' ), 10, 1 );

			// Save post hook for the metabox variables
			add_action( 'save_post', array( $this, 'meta_box_save' ), 10, 1 );
		}

		// Load GTM in the Footer (or header if they have the do_action( 'body_open' ) or use `wp_body_open` if user is using 5.2 and up functionality
		add_action( 'wp_head', array( $this, 'output_tag_manager_head' ), 1 );
		add_action( 'fl_body_open', array( $this, 'output_tag_manager_body' ) ); // Beaver Builder compatibility
		add_action( 'wp_body_open', array( $this, 'output_tag_manager_body' ) );
		add_action( 'body_open', array( $this, 'output_tag_manager_body' ) );
		add_action( 'wp_footer', array( $this, 'output_tag_manager_body' ) );

		// Login page output hooks
		if ( 'on' === $this->admin_options['enable_login_page'] ) {
			add_action( 'login_head', array( $this, 'output_tag_manager_head' ) );
			add_action( 'login_footer', array( $this, 'output_tag_manager_body' ) );
		}

		// Filters for the GTM variables
		add_filter( 'gtm_post_title', array( $this, 'filter_post_title' ), 9, 3 );
		add_filter( 'gtm_author_name', array( $this, 'filter_author_name' ), 9, 3 );
		add_filter( 'gtm_wordcount', array( $this, 'filter_wordcount' ), 9, 3 );
		add_filter( 'gtm_logged_in', array( $this, 'filter_logged_in' ), 9, 3 );
		add_filter( 'gtm_page_id', array( $this, 'filter_page_id' ), 9, 3 );
		add_filter( 'gtm_post_date', array( $this, 'filter_post_date' ), 9, 3 );
		add_filter( 'gtm_post_type', array( $this, 'filter_post_type' ), 9, 3 );
		add_filter( 'gtm_category', array( $this, 'filter_category' ), 9, 3 );
		add_filter( 'gtm_tags', array( $this, 'filter_tags' ), 9, 3 );
		add_filter( 'gtm_post_id', array( $this, 'filter_post_id' ), 9, 3 );
		add_filter( 'gtm_permalink', array( $this, 'filter_permalink' ), 9, 3 );
		add_filter( 'gtm_language', array( $this, 'filter_language' ), 9, 3 );

		// Settings import/export AJAX
		add_action( 'wp_ajax_mtm_export_settings', array( $this, 'ajax_export_settings' ) );
		add_action( 'wp_ajax_mtm_import_settings', array( $this, 'ajax_import_settings' ) );

		// TinyMCE Addition
		if ( ( current_user_can( 'edit_posts' ) || current_user_can( 'edit_pages' ) ) && get_user_option( 'rich_editing' ) ) {
			if ( 'on' === $this->admin_options['enable_tiny_mce'] ) {
				// Register addicional attribue for A tag
				add_filter( 'tiny_mce_before_init', array( $this, 'tinymce_options' ) );

				add_filter( 'mce_external_plugins', array( $this, 'tinymce_add_metro_gtm_tinymce_plugin' ) );
				add_filter( 'mce_buttons', array( $this, 'tinymce_register_metro_gtm_button' ) );

				add_action( 'wp_ajax_mtm_addparams', array( $this, 'ajax_tinymce_popup' ) );
				add_action( 'admin_print_footer_scripts', array( $this, 'print_tinymce_nonce' ) );
			}
		}
	} //end init

	/**
	 * Print the TinyMCE popup nonce for the classic editor button.
	 */
	public function print_tinymce_nonce() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->base, array( 'post', 'page' ), true ) ) {
			return;
		}
		echo '<script>window.mtmTinyMCE = ' . wp_json_encode( array( 'nonce' => wp_create_nonce( 'mtm_addparams' ) ) ) . ';</script>' . "\n";
	}

	public function tinymce_options( $options ) {
		if ( ! isset( $options['extended_valid_elements'] ) ) {
			$options['extended_valid_elements'] = '';
		}

		$options['extended_valid_elements'] .= ',a[target<_blank?_self?_top?_parent|ping|media|href|hreflang|type|rel<alternate?archives?author?bookmark?external?feed?first?help?index?last?license?next?nofollow?noreferrer?prev?search?sidebar?tag?up|onclick|id|class|title]';
		return $options;
	}
	public function tinymce_add_metro_gtm_tinymce_plugin( $plugin_array ) {
		$plugin_array['metro_gtm'] = plugins_url( '/tinyMCE/editor_plugin.js', __FILE__ );
		return $plugin_array;
	} //end tinymce_add_metro_gtm_tinymce_plugin

	public function tinymce_register_metro_gtm_button( $buttons ) {
		array_push( $buttons, 'separator', 'metro_gtm' );
		return $buttons;
	} //end tinymce_register_metro_gtm_button

	// Initializes the post meta box
	public function meta_box_init( $post_type ) {
		if ( get_post_type() === false ) {
			return;
		}
		add_meta_box( 'metronet_tag_manager', 'Google Tag Manager DataLayer variables', array( $this, 'meta_box_settings' ), $post_type, 'normal', 'default' );
	} //end meta_box_init

	// Save meta box options
	public function meta_box_save( $post_id ) {

		// Make sure user can edit post/page
		if ( 'page' === get_post_type() ) {
			if ( ! current_user_can( 'edit_page', $post_id ) ) {
				return;
			}
		} elseif ( ! current_user_can( 'edit_post', $post_id ) ) {
				return;
		}

		// Make sure not a post revision
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		// Verify da nonce
		if ( ! isset( $_POST['mtm_save_post'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtm_save_post'] ) ), plugin_basename( __FILE__ ) ) ) {
			return;
		}

		// Save the variables
		$posted_vars    = isset( $_POST['tag_manager'] ) ? wp_unslash( $_POST['tag_manager'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$variable_array = $this->sanitize_variable_list( $posted_vars );
		update_post_meta( $post_id, '_gtm_vars', $variable_array );
	} //end meta_box_save

	// Show the meta box settings
	public function meta_box_settings() {
		global $post;
		wp_nonce_field( plugin_basename( __FILE__ ), 'mtm_save_post' );

		// Output Datalayer variables
		$post_id  = ( $post instanceof WP_Post ) ? (int) $post->ID : 0;
		$gtm_vars = $post_id ? get_post_meta( $post_id, '_gtm_vars', true ) : array();
		if ( class_exists( 'MTM_Container' ) ) {
			MTM_Container::render_post_toggle( $post_id );
		}
		$this->output_variables_to_edit( $gtm_vars, 'tag_manager' );
	} //end meta_box_settings

	public function output_tag_manager_head() {
		if ( class_exists( 'MTM_Container' ) && ! MTM_Container::should_track() ) {
			return;
		}
		// Conditional loading guards
		if ( 'on' === $this->admin_options['exclude_logged_in'] && is_user_logged_in() ) {
			return;
		}
		if ( 'on' === $this->admin_options['exclude_mobile'] && wp_is_mobile() ) {
			return;
		}

		$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		$nonce      = class_exists( 'MTM_Loader' ) ? MTM_Loader::csp_nonce() : '';
		$nonce_attr = $nonce ? ' nonce="' . esc_attr( $nonce ) . '"' : '';

		// Google Consent Mode v2: output before GTM snippet
		if ( class_exists( 'MTM_Consent' ) ) {
			MTM_Consent::print_defaults( $this->admin_options );
		} elseif ( 'on' === $this->admin_options['consent_mode'] ) {
			$consent_keys   = array(
				'analytics_storage',
				'ad_storage',
				'ad_user_data',
				'ad_personalization',
				'functionality_storage',
				'personalization_storage',
				'security_storage',
			);
			$consent_states = array();
			foreach ( $consent_keys as $key ) {
				$opt_key                = 'consent_' . $key;
				$raw                    = isset( $this->admin_options[ $opt_key ] ) ? $this->admin_options[ $opt_key ] : 'denied';
				$consent_states[ $key ] = $this->sanitize_consent_value( $raw );
			}
			echo '<script' . $nonce_attr . ">\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo "window.dataLayer = window.dataLayer || [];\n";
			echo "function gtag(){dataLayer.push(arguments);}\n";
			echo 'gtag(\'consent\', \'default\', ' . wp_json_encode( $consent_states, $json_flags ) . ");\n";
			echo "</script>\n";
		}

		if ( class_exists( 'MTM_Container' ) ) {
			$blocklist = MTM_Container::blocklist_script();
			if ( $blocklist ) {
				MTM_Loader::print_inline_script( $blocklist );
			}
		}

		// Output DataLayer Variables
		$data_layer_array = array();
		$post_id          = get_queried_object_id();
		if ( ! is_single() && ! is_page() && ! is_search() ) {
			// Output datalayer variables if not on a single or post page
			$gtm_vars = $this->admin_options['external_variables'];
			if ( is_array( $gtm_vars ) ) {
				foreach ( $gtm_vars as $vars ) {
					if ( isset( $vars['name'] ) ) {
						$data_layer_array[ $vars['name'] ] = isset( $vars['value'] ) ? $vars['value'] : '';
					}
				}
			}
		} else {

			// Retrieve global options and store to array
			$gtm_vars = $this->admin_options['variables'];
			if ( is_array( $gtm_vars ) ) {
				foreach ( $gtm_vars as $vars ) {
					if ( isset( $vars['name'] ) ) {
						$data_layer_array[ $vars['name'] ] = isset( $vars['value'] ) ? $vars['value'] : '';
					}
				}
			}
			if ( 'on' === $this->admin_options['is_post_enabled'] && $post_id ) {

				// Retrieve per-post options and store to same array, overwriting the global options
				$post_gtm_vars = get_post_meta( $post_id, '_gtm_vars', true );
				if ( is_array( $post_gtm_vars ) ) {
					foreach ( $post_gtm_vars as $vars ) {
						if ( isset( $vars['name'] ) ) {
							$data_layer_array[ $vars['name'] ] = isset( $vars['value'] ) ? $vars['value'] : '';
						}
					}
				}
			}
		}
		// Now output dataLayer variables
		foreach ( $data_layer_array as &$value ) {
			if ( is_string( $value ) && preg_match( '/^%([^%]*)%/', $value, $matches ) ) {
				/**
				 * Retrieves a variable like %post_title% and does apply_filters( 'gtm_post_title', '%post_title%', 'post_title', post_id );
				 *
				 * @since 1.0.0
				 *
				 * @param string $matches[0] %variable_name%
				 * @param string $matches[1] variable_name
				 * @param int    $post_id    Object ID
				 */
				$value = apply_filters( 'gtm_' . $matches[1], $matches[0], $matches[1], $post_id );
				// Prevent %item% from outputting in the dataLayer
				if ( is_string( $value ) && $value === $matches[0] ) {
					$value = '';
				}
			}
		}
		unset( $value );
		echo "\n" . '<script' . $nonce_attr . '>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo 'window.dataLayer = window.dataLayer || [];' . "\n";
		if ( ! empty( $data_layer_array ) ) {
			echo 'window.dataLayer.push(' . wp_json_encode( $data_layer_array, $json_flags ) . ');' . "\n";
		}
		echo '</script>' . "\n";

		$gtm_code = $this->sanitize_gtm_code( wp_unslash( $this->admin_options['code_head'] ) );
		if ( class_exists( 'MTM_Container' ) ) {
			$gtm_code = MTM_Container::resolve_head_snippet( $gtm_code );
			$gtm_code = $this->sanitize_gtm_code( $gtm_code );
			$nonce    = MTM_Loader::csp_nonce();
			if ( $nonce ) {
				$gtm_code = MTM_Helpers::inject_script_nonce( $gtm_code, $nonce );
			}
			if ( class_exists( 'MTM_Consent' ) ) {
				$gtm_code = MTM_Consent::apply_script_ignore_attributes( $gtm_code, $this->admin_options );
			}
		}
		echo $gtm_code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with sanitize_gtm_code().
	} //end output_tag_manager

	public function output_tag_manager_body() {
		if ( class_exists( 'MTM_Container' ) && ! MTM_Container::should_track() ) {
			return;
		}
		// Conditional loading guards
		if ( 'on' === $this->admin_options['exclude_logged_in'] && is_user_logged_in() ) {
			return;
		}
		if ( 'on' === $this->admin_options['exclude_mobile'] && wp_is_mobile() ) {
			return;
		}

		if ( did_action( 'fl_body_open' ) === 1 && did_action( 'wp_footer' ) === 1 ) {
			return;
		}
		if ( did_action( 'wp_body_open' ) === 1 && did_action( 'wp_footer' ) === 1 ) {
			return;
		}
		if ( did_action( 'body_open' ) === 1 && did_action( 'wp_footer' ) === 1 ) {
			return;
		}

		$gtm_code = $this->sanitize_gtm_code( wp_unslash( $this->admin_options['code'] ) );
		if ( class_exists( 'MTM_Container' ) ) {
			$gtm_code = MTM_Container::resolve_body_snippet( $gtm_code );
			$gtm_code = $this->sanitize_gtm_code( $gtm_code );
		}
		echo $gtm_code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with sanitize_gtm_code().
	} //end output_tag_manager_body

	private function output_variables_to_edit( $gtm_vars, $gtm_label ) {
		?>
		<div class="datalayer_variables">
			<ol>
			<?php
			if ( ! is_array( $gtm_vars ) ) {
				$gtm_vars = array();
			}
			foreach ( $gtm_vars as $index => $vars ) {
				// $vars should contain 'name', 'value'
				?>
				<li>
				<label for="var_name_<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Name: ', 'metronet-tag-manager' ); ?></label><input type="text" value="<?php echo esc_attr( $vars['name'] ); ?>" id="var_name_<?php echo esc_attr( $index ); ?>" name="<?php echo esc_attr( $gtm_label ); ?>[<?php echo esc_attr( $index ); ?>][name]" />&nbsp;&nbsp;-&nbsp;&nbsp;
				<label for="var_value_<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Value: ', 'metronet-tag-manager' ); ?></label><input type="text" value="<?php echo esc_attr( $vars['value'] ); ?>" id="var_value_<?php echo esc_attr( $index ); ?>" name="<?php echo esc_attr( $gtm_label ); ?>[<?php echo esc_attr( $index ); ?>][value]" />&nbsp;&nbsp;&nbsp;&nbsp;<a href="#" title="<?php echo esc_attr( __( 'Delete', 'metronet-tag-manager' ) ); ?>"><img src="<?php echo esc_url( plugins_url( '/images/delete.png', __FILE__ ) ); ?>" alt="<?php echo esc_attr( __( 'Delete', 'metronet-tag-manager' ) ); ?>" title="<?php echo esc_attr( __( 'Delete', 'metronet-tag-manager' ) ); ?>" width="20" height="20" /></a>
				</li>
				<?php
			} //end foreach $gtm_vars
			?>
			</ol>
			<a class="tag_manager_add" href="#" title="<?php echo esc_attr( 'Add Item', 'metronet-tag-manager' ); ?>"><?php echo esc_attr( 'Add Item', 'metronet-tag-manager' ); ?></a>
			<input type="hidden" name="tag_manager_index" class="tag_manager_index" value="<?php echo count( $gtm_vars ); ?>" />
			<input type="hidden" name="tag_manager_label" class="tag_manager_label" value="<?php echo esc_attr( $gtm_label ); ?>" />
		</div><!-- .datalayer_variables -->
		<?php
	} //end output_variables_to_edit

	// Print JavaScript on the main plugin settings screen
	public function print_scripts_settings() {
		wp_enqueue_script( 'MTM_settings', plugins_url( '/js/mtm-settings.js', __FILE__ ), array( 'jquery' ), '20120715', true );
		wp_localize_script(
			'MTM_settings',
			'mtm_admin',
			array(
				'name'       => esc_html__( 'Name', 'metronet-tag-manager' ),
				'value'      => esc_html__( 'Value', 'metronet-tag-manager' ),
				'delete'     => esc_html__( 'Delete', 'metronet-tag-manager' ),
				'delete_src' => plugins_url( '/images/delete.png', __FILE__ ),
			)
		);
	} //end print_scripts_settings

	/**
	 * safe_css
	 *
	 * Used when saving the iframe code on the settings page
	 *
	 * @param array $css - Array of CSS attributes that are allowed
	 * @returns array $css - Appended array of CSS attributes
	 **/
	public function safe_css( $css = array() ) {
		$css[] = 'display';
		$css[] = 'visibility';
		return $css;
	} //end safe_css

	/**
	 * sanitize_value
	 *
	 * Make sure values are in the proper format
	 *
	 * @param   string $value   A variable to be sanitized
	 * @returns string   $value   A formatted variable
	 **/
	public function sanitize_value( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = (string) $value;
		// Preserve any %placeholder% tokens before sanitizing
		$placeholders = array();
		$value        = preg_replace_callback(
			'/%([A-Za-z0-9_-]+)%/',
			function ( $m ) use ( &$placeholders ) {
				$token                  = '{{MTM_PH_' . count( $placeholders ) . '}}';
				$placeholders[ $token ] = $m[0];
				return $token;
			},
			$value
		);
		$value        = sanitize_text_field( $value );
		// Restore preserved placeholders
		if ( ! empty( $placeholders ) ) {
			$value = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $value );
		}
		return $value;
	}

	/**
	 * sanitize_variable_name
	 *
	 * Makes sure a variable name is stripped of spaces and converted for use
	 *
	 * @param string $var - A variable to be sanitized
	 * @returns string $var - A formatted variable
	 **/
	public function sanitize_variable_name( $var ) {
		if ( ! is_scalar( $var ) ) {
			return '';
		}
		$var = (string) $var;

		$var = remove_accents( $var );
		// Code ripped from sanitize_title_with_dashes
		$var = wp_strip_all_tags( $var );
		// Preserve escaped octets.
		$var = preg_replace( '|%([a-fA-F0-9][a-fA-F0-9])|', '---$1---', $var );
		// Remove percent signs that are not part of an octet.
		$var = str_replace( '%', '', $var );
		// Restore octets.
		$var = preg_replace( '|---([a-fA-F0-9][a-fA-F0-9])---|', '%$1', $var );

		$is_utf8 = function_exists( 'wp_is_valid_utf8' ) ? wp_is_valid_utf8( $var ) : seems_utf8( $var ); // phpcs:ignore WordPress.WP.DeprecatedFunctions.seems_utf8Found -- Fallback for WordPress older than 6.9.
		if ( $is_utf8 ) {
			$var = utf8_uri_encode( $var, 200 );
		}

		$var = preg_replace( '/&.+?;/', '', $var ); // kill entities
		// $var = str_replace('.', '-', $var); //Commented out for compatibility with GTM 2.0

		// Convert nbsp, ndash and mdash to hyphens
		$var = str_replace( array( '%c2%a0', '%e2%80%93', '%e2%80%94' ), '-', $var );

		// Strip these characters entirely
		$var = str_replace(
			array(
				// iexcl and iquest
				'%c2%a1',
				'%c2%bf',
				// angle quotes
				'%c2%ab',
				'%c2%bb',
				'%e2%80%b9',
				'%e2%80%ba',
				// curly quotes
				'%e2%80%98',
				'%e2%80%99',
				'%e2%80%9c',
				'%e2%80%9d',
				'%e2%80%9a',
				'%e2%80%9b',
				'%e2%80%9e',
				'%e2%80%9f',
				// copy, reg, deg, hellip and trade
				'%c2%a9',
				'%c2%ae',
				'%c2%b0',
				'%e2%80%a6',
				'%e2%84%a2',
				// grave accent, acute accent, macron, caron
				'%cc%80',
				'%cc%81',
				'%cc%84',
				'%cc%8c',
			),
			'',
			$var
		);

		// Convert times to x
		$var = str_replace( '%c3%97', 'x', $var );

		$var = preg_replace( '/[^\.%a-zA-Z0-9 _-]/', '', $var );
		$var = preg_replace( '/\s+/', '-', $var );
		$var = preg_replace( '|-+|', '-', $var );
		$var = trim( $var, '-' );

		return $var;
	} //end sanitize_variable_name

	// Saves settings for admin users
	private function save_admin_options( $admin_options = false ) {
		if ( ! empty( $this->admin_options ) ) {
			if ( is_array( $admin_options ) ) {
				$this->admin_options = $admin_options;
			}
			if ( $this->is_multisite() ) {
				update_site_option( 'metronet_tag_manager', $this->admin_options );
			} else {
				update_option( 'metronet_tag_manager', $this->admin_options );
			}
			if ( class_exists( 'MTM_Loader' ) ) {
				MTM_Loader::flush_options();
			}
		}
	} //end save_admin_options

	/**
	 * Public wrapper for the dataLayer variable editor.
	 *
	 * @param array  $gtm_vars  Variables.
	 * @param string $gtm_label Field name prefix.
	 */
	public function render_variables_editor( $gtm_vars, $gtm_label ) {
		$this->output_variables_to_edit( $gtm_vars, $gtm_label );
	}

	/**
	 * Public settings URL helper.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public function get_public_settings_page_url( $args = array() ) {
		return $this->get_settings_page_url( $args );
	}

	/**
	 * Public course callout helper.
	 */
	public function render_public_course_callout() {
		$this->render_course_callout();
	}



	/**
	 * settings_page()
	 *
	 * Output the settings page for the plugin
	 */
	public function settings_page() {
		if ( ! current_user_can( $this->get_settings_capability() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'metronet-tag-manager' ) );
		}

		// Handle saving of data
		if ( isset( $_POST['reset'] ) || isset( $_POST['submit'] ) ) {
			$nonce = isset( $_REQUEST['_metronet'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_metronet'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'save_metronet_settings_tags' ) ) {
				printf( '<div class="error"><p><strong>%s</strong></p></div>', esc_html__( 'This request cannot be verified', 'metronet-tag-manager' ) );
					die( '' );
			} else {
				// A little early, but who cares?
				printf( '<div class="updated"><p><strong>%s</strong></p></div>', esc_html__( 'Settings saved', 'metronet-tag-manager' ) );
			}

			if ( isset( $_POST['reset'] ) ) {
				$this->admin_options = $this->get_default_options();
				$this->save_admin_options();
			} elseif ( isset( $_POST['submit'] ) ) {
				$tab  = isset( $_POST['mtm_tab'] ) ? sanitize_key( wp_unslash( $_POST['mtm_tab'] ) ) : 'general';
				$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

				if ( 'general' === $tab ) {
					$gtm_code                         = isset( $post['gtm-code'] ) ? $post['gtm-code'] : '';
					$gtm_code_head                    = isset( $post['gtm-code-head'] ) ? $post['gtm-code-head'] : '';
					$this->admin_options['code']      = $this->sanitize_gtm_code( $gtm_code );
					$this->admin_options['code_head'] = $this->sanitize_gtm_code( $gtm_code_head );
				}

				if ( 'events' === $tab ) {
					$posted_vars                               = isset( $post['tag_manager'] ) ? $post['tag_manager'] : array();
					$this->admin_options['variables']          = $this->sanitize_variable_list( $posted_vars );
					$posted_external                           = isset( $post['external_tag_manager'] ) ? $post['external_tag_manager'] : array();
					$this->admin_options['external_variables'] = $this->sanitize_variable_list( $posted_external );
				}

				if ( class_exists( 'MTM_Admin' ) ) {
					$this->admin_options = MTM_Admin::merge_posted_options( $this->admin_options, $post, $tab );
				}

				$this->save_admin_options();
			}
		}

		if ( class_exists( 'MTM_Admin' ) ) {
			MTM_Admin::render_settings_page( $this, $this->admin_options );
			return;
		}
	} //end settings_page

	/**
	 * Deprecated. The remote dashboard message was removed in 1.6.1.
	 *
	 * @deprecated 1.6.1
	 * @return string Empty JSON payload.
	 */
	public function get_message() {
		_deprecated_function( __METHOD__, '1.6.1' );
		return '{"messages":[]}';
	}

	/**
	 * Print the course callout on the plugin settings screen only.
	 */
	private function render_course_callout() {
		?>
		<div class="mtm-course-callout" style="max-width:720px;margin:12px 0 20px;padding:12px 16px;border:1px solid #c3c4c7;border-left:4px solid #2271b1;background:#fff;">
			<p style="margin:0 0 6px;"><strong><?php esc_html_e( 'GA4 and Tag Manager Crash Course with AI', 'metronet-tag-manager' ); ?></strong></p>
			<p style="margin:0 0 8px;"><?php esc_html_e( 'This course covers setting up GA4 and Google Tag Manager, and using AI tools safely to inspect tracking and reports.', 'metronet-tag-manager' ); ?></p>
			<p style="margin:0;"><a href="<?php echo esc_url( 'https://wpmetronet.com/course/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View the course', 'metronet-tag-manager' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * Export plugin settings as JSON.
	 */
	public function ajax_export_settings() {
		if ( ! current_user_can( $this->get_settings_capability() ) || ! check_ajax_referer( 'mtm_export_settings', false, false ) ) {
			wp_die( esc_html__( 'Permission denied.', 'metronet-tag-manager' ) );
		}
		$options = $this->get_admin_options();
		if ( class_exists( 'MTM_Helpers' ) ) {
			$options = MTM_Helpers::strip_secrets( $options );
		}
		$filename = 'metronet-tag-manager-settings-' . gmdate( 'Y-m-d' ) . '.json';
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo wp_json_encode( $options, JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Import plugin settings from an uploaded JSON file.
	 */
	public function ajax_import_settings() {
		if ( ! current_user_can( $this->get_settings_capability() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'metronet-tag-manager' ) );
		}
		check_ajax_referer( 'mtm_import_settings', 'mtm_import_nonce' );

		$redirect_error = $this->get_settings_page_url( array( 'mtm_import' => 'error' ) );

		if ( empty( $_FILES['mtm_import_file']['tmp_name'] ) || empty( $_FILES['mtm_import_file']['name'] ) ) {
			wp_safe_redirect( $redirect_error );
			exit;
		}

		$tmp_name = $_FILES['mtm_import_file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_string( $tmp_name ) || ! is_uploaded_file( $tmp_name ) ) {
			wp_safe_redirect( $redirect_error );
			exit;
		}

		$file_size = isset( $_FILES['mtm_import_file']['size'] ) ? (int) $_FILES['mtm_import_file']['size'] : 0;
		if ( $file_size <= 0 || $file_size > 1048576 ) {
			wp_safe_redirect( $redirect_error );
			exit;
		}

		$file_name = sanitize_file_name( wp_unslash( $_FILES['mtm_import_file']['name'] ) );
		$ext       = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
		if ( 'json' !== $ext ) {
			wp_safe_redirect( $this->get_settings_page_url( array( 'mtm_import' => 'invalid' ) ) );
			exit;
		}

		$file_content = file_get_contents( $tmp_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$imported     = json_decode( $file_content, true );

		if ( ! is_array( $imported ) ) {
			wp_safe_redirect( $this->get_settings_page_url( array( 'mtm_import' => 'invalid' ) ) );
			exit;
		}

		$this->save_admin_options( $this->sanitize_imported_options( $imported ) );

		wp_safe_redirect( $this->get_settings_page_url( array( 'mtm_import' => 'success' ) ) );
		exit;
	}

	/**
	 * Capability required to manage plugin settings.
	 *
	 * @return string
	 */
	private function get_settings_capability() {
		return $this->is_multisite() ? 'manage_network' : 'manage_options';
	}

	/**
	 * Settings screen URL for the current context.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	private function get_settings_page_url( $args = array() ) {
		$base = $this->is_multisite() ? network_admin_url( 'settings.php' ) : admin_url( 'options-general.php' );
		$args = array_merge( array( 'page' => 'metronet-tag-manager' ), $args );
		return add_query_arg( $args, $base );
	}

	/**
	 * Sanitize a GTM snippet with the same kses rules used on the front end.
	 *
	 * @param string $code Raw snippet.
	 * @return string
	 */
	private function sanitize_gtm_code( $code ) {
		if ( ! is_string( $code ) ) {
			return '';
		}

		// WordPress 7.x kses drops NOSCRIPT even when it is listed as allowed.
		// Keep a sanitized noscript wrapper so the GTM body snippet still prints.
		$noscripts = array();
		$code      = preg_replace_callback(
			'#<noscript\b[^>]*>(.*?)</noscript>#is',
			function ( $matches ) use ( &$noscripts ) {
				$inner               = wp_kses(
					$matches[1],
					array(
						'iframe' => array(
							'src'    => true,
							'style'  => true,
							'width'  => true,
							'height' => true,
						),
					)
				);
				$token               = '<!--MTM_NOSCRIPT_' . count( $noscripts ) . '-->';
				$noscripts[ $token ] = '<noscript>' . $inner . '</noscript>';
				return $token;
			},
			$code
		);

		add_filter( 'safe_style_css', array( $this, 'safe_css' ) );
		$allowed_tags = array(
			'iframe' => array(
				'src'    => true,
				'style'  => true,
				'width'  => true,
				'height' => true,
			),
			'script' => array(
				'data-cfasync' => true,
			),
			'style'  => array(),
		);
		$code         = wp_kses( $code, $allowed_tags );
		$code         = str_replace( '&amp;', '&', $code );
		remove_filter( 'safe_style_css', array( $this, 'safe_css' ) );

		if ( ! empty( $noscripts ) ) {
			$code = str_replace( array_keys( $noscripts ), array_values( $noscripts ), $code );
		}

		return $code;
	}

	/**
	 * Sanitize a list of dataLayer name/value pairs.
	 *
	 * @param mixed $list Posted or imported list.
	 * @return array
	 */
	private function sanitize_variable_list( $list ) {
		$variable_array = array();
		if ( ! is_array( $list ) ) {
			return $variable_array;
		}
		foreach ( $list as $variable ) {
			if ( ! is_array( $variable ) ) {
				continue;
			}
			$name             = isset( $variable['name'] ) ? $this->sanitize_variable_name( $variable['name'] ) : '';
			$value            = isset( $variable['value'] ) ? $this->sanitize_value( $variable['value'] ) : '';
			$variable_array[] = array(
				'name'  => $name,
				'value' => $value,
			);
		}
		return $variable_array;
	}

	/**
	 * Limit a toggle to on or off.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private function sanitize_on_off( $value ) {
		return ( is_string( $value ) && 'on' === $value ) ? 'on' : 'off';
	}

	/**
	 * Limit a consent state to granted or denied.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private function sanitize_consent_value( $value ) {
		return ( is_string( $value ) && 'granted' === $value ) ? 'granted' : 'denied';
	}

	/**
	 * Sanitize imported settings using the same rules as the settings form.
	 *
	 * @param array $imported Decoded JSON.
	 * @return array
	 */
	private function sanitize_imported_options( $imported ) {
		$defaults = $this->get_default_options();
		$merged   = $defaults;

		$merged['code']               = isset( $imported['code'] ) ? $this->sanitize_gtm_code( $imported['code'] ) : $defaults['code'];
		$merged['code_head']          = isset( $imported['code_head'] ) ? $this->sanitize_gtm_code( $imported['code_head'] ) : $defaults['code_head'];
		$merged['variables']          = isset( $imported['variables'] ) ? $this->sanitize_variable_list( $imported['variables'] ) : $defaults['variables'];
		$merged['external_variables'] = isset( $imported['external_variables'] ) ? $this->sanitize_variable_list( $imported['external_variables'] ) : $defaults['external_variables'];

		$toggle_keys = array( 'is_post_enabled', 'enable_tiny_mce', 'enable_gutenberg', 'enable_login_page', 'exclude_logged_in', 'exclude_mobile', 'consent_mode' );
		foreach ( $toggle_keys as $toggle_key ) {
			if ( isset( $imported[ $toggle_key ] ) ) {
				$merged[ $toggle_key ] = $this->sanitize_on_off( $imported[ $toggle_key ] );
			}
		}

		$consent_keys = array( 'analytics_storage', 'ad_storage', 'ad_user_data', 'ad_personalization', 'functionality_storage', 'personalization_storage', 'security_storage' );
		foreach ( $consent_keys as $ck ) {
			$opt_key = 'consent_' . $ck;
			if ( isset( $imported[ $opt_key ] ) ) {
				$merged[ $opt_key ] = $this->sanitize_consent_value( $imported[ $opt_key ] );
			}
		}

		if ( class_exists( 'MTM_Admin' ) ) {
			$merged = MTM_Admin::sanitize_imported( $imported, $merged );
		}

		return $merged;
	}
} //end class Metronet_Tag_Manager

add_action( 'plugins_loaded', 'metronet_tag_manager_instantiate' );
function metronet_tag_manager_instantiate() {
	Metronet_Tag_Manager::get_instance();
	if ( class_exists( 'MTM_Loader' ) ) {
		MTM_Loader::boot();
	}
} //end metronet_tag_manager_instantiate
