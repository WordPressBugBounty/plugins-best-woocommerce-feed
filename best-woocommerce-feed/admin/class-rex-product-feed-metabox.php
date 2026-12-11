<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * Defines all the Metaboxes for Products
 *
 * @package    Rex_Product_Metabox
 * @subpackage Rex_Product_Feed/admin
 * @author     RexTheme <info@rextheme.com>
 */
class Rex_Product_Metabox
{
    private $prefix = 'rex_feed_';


    /**
     * Register all metaboxes.
     *
     * @since    1.0.0
     */
    public function register_metaboxes()
    {
        $data      = function_exists( 'rex_feed_get_sanitized_get_post' ) ? rex_feed_get_sanitized_get_post() : [];
        $data      = isset( $data[ 'get' ] ) ? $data[ 'get' ] : [];
        $post_id   = isset( $data[ 'post' ] ) ? sanitize_text_field( $data[ 'post' ] ) : '';
        $post_type = $post_id !== '' ? get_post_type( $post_id ) : '';

	    add_action( 'add_meta_boxes', array( $this, 'rex_feed_filter_settings_section' ) );
	    add_action( 'add_meta_boxes', array( $this, 'rex_feed_google_merchant_section' ) );
	    add_action( 'add_meta_boxes', array( $this, 'rex_feed_feed_config_section' ) );
	    add_action( 'add_meta_boxes', array( $this, 'rex_feed_product_settings_section' ) );
	    add_action( 'add_meta_boxes', array( $this, 'rex_feed_product_filters_section' ) );
	    add_action( 'add_meta_boxes', array( $this, 'rex_feed_feed_file_section' ) );
        add_action( 'add_meta_boxes', array( $this, 'rex_feed_validation_section' ) );

        // Legacy inline review-request notice — retired in favor of PFM_Review_Request's
        // bottom-right milestone-based card (admin/class-pfm-review-request.php).

        add_action( 'add_meta_boxes', array($this, 'rex_feed_upgrade_notice_section'));
        add_action( 'admin_notices', array( $this, 'rex_feed_feed_filter_settings_warning_popup' ) );
        add_action( 'admin_notices', array( $this, 'rex_feed_background_generation_notice' ) );
        add_action( 'admin_notices', array( $this, 'rex_feed_custom_filter_warnings_notice' ) );
    }


    /**
     * Check if current merchant is google
     */
	private function rex_feed_is_google_merchant() {
		$data     = function_exists( 'rex_feed_get_sanitized_get_post' ) ? rex_feed_get_sanitized_get_post() : [];
		$data     = isset( $data['get'] ) ? $data['get'] : [];
		$feed_id  = isset( $data['post'] ) ? sanitize_text_field( $data['post'] ) : '';
		$merchant = get_post_meta( $feed_id, '_rex_feed_merchant', true ) ?: get_post_meta( $feed_id, 'rex_feed_merchant', true );
		return 'google' === $merchant;
	}


    /**
     * Adding metabox for Filter & Settings button section
     */
    public function rex_feed_filter_settings_section()
    {
        add_meta_box(
            $this->prefix . 'head_btn',
            'Add New Feed',
            array( $this, 'rex_feed_generate_filter_settings_section' ),
            'product-feed',
            'normal',
            'high'
        );
    }


    /**
     * Generates the Add New Feed Heading
     * and Additional Filter & Settings Button
     */
    public function rex_feed_generate_filter_settings_section()
    {
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-filter-settings-body-content.php';
    }


    /**
     * Adding metaboxes for merchant, feed format
     * and feed separator dropdown list section
     * & also feed config table section
     */
    public function rex_feed_feed_config_section()
    {
        add_meta_box(
            $this->prefix . 'conf',
            'Feed Configuration',
            array( $this, 'rex_feed_generate_merchant_dropdown_section' ),
            'product-feed',
            'normal',
            'core'
        );
        add_meta_box(
            $this->prefix . 'progress_bar',
            'Progress Bar',
            array( $this, 'progress_config_cb' ),
            'product-feed',
            'normal',
            'core'
        );

        $feed_id        = get_the_ID();
        $merchant       = get_post_meta( $feed_id, '_rex_feed_merchant', true ) ?: get_post_meta( $feed_id, 'rex_feed_merchant', true );
        $last_validated = get_post_meta( $feed_id, '_rex_feed_last_validated', true );
        $has_validator  = class_exists( 'Rex_Feed_Validator_Factory' ) && Rex_Feed_Validator_Factory::is_supported( $merchant );

        if ( $last_validated && $has_validator ) {
            add_meta_box(
                $this->prefix . 'validation_link',
                __( 'Feed Validation', 'rex-product-feed' ),
                array( $this, 'rex_feed_generate_validation_link' ),
                'product-feed',
                'normal',
                'core'
            );
        }

        add_meta_box(
            $this->prefix . 'config_heading',
            'Configure Feed Attributes and their values',
            array( $this, 'rex_feed_generate_config_table' ),
            'product-feed',
            'normal',
            'core'
        );
    }


    /**
     * Generates the feed merchant, feed format and separator dropdown lists section
     */
    public function rex_feed_generate_merchant_dropdown_section()
    {
        $saved_merchant   = get_post_meta( get_the_ID(), '_rex_feed_merchant', true ) ?: get_post_meta( get_the_ID(), 'rex_feed_merchant', true );
        $file_format      = get_post_meta( get_the_ID(), '_rex_feed_feed_format', true ) ?: get_post_meta( get_the_ID(), 'rex_feed_feed_format', true );

        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-merchant-dropdown-section.php';

        $countries = array(
            'AT' => 'Austria',
            'AU' => 'Australia',
            'CH' => 'Switzerland',
            'DE' => 'Germany',
            'CA' => 'Canada',
            'ES' => 'Spain',
            'FR' => 'France',
            'BE' => 'Belgium',
            'GB' => 'UK',
            'HK' => 'Hong Kong',
            'IE' => 'Ireland',
            'IN' => 'India',
            'IT' => 'Italy',
            'MY' => 'Malaysia',
            'NL' => 'Netherlands',
            'PH' => 'Philippines',
            'PL' => 'Poland',
            'SG' => 'Singapore',
            'US' => 'United States',
        );
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-ebay-seller-sections.php';

        if ( wpfm_pro_compatibility() ) {
            do_action( 'wpfm_merchant_settings_fields', $this->prefix );
        }
    }


    /**
     * Generates the feed config table section
     */
    public function rex_feed_generate_config_table()
    {
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-config-table.php';
    }


    /**
     * Generates the link to the completed feed validation summary.
     *
     * @since 7.4.58
     */
    public function rex_feed_generate_validation_link()
    {
        ?>
        <button
            type="button"
            class="rex-feed-validation-link-button"
            aria-controls="rex_feed_validation"
        >
            <?php esc_html_e( 'Check Feed Validation', 'rex-product-feed' ); ?>
        </button>
        <?php
    }


    /**
     * Adding metaboxes for product settings section
     */
    public function rex_feed_product_settings_section()
    {
        add_meta_box(
            $this->prefix . 'product_settings',
            __('Settings', 'rex-product-feed'),
            array( $this, 'rex_feed_generates_product_settings_section' ),
            'product-feed',
            'normal',
            'core'
        );
    }


    /**
     * Generates the product settings section
     */
    public function rex_feed_generates_product_settings_section()
    {
        $schedules = apply_filters(
            'wpfm_option_schedules', array(
            'no'     => __( 'No Interval', 'rex-product-feed' ),
            'hourly' => __( 'Hourly', 'rex-product-feed' ),
            'daily'  => __( 'Daily', 'rex-product-feed' ),
            'weekly' => __( 'Weekly', 'rex-product-feed' )
        ) );
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-product-settings-section.php';
    }


    /**
     * Adding metaboxes for product filters section
     */
    public function rex_feed_product_filters_section()
    {
        add_meta_box(
            $this->prefix . 'product_filters',
            'Filters',
            array( $this, 'rex_feed_generates_product_filters_section' ),
            'product-feed',
            'normal',
            'core'
        );
    }


    /**
     * Generates the product filters section
     */
    public function rex_feed_generates_product_filters_section()
    {
        $options = array(
            'all'            => __( 'All Published Products', 'rex-product-feed' ),
            'featured'       => __( 'All Featured Products', 'rex-product-feed' ),
            'product_cat'    => __( 'Category Filters', 'rex-product-feed' ),
            'product_tag'    => __( 'Tag Filters', 'rex-product-feed' ),
            'product_brand'  => __( 'Brand Filters', 'rex-product-feed' ),
        );

        if ( wpfm_pro_compatibility() ) {
            $options = apply_filters( 'wpfm_product_filter_options', $options );
        }

        include_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-product-filter-header-section.php';
        // rex-contnet-filter__header end

        include_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-filter-products-dropdown-section.php';

        include_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-filter-description-body.php';

        do_action( 'rex_feed_before_taxonomy_fields', $this->prefix );

        $this->rex_feed_custom_filter_section();

        // rex-content-filter__area end
        $this->rex_feed_product_taxonomies();

        if ( wpfm_pro_compatibility() ) {
            do_action( 'wpfm_product_filter_fields', $this->prefix );
        }

        include_once plugin_dir_path( __FILE__ ) . 'partials/rex-product-feed-save-changes.php';
    }


    /**
     * Generates custom filters in product filter section
     **/
    public function rex_feed_custom_filter_section()
    {
        include_once plugin_dir_path( __FILE__ ) . 'partials/feed-config-metabox-display-filter.php';
    }


    /**
     * Generates product categories and tags in product filter section
     **/
    public function rex_feed_product_taxonomies()
    {
        require plugin_dir_path(__FILE__) . 'partials/loading-spinner.php';
        echo '<div id="rex-feed-product-taxonomies" class="rex-feed-product-taxonomies">';
        echo '<div class="fil">';

        echo '</div>';
        echo '</div>';
    }


    /**
     * Adding metaboxes for feed file section
     */
    public function rex_feed_feed_file_section()
    {
        $feed_url = get_post_meta( get_the_ID(), '_' . $this->prefix . 'xml_file', true ) ?: get_post_meta( get_the_ID(), $this->prefix . 'xml_file', true );

        if ( strlen( $feed_url ) > 0 ) {
            add_meta_box(
                $this->prefix . 'file_link',
                'Feed URL',
                array( $this, 'rex_feed_generate_feed_file_section' ),
                'product-feed',
                'side',
                'core'
            );
        }
    }


    /**
     * Adding metaboxes for settings & filters saving warning popup
     *
     * @since 7.3.1
     */
    public function rex_feed_feed_filter_settings_warning_popup()
    {
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-save-filters-changes-warning-popup.php';
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-save-settings-changes-warning-popup.php';
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-product-popup-pricing.php';
    }


    /**
     * Show an admin notice on the feed edit page when generation is running in background.
     */
    public function rex_feed_background_generation_notice() {
        // Only on the single post edit screen for product-feed
        global $pagenow;
        if ( 'post.php' !== $pagenow ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $feed_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
        if ( ! $feed_id || get_post_type( $feed_id ) !== 'product-feed' ) {
            return;
        }

        $status = get_post_meta( $feed_id, '_rex_feed_status', true ) ?: get_post_meta( $feed_id, 'rex_feed_status', true );

        if ( 'failed' === $status ) {
            $last_error = get_post_meta( $feed_id, '_rex_feed_last_error', true );
            $err_msg    = is_array( $last_error ) && ! empty( $last_error['message'] ) ? $last_error['message'] : '';
            ?>
            <div class="notice notice-error rex-feed-notice">
                <p>
                    <strong><?php esc_html_e( 'Feed Generation Failed', 'rex-product-feed' ); ?></strong>
                    <?php if ( $err_msg ) : ?>
                        &mdash; <?php echo esc_html( $err_msg ); ?>
                    <?php else : ?>
                        &mdash; <?php esc_html_e( 'The previous feed generation encountered an error or timed out. Click "Update" or "Publish" to retry.', 'rex-product-feed' ); ?>
                    <?php endif; ?>
                </p>
            </div>
            <?php
            return;
        }

        if ( 'In queue' !== $status && 'processing' !== $status ) {
            return;
        }

        $current = (int) get_post_meta( $feed_id, '_rex_feed_current_batch', true );
        $total   = (int) get_post_meta( $feed_id, '_rex_feed_total_batches', true );
        $pct     = ( $total > 0 ) ? min( 99, (int) round( ( $current / $total ) * 100 ) ) : 0;

        $status_label = 'In queue' === $status
            ? __( 'Feed generation is queued and will start shortly.', 'rex-product-feed' )
            : sprintf(
                /* translators: 1: percent done 2: current batch 3: total batches */
                __( 'Feed generation is running in the background &mdash; %1$s%% complete (%2$d of %3$d batches). You can leave this page; the feed will finish on its own.', 'rex-product-feed' ),
                $pct,
                $current,
                $total
            );
        ?>
        <div class="notice notice-info rex-feed-notice wpfm-feed-generating-notice">
            <p style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                <span>
                    <strong><?php esc_html_e( 'Feed Generating in Background', 'rex-product-feed' ); ?></strong>
                    &mdash; <?php echo wp_kses_post( $status_label ); ?>
                </span>
                <button type="button" class="button button-secondary wpfm-clear-batch" data-feed-id="<?php echo esc_attr( $feed_id ); ?>">
                    <span><?php esc_html_e( 'Cancel / Clear Batch', 'rex-product-feed' ); ?></span>
                    <i class="fa fa-spinner fa-pulse fa-fw" style="display: none;"></i>
                </button>
            </p>
        </div>
        <?php
    }

    /**
     * Render a warning notice on the feed edit screen when a custom taxonomy filter value matches no term.
     *
     * @since 7.16.5
     *
     * @return void
     */
    public function rex_feed_custom_filter_warnings_notice() {
        global $pagenow;
        if ( 'post.php' !== $pagenow ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $feed_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
        if ( ! $feed_id || 'product-feed' !== get_post_type( $feed_id ) ) {
            return;
        }

        $custom_filter_enabled = get_post_meta( $feed_id, '_rex_feed_custom_filter_option', true );
        if ( 'added' !== $custom_filter_enabled ) {
            return;
        }

        $unmatched = array();
        $saved     = get_post_meta( $feed_id, '_rex_feed_feed_config_filter', true );
        if ( is_array( $saved ) && ! empty( $saved ) && class_exists( 'Rex_Product_Filter' ) ) {
            $unmatched = Rex_Product_Filter::find_unmatched_taxonomy_filters( $saved );
        } else {
            $stored_warnings = get_post_meta( $feed_id, '_rex_feed_custom_filter_warnings', true );
            if ( is_array( $stored_warnings ) ) {
                $unmatched = $stored_warnings;
            }
        }

        if ( empty( $unmatched ) ) {
            return;
        }

        $formatted_items = array();
        foreach ( $unmatched as $entry ) {
            if ( ! is_array( $entry ) || ! isset( $entry['value'], $entry['taxonomy'] ) ) {
                continue;
            }
            $formatted_items[] = sprintf(
                '"%1$s" (%2$s)',
                sanitize_text_field( (string) $entry['value'] ),
                sanitize_key( (string) $entry['taxonomy'] )
            );
        }

        if ( empty( $formatted_items ) ) {
            return;
        }
        ?>
        <div class="notice notice-warning rex-feed-notice">
            <p>
                <strong><?php esc_html_e( 'Custom Filter Warning:', 'rex-product-feed' ); ?></strong>
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: %s: comma-separated list of unmatched term values and taxonomies */
                        __( 'The following Custom Filter values did not match any existing term: %s. Please check the term name, slug, or ID in Product Filter > Custom Filter.', 'rex-product-feed' ),
                        implode( ', ', $formatted_items )
                    )
                );
                ?>
            </p>
        </div>
        <?php
    }


    /**
     * Generates the feed file section
     */
    public function rex_feed_generate_feed_file_section()
    {
        $feed_url = get_post_meta( get_the_ID(), '_' . $this->prefix . 'xml_file', true ) ?: get_post_meta( get_the_ID(), $this->prefix . 'xml_file', true );
        $feed_url = esc_url( $feed_url );

        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-feed-file-section-content.php';
    }


    /**
     * Helper function to decide if review request
     * metabox needs to be generated.
     **/
    private function rex_feed_trigger_based_review_helper()
    {
        $show_review_request = get_option( 'rex_feed_review_request' );

        if ( ! empty( $show_review_request ) && isset( $show_review_request[ 'show' ] ) && $show_review_request[ 'show' ] ) {

            if ( isset( $show_review_request[ 'frequency' ] ) ) {
                if ( $show_review_request[ 'frequency' ] == 'immediate' ) {
                    add_action( 'admin_notices', array( $this, 'rex_feed_generate_review_request_section' ) );
                }
                elseif ( $show_review_request[ 'frequency' ] == 'one_week' ) {
                    $last_shown_date = $show_review_request[ 'time' ];
                    $current_date    = time();
                    $current_date    = new DateTime( date( 'Y-m-d', $current_date ) );
                    $last_shown_date = new DateTime( date( 'Y-m-d', $last_shown_date ) );
                    $date_diff       = $last_shown_date->diff( $current_date );

                    if ( $date_diff->d > 7 ) {
                        add_action( 'admin_notices', array( $this, 'rex_feed_generate_review_request_section' ) );
                    }
                }
            }
        }
    }


    /**
     * Generates body contents for trigger based review request section
     **/
    public function rex_feed_generate_review_request_section()
    {
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-review-request-body-content.php';
    }

    /**
     * Adding metaboxe for google merchant section
     */
    public function rex_feed_google_merchant_section() {
        add_meta_box(
            $this->prefix . 'google_merchant',
            esc_html__( 'Send to Google Merchant', 'rex-product-feed' ),
            array( $this, 'rex_feed_generate_google_merchant_section' ),
            'product-feed',
            'normal',
            'core'
        );
    }

    /**
     * Generates google merchant section
     **/
    public function rex_feed_generate_google_merchant_section()
    {
        echo '<h2>' . esc_attr__( 'Send to Google Merchant', 'rex-product-feed' ) . '</h2>';

        $schedules = array(
            'monthly' => __( 'Monthly', 'rex-product-feed' ),
            'weekly'  => __( 'Weekly', 'rex-product-feed' ),
            'hourly'  => __( 'Hourly', 'rex-product-feed' ),
        );

        $month_array = range( 1, 31 );
        array_unshift( $month_array, "" );
        unset( $month_array[ 0 ] );

        $weeks = array(
            'monday'    => 'Monday',
            'tuesday'   => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday'  => 'Thursday',
            'friday'    => 'Friday',
            'saturday'  => 'Saturday',
            'sunday'    => 'Sunday',
        );

        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-google-merchant.php';

    }


    /**
     * Adding metaboxe for upgrade notice for pro section
     */
    public function rex_feed_upgrade_notice_section()
    {
        add_meta_box(
            $this->prefix . 'upgrade_notice',
            esc_html__( 'Upgrade Notice', 'rex-product-feed' ),
            array( $this, 'rex_feed_generate_upgrade_notice_section' ),
            'product-feed',
            'side',
            'core'
        );
    }

    /**
     * Generates upgrade notice for pro section
     **/
    public function rex_feed_generate_upgrade_notice_section()
    {
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-upgrade-to-pro-notice-section.php';
    }

    //  ==================================================

    /**
     * Adding metabox for feed validation section.
     *
     * @since 7.4.58
     */
    public function rex_feed_validation_section()
    {
        // Only show on existing feeds (not new)
        $data    = function_exists( 'rex_feed_get_sanitized_get_post' ) ? rex_feed_get_sanitized_get_post() : [];
        $data    = isset( $data['get'] ) ? $data['get'] : [];
        $post_id = isset( $data['post'] ) ? absint( $data['post'] ) : 0;

        if ( $post_id > 0 && get_post_type( $post_id ) === 'product-feed' ) {
            add_meta_box(
                $this->prefix . 'validation',
                __( 'Feed Validation', 'rex-product-feed' ),
                array( $this, 'rex_feed_generate_validation_section' ),
                'product-feed',
                'normal',
                'core'
            );
        }
    }

    /**
     * Generates feed validation section.
     *
     * @since 7.4.58
     */
    public function rex_feed_generate_validation_section()
    {
        require_once plugin_dir_path( __FILE__ ) . 'partials/rex-feed-validation-results.php';
    }

    //  ==================================================

    /**
     * Display Feed Config Metabox.
     *
     * @return void
     * @author RexTheme
     **/
    public function progress_config_cb()
    {

        echo '<div id="rex-feed-progress" class="rex-feed-progress">';
        require_once plugin_dir_path( __FILE__ ) . 'partials/progress-bar.php';
        echo '</div>';
    }
}
