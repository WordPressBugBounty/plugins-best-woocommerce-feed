<?php
/**
 * Class Rex_Feed_Scheduler
 *
 * @link       https://rextheme.com
 * @since      1.0.0
 *
 * @package    /admin/
 * @author     RexTheme <info@rextheme.com>
 */

/**
 *
 * This class is responsible for all the background process functionalities
 *
 * @author     RexTheme <info@rextheme.com>
 */
class Rex_Feed_Scheduler {

    /**
     * Cached result of the Action Scheduler table-existence check, scoped to the current request.
     *
     * @var bool|null
     */
    private static $action_scheduler_tables_exist = null;

    /**
     * Whether background schedulers have already been verified during the current request.
     *
     * @since 7.14.4
     * @var bool
     */
    private static $background_schedulers_checked = false;

    /**
     * Constructor - attach hooks to detect plugin activation/installation
     * and ensure recurring background schedulers are registered.
     *
     * @since 7.4.55
     */
    public function __construct() {
        // When any plugin is activated, check if it's the free or pro plugin and register schedulers.
        add_action( 'activated_plugin', array( $this, 'on_plugin_activated' ), 10, 2 );

        // When plugins are installed/updated via the updater, catch plugin installs/updates.
        add_action( 'upgrader_process_complete', array( $this, 'on_upgrader_process_complete' ), 10, 2 );

        // On init, ensure core background schedulers (hourly, daily, weekly, watchdog) are registered.
        add_action( 'init', array( $this, 'maybe_register_background_schedulers' ) );

        // On init, try to register the custom scheduler if pro is active but scheduler not present yet.
        add_action( 'init', array( $this, 'maybe_register_custom_scheduler' ) );

        // On init, ensure watchdog scheduler is registered.
        add_action( 'init', array( $this, 'maybe_register_watchdog_scheduler' ) );
    }

    /**
     * Fired when any plugin is activated. If the free or pro plugin was activated, (re-)register schedulers.
     *
     * @since 7.4.55
     *
     * @param string $plugin       Plugin file path being activated (e.g. "plugin-folder/plugin-file.php").
     * @param bool   $network_wide Whether the plugin is activated network wide.
     * @return void
     */
    public function on_plugin_activated( $plugin, $network_wide ) {
        $free_plugin_basename = defined( 'WPFM_PLUGIN_BASE' ) ? WPFM_PLUGIN_BASE : 'best-woocommerce-feed/rex-product-feed.php';
        $pro_plugin_basename  = 'best-woocommerce-feed-pro/rex-product-feed-pro.php';

        if ( isset( $plugin ) && in_array( $plugin, array( $free_plugin_basename, $pro_plugin_basename ), true ) ) {
            $this->register_background_schedulers();
        }

        if ( isset( $plugin ) && $plugin === $pro_plugin_basename ) {
            // Pro plugin activated — ensure custom scheduler is registered.
            $this->maybe_register_custom_scheduler();
        }
    }

    /**
     * Fired after an upgrader action completes. Used to detect plugin installs/updates via the WP upgrader.
     *
     * @since 7.4.55
     *
     * @param WP_Upgrader $upgrader_object Upgrader instance.
     * @param array       $options         Array of bulk item update data.
     * @return void
     */
    public function on_upgrader_process_complete( $upgrader_object, $options ) {
        if ( empty( $options ) || ! is_array( $options ) ) {
            return;
        }

        $free_plugin_basename = defined( 'WPFM_PLUGIN_BASE' ) ? WPFM_PLUGIN_BASE : 'best-woocommerce-feed/rex-product-feed.php';
        $pro_plugin_basename  = 'best-woocommerce-feed-pro/rex-product-feed-pro.php';

        $updated_plugins = array();
        if ( ! empty( $options['plugins'] ) && is_array( $options['plugins'] ) ) {
            $updated_plugins = $options['plugins'];
        } elseif ( ! empty( $options['plugin'] ) && is_string( $options['plugin'] ) ) {
            $updated_plugins = array( $options['plugin'] );
        }

        if ( in_array( $free_plugin_basename, $updated_plugins, true ) || in_array( $pro_plugin_basename, $updated_plugins, true ) ) {
            $this->register_background_schedulers();
        }

        if ( in_array( $pro_plugin_basename, $updated_plugins, true ) ) {
            $this->maybe_register_custom_scheduler();
        }
    }

    /**
     * Ensure core recurring background Action Scheduler jobs (hourly, daily, weekly, watchdog)
     * are registered if missing. Guarded per request so multiple scheduler instances do not
     * repeat checks on the same request.
     *
     * @since 7.14.4
     * @return void
     */
    public function maybe_register_background_schedulers(): void {
        if ( self::$background_schedulers_checked ) {
            return;
        }

        if ( ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
            return;
        }

        if ( ! self::action_scheduler_tables_exist() ) {
            return;
        }

        self::$background_schedulers_checked = true;
        $this->register_background_schedulers();
    }

    /**
     * Confirm the Action Scheduler actions table exists before any code queries or writes to it.
     * Result is cached for the lifetime of the request since it can't change mid-request.
     *
     * @return bool
     */
    private static function action_scheduler_tables_exist() {
        if ( null !== self::$action_scheduler_tables_exist ) {
            return self::$action_scheduler_tables_exist;
        }

        global $wpdb;

        $table = $wpdb->prefix . 'actionscheduler_actions';
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is a constant derived from $wpdb->prefix.
        $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

        self::$action_scheduler_tables_exist = ( $found === $table );

        if ( ! self::$action_scheduler_tables_exist && is_wpfm_logging_enabled() ) {
            $log = wc_get_logger();
            $log->warning(
                'Action Scheduler table "' . $table . '" is missing. Skipping scheduler registration for this request.',
                array( 'source' => 'WPFM_SCHEDULER_MISSING_AS_TABLE' )
            );
        }

        return self::$action_scheduler_tables_exist;
    }

    /**
     * Register the custom recurring Action Scheduler job only when the pro plugin is active
     * and the job is not already scheduled. This avoids relying solely on free plugin activation.
     *
     * @return void
     * @since 7.4.55
     */
    public function maybe_register_custom_scheduler() {
        if ( ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
            return;
        }

        if ( ! self::action_scheduler_tables_exist() ) {
            return;
        }

        // Only register custom schedule if pro features are active (filter) or pro plugin exists
        if ( ! apply_filters( 'wpfm_is_premium_activate', false ) ) {
            return;
        }

        $custom_schedule = as_has_scheduled_action( CUSTOM_SCHEDULE_HOOK, null, 'wpfm' );
        if ( ! $custom_schedule ) {
            $now = new DateTime( 'now', wp_timezone() );
            $now->modify( '+1 hour' );
            $now->setTime( (int) $now->format( 'H' ), 0, 0 );
            $next_full_hour = $now->getTimestamp();

            as_schedule_recurring_action(
                $next_full_hour,
                /**
                 * Apply a filter to set the interval for the custom cron job in seconds.
                 *
                 * @param int $interval The interval in seconds for the custom cron job.
                 * @return int The modified interval in seconds.
                 */
                apply_filters( 'rexfeed_custom_cron_interval', 3600 ),
                CUSTOM_SCHEDULE_HOOK,
                [],
                'wpfm'
            );
        }
    }

    /**
     * Register the watchdog recurring Action Scheduler job if not already scheduled.
     *
     * @return void
     */
    public function maybe_register_watchdog_scheduler() {
        if ( ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
            return;
        }

        if ( ! self::action_scheduler_tables_exist() ) {
            return;
        }

        $watchdog_hook = defined( 'WATCHDOG_SCHEDULE_HOOK' ) ? WATCHDOG_SCHEDULE_HOOK : 'rex_feed_watchdog_stuck_feeds';
        $watchdog_schedule = as_has_scheduled_action( $watchdog_hook, null, 'wpfm' );
        if ( ! $watchdog_schedule ) {
            as_schedule_recurring_action(
                time(),
                /**
                 * Apply a filter to set the interval for the stuck feed watchdog cron job in seconds.
                 *
                 * @param int $interval The interval in seconds for the watchdog cron job (default 15 minutes / 900s).
                 * @return int The modified interval in seconds.
                 */
                apply_filters( 'rexfeed_watchdog_cron_interval', 15 * 60 ),
                $watchdog_hook,
                [],
                'wpfm'
            );
        }
    }

    /**
     * Deregister previous cron schedules with core WP_CRON
     *
     * @return void
     * @since 7.3.0
     */
    private function deregister_wp_cron_schedules() {
        if( wp_next_scheduled( 'rex_feed_schedule_update' ) || wp_next_scheduled( 'rex_feed_daily_update' ) ||  wp_next_scheduled( 'rex_feed_weekly_update' ) ||  wp_next_scheduled( 'rex_feed_custom_update' )) {
            $this->remove_processing_feeds_queue();
            wp_clear_scheduled_hook( 'rex_feed_schedule_update' );
            wp_clear_scheduled_hook( 'rex_feed_daily_update' );
            wp_clear_scheduled_hook( 'rex_feed_weekly_update' );
            wp_clear_scheduled_hook( 'rex_feed_custom_update' );
        }
    }

    /**
     * Remove the processing feeds queue [after installing action scheduler version]
     * that was generated with wp-cron and update feed status as `completed`
     *
     * @return void
     * @since 7.3.0
     */
    private function remove_processing_feeds_queue() {
        global $wpdb;

        delete_option( 'rex_wpfm_feed_queue' );

        try {
            $wpdb->delete(
                $wpdb->postmeta,
                [ 'meta_key' => 'rex_feed_status' ],
            );

            $wpdb->update(
                $wpdb->postmeta,
                [ 'meta_value' => 'completed' ],
                [ 'meta_key' => '_rex_feed_status' ],
            );

            $find_key_1 = $wpdb->esc_like( 'wp_rex_product_feed_background_process_batch_' ) . '%';
            $find_key_2 = '%' . $wpdb->esc_like( 'wp_rex_product_feed_background_process_cron' ) . '%';

            $wpdb->query(
                $wpdb->prepare(
                    'DELETE FROM %1s WHERE `option_name` LIKE %s OR `option_name` LIKE %s;',
                    $wpdb->options,
                    $find_key_1,
                    $find_key_2
                )
            );
        }
        catch( Exception $e ) {
            if( is_wpfm_logging_enabled() ) {
                $log = wc_get_logger();
                $log->warning( print_r( $e->getMessage(), 1 ), array( 'source' => 'WPFM_BACKGROUND_PROCESS_ERROR' ) );
            }
        }
    }

    /**
     * Register cron schedules for background feed processing.
     *
     * @since 7.3.0
     * @return void
     */
    public function register_background_schedulers() {
        $this->deregister_wp_cron_schedules();

        if ( ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
            return;
        }

        if ( ! self::action_scheduler_tables_exist() ) {
            return;
        }

        $hourly_schedule = as_has_scheduled_action( HOURLY_SCHEDULE_HOOK, null, 'wpfm' );
        if ( ! $hourly_schedule ) {
            as_schedule_recurring_action(
                time(),
                /**
                 * Apply a filter to set the interval for the hourly cron job in seconds.
                 *
                 * @since 7.3.0
                 * @param int $interval The interval in seconds for the hourly cron job.
                 * @return int The modified interval in seconds.
                 */
                apply_filters( 'rexfeed_hourly_cron_interval', 3600 ),
                HOURLY_SCHEDULE_HOOK,
                array(),
                'wpfm'
            );
        }

        $daily_schedule = as_has_scheduled_action( DAILY_SCHEDULE_HOOK, null, 'wpfm' );
        if ( ! $daily_schedule ) {
            as_schedule_recurring_action(
                time(),
                /**
                 * Apply a filter to set the interval for the daily cron job in seconds.
                 *
                 * @since 7.3.0
                 * @param int $interval The interval in seconds for the daily cron job.
                 * @return int The modified interval in seconds.
                 */
                apply_filters( 'rexfeed_daily_cron_interval', 24 * 3600 ),
                DAILY_SCHEDULE_HOOK,
                array(),
                'wpfm'
            );
        }

        $weekly_schedule = as_has_scheduled_action( WEEKLY_SCHEDULE_HOOK, null, 'wpfm' );
        if ( ! $weekly_schedule ) {
            as_schedule_recurring_action(
                time(),
                /**
                 * Apply a filter to set the interval for the weekly cron job in seconds.
                 *
                 * @since 7.3.0
                 * @param int $interval The interval in seconds for the weekly cron job.
                 * @return int The modified interval in seconds.
                 */
                apply_filters( 'rexfeed_weekly_cron_interval', 7 * 24 * 3600 ),
                WEEKLY_SCHEDULE_HOOK,
                array(),
                'wpfm'
            );
        }

        $this->maybe_register_watchdog_scheduler();
    }

    /**
     * Callback function to Hourly Cron Schedule Hook
     *
     * @return void
     * @since 7.3.0
     */
    public function hourly_cron_handler() {
        $feed_ids = $this->get_feeds( 'hourly' );

        if( !is_wp_error( $feed_ids ) && is_array( $feed_ids ) && !empty( $feed_ids ) ) {
            $this->schedule_merchant_single_batch_object( $feed_ids );
        }
    }

    /**
     * Callback function to Daily Cron Schedule Hook
     *
     * @return void
     * @since 7.3.0
     */
    public function daily_cron_handler() {
        $feed_ids = $this->get_feeds( 'daily' );

        if( !is_wp_error( $feed_ids ) && is_array( $feed_ids ) && !empty( $feed_ids ) ) {
            $this->schedule_merchant_single_batch_object( $feed_ids );
        }
    }

    /**
     * Callback function to Weekly Cron Schedule Hook
     *
     * @return void
     * @since 7.3.0
     */
    public function weekly_cron_handler() {
        $feed_ids = $this->get_feeds( 'weekly' );

        if( !is_wp_error( $feed_ids ) && is_array( $feed_ids ) && !empty( $feed_ids ) ) {
            $this->schedule_merchant_single_batch_object( $feed_ids );
        }
    }

    /**
     * Callback function to Custom Cron Schedule Hook
     *
     * @return void
     * @since 7.4.41
     */
    public function custom_cron_handler() {
        $feed_ids = $this->get_feeds( 'custom' );
        if( !is_wp_error( $feed_ids ) && is_array( $feed_ids ) && !empty( $feed_ids ) ) {
            $this->schedule_merchant_single_batch_object( $feed_ids );
        }
    }

    /**
     * Callback function to Watchdog Stuck Feeds Hook.
     * Checks for feeds stuck in 'processing' or 'In queue' with no activity older than 6 hours,
     * marks them as 'failed', unschedules dangling tasks, and clears locks.
     *
     * @return array List of recovered feed IDs.
     */
    public function watchdog_stuck_feeds_handler() {
        $timeout_seconds = (int) apply_filters( 'wpfm_feed_stuck_timeout_seconds', 6 * HOUR_IN_SECONDS );
        $cutoff_time     = time() - $timeout_seconds;
        $recovered_feeds = array();

        $feeds = get_posts( array(
            'post_type'      => 'product-feed',
            'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => array(
                'relation' => 'OR',
                array(
                    'key'     => '_rex_feed_status',
                    'value'   => array( 'processing', 'In queue' ),
                    'compare' => 'IN',
                ),
                array(
                    'key'     => 'rex_feed_status',
                    'value'   => array( 'processing', 'In queue' ),
                    'compare' => 'IN',
                ),
            ),
        ) );

        if ( empty( $feeds ) || is_wp_error( $feeds ) ) {
            return $recovered_feeds;
        }

        foreach ( $feeds as $feed_id ) {
            $feed_id       = (int) $feed_id;
            $activity_time = get_post_meta( $feed_id, '_rex_feed_last_active_time', true );

            // Fallback 1: If _rex_feed_last_active_time is missing (e.g. older plugin version), check _generation_start_time
            if ( ! $activity_time ) {
                $activity_time = get_post_meta( $feed_id, '_generation_start_time', true );
            }

            // Fallback 2: If both meta are missing, check post_modified_gmt as fallback
            if ( ! $activity_time ) {
                $post          = get_post( $feed_id );
                $activity_time = ( $post && ! empty( $post->post_modified_gmt ) ) ? strtotime( $post->post_modified_gmt ) : 0;
            } else {
                $activity_time = (int) $activity_time;
            }

            if ( $activity_time && $activity_time < $cutoff_time ) {
                if ( function_exists( 'as_unschedule_all_actions' ) ) {
                    as_unschedule_all_actions( '', array(), "wpfm-feed-{$feed_id}" );
                }

                Rex_Product_Feed_Controller::update_feed_status( $feed_id, 'failed', true );
                delete_post_meta( $feed_id, '_generation_start_time' );
                delete_post_meta( $feed_id, '_rex_feed_last_active_time' );
                delete_post_meta( $feed_id, '_rex_feed_product_count_run' );

                $timeout_hours = round( $timeout_seconds / HOUR_IN_SECONDS );
                if ( $timeout_hours >= 1 ) {
                    $error_msg = sprintf(
                        _n( 'Feed generation timed out after %d hour without completion.', 'Feed generation timed out after %d hours without completion.', $timeout_hours, 'rex-product-feed' ),
                        $timeout_hours
                    );
                } else {
                    $timeout_minutes = max( 1, round( $timeout_seconds / MINUTE_IN_SECONDS ) );
                    $error_msg = sprintf(
                        _n( 'Feed generation timed out after %d minute without completion.', 'Feed generation timed out after %d minutes without completion.', $timeout_minutes, 'rex-product-feed' ),
                        $timeout_minutes
                    );
                }

                $error_data = array(
                    'type'      => 'watchdog_timeout',
                    'message'   => $error_msg,
                    'timestamp' => time(),
                );
                update_post_meta( $feed_id, '_rex_feed_last_error', $error_data );
                do_action( 'rex_product_feed_generation_failed', $feed_id, $error_data );

                Rex_Feed_Product_Count_Guard::fail_run( $feed_id, 'watchdog_timeout', $error_msg );

                if ( is_wpfm_logging_enabled() ) {
                    $log = wc_get_logger();
                    $log->warning(
                        sprintf( 'Watchdog: Feed %d was stuck in processing for > %d seconds. Marked as failed and cleared locks.', $feed_id, $timeout_seconds ),
                        array( 'source' => 'WPFM_BACKGROUND_PROCESS_ERROR' )
                    );
                }

                $recovered_feeds[] = $feed_id;
            }
        }

        return $recovered_feeds;
    }

    /**
     * Generate single batch scheduled in background
     *
     * @param array $data Feed information.
     * @return void
     */
    public function regenerate_feed_batch( array $data ) {
        if( !is_wp_error( $data ) && !empty( $data ) ) {
            $feed_id       = !empty( $data[ 'feed_id' ] ) ? $data[ 'feed_id' ] : '';

            // Bail if the feed was trashed or deleted while this batch was queued.
            $post_status = get_post_status( (int) $feed_id );
            if ( false === $post_status || 'trash' === $post_status ) {
                return;
            }
            $current_batch = !empty( $data[ 'current_batch' ] ) ? $data[ 'current_batch' ] : '';
            $total_batches = !empty( $data[ 'total_batches' ] ) ? $data[ 'total_batches' ] : '';
            $per_batch     = !empty( $data[ 'per_batch' ] ) ? $data[ 'per_batch' ] : '';
            $offset        = !empty( $data[ 'offset' ] ) ? $data[ 'offset' ] : '';

            // Batches must write in order: batch N waits until batch N-1 has finished.
            if ( (int) $current_batch > 1 && (int) get_post_meta( $feed_id, '_rex_feed_current_batch', true ) < (int) $current_batch - 1 ) {
                $started_at = (int) ( get_post_meta( $feed_id, '_rex_feed_last_active_time', true ) ?: get_post_meta( $feed_id, '_generation_start_time', true ) );
                $timeout    = (int) apply_filters( 'wpfm_feed_generation_timeout', 1800, $feed_id );

                // Run cancelled, failed or timed out: nothing to wait for, drop this batch.
                if ( ! $started_at || ( time() - $started_at ) >= $timeout ) {
                    return;
                }

                if ( function_exists( 'as_schedule_single_action' ) ) {
                    as_schedule_single_action( time() + 10, 'rex_feed_regenerate_feed_batch', [ $data ], 'wpfm-feed-' . $feed_id );
                }
                return;
            }

            $scheduled_actions = as_get_scheduled_actions( [
                'hook' => 'rex_feed_regenerate_feed_batch',
                'group' => "wpfm-feed-{$feed_id}",
                'status' => ActionScheduler_Store::STATUS_PENDING
            ] );

            if( !empty( $scheduled_actions ) ) {
                Rex_Product_Feed_Controller::update_feed_status( $feed_id, 'processing', false );
            }

            // Reserve memory for shutdown handler in case of memory exhaustion (OOM).
            $memory_reserve = str_repeat( ' ', 64 * 1024 );

            // Register fatal shutdown handler to catch script halts (OOM, timeout, parse/fatal errors).
            register_shutdown_function( function() use ( $feed_id, $current_batch, &$memory_reserve ) {
                $memory_reserve = null;
                unset( $memory_reserve );

                $error = error_get_last();
                if ( ! $error ) {
                    return;
                }

                $fatal_error_types = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR );
                if ( ! in_array( $error['type'], $fatal_error_types, true ) ) {
                    return;
                }

                $status = get_post_meta( $feed_id, '_rex_feed_status', true ) ?: get_post_meta( $feed_id, 'rex_feed_status', true );
                if ( in_array( $status, array( 'processing', 'In queue' ), true ) ) {
                    Rex_Product_Feed_Controller::update_feed_status( $feed_id, 'failed', true );
                    delete_post_meta( $feed_id, '_generation_start_time' );
                    delete_post_meta( $feed_id, '_rex_feed_last_active_time' );
                    delete_post_meta( $feed_id, '_rex_feed_product_count_run' );

                    $error_data = array(
                        'type'      => 'fatal_error',
                        'message'   => $error['message'],
                        'file'      => $error['file'],
                        'line'      => $error['line'],
                        'batch'     => $current_batch,
                        'timestamp' => time(),
                    );
                    update_post_meta( $feed_id, '_rex_feed_last_error', $error_data );
                    do_action( 'rex_product_feed_generation_failed', $feed_id, $error_data );

                    if ( function_exists( 'as_unschedule_all_actions' ) ) {
                        as_unschedule_all_actions( '', array(), "wpfm-feed-{$feed_id}" );
                    }

                    Rex_Feed_Product_Count_Guard::fail_run( $feed_id, 'fatal_shutdown', $error['message'] );

                    if ( is_wpfm_logging_enabled() ) {
                        $log = wc_get_logger();
                        $log->error(
                            sprintf(
                                'Fatal error during feed generation for feed %d (batch %s): %s in %s:%d',
                                $feed_id,
                                $current_batch,
                                $error['message'],
                                $error['file'],
                                $error['line']
                            ),
                            array( 'source' => 'WPFM_BACKGROUND_PROCESS_ERROR' )
                        );
                    }
                }
            } );

            try {
                $payload  = $this->get_feed_settings_payload( $feed_id, $current_batch, $total_batches, $per_batch, $offset );
                $merchant = Rex_Product_Feed_Factory::build( $payload, true );
                $merchant->make_feed();
                update_post_meta( $feed_id, '_rex_feed_current_batch', $current_batch );
                update_post_meta( $feed_id, '_rex_feed_last_active_time', time() );
                if( empty( $scheduled_actions ) ) {
                    if ( in_array( get_post_status( $feed_id ), array( 'auto-draft', 'draft' ), true ) ) {
                        wp_update_post( array( 'ID' => $feed_id, 'post_status' => 'publish' ) );
                    }
                    Rex_Product_Feed_Controller::update_feed_status( $feed_id, 'completed', true );
                    $this->update_total_products_from_feed_file( $feed_id );
                    Rex_Feed_Product_Count_Guard::complete_run( $feed_id );
                    delete_post_meta( $feed_id, '_rex_feed_last_active_time' );
                    Rex_Feed_Job_Cleanup::cleanup_feed_batch_jobs( $feed_id );
                }
            }
            catch( Throwable $e ) {
                Rex_Product_Feed_Controller::update_feed_status( $feed_id, 'failed', true );
                delete_post_meta( $feed_id, '_generation_start_time' );
                delete_post_meta( $feed_id, '_rex_feed_last_active_time' );
                delete_post_meta( $feed_id, '_rex_feed_product_count_run' );

                $error_data = array(
                    'type'      => 'exception',
                    'message'   => $e->getMessage(),
                    'file'      => $e->getFile(),
                    'line'      => $e->getLine(),
                    'batch'     => $current_batch,
                    'timestamp' => time(),
                );
                update_post_meta( $feed_id, '_rex_feed_last_error', $error_data );
                do_action( 'rex_product_feed_generation_failed', $feed_id, $error_data );

                if ( function_exists( 'as_unschedule_all_actions' ) ) {
                    as_unschedule_all_actions( '', array(), "wpfm-feed-{$feed_id}" );
                }

                Rex_Feed_Product_Count_Guard::fail_run( $feed_id, 'generation_exception', $e->getMessage() );
                if( is_wpfm_logging_enabled() ) {
                    $log = wc_get_logger();
                    $log->warning( print_r( $e->getMessage(), 1 ), array( 'source' => 'WPFM_BACKGROUND_PROCESS_ERROR' ) );
                }
            }
        }
        else {
            if( is_wpfm_logging_enabled() ) {
                $log = wc_get_logger();
                $log->warning( 'Invalid data!', array( 'source' => 'WPFM_BACKGROUND_PROCESS_ERROR' ) );
                $log->warning( print_r( $data, 1 ), array( 'source' => 'WPFM_BACKGROUND_PROCESS_ERROR' ) );
            }
        }
    }

    /**
     * After all AS batches complete, correct _rex_feed_total_products:
     * - total: authoritative count from the actual feed file (XML item count / CSV line count)
     * - subcounts: taken from the generator's accumulated meta (best-effort; correct when
     *   cache is bypassed, partial when cached batches skip generate_product_feed())
     *
     * @param int $feed_id
     */
    private function update_total_products_from_feed_file( $feed_id ) {
        // Read subcounts accumulated by the generator across batches.
        $existing = get_post_meta( $feed_id, '_rex_feed_total_products', true );
        $existing = is_array( $existing ) ? $existing : array(
            'total'           => 0,
            'simple'          => 0,
            'variable'        => 0,
            'variable_parent' => 0,
            'group'           => 0,
        );

        // Get authoritative item count from the feed file.
        $feed_format = get_post_meta( $feed_id, '_rex_feed_feed_format', true ) ?: 'xml';
        $upload_dir  = wp_upload_dir();
        $base        = trailingslashit( $upload_dir['basedir'] ) . 'rex-feed/';
        $file        = $base . "feed-{$feed_id}.{$feed_format}";

        $file_count       = 0;
        $counted_formats  = array( 'xml', 'rss', 'csv', 'tsv', 'txt' );
        if ( file_exists( $file ) && in_array( $feed_format, $counted_formats, true ) ) {
            $streamed_count = Rex_Feed_Product_Count_Guard::get_file_count( $file, $feed_format );
            $file_count     = null === $streamed_count ? 0 : $streamed_count;
        }

        if ( $file_count > 0 ) {
            // Free tier: ensure total products do not exceed the maximum free limit.
            if ( ! apply_filters( 'wpfm_is_premium', false ) && $file_count > WPFM_FREE_MAX_PRODUCT_LIMIT ) {
                $file_count = (int) WPFM_FREE_MAX_PRODUCT_LIMIT;
            }
            $existing['total'] = $file_count;

            // If subcounts only partially accumulated (cached batches skip the generator),
            // scale them proportionally so they add up to the correct total.
            $subcount_sum = (int) $existing['simple']
                          + (int) $existing['variable']
                          + (int) $existing['variable_parent']
                          + (int) $existing['group'];

            if ( $subcount_sum > 0 && $subcount_sum !== $file_count ) {
                $ratio = $file_count / $subcount_sum;
                $existing['simple']          = (int) round( $existing['simple'] * $ratio );
                $existing['variable']        = (int) round( $existing['variable'] * $ratio );
                $existing['variable_parent'] = (int) round( $existing['variable_parent'] * $ratio );
                $existing['group']           = (int) round( $existing['group'] * $ratio );

                // Fix any rounding drift on the dominant type.
                $new_sum = $existing['simple'] + $existing['variable'] + $existing['variable_parent'] + $existing['group'];
                $diff    = $file_count - $new_sum;
                if ( $diff !== 0 ) {
                    // Apply drift to whichever type has the most items.
                    $dominant = array_search(
                        max( $existing['simple'], $existing['variable'], $existing['variable_parent'], $existing['group'] ),
                        array(
                            'simple'          => $existing['simple'],
                            'variable'        => $existing['variable'],
                            'variable_parent' => $existing['variable_parent'],
                            'group'           => $existing['group'],
                        )
                    );
                    $existing[ $dominant ] += $diff;
                }
            }

            update_post_meta( $feed_id, '_rex_feed_total_products', $existing );
            update_post_meta( $feed_id, '_rex_feed_total_products_for_all_feed', $file_count );
        }
    }


    /**
     * Register background scheduler for updating WC abandoned child list
     *
     * @return void
     */
    public function register_wc_abandoned_child_update_scheduler() {
        if( function_exists( 'as_has_scheduled_action' ) && function_exists( 'as_schedule_single_action' ) ) {
            $wc_scheduler = as_has_scheduled_action( WC_SINGLE_SCHEDULER, null, 'wpfm' );
            if( !$wc_scheduler ) {
                as_schedule_single_action( time(), WC_SINGLE_SCHEDULER, [], 'wpfm' );
            }
        }
    }

    /**
     * Update WC abandoned child list in option table
     *
     * @return void
     */
    public function update_wc_abandoned_child_list() {
        Rex_Product_Feed_Ajax::update_abandoned_child_list();
    }

    /**
     * Check whether a feed is actively being generated or has running ActionScheduler jobs.
     * If the generation has stalled past the timeout, cleans up stale tasks and returns false.
     *
     * @param int $feed_id Feed ID.
     * @return bool True if actively generating within timeout, false if idle or stalled.
     * @since 7.4.61
     */
    public function is_feed_actively_processing( $feed_id ) {
        $feed_id = absint( $feed_id );
        if ( ! $feed_id ) {
            return false;
        }

        $status               = get_post_meta( $feed_id, '_rex_feed_status', true ) ?: get_post_meta( $feed_id, 'rex_feed_status', true );
        $is_generating_status = in_array( $status, [ 'processing', 'In queue' ], true );

        $has_active_actions = false;
        if ( function_exists( 'as_get_scheduled_actions' ) ) {
            $pending_actions = as_get_scheduled_actions( [
                'hook'     => 'rex_feed_regenerate_feed_batch',
                'group'    => "wpfm-feed-{$feed_id}",
                'status'   => 'pending',
                'per_page' => 1,
            ] );
            if ( ! empty( $pending_actions ) ) {
                $has_active_actions = true;
            } else {
                $running_actions = as_get_scheduled_actions( [
                    'hook'     => 'rex_feed_regenerate_feed_batch',
                    'group'    => "wpfm-feed-{$feed_id}",
                    'status'   => 'in-progress',
                    'per_page' => 1,
                ] );
                $has_active_actions = ! empty( $running_actions );
            }
        }

        if ( ! $is_generating_status && ! $has_active_actions ) {
            return false;
        }

        $generation_start = (int) ( get_post_meta( $feed_id, '_rex_feed_last_active_time', true ) ?: ( get_post_meta( $feed_id, '_generation_start_time', true ) ?: 0 ) );
        $timeout          = (int) apply_filters( 'wpfm_feed_generation_timeout', 1800, $feed_id ); // 30 minutes

        if ( $generation_start > 0 && ( time() - $generation_start ) < $timeout ) {
            return true;
        }

        // Exceeded timeout or orphaned state without start time: clean up stale actions and allow recovery
        if ( function_exists( 'as_unschedule_all_actions' ) ) {
            // Empty hook cancels the whole group; with a hook set, Action Scheduler matches args exactly and batch actions always have args.
            as_unschedule_all_actions( '', array(), "wpfm-feed-{$feed_id}" );
        }
        Rex_Feed_Job_Cleanup::cleanup_feed_batch_jobs( $feed_id );

        return false;
    }

    /**
     * Try to take the short-lived lock that guards starting a generation run for a feed.
     *
     * Uses add_option(), which is atomic (unique option_name). A lock older than
     * 60 seconds is treated as abandoned (e.g. PHP died before release) and taken over.
     *
     * @param int $feed_id Feed ID.
     * @return bool True if this request now holds the lock.
     * @since 7.12.5
     */
    public static function acquire_feed_start_lock( $feed_id ) {
        global $wpdb;

        $option = 'wpfm_feed_start_lock_' . absint( $feed_id );

        if ( add_option( $option, time(), '', false ) ) {
            return true;
        }

        // Read straight from the DB so a stale object cache cannot hide a newer lock.
        $seen = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $option ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ( null === $seen || (int) $seen >= time() - 60 ) {
            return false;
        }

        // Delete only if the lock is still the same stale value, so a lock a newer worker just took is never removed.
        $deleted = $wpdb->delete( $wpdb->options, [ 'option_name' => $option, 'option_value' => $seen ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        wp_cache_delete( $option, 'options' );
        wp_cache_delete( 'notoptions', 'options' );

        return $deleted && add_option( $option, time(), '', false );
    }

    /**
     * Release the feed start lock.
     *
     * @param int $feed_id Feed ID.
     * @return void
     * @since 7.12.5
     */
    public static function release_feed_start_lock( $feed_id ) {
        delete_option( 'wpfm_feed_start_lock_' . absint( $feed_id ) );
    }

    /**
     * Configure feed merchant in single batch wise
     * and schedule as a single process
     *
     * @param array $feed_ids Feed ids that need to be updated.
     * @param bool $update_single If only a single feed needs to be updated only.
     *
     * @return void
     * @throws Exception
     */
    public function schedule_merchant_single_batch_object( $feed_ids, $update_single = false ) {
        if ( is_wp_error( $feed_ids ) || ! is_array( $feed_ids ) || empty( $feed_ids ) ) {
            return;
        }

        $last_product_change = $this->get_last_product_change_timestamp();

        foreach ( $feed_ids as $feed_id ) {
            $feed_id = absint( $feed_id );
            if ( ! $feed_id ) {
                continue;
            }

            // Bail if the feed was trashed or deleted.
            $post_status = get_post_status( $feed_id );
            if ( false === $post_status || 'trash' === $post_status ) {
                continue;
            }

            $update_on_product_change       = get_post_meta( $feed_id, '_rex_feed_update_on_product_change', true ) ?: get_post_meta( $feed_id, 'rex_feed_update_on_product_change', true );
            $is_triggered_by_product_change = ( 'yes' === $update_on_product_change && $this->feed_has_pending_product_changes( $feed_id, $last_product_change ) );

            if ( ! $update_single && ! $is_triggered_by_product_change && 'yes' === $update_on_product_change ) {
                continue;
            }

            $is_custom_executable = false;
            $schedule             = '';
            if ( ! $update_single ) {
                $schedule             = $this->get_feed_schedule_settings( $feed_id );
                $is_custom_executable = 'custom' === $schedule;
                if ( ! $is_custom_executable && ! in_array( $schedule, [ 'hourly', 'daily', 'weekly', 'custom' ], true ) ) {
                    continue;
                }
            }

            // Skip if feed is already processing or has active running jobs (unless timed out)
            if ( $this->is_feed_actively_processing( $feed_id ) ) {
                continue;
            }

            // Calculate feed-specific product count and batch parameters
            try {
                $products_info = Rex_Product_Feed_Ajax::get_product_number( [ 'feed_id' => $feed_id ] );
            }
            catch ( Exception $e ) {
                $products_info = [];
                if ( is_wpfm_logging_enabled() ) {
                    $log = wc_get_logger();
                    $log->warning( print_r( $e->getMessage(), 1 ), [ 'source' => 'WPFM_BACKGROUND_PROCESS_ERROR' ] );
                }
            }

            $per_batch     = ! empty( $products_info['per_batch'] ) ? (int) $products_info['per_batch'] : 200;
            $total_batches = ! empty( $products_info['total_batch'] ) ? (int) $products_info['total_batch'] : 1;

            if ( ! $per_batch || ! $total_batches ) {
                continue;
            }

            // Atomic start: only one worker may check-and-queue a run for this feed at a time.
            if ( ! self::acquire_feed_start_lock( $feed_id ) ) {
                continue;
            }

            try {
                // Re-check under the lock; another worker may have started this feed meanwhile.
                if ( $this->is_feed_actively_processing( $feed_id ) ) {
                    continue;
                }

                $generation_started_at = time();
                update_post_meta( $feed_id, '_generation_start_time', $generation_started_at );
                update_post_meta( $feed_id, '_rex_feed_last_active_time', $generation_started_at );
                update_post_meta( $feed_id, '_rex_feed_total_batches', $total_batches );
                update_post_meta( $feed_id, '_rex_feed_current_batch', 0 );
                Rex_Feed_Product_Count_Guard::begin_run( $feed_id, $update_single ? 'manual' : 'automatic', $generation_started_at );

                // Clean up any stale scheduled actions for this feed before scheduling batches
                if ( function_exists( 'as_unschedule_all_actions' ) ) {
                    // Empty hook cancels the whole group; with a hook set, Action Scheduler matches args exactly and batch actions always have args.
                    as_unschedule_all_actions( '', array(), "wpfm-feed-{$feed_id}" );
                }

                $offset                     = 0;
                $has_pending_or_new_batches = false;
                $all_batches_ok             = true;

                for ( $current_batch = 1; $current_batch <= $total_batches; $current_batch++ ) {
                    $data = [
                        [
                            'feed_id'       => $feed_id,
                            'current_batch' => $current_batch,
                            'total_batches' => $total_batches,
                            'per_batch'     => $per_batch,
                            'offset'        => $offset,
                        ],
                    ];

                    $scheduled = function_exists( 'as_schedule_single_action' ) && as_schedule_single_action( time(), 'rex_feed_regenerate_feed_batch', $data, 'wpfm-feed-' . $feed_id );
                    if ( 1 === $current_batch && ! is_wp_error( $scheduled ) && $scheduled ) {
                        Rex_Product_Feed_Controller::update_feed_status( $feed_id, 'In queue', false );
                    }
                    if ( ! is_wp_error( $scheduled ) && $scheduled ) {
                        $has_pending_or_new_batches = true;
                    } else {
                        $all_batches_ok = false;
                    }
                    $offset += $per_batch;
                }

                if ( $is_triggered_by_product_change && $has_pending_or_new_batches && $all_batches_ok ) {
                    // Mark the change as processed for this feed only.
                    // Only advance when every batch is confirmed scheduled/pending so
                    // a partial scheduling failure does not suppress an automatic retry.
                    // This keeps one feed's scheduled run from suppressing other due feeds.
                    update_post_meta( $feed_id, '_rex_feed_last_product_change_processed', $last_product_change );
                }
            }
            finally {
                self::release_feed_start_lock( $feed_id );
            }
        }
    }

    /**
     * Get all scheduled feed ids
     *
     * @param string $schedule Schedule of the feed(s).
     *
     * @return int[]|WP_Post[]
     * @since 7.3.0
     */
    public function get_feeds( $schedule ) {
        $status = [ 'canceled', 'completed', 'failed' ];

        $meta_queries = [
            'relation' => 'AND',
            [
                'relation' => 'OR',
                [
                    'key'   => '_rex_feed_schedule',
                    'value' => $schedule,
                ],
                [
                    'key'   => 'rex_feed_schedule',
                    'value' => $schedule,
                ],
            ],
            [
                'relation' => 'OR',
                [
                    'key'   => '_rex_feed_status',
                    'value' => $status,
                ],
                [
                    'key'   => 'rex_feed_status',
                    'value' => $status,
                ],
            ],
        ];

            $force_custom_run_now = (bool) apply_filters( 'wpfm_force_run_custom_schedule_now', false, $schedule );

            if('custom' === $schedule && !$force_custom_run_now) {
	            $timezone = new DateTimeZone( wp_timezone_string() );
	            $now_time = wp_date( "G", null, $timezone );
	            $custom_time_values = [ (string) $now_time ];
	            if ( 0 === (int) $now_time ) {
	                // Older feeds may still store midnight as 24.
	                $custom_time_values[] = '24';
	            }

	            $meta_queries[] = [
	                'relation' => 'AND',
                [
                    'relation' => 'OR',
                    [
                        'key'   => '_rex_feed_schedule',
                        'value' => 'custom',
                    ],
                    [
                        'key'   => 'rex_feed_schedule',
                        'value' => 'custom',
                    ],
	                ],
	                [
	                    'relation' => 'OR',
	                    [
	                        'key'     => '_rex_feed_custom_time',
	                        'value'   => $custom_time_values,
	                        'compare' => 'IN',
	                        'type'    => 'NUMERIC',
	                    ],
	                    [
	                        'key'     => 'rex_feed_custom_time',
	                        'value'   => $custom_time_values,
	                        'compare' => 'IN',
	                        'type'    => 'NUMERIC',
	                    ],
	                ],
	            ];
	        }

        $args = [
            'fields'           => 'ids',
            'post_type'        => 'product-feed',
            'post_status'      => 'publish',
            'orderby'          => 'ID',
            'order'            => 'ASC',
            'meta_query'       => $meta_queries,
            'suppress_filters' => true,
        ];

        return (new WP_Query($args))->get_posts();
    }

    /**
     * Check if the current action is a manual run of Action Scheduler
     *
     * @return bool
     * @since 7.4.46
     */
    private function is_manual_action_scheduler_run() {
        // CLI
        if ( defined( 'WP_CLI' ) && WP_CLI ) {
            return true;
        }

        // Admin page trigger (Run button)
        if ( is_admin() && ! ( defined( 'DOING_CRON' ) && DOING_CRON ) && ! wp_doing_ajax() ) {
            return true;
        }

        // The async runner for "Run" button
        if ( isset( $_REQUEST['action'] ) && $_REQUEST['action'] === 'as_async_request_queue_runner' && is_user_logged_in() ) {
            return true;
        }

        return false;
    }


    /**
     * Generate the feed generation payload
     *
     * @param string|int $feed_id Feed id.
     * @param string|int $current_batch Current batch no.
     * @param string|int $total_batches Total batch count.
     * @param string|int $per_batch Products number need to be fetched per batch.
     * @param string|int $offset Product offset number.
     *
     * @return array
     * @since 7.3.0
     */
    private function get_feed_settings_payload( $feed_id, $current_batch, $total_batches, $per_batch, $offset ) {        $analytics_params  = [];
        $merchant          = get_post_meta( $feed_id, '_rex_feed_merchant', true ) ?: get_post_meta( $feed_id, 'rex_feed_merchant', true );
        $product_condition = get_post_meta( $feed_id, '_rex_feed_product_condition', true ) ?: get_post_meta( $feed_id, 'rex_feed_product_condition', true );
        $feed_config       = get_post_meta( $feed_id, '_rex_feed_feed_config', true ) ?: get_post_meta( $feed_id, 'rex_feed_feed_config', true );
        // Only apply UTM parameters when the merchant has enabled campaign tracking.
        $analytics = get_post_meta( $feed_id, '_rex_feed_analytics_params_options', true ) ?: get_post_meta( $feed_id, 'rex_feed_analytics_params_options', true );
        if ( 'yes' === $analytics ) {
            if ( 1 === (int) $current_batch ) {
                $analytics_params = \RexTheme\Analytics\Attribution\AttributionResolver::fill_defaults( (int) $feed_id, (string) $merchant );
            } else {
                $analytics_params = get_post_meta( $feed_id, '_rex_feed_analytics_params', true ) ?: get_post_meta( $feed_id, 'rex_feed_analytics_params', true );
            }
        } else {
            $analytics_params = [];
        }
        $feed_filter                 = get_post_meta( $feed_id, '_rex_feed_feed_config_filter', true ) ?: get_post_meta( $feed_id, 'rex_feed_feed_config_filter', true );
        $product_scope               = get_post_meta( $feed_id, '_rex_feed_products', true ) ?: get_post_meta( $feed_id, 'rex_feed_products', true );
        $include_out_of_stock        = get_post_meta( $feed_id, '_rex_feed_include_out_of_stock', true ) ?: get_post_meta( $feed_id, 'rex_feed_include_out_of_stock', true );
        $include_variations          = get_post_meta( $feed_id, '_rex_feed_variations', true ) ?: get_post_meta( $feed_id, 'rex_feed_variations', true );
        $include_variations          = 'yes' === $include_variations;
        $include_default_variation   = get_post_meta( $feed_id, '_rex_feed_default_variation', true ) ?: get_post_meta( $feed_id, 'rex_feed_default_variation', true );
        $include_default_variation   = 'yes' === $include_default_variation;
        $include_highest_variation   = get_post_meta( $feed_id, '_rex_feed_highest_variation', true ) ?: get_post_meta( $feed_id, 'rex_feed_highest_variation', true );
        $include_highest_variation   = 'yes' === $include_highest_variation;
        $include_cheapest_variation  = get_post_meta( $feed_id, '_rex_feed_cheapest_variation', true ) ?: get_post_meta( $feed_id, 'rex_feed_cheapest_variation', true );
        $include_cheapest_variation  = 'yes' === $include_cheapest_variation;
        $variable_product            = get_post_meta( $feed_id, '_rex_feed_variable_product', true ) ?: get_post_meta( $feed_id, 'rex_feed_variable_product', true );
        $variable_product            = 'yes' === $variable_product;
        $parent_product              = get_post_meta( $feed_id, '_rex_feed_parent_product', true ) ?: get_post_meta( $feed_id, 'rex_feed_parent_product', true );
        $parent_product              = 'yes' === $parent_product;
        $exclude_hidden_products     = get_post_meta( $feed_id, '_rex_feed_hidden_products', true ) ?: get_post_meta( $feed_id, 'rex_feed_hidden_products', true );
        $exclude_hidden_products     = 'yes' === $exclude_hidden_products;
        $exclude_simple_products     = get_post_meta( $feed_id, '_rex_feed_exclude_simple_products', true ) ?: get_post_meta( $feed_id, 'rex_feed_exclude_simple_products', true );
        $exclude_simple_products     = 'yes' === $exclude_simple_products;
        $append_variations           = get_post_meta( $feed_id, '_rex_feed_variation_product_name', true ) ?: get_post_meta( $feed_id, 'rex_feed_variation_product_name', true );
        $append_variations           = 'yes' === $append_variations;
        $wpml                        = get_post_meta( $feed_id, '_rex_feed_wpml_language', true ) ?: get_post_meta( $feed_id, 'rex_feed_wpml_language', true );
        $feed_format                 = get_post_meta( $feed_id, '_rex_feed_feed_format', true ) ?: get_post_meta( $feed_id, 'rex_feed_feed_format', true );
        $feed_format                 = $feed_format ?: 'xml';
        $wcml_currency               = get_post_meta( $feed_id, '_rex_feed_wcml_currency', true ) ?: get_post_meta( $feed_id, 'rex_feed_wcml_currency', true );
        $aelia_currency              = get_post_meta( $feed_id, '_rex_feed_aelia_currency', true ) ?: get_post_meta( $feed_id, 'rex_feed_aelia_currency', true );
        $curcy_currency              = get_post_meta( $feed_id, '_rex_feed_curcy_currency', true ) ?: get_post_meta( $feed_id, 'rex_feed_curcy_currency', true );
        $wmc_currency                = get_post_meta( $feed_id, '_rex_feed_wmc_currency', true ) ?: get_post_meta( $feed_id, 'rex_feed_wmc_currency', true );
        $woocs_currency              = get_post_meta( $feed_id, '_rex_feed_woocs_currency', true );
        $skip_product                = get_post_meta( $feed_id, '_rex_feed_skip_product', true ) ?: get_post_meta( $feed_id, 'rex_feed_skip_product', true );
        $skip_product                = 'yes' === $skip_product;
        $skip_row                    = get_post_meta( $feed_id, '_rex_feed_skip_row', true ) ?: get_post_meta( $feed_id, 'rex_feed_skip_row', true );
        $skip_row                    = 'yes' === $skip_row;
        $feed_separator              = get_post_meta( $feed_id, '_rex_feed_separator', true ) ?: get_post_meta( $feed_id, 'rex_feed_separator', true );
        $include_zero_price_products = get_post_meta( $feed_id, '_rex_feed_include_zero_price_products', true ) ?: get_post_meta( $feed_id, 'rex_feed_include_zero_price_products', true );
        $custom_filter_option        = get_post_meta( $feed_id, '_rex_feed_custom_filter_option', true ) ?: get_post_meta( $feed_id, 'rex_feed_custom_filter_option', true );
        $feed_rules_button           = get_post_meta( $feed_id, '_rex_feed_feed_rules_button', true ) ?: get_post_meta( $feed_id, 'rex_feed_feed_rules_button', true );
        $feed_country                = get_post_meta( $feed_id, '_rex_feed_feed_country', true ) ?: get_post_meta( $feed_id, 'rex_feed_feed_country', true );
        $custom_wrapper              = get_post_meta( $feed_id, '_rex_feed_custom_wrapper', true );
        $custom_wrapper_el           = get_post_meta( $feed_id, '_rex_feed_custom_wrapper_el', true );
        $custom_items_wrapper        = get_post_meta( $feed_id, '_rex_feed_custom_items_wrapper', true );
        $custom_xml_header           = get_post_meta( $feed_id, '_rex_feed_custom_xml_header', true );
        $yandex_company_name         = get_post_meta( $feed_id, '_rex_feed_yandex_company_name', true );
        $yandex_old_price            = get_post_meta( $feed_id, '_rex_feed_yandex_old_price', true );
        $hotline_firm_id             = get_post_meta( $feed_id, '_rex_feed_hotline_firm_id', true );
        $hotline_firm_name           = get_post_meta( $feed_id, '_rex_feed_hotline_firm_name', true );
        $hotline_exch_rate           = get_post_meta( $feed_id, '_rex_feed_hotline_exchange_rate', true );
        $translatepress_language    = get_post_meta( $feed_id, '_rex_feed_translate_press_language', true );
        $is_google_content_api       = 'yes' === get_post_meta( $feed_id, '_rex_feed_is_google_content_api', true );
        $yandex_old_price            = 'include' === $yandex_old_price;

        if( apply_filters( 'wpfm_is_premium', false ) ) {
            $feed_rules = get_post_meta( $feed_id, '_rex_feed_feed_config_rules', true ) ?: get_post_meta( $feed_id, 'rex_feed_feed_config_rules', true );
        }
        else {
            $feed_rules = array();
        }

        $terms_array   = array();
        $ignored_scope = array( 'all', 'filter', 'product_filter', 'featured', '' );

        if( !in_array( $product_scope, $ignored_scope ) ) {
            $terms = wp_get_post_terms( $feed_id, $product_scope );
            if( $terms ) {
                foreach( $terms as $term ) {
                    $terms_array[] = $term->slug;
                }
            }
        }

        return array(
            'merchant'                    => $merchant,
            'feed_format'                 => $feed_format,
            'feed_config'                 => $feed_config,
            'append_variations'           => $append_variations,
            'info'                        => array(
                'post_id'        => $feed_id,
                'title'          => get_the_title( $feed_id ),
                'desc'           => get_the_title( $feed_id ),
                'total_batch'    => $total_batches,
                'batch'          => $current_batch,
                'per_page'       => $per_batch,
                'offset'         => $offset,
                'products_scope' => $product_scope,
                'cats'           => $terms_array,
                'tags'           => $terms_array,
                'brands'         => $terms_array,
            ),
            'feed_filter'                 => $feed_filter,
            'feed_rules'                  => $feed_rules,
            'product_condition'           => $product_condition,
            'include_variations'          => $include_variations,
            'include_default_variation'   => $include_default_variation,
            'include_highest_variation'   => $include_highest_variation,
            'include_cheapest_variation'  => $include_cheapest_variation,
            'include_out_of_stock'        => $include_out_of_stock,
            'include_zero_price_products' => $include_zero_price_products,
            'variable_product'            => $variable_product,
            'parent_product'              => $parent_product,
            'exclude_hidden_products'     => $exclude_hidden_products,
            'exclude_simple_products'     => $exclude_simple_products,
            'wpml_language'               => $wpml,
            'analytics'                   => $analytics,
            'analytics_params'            => $analytics_params,
            'wcml_currency'               => $wcml_currency,
            'aelia_currency'              => $aelia_currency,
            'curcy_currency'               => $curcy_currency,
            'wmc_currency'                => $wmc_currency,
            'woocs_currency'              => $woocs_currency,
            'skip_product'                => $skip_product,
            'skip_row'                    => $skip_row,
            'feed_separator'              => $feed_separator,
            'custom_filter_option'        => $custom_filter_option,
            'feed_country'                => $feed_country,
            'custom_wrapper'              => $custom_wrapper,
            'custom_wrapper_el'           => $custom_wrapper_el,
            'custom_items_wrapper'        => $custom_items_wrapper,
            'custom_xml_header'           => $custom_xml_header,
            'yandex_company_name'         => $yandex_company_name,
            'yandex_old_price '           => $yandex_old_price,
            'hotline_firm_id'             => $hotline_firm_id,
            'hotline_firm_name'           => $hotline_firm_name,
            'hotline_exch_rate'           => $hotline_exch_rate,
            'feed_rules_button'           => $feed_rules_button,
            'is_google_content_api'       => $is_google_content_api,
            'translatepress_language'     => $translatepress_language,
        );
    }

    /**
     * Update [for previous meta key] and get feed schedule
     *
     * @param string|int $feed_id Feed id.
     *
     * @return string|bool
     * @since 7.2.18
     */
	    private function get_feed_schedule_settings( $feed_id ) {
	        $feed_schedule = get_post_meta( $feed_id, '_rex_feed_schedule', true );
        if( $feed_schedule ) {
            delete_post_meta( $feed_id, 'rex_feed_schedule' );
        }
        else {
            $feed_schedule = get_post_meta( $feed_id, 'rex_feed_schedule', true );
            if( $feed_schedule ) {
                update_post_meta( $feed_id, '_rex_feed_schedule', $feed_schedule );
                delete_post_meta( $feed_id, 'rex_feed_schedule' );
            }
	        }
	        return $feed_schedule;
	    }

	    /**
	     * Return the latest recorded product-change timestamp.
	     *
	     * Previous versions stored this option as a boolean (true/false). Those
	     * legacy values must NOT be treated as a pending change because:
	     * - the per-feed tracking key (_rex_feed_last_product_change_processed)
	     *   starts at 0 for every existing feed, and
	     * - comparing 1 > 0 would make every feed look like it has a pending
	     *   change forever, even when no products have actually changed.
	     *
	     * A real Unix timestamp is in the billions (current epoch ~1.7B), so
	     * any value <= 1 is unambiguously a legacy artifact and is returned as 0.
	     *
	     * @return int
	     */
	    private function get_last_product_change_timestamp() {
	        $last_product_change = get_option( 'rex_feed_wc_product_updated', 0 );

	        if ( is_numeric( $last_product_change ) ) {
	            $product_change_timestamp = (int) $last_product_change;
	            // Values <= 1 are legacy boolean-style flags, not real timestamps.
	            return $product_change_timestamp > 1 ? $product_change_timestamp : 0;
	        }

	        // Non-numeric legacy values (e.g. stored boolean true) are no longer
	        // treated as a pending change — they cannot be meaningfully compared
	        // against a per-feed processed marker.
	        return 0;
	    }

	    /**
	     * Determine whether a feed still has unprocessed product changes.
	     *
	     * Each feed tracks the latest change timestamp it has already queued for.
	     * That keeps the "only when products changed" gate from repeating forever
	     * after a single unrelated update.
	     *
	     * @param int $feed_id Feed ID.
	     * @param int $last_product_change Latest global product change timestamp.
	     * @return bool
	     */
	    private function feed_has_pending_product_changes( $feed_id, $last_product_change ) {
	        if ( $last_product_change <= 0 ) {
	            return false;
	        }

	        $last_processed_change = (int) get_post_meta( $feed_id, '_rex_feed_last_product_change_processed', true );
	        return $last_product_change > $last_processed_change;
	    }
}
