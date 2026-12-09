<?php
/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Rex_Product_Feed
 * @subpackage Rex_Product_Feed/includes
 * @author     RexTheme <info@rextheme.com>
 */
class Rex_Product_Feed_Activator {

    /**
     * DB updates and callbacks that need to be run per version.
     *
     * @var array
     */
    private static $db_updates = array(
        '3.0' => array(
            'wpfm_update_category_mapping',
        ),
    );

	/**
	 * on Plugin activation
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
	    self::update_notice();
        self::set_wpfm_activation_transients();
        self::update_wpfm_version();
        self::update_installed_time();
        self::schedule_cron_jobs();
        self::grant_cpt_capabilities();
	}

    /**
     * Grant product-feed CPT capabilities to roles holding manage_woocommerce.
     *
     * @since x.x.x
     *
     * @return void
     */
    public static function grant_cpt_capabilities(): void {
        if ( ! class_exists( 'Rex_Product_CPT' ) ) {
            require_once trailingslashit( WPFM_ADMIN_PATH ) . 'class-rex-product-feed-cpt.php';
        }
        if ( Rex_Product_CPT::grant_capabilities_to_roles() ) {
            update_option( 'rex_wpfm_cpt_caps_version', '1' );
        }
    }

    /**
     * Schedule cron jobs
     *
     * @since 7.4.47
     */
    public static function schedule_cron_jobs() {
        if ( ! class_exists( 'Rex_Feed_Scheduler' ) ) {
            require_once trailingslashit(WPFM_ADMIN_PATH) . 'class-rex-feed-scheduler.php';
        }
        $scheduler = new Rex_Feed_Scheduler();
        $scheduler->register_background_schedulers();
    }


    /**
     * Does a database update required
     *
     * @since  2.2.5
     * @return boolean
     */
	public static function needs_database_update() {
        $current_db_version         = get_option('rex_wpfm_db_version', null);
        return is_null( $current_db_version );
    }


    /**
     * Get list of DB update callbacks.
     *
     * @since  2.4
     * @return array
     */
    public static function get_db_update_callbacks() {
        return self::$db_updates;
    }


    /**
     * Update DB version to current.
     *
     * @param string|null $version New WoCommerce Product Feed Manager version or null.
     */
    public static function update_db_version( $version = null ) {
        delete_transient('rex-wpfm-database-update');
        delete_option( 'rex_wpfm_db_version' );
        add_option( 'rex_wpfm_db_version', $version );
    }


    /**
     * If we need to update, include a message with the update button.
     */
    public static function update_notice() {
        if ( self::needs_database_update() ) {
            set_transient( 'rex-wpfm-database-update', true, 3153600000 ); /* never expire unless user force it */
        }
    }

    /**
     * See if we need to redirect the admin to setup wizard or not.
     *
     * @since 7.4.14
     */
    private static function set_wpfm_activation_transients()
    {
        if (self::is_new_install()) {
            set_transient('rex_wpfm_activation_redirect', 1, 30);
        }
    }

    /**
     * Update WPFM version to current.
     *
     * @since 7.4.14
     */
    private static function update_wpfm_version()
    {
        update_site_option('rex_wpfm_version', WPFM_VERSION);
    }

    /**
     * Updates the installed time.
     *
     * This function calls the `get_installed_time` method to update the installed time.
     *
     * @since 7.4.14
     */
    public static function update_installed_time() {
        self::get_installed_time();
    }

    /**
     * Brand new install of wpfm
     *
     * @return bool
     * @since  7.4.14
     */
    public static function is_new_install()
    {
        return is_null(get_site_option('rex_wpfm_version', null));
    }

    /**
     * Retrieve the time when wpfm is installed
     *
     * @return int|mixed|void
     * @since  7.4.14
     */
    public static function get_installed_time() {
        $installed_time = get_option( 'rex_wpfm_installed_time' );
        if ( ! $installed_time ) {
            $installed_time = time();
            update_site_option( 'rex_wpfm_installed_time', $installed_time );
        }
        return $installed_time;
    }

}
