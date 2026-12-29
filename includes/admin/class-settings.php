<?php
/**
 * Settings management.
 *
 * @package    AutoClose
 */

namespace WebberZone\AutoClose\Admin;

use WebberZone\AutoClose\Util\Hook_Registry;
use WebberZone\AutoClose\Admin\Settings\Settings_API;
use WebberZone\AutoClose\Admin\Settings\Settings_Sanitize;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * AutoClose Settings class to register the settings.
 *
 * @since 3.0.0
 */
class Settings {

	/**
	 * Settings API.
	 *
	 * @since 3.0.0
	 * @var   object
	 */
	public $settings_api;

	/**
	 * Prefix which is used for creating the unique filters and actions.
	 *
	 * @since 3.0.0
	 * @var   string
	 */
	public static $prefix = 'acc';

	/**
	 * Settings Key.
	 *
	 * @since 3.0.0
	 * @var   string
	 */
	public $settings_key;

	/**
	 * The slug name to refer to this menu by (should be unique for this menu).
	 *
	 * @since 3.0.0
	 * @var   string
	 */
	public $menu_slug;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 */
	public function __construct() {
		$this->settings_key = 'acc_settings';
		self::$prefix       = 'acc';
		$this->menu_slug    = 'acc_options_page';

		Hook_Registry::add_action( 'admin_menu', array( $this, 'initialise_settings' ) );
		Hook_Registry::add_action( 'admin_head', array( $this, 'admin_head' ), 11 );
		Hook_Registry::add_filter( self::$prefix . '_settings_sanitize', array( $this, 'change_settings_on_save' ), 99 );
		Hook_Registry::add_action( 'wp_ajax_' . self::$prefix . '_taxonomy_search_tom_select', array( __CLASS__, 'taxonomy_search_tom_select' ) );
	}

	/**
	 * Initialise the Settings API and set up all properties.
	 *
	 * @since 3.0.0
	 */
	public function initialise_settings() {
		$props = array(
			'default_tab'       => 'general',
			'help_sidebar'      => $this->get_help_sidebar(),
			'help_tabs'         => $this->get_help_tabs(),
			'admin_footer_text' => $this->get_admin_footer_text(),
			'menus'             => $this->get_menus(),
			'version'           => ACC_PLUGIN_VERSION,
		);

		$args = array(
			'props'               => $props,
			'translation_strings' => $this->get_translation_strings(),
			'settings_sections'   => $this->get_settings_sections(),
			'registered_settings' => $this->get_registered_settings(),
			'upgraded_settings'   => array(),
		);

		$this->settings_api = new Settings_API( $this->settings_key, self::$prefix, $args );
	}

	/**
	 * Array containing the settings' sections.
	 *
	 * @since 3.0.0
	 * @return array Translation strings.
	 */
	public static function get_translation_strings() {
		$strings = array(
			'page_title'            => esc_html__( 'AutoClose', 'autoclose' ),
			'menu_title'            => esc_html__( 'AutoClose', 'autoclose' ),
			'page_header'           => esc_html__( 'Automatically Close Comments, Pingbacks and Trackbacks Settings', 'autoclose' ),
			'reset_message'         => esc_html__( 'Settings have been reset to their default values. Reload this page to view the updated settings.', 'autoclose' ),
			'success_message'       => esc_html__( 'Settings updated.', 'autoclose' ),
			'save_changes'          => esc_html__( 'Save Changes', 'autoclose' ),
			'reset_settings'        => esc_html__( 'Reset all settings', 'autoclose' ),
			'reset_button_confirm'  => esc_html__( 'Do you really want to reset all these settings to their default values?', 'autoclose' ),
			'reset_button_title'    => __( 'Reset settings?', 'autoclose' ),
			'reset_confirm_label'   => __( 'Reset all settings', 'autoclose' ),
			'cancel_label'          => __( 'Cancel' ),
			'modified_field'        => esc_html__( 'Modified from default setting', 'autoclose' ),
			'modified_legend'       => esc_html__( 'Setting modified from its default value', 'autoclose' ),
			'default_label'         => esc_html__( 'Default', 'autoclose' ),
			'default_none'          => esc_html__( 'None', 'autoclose' ),
			'repeater_move_up'      => esc_html__( 'Move item up', 'autoclose' ),
			'repeater_move_down'    => esc_html__( 'Move item down', 'autoclose' ),
			'repeater_remove_item'  => esc_html__( 'Remove item', 'autoclose' ),
			'button_label'          => esc_html__( 'Choose File', 'autoclose' ),
			'previous_saved'        => esc_html__( 'Previously saved', 'autoclose' ),
			'repeater_new_item'     => esc_html__( 'New Item', 'autoclose' ),
			'required_label'        => esc_html__( 'Required', 'autoclose' ),
			/* translators: %s: Search query. */
			'tom_select_no_results' => __( 'No results found for "%s"', 'autoclose' ),
			'search_placeholder'    => esc_attr__( 'Search settings', 'autoclose' ),
			'search_no_results'     => esc_html__( 'No settings found. Try a different search term.', 'autoclose' ),
			'search_clear'          => esc_attr__( 'Clear search', 'autoclose' ),
			/* translators: %d: Number of settings. */
			'search_results_single' => esc_html__( '%d setting found.', 'autoclose' ),
			/* translators: %d: Number of settings. */
			'search_results_plural' => esc_html__( '%d settings found.', 'autoclose' ),
			'search_matches_label'  => esc_html__( 'matching settings', 'autoclose' ),
		);

		/**
		 * Filter the array containing the settings' sections.
		 *
		 * @since 3.0.0
		 * @param array $strings Translation strings.
		 */
		return apply_filters( self::$prefix . '_translation_strings', $strings );
	}

	/**
	 * Get the admin menus.
	 *
	 * @return array Admin menus.
	 */
	public function get_menus() {
		$menus = array();

		// Settings menu.
		$menus[] = array(
			'settings_page' => true,
			'type'          => 'options',
			'page_title'    => esc_html__( 'AutoClose Settings', 'autoclose' ),
			'menu_title'    => esc_html__( 'AutoClose', 'autoclose' ),
			'menu_slug'     => $this->menu_slug,
		);

		return $menus;
	}


	/**
	 * Array containing the settings' sections.
	 *
	 * @since 3.0.0
	 * @return array Settings sections.
	 */
	public static function get_settings_sections() {
		$settings_sections = array(
			'general'    => __( 'General', 'autoclose' ),
			'comments'   => __( 'Comments', 'autoclose' ),
			'pingtracks' => __( 'Pingbacks/Trackbacks', 'autoclose' ),
			'revisions'  => __( 'Revisions', 'autoclose' ),
		);

		/**
		 * Filter the array containing the settings' sections.
		 *
		 * @since 3.0.0
		 * @param array $settings_sections Settings array.
		 */
		return apply_filters( self::$prefix . '_settings_sections', $settings_sections );
	}

	/**
	 * Retrieve the array of plugin settings.
	 *
	 * @since 3.0.0
	 * @return array Settings array.
	 */
	public static function get_registered_settings() {
		$settings = array(
			'general'    => self::settings_general(),
			'comments'   => self::settings_comments(),
			'pingtracks' => self::settings_pingtracks(),
			'revisions'  => self::settings_revisions(),
		);

		/**
		 * Filters the settings array.
		 *
		 * @since 3.0.0
		 * @param array $settings Settings array.
		 */
		return apply_filters( self::$prefix . '_registered_settings', $settings );
	}

	/**
	 * Get settings defaults.
	 *
	 * @since 3.1.0
	 *
	 * @return array Default settings.
	 */
	public static function settings_defaults() {
		$defaults = array();

		// Get all registered settings.
		$settings      = self::get_registered_settings();
		$default_types = array(
			'color',
			'css',
			'csv',
			'file',
			'html',
			'multicheck',
			'number',
			'numbercsv',
			'password',
			'postids',
			'posttypes',
			'radio',
			'radiodesc',
			'repeater',
			'select',
			'sensitive',
			'taxonomies',
			'text',
			'textarea',
			'thumbsizes',
			'url',
			'wysiwyg',
		);

		// Loop through each section.
		foreach ( $settings as $section_settings ) {
			// Loop through each setting in the section.
			foreach ( $section_settings as $setting ) {
				if ( ! isset( $setting['id'] ) ) {
					continue;
				}

				$setting_id    = $setting['id'];
				$setting_type  = $setting['type'] ?? '';
				$default_value = '';

				// When checkbox is set to true, set this to 1.
				if ( 'checkbox' === $setting_type ) {
					$default_value = isset( $setting['default'] ) ? (int) (bool) $setting['default'] : 0;
				} elseif ( isset( $setting['default'] ) && in_array( $setting_type, $default_types, true ) ) {
					$default_value = $setting['default'];
				}

				$defaults[ $setting_id ] = $default_value;
			}
		}

		/**
		 * Filter the default settings array.
		 *
		 * @since 3.1.0
		 *
		 * @param array $defaults Default settings.
		 */
		return apply_filters( self::$prefix . '_settings_defaults', $defaults );
	}

	/**
	 * Raw default values for every setting, keyed by option ID.
	 *
	 * Deliberately contains no translation calls, so it is safe to invoke before `init`.
	 * Values are pre-normalised (checkboxes as 1/0) matching what `settings_defaults()`
	 * produces, and the array is intentionally unfiltered since consumers apply
	 * `acc_settings_defaults` themselves. The `revision_{$post_type}` entries are generated
	 * from `settings_revisions()` rather than listed, since only the keys are needed and
	 * the supported post types differ per site.
	 *
	 * @since 3.1.3
	 *
	 * @return array Raw default values keyed by option ID.
	 */
	public static function get_defaults() {
		$defaults = array(
			// General.
			'cron_on'                 => 0,
			'cron_hour'               => 0,
			'cron_min'                => 0,
			'cron_recurrence'         => 'daily',
			'email_notify'            => 0,
			'email_notify_address'    => '',

			// Comments.
			'close_comment'           => 0,
			'comment_post_types'      => 'post',
			'comment_age'             => 90,
			'comment_pids'            => '',
			'comment_exclude_terms'   => '',
			'comment_count_threshold' => 0,
			'reopen_on_update'        => 0,
			'reopen_days'             => 30,

			// Pings and trackbacks.
			'close_pbtb'              => 0,
			'pbtb_post_types'         => 'post',
			'pbtb_age'                => 90,
			'pbtb_pids'               => '',
			'pbtb_exclude_terms'      => '',
			'block_self_pings'        => 0,
			'block_ping_urls'         => '',

			// Revisions.
			'delete_revisions'        => 0,
			'revision_age'            => 90,
		);

		$revisions = new \WebberZone\AutoClose\Features\Revisions();

		foreach ( array_keys( $revisions->get_revision_post_types() ) as $post_type ) {
			$defaults[ 'revision_' . $post_type ] = -2;
		}

		$comments = new \WebberZone\AutoClose\Features\Comments();

		foreach ( array_keys( $comments->get_supported_post_types() ) as $post_type ) {
			$defaults[ 'comment_age_' . $post_type ] = -2;
			$defaults[ 'pbtb_age_' . $post_type ]    = -2;
		}

		return $defaults;
	}

	/**
	 * Returns the general settings.
	 *
	 * @since 3.0.0
	 * @return array General settings.
	 */
	public static function settings_general() {
		$defaults = self::get_defaults();
		$settings = array(
			'cron_on'              => array(
				'id'      => 'cron_on',
				'name'    => esc_html__( 'Activate scheduled closing', 'autoclose' ),
				'desc'    => esc_html__( 'This creates a WordPress cron job using the schedule settings below. This cron job will execute the tasks to close comments, pingbacks/trackbacks or delete post revisions based on the settings from the other tabs.', 'autoclose' ),
				'type'    => 'checkbox',
				'default' => $defaults['cron_on'],
			),
			'cron_range_desc'      => array(
				'id'   => 'cron_range_desc',
				'name' => '<strong>' . esc_html__( 'Time to run closing', 'autoclose' ) . '</strong>',
				'desc' => esc_html__( 'The next two options set the scheduled time in UTC. The cron job will run on the next occurrence of the configured hour and minute. The next run shown in AutoClose status is converted to the site timezone.', 'autoclose' ),
				'type' => 'descriptive_text',
			),
			'cron_hour'            => array(
				'id'      => 'cron_hour',
				'name'    => esc_html__( 'Hour', 'autoclose' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => $defaults['cron_hour'],
				'min'     => 0,
				'max'     => 23,
				'size'    => 'small',
			),
			'cron_min'             => array(
				'id'      => 'cron_min',
				'name'    => esc_html__( 'Minute', 'autoclose' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => $defaults['cron_min'],
				'min'     => 0,
				'max'     => 59,
				'size'    => 'small',
			),
			'cron_recurrence'      => array(
				'id'      => 'cron_recurrence',
				'name'    => esc_html__( 'Run maintenance', 'autoclose' ),
				'desc'    => '',
				'type'    => 'radio',
				'default' => $defaults['cron_recurrence'],
				'options' => array(
					'daily'       => esc_html__( 'Daily', 'autoclose' ),
					'weekly'      => esc_html__( 'Weekly', 'autoclose' ),
					'fortnightly' => esc_html__( 'Fortnightly', 'autoclose' ),
					'monthly'     => esc_html__( 'Monthly', 'autoclose' ),
				),
			),
			'email_notify'         => array(
				'id'      => 'email_notify',
				'name'    => esc_html__( 'Send summary email after cron run', 'autoclose' ),
				'desc'    => esc_html__( 'Send an email summary after each scheduled run showing what was closed/deleted.', 'autoclose' ),
				'type'    => 'checkbox',
				'default' => $defaults['email_notify'],
			),
			'email_notify_address' => array(
				'id'          => 'email_notify_address',
				'name'        => esc_html__( 'Notification email address', 'autoclose' ),
				'desc'        => esc_html__( 'Leave blank to use the site admin email address.', 'autoclose' ),
				'type'        => 'text',
				'default'     => $defaults['email_notify_address'],
				'size'        => 'regular',
				'placeholder' => get_option( 'admin_email' ),
			),
			'deactivation_notice'  => array(
				'id'   => 'deactivation_notice',
				'name' => '<strong>' . esc_html__( 'If you deactivate this plugin', 'autoclose' ) . '</strong>',
				/* translators: 1: Line break. */
				'desc' => sprintf(
					esc_html__( 'Comments, pingbacks, and trackbacks already closed by AutoClose stay closed. %1$sScheduled and per-post closing stop running, so nothing more will be closed automatically. %1$sA temporary reopen window that is still active when you deactivate may no longer close automatically once it ends. %1$sPost revision limits set here stop applying; WordPress\' own default or another plugin\'s limit takes over. %1$sRevisions already deleted are not restored.', 'autoclose' ),
					'<br />'
				),
				'type' => 'descriptive_text',
			),
		);

		/**
		 * Filters the general settings array.
		 *
		 * @since 3.0.0
		 * @param array $settings General settings array.
		 */
		return apply_filters( self::$prefix . '_settings_general', $settings );
	}

	/**
	 * Returns the comments settings.
	 *
	 * @since 3.0.0
	 * @return array Comments settings.
	 */
	public static function settings_comments() {
		$defaults = self::get_defaults();
		$settings = array(
			'close_comment'           => array(
				'id'      => 'close_comment',
				'name'    => esc_html__( 'Close comments', 'autoclose' ),
				'desc'    => esc_html__( 'Enable to close comments - used for the automatic schedule as well as one time runs under the Tools tab.', 'autoclose' ),
				'type'    => 'checkbox',
				'default' => $defaults['close_comment'],
			),
			'comment_post_types'      => array(
				'id'      => 'comment_post_types',
				'name'    => esc_html__( 'Post types to include', 'autoclose' ),
				'desc'    => esc_html__( 'At least one option should be selected above. Select which post types on which you want comments closed.', 'autoclose' ),
				'type'    => 'posttypes',
				'default' => $defaults['comment_post_types'],
			),
			'comment_age'             => array(
				'id'      => 'comment_age',
				'name'    => esc_html__( 'Close comments on posts/pages older than', 'autoclose' ),
				'desc'    => esc_html__( 'Comments that are older than the above number, in days, will be closed automatically if the schedule is enabled', 'autoclose' ),
				'type'    => 'number',
				'default' => $defaults['comment_age'],
			),
			'comment_pids'            => array(
				'id'      => 'comment_pids',
				'name'    => esc_html__( 'Keep comments on these posts/pages open', 'autoclose' ),
				'desc'    => esc_html__( 'Comma-separated list of post, page or custom post type IDs. e.g. 188,320,500', 'autoclose' ),
				'type'    => 'numbercsv',
				'default' => $defaults['comment_pids'],
				'size'    => 'large',
			),
			'comment_exclude_terms'   => array(
				'id'               => 'comment_exclude_terms',
				'name'             => esc_html__( 'Exclude posts in these categories/tags', 'autoclose' ),
				'desc'             => esc_html__( 'Start typing to search for categories, tags, or other taxonomy terms. Posts in these terms will not have comments closed. This field has an autocomplete — start typing and select from the options.', 'autoclose' ),
				'type'             => 'csv',
				'default'          => $defaults['comment_exclude_terms'],
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'public_taxonomies' ),
			),
			'comment_count_threshold' => array(
				'id'      => 'comment_count_threshold',
				'name'    => esc_html__( 'Close comments with at least this many approved comments', 'autoclose' ),
				'desc'    => esc_html__( 'Optional. Comments are closed once a post reaches this number of approved comments, in addition to the age rule above — whichever condition is met first. Only ordinary approved comments count; pingbacks, trackbacks, spam, unapproved comments, and internal editor notes are excluded. Set to 0 to disable. Scheduled checking is not an atomic cap: comments submitted between runs, or at the same time as a run, can push a post past this number before it is closed.', 'autoclose' ),
				'type'    => 'number',
				'default' => $defaults['comment_count_threshold'],
				'min'     => 0,
				'size'    => 'small',
			),
			'reopen_on_update'        => array(
				'id'      => 'reopen_on_update',
				'name'    => esc_html__( 'Reopen comments on post update', 'autoclose' ),
				'desc'    => esc_html__( 'When a post is saved or updated, its comments will be reopened for the number of days set below.', 'autoclose' ),
				'type'    => 'checkbox',
				'default' => $defaults['reopen_on_update'],
			),
			'reopen_days'             => array(
				'id'      => 'reopen_days',
				'name'    => esc_html__( 'Keep comments open for (days)', 'autoclose' ),
				'desc'    => esc_html__( 'Number of days to keep comments open after a post update. Set to 0 to keep open until the next scheduled close.', 'autoclose' ),
				'type'    => 'number',
				'default' => $defaults['reopen_days'],
				'min'     => 0,
				'size'    => 'small',
			),
			'comment_age_per_type'    => array(
				'id'   => 'comment_age_per_type',
				'name' => '<strong>' . esc_html__( 'Age per post type', 'autoclose' ) . '</strong>',
				/* translators: 1: Line break. */
				'desc' => sprintf( esc_html__( 'Override the age above for individual post types. %1$s -2: use the age above (default). %1$s -1: disable the age rule for this post type (the approved-comment threshold below still applies). %1$s 0 or higher: age in days for this post type.', 'autoclose' ), '<br />' ),
				'type' => 'descriptive_text',
			),
		);

		$comments_instance = new \WebberZone\AutoClose\Features\Comments();

		foreach ( $comments_instance->get_supported_post_types() as $post_type => $label ) {
			$settings[ 'comment_age_' . $post_type ] = array(
				'id'      => 'comment_age_' . $post_type,
				'name'    => $label,
				'desc'    => '',
				'type'    => 'number',
				'default' => $defaults[ 'comment_age_' . $post_type ] ?? -2,
				'min'     => -2,
				'size'    => 'small',
			);
		}

		/**
		 * Filters the comments settings array.
		 *
		 * @since 3.0.0
		 * @param array $settings Comments settings array.
		 */
		return apply_filters( self::$prefix . '_settings_comments', $settings );
	}

	/**
	 * Returns the pingbacks/trackbacks settings.
	 *
	 * @since 3.0.0
	 * @return array Pingbacks/trackbacks settings.
	 */
	public static function settings_pingtracks() {
		$defaults = self::get_defaults();
		$settings = array(
			'close_pbtb'         => array(
				'id'      => 'close_pbtb',
				'name'    => esc_html__( 'Close Pingbacks/Trackbacks', 'autoclose' ),
				'desc'    => esc_html__( 'Enable to close pingbacks and trackbacks - used for the automatic schedule as well as one time runs under the Tools tab.', 'autoclose' ),
				'type'    => 'checkbox',
				'default' => $defaults['close_pbtb'],
			),
			'pbtb_post_types'    => array(
				'id'      => 'pbtb_post_types',
				'name'    => esc_html__( 'Post types to include', 'autoclose' ),
				'desc'    => esc_html__( 'At least one option should be selected above. Select which post types on which you want pingbacks/trackbacks closed.', 'autoclose' ),
				'type'    => 'posttypes',
				'default' => $defaults['pbtb_post_types'],
			),
			'pbtb_age'           => array(
				'id'      => 'pbtb_age',
				'name'    => esc_html__( 'Close pingbacks/trackbacks on posts/pages older than', 'autoclose' ),
				'desc'    => esc_html__( 'Pingbacks/Trackbacks that are older than the above number, in days, will be closed automatically if the schedule is enabled', 'autoclose' ),
				'type'    => 'number',
				'default' => $defaults['pbtb_age'],
			),
			'pbtb_pids'          => array(
				'id'      => 'pbtb_pids',
				'name'    => esc_html__( 'Keep pingbacks/trackbacks on these posts/pages open', 'autoclose' ),
				'desc'    => esc_html__( 'Comma-separated list of post, page or custom post type IDs. e.g. 188,320,500', 'autoclose' ),
				'type'    => 'numbercsv',
				'default' => $defaults['pbtb_pids'],
				'size'    => 'large',
			),
			'pbtb_exclude_terms' => array(
				'id'               => 'pbtb_exclude_terms',
				'name'             => esc_html__( 'Exclude posts in these categories/tags', 'autoclose' ),
				'desc'             => esc_html__( 'Start typing to search for categories, tags, or other taxonomy terms. Posts in these terms will not have pingbacks/trackbacks closed. This field has an autocomplete — start typing and select from the options.', 'autoclose' ),
				'type'             => 'csv',
				'default'          => $defaults['pbtb_exclude_terms'],
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'public_taxonomies' ),
			),
			'block_self_pings'   => array(
				'id'      => 'block_self_pings',
				'name'    => esc_html__( 'Block Self-Pings', 'autoclose' ),
				'desc'    => esc_html__( 'Enable to block self-pings (pings to your own site).', 'autoclose' ),
				'type'    => 'checkbox',
				'default' => $defaults['block_self_pings'],
			),
			'block_ping_urls'    => array(
				'id'      => 'block_ping_urls',
				'name'    => esc_html__( 'Block Ping URLs', 'autoclose' ),
				'desc'    => esc_html__( 'Enter one URL per line. Pings to any of these URLs will be blocked in addition to self-pings.', 'autoclose' ),
				'type'    => 'textarea',
				'default' => $defaults['block_ping_urls'],
				'size'    => 'large',
			),
			'pbtb_age_per_type'  => array(
				'id'   => 'pbtb_age_per_type',
				'name' => '<strong>' . esc_html__( 'Age per post type', 'autoclose' ) . '</strong>',
				/* translators: 1: Line break. */
				'desc' => sprintf( esc_html__( 'Override the age above for individual post types. %1$s -2: use the age above (default). %1$s -1: never close pingbacks/trackbacks for this post type. %1$s 0 or higher: age in days for this post type.', 'autoclose' ), '<br />' ),
				'type' => 'descriptive_text',
			),
		);

		$comments_instance = new \WebberZone\AutoClose\Features\Comments();

		foreach ( $comments_instance->get_supported_post_types() as $post_type => $label ) {
			$settings[ 'pbtb_age_' . $post_type ] = array(
				'id'      => 'pbtb_age_' . $post_type,
				'name'    => $label,
				'desc'    => '',
				'type'    => 'number',
				'default' => $defaults[ 'pbtb_age_' . $post_type ] ?? -2,
				'min'     => -2,
				'size'    => 'small',
			);
		}

		/**
		 * Filters the pingbacks/trackbacks settings array.
		 *
		 * @since 3.0.0
		 * @param array $settings Pingbacks/trackbacks settings array.
		 */
		return apply_filters( self::$prefix . '_settings_pingtracks', $settings );
	}

	/**
	 * Returns the revisions settings.
	 *
	 * @since 3.0.0
	 * @return array Revisions settings.
	 */
	public static function settings_revisions() {
		$defaults = self::get_defaults();
		$settings = array(
			'revision_policy'     => array(
				'id'   => 'revision_policy',
				'name' => '<strong>' . esc_html__( 'Cleanup policy', 'autoclose' ) . '</strong>',
				'desc' => esc_html__( 'Scheduled cleanup deletes a revision only when it is beyond the number of revisions its post keeps and is older than the age below. Autosaves are never deleted by scheduled cleanup. Before v3.2.0 this setting deleted every revision on each run; it now follows the safer policy described here. To delete every revision regardless of these limits, use the one-time Delete revisions button on the AutoClose Tools page.', 'autoclose' ),
				'type' => 'descriptive_text',
			),
			'delete_revisions'    => array(
				'id'      => 'delete_revisions',
				'name'    => esc_html__( 'Delete post revisions', 'autoclose' ),
				'desc'    => esc_html__( 'The WordPress revisions system stores a record of each saved draft or published update. This can gather up a lot of overhead in the long run. Use this option to delete old post revisions when the scheduled maintenance runs.', 'autoclose' ),
				'type'    => 'checkbox',
				'default' => $defaults['delete_revisions'],
			),
			'revision_age'        => array(
				'id'      => 'revision_age',
				'name'    => esc_html__( 'Delete revisions older than', 'autoclose' ),
				'desc'    => esc_html__( 'Number of days. Only revisions older than this and beyond the retention limit below are deleted. Set to 0 to delete every revision beyond the retention limit regardless of age.', 'autoclose' ),
				'type'    => 'number',
				'default' => $defaults['revision_age'],
				'min'     => 0,
				'size'    => 'small',
			),
			'revision_post_types' => array(
				'id'   => 'revision_post_types',
				'name' => '<strong>' . esc_html__( 'Number of revisions', 'autoclose' ) . '</strong>',
				/* translators: 1: Code. */
				'desc' => sprintf( esc_html__( 'Limit the number of revisions that WordPress stores in the database for each of the post types below. %1$s -2: ignore setting from this plugin, %1$s -1: store every revision, %1$s 0: do not store any revisions, %1$s >0: store that many revisions per post. Old revisions are automatically deleted.', 'autoclose' ), '<br />' ),
				'type' => 'descriptive_text',
			),
		);

		// Create array of settings for post types that support revisions.
		$revisions_instance  = new \WebberZone\AutoClose\Features\Revisions();
		$revision_post_types = $revisions_instance->get_revision_post_types();

		foreach ( $revision_post_types as $post_type => $name ) {
			$settings[ 'revision_' . $post_type ] = array(
				'id'      => 'revision_' . $post_type,
				'name'    => $name,
				'desc'    => '',
				'type'    => 'number',
				'default' => $defaults[ 'revision_' . $post_type ] ?? -2,
				'min'     => -2,
				'size'    => 'small',
			);
		}

		/**
		 * Filters the revisions settings array.
		 *
		 * @since 3.0.0
		 * @param array $settings Revisions settings array.
		 */
		return apply_filters( self::$prefix . '_settings_revisions', $settings );
	}

	/**
	 * Get the upgrade settings.
	 *
	 * @since 3.0.0
	 * @return array Upgrade settings.
	 */
	public static function get_upgrade_settings() {
		$settings = array();

		/**
		 * Filters the upgrade settings array.
		 *
		 * @since 3.0.0
		 * @param array $settings Upgrade settings array.
		 */
		return apply_filters( self::$prefix . '_upgrade_settings', $settings );
	}

	/**
	 * Get the help sidebar content.
	 *
	 * @since 3.0.0
	 * @return string Help sidebar content.
	 */
	public static function get_help_sidebar() {
		$help_sidebar =
			'<p><strong>' . __( 'For more information:', 'autoclose' ) . '</strong></p>' .
			'<p><a href="https://webberzone.com/plugins/autoclose/" target="_blank">' . __( 'AutoClose Homepage', 'autoclose' ) . '</a></p>' .
			'<p><a href="https://wordpress.org/plugins/autoclose/faq/" target="_blank">' . __( 'FAQ', 'autoclose' ) . '</a></p>' .
			'<p><a href="https://wordpress.org/support/plugin/autoclose/" target="_blank">' . __( 'Support Forum', 'autoclose' ) . '</a></p>';

		/**
		 * Filters the help sidebar content.
		 *
		 * @since 3.0.0
		 * @param string $help_sidebar Help sidebar content.
		 */
		return apply_filters( self::$prefix . '_help_sidebar', $help_sidebar );
	}

	/**
	 * Get the help tabs.
	 *
	 * @since 3.0.0
	 * @return array Help tabs.
	 */
	public static function get_help_tabs() {
		$help_tabs = array(
			array(
				'id'      => 'acc-settings-general',
				'title'   => __( 'General', 'autoclose' ),
				'content' => '<p>' . __( 'This screen provides the basic settings for configuring AutoClose.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'Enable the scheduler option to autoclose comments and/or pingbacks/trackbacks as per the options set in the Comments and Pingbacks/Trackbacks tabs.', 'autoclose' ) . '</p>',
			),
			array(
				'id'      => 'acc-settings-comments',
				'title'   => __( 'Comments', 'autoclose' ),
				'content' => '<p>' . __( 'This screen provides settings to automatically close comments.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'Enable the Close comments option to close comments on posts as per the schedule in the General tab. You can select the post types on which you want to close comments and the age of the post in days.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'If you want to keep comments on certain posts open, enter a comma-separated list of post IDs in the field provided.', 'autoclose' ) . '</p>',
			),
			array(
				'id'      => 'acc-settings-pingtracks',
				'title'   => __( 'Pingbacks/Trackbacks', 'autoclose' ),
				'content' => '<p>' . __( 'This screen provides settings to automatically close pingbacks and trackbacks.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'Enable the Close pingbacks/trackbacks option to close pingbacks and trackbacks on posts as per the schedule in the General tab. You can select the post types on which you want to close pingbacks/trackbacks and the age of the post in days.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'If you want to keep pingbacks/trackbacks on certain posts open, enter a comma-separated list of post IDs in the field provided.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'Additionally, you can choose to delete all pingbacks and trackbacks when the scheduled maintenance runs.', 'autoclose' ) . '</p>',
			),
			array(
				'id'      => 'acc-settings-revisions',
				'title'   => __( 'Revisions', 'autoclose' ),
				'content' => '<p>' . __( 'This screen provides settings to automatically delete post revisions.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'Enable the Delete post revisions option to delete post revisions when the scheduled maintenance runs. A revision is deleted only when it is beyond the number of revisions its post keeps and is older than the age you set. Autosaves are never deleted by scheduled cleanup.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'Before v3.2.0 this option deleted every revision on each scheduled run. Existing settings are preserved, but scheduled runs now follow the retention and age policy above.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'You can also set the number of revisions to keep for each post type. Set to -1 to keep every revision and never prune that post type, 0 to keep none, or -2 to use whatever WordPress or another plugin decides.', 'autoclose' ) . '</p>' .
					'<p>' . __( 'To delete every revision regardless of retention and age, use the Delete revisions button on the AutoClose Tools page.', 'autoclose' ) . '</p>',
			),
		);

		/**
		 * Filters the help tabs.
		 *
		 * @since 3.0.0
		 * @param array $help_tabs Help tabs.
		 */
		return apply_filters( self::$prefix . '_help_tabs', $help_tabs );
	}

	/**
	 * Add CSS to admin head.
	 *
	 * @since 3.0.0
	 */
	public function admin_head() {
		?>
		<style type="text/css">
			.wrap .acc-settings-section {
				clear: both;
				padding: 0 0 40px;
			}
			.wrap .acc-settings-section > div {
				max-width: 1200px;
			}
			.wrap .acc-settings-section > h2 {
				display: inline-block;
				padding: 0;
			}
			.wrap .acc-settings-section > p {
				margin-top: 0;
			}
			.wrap .acc-settings-section .postbox {
				margin-bottom: 0;
			}
			.wrap .acc-settings-section .inside {
				padding: 0 12px 12px;
				margin-top: 10px;
				margin-bottom: 0;
			}
		</style>
		<?php
	}

	/**
	 * Get the admin footer text.
	 *
	 * @return string Admin footer text.
	 */
	public function get_admin_footer_text() {
		return sprintf(
			/* translators: 1: Opening anchor tag with Plugin page link, 2: Closing anchor tag, 3: Opening anchor tag with review link. */
			__( 'Thank you for using %1$sAutoClose%2$s! Please %3$srate us%2$s on %3$sWordPress.org%2$s', 'autoclose' ),
			'<a href="https://webberzone.com/plugins/autoclose/" target="_blank">',
			'</a>',
			'<a href="https://wordpress.org/support/plugin/autoclose/reviews/#new-post" target="_blank">'
		);
	}

	/**
	 * Change settings when saved.
	 *
	 * @since 3.0.0
	 *
	 * @param array $settings Settings array.
	 * @return array Filtered settings array.
	 */
	public function change_settings_on_save( $settings ) {
		// Sanitize comment_exclude_terms to save IDs into comment_exclude_term_ids.
		Settings_Sanitize::sanitize_tax_slugs( $settings, 'comment_exclude_terms', 'comment_exclude_term_ids' );

		// Sanitize pbtb_exclude_terms to save IDs into pbtb_exclude_term_ids.
		Settings_Sanitize::sanitize_tax_slugs( $settings, 'pbtb_exclude_terms', 'pbtb_exclude_term_ids' );

		// Sanitize cron hour and minute.
		$settings['cron_hour'] = min( 23, absint( $settings['cron_hour'] ) );
		$settings['cron_min']  = min( 59, absint( $settings['cron_min'] ) );

		$cron = new \WebberZone\AutoClose\Util\Cron();
		if ( ! empty( $settings['cron_on'] ) ) {
			if ( ! $cron->enable_run( $settings['cron_hour'], $settings['cron_min'], $settings['cron_recurrence'], true ) ) {
				add_settings_error(
					'acc_settings',
					'acc_cron_schedule',
					esc_html__( 'The AutoClose cron event could not be registered.', 'autoclose' ),
					'error'
				);
			}
		} elseif ( ! $cron->disable_run() ) {
			add_settings_error(
				'acc_settings',
				'acc_cron_schedule',
				esc_html__( 'The AutoClose cron event could not be cleared.', 'autoclose' ),
				'error'
			);
		}

		return $settings;
	}

	/**
	 * Get field attributes for Tom Select taxonomy search fields.
	 *
	 * @since 3.1.1
	 *
	 * @param string $taxonomy Taxonomy name or 'public_taxonomies' to search all.
	 * @return array Field attributes array.
	 */
	public static function get_taxonomy_search_field_attributes( string $taxonomy ): array {
		return array(
			'data-wp-prefix'   => strtoupper( self::$prefix ),
			'data-wp-action'   => self::$prefix . '_taxonomy_search_tom_select',
			'data-wp-nonce'    => wp_create_nonce( self::$prefix . '_taxonomy_search_tom_select' ),
			'data-wp-endpoint' => $taxonomy,
		);
	}

	/**
	 * AJAX handler for Tom Select taxonomy search.
	 *
	 * @since 3.1.1
	 */
	public static function taxonomy_search_tom_select(): void {
		if ( ! isset( $_REQUEST['nonce'] ) ) {
			wp_send_json_error( array( 'message' => 'Missing nonce' ) );
		}

		$nonce_valid = wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), self::$prefix . '_taxonomy_search_tom_select' );

		if ( ! $nonce_valid ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		}

		if ( ! isset( $_REQUEST['endpoint'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_send_json_error( 'Missing endpoint' );
		}

		$endpoint    = sanitize_key( $_REQUEST['endpoint'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search_term = isset( $_REQUEST['q'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Handle comma-separated input — search only the last segment.
		if ( false !== strpos( $search_term, ',' ) ) {
			$parts       = explode( ',', $search_term );
			$search_term = end( $parts );
		}
		$search_term = trim( $search_term, " \t\n\r\0\x0B" );

		/** This filter has been defined in /wp-admin/includes/ajax-actions.php */
		$term_search_min_chars = (int) apply_filters( 'term_search_min_chars', 2, null, $search_term );

		if ( 0 === $term_search_min_chars || strlen( $search_term ) < $term_search_min_chars ) {
			wp_send_json_success( array() );
		}

		if ( 'public_taxonomies' === $endpoint ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				wp_send_json_error( 'Insufficient permissions' );
			}
			$taxonomies = array_keys( (array) get_taxonomies( array( 'public' => true ) ) );
		} else {
			$tax = get_taxonomy( $endpoint );
			if ( ! $tax ) {
				wp_send_json_error( 'Invalid taxonomy' );
			}
			if ( ! current_user_can( $tax->cap->assign_terms ) ) {
				wp_send_json_error( 'Insufficient permissions' );
			}
			$taxonomies = array( $endpoint );
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomies,
				'name__like' => $search_term,
				'orderby'    => 'name',
				'order'      => 'ASC',
				'number'     => 20,
				'hide_empty' => false,
			)
		);

		$results = array();
		foreach ( (array) $terms as $term ) {
			$formatted_string = "{$term->name} ({$term->taxonomy}:{$term->term_taxonomy_id})";
			$results[]        = array(
				'value' => $formatted_string,
				'text'  => $term->name,
			);
		}

		wp_send_json_success( $results );
	}
}
