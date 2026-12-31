<?php
/**
 * Abstract Rex Product Feed Generator
 *
 * An abstract class definition that includes functions used for generating xml feed.
 *
 * @link       https://rextheme.com
 * @since      1.0.0
 * The XML Feed Generator.
 *
 * This is used to generate xml feed based on given settings.
 *
 * @since      1.0.0
 * @package    Rex_Product_Feed_Abstract_Generator
 * @author     RexTheme <info@rextheme.com>
 */

defined( 'ABSPATH' ) || exit;

abstract class Rex_Product_Feed_Abstract_Generator
{

    /**
     * The feed Merchant.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator $merchant Contains merchant name of the feed.
     */
    public $merchant;
    /**
     * The feed rules containing all attributes and their value mappings for the feed.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator $feed_config Contains attributes and value mappings for the feed.
     */
    public $feed_config;
    /**
     * Append variation
     * product name
     *
     * @since    3.2
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $append_variation
     */
    public $append_variation;
    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $aelia_currency
     */
    public $aelia_currency;


    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $curcy_currency
     */
    public $curcy_currency;

    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $wmc_currency
     */
    public $wmc_currency;
    /**
     * @var $analytics
     */
    public $analytics;
    /**
     * @var $analytics_params
     */
    public $analytics_params = [];
    public $wcml_currency;
    public $wcml;
    public $product_meta_keys;
    public $product_condition;

    /**
     * The Product/Feed Config.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator    config    Feed config.
     */
    protected $config;
    /**
     * The Product/Feed ID.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator    id    Feed id.
     */
    protected $id;
    /**
     * Feed Title.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator    title    Feed title
     */
    protected $title;
    /**
     * Feed Description.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator    desc    Feed description.
     */
    protected $desc;
    /**
     * Feed Link.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator    link    Feed link.
     */
    protected $link;
    /**
     * The feed format.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator $feed_format Contains format of the feed.
     */
    protected $feed_format;
    /**
     * The feed filter rules containing all condition and values for the feed.
     *
     * @since    1.1.10
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator $feed_filters Contains condition and value for the feed.
     */
    protected $feed_filters;
    /**
     * The Product Query args to retrieve specific products for making the Feed.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator $products_args Contains products query args for feed.
     */
    protected $products_args;
    /**
     * Array contains all products.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator $products Contains all products to make feed.
     */
    protected $products;
    /**
     * Array contains all variable products for creating feed with variations.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator $products Contains all products to make feed.
     */
    protected $variable_products;
    /**
     * Array contains all variable products for creating feed with variations.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Rex_Product_Feed_Abstract_Generator $products Contains all products to make feed.
     */
    protected $grouped_products;
    /**
     * The Feed.
     * @since    1.0.0
     * @access   protected
     * @var Rex_Product_Feed_Abstract_Generator $feed Feed as text.
     */
    protected $feed;
    /**
     * Allowed Product
     *
     * @since    1.1.10
     * @access   private
     * @var      bool $allowed
     */
    protected $allowed;
    /**
     * Product Filter Condition
     *
     * @since    1.1.10
     * @access   private
     * @var      bool $allowed
     */
    protected $product_filter_condition;
    /**
     * Post per page
     *
     * @since    1.0.0
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $posts_per_page
     */
    protected $posts_per_page;
    /**
     * Product Scope
     *
     * @since    1.1.10
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $product_scope
     */
    protected $product_scope;
    /**
     * Product Offset
     *
     * @since    1.3.0
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $offset
     */
    protected $offset;
    /**
     * Product Current Batch
     *
     * @since    1.3.0
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $batch
     */
    protected $batch;
    /**
     * Product Total Batch
     *
     * @since    1.3.0
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $tbatch
     */
    protected $tbatch;
    /**
     * Bypass functionality from child
     *
     * @since    2.0.0
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $bypass
     */
    protected $bypass;
    /**
     * Variable Product include/exclude
     *
     * @since    2.0.1
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $variable_product
     */
    protected $variable_product;
    /**
     * Product variations include/exclude
     *
     * @since    2.0.1
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $variations
     */
    protected $variations;

    /**
     * Default variation include/exclude
     *
     * @var      Rex_Product_Feed_Abstract_Generator $default_variation
     */
    protected $default_variation;

    /**
     * Default variation include/exclude
     *
     * @var      Rex_Product_Feed_Abstract_Generator $highest_variation
     */
    protected $highest_variation;


    /**
     * Default variation include/exclude
     *
     * @var      Rex_Product_Feed_Abstract_Generator $cheapest_variation
     */
    protected $cheapest_variation;

    /**
     * First variation include/exclude
     *
     * @var      Rex_Product_Feed_Abstract_Generator $first_variation
     */
    protected $first_variation;

    /**
     * Last variation include/exclude
     *
     * @var      Rex_Product_Feed_Abstract_Generator $last_variation
     */
    protected $last_variation;

    /**
     * parent product include/exclude
     *
     * @since    2.0.3
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $parent_product
     */
    protected $parent_product;
    /**
     * wpml enable
     *
     * @since    2.2.2
     * @access   private
     * @var      Rex_Product_Feed_Abstract_Generator $wpml_language
     */
    public $wpml_language;
    /**
     * enable logging
     *
     * @var Rex_Product_Feed_Abstract_Generator $is_logging_enabled
     */
    protected $is_logging_enabled;
    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $exclude_hidden_products
     */
    protected $exclude_hidden_products;
    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $exclude_simple_products
     */
    protected $exclude_simple_products;
    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $rex_feed_skip_product
     */
    protected $rex_feed_skip_product;
    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $rex_feed_skip_row
     */
    protected $rex_feed_skip_row;
    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $feed_separator
     */
    protected $feed_separator;
    /**
     *
     * @var Rex_Product_Feed_Abstract_Generator $include_out_of_stock
     */
    protected $include_out_of_stock;

    protected $include_zero_priced;

    /**
     * Cache for resolved target variation IDs per parent product ID.
     *
     * @var array
     * @since 7.4.82
     */
    protected $target_variation_cache = [];

    /**
     * Cache for variation eligibility results by variation product ID.
     *
     * @var array
     * @since 7.4.82
     */
    protected $variation_eligibility_cache = [];

    protected $feed_string_footer = '';

    protected $item_wrapper = '';

    public $feed_rules;

    protected $custom_filter_option;

    protected $custom_filter_var_exclude = false;

    /**
     * Variable to store country to retrieve
     * shipping and tax related values
     * @since 7.2.9
     * @var $feed_country
     */
    protected $feed_country;

    /**
     * Variable to store wrapper value for custom xml feed
     * @since 7.2.18
     * @var $custom_wrapper
     */
    protected $custom_wrapper;

    /**
     * Variable to store items wrapper value for custom xml feed
     * @since 7.2.18
     * @var $custom_items_wrapper
     */
    protected $custom_items_wrapper;

    /**
     * Variable to store wrapper element value for custom xml feed
     * @since 7.2.18
     * @var $custom_wrapper_el
     */
    protected $custom_wrapper_el;

    /**
     * Variable to store custom
     * xml file header option to exclude/include
     * @since 7.2.19
     * @var $custom_xml_header
     */
    protected $custom_xml_header;

    /**
     * Variable to store country to retrieve
     * shipping and tax related values
     * @since 7.2.9
     * @var $feed_zip_code
     */
    protected $feed_zip_code;

    /**
     * Variable to store
     * company name for yandex xml feed
     * @since 7.2.21
     * @var $yandex_company_name
     */
    protected $yandex_company_name;

    /**
     * Variable to store option to
     * include/exclude old price for yandex xml feed
     * @since 7.2.21
     * @var $yandex_company_name
     */
    protected $yandex_old_price;

    /**
     * @var bool
     */
    public $feed_rules_option;

    /**
     * @var array
     */
    public $custom_filter_args;

    /**
     * Hotline firm name
     *
     * @since 7.3.2
     * @var string
     */
    protected $hotline_firm_name;

    /**
     * Hotline firm id
     *
     * @since 7.3.2
     * @var string
     */
    protected $hotline_firm_id;

    /**
     * Hotline exchange rate
     *
     * @since 7.3.2
     * @var string
     */
    protected $hotline_exch_rate;

    /**
     * Polylang taxonomy ids
     *
     * @since 7.4.4
     * @var string
     */
    protected $polylang_taxonomy_ids = [];

    /**
     * Currency by WOOCS
     *
     * @since 7.4.15
     * @var string
     */
    public $woocs_currency = '';

	protected $is_google_content_api = false;

	/**
	 * TranslatePress language
	 *
	 * @since 7.4.20
	 * @var string
	 */
    public $translatepress_language = '';

	/**
	 * Google API Target Country
	 *
	 * @var string $google_api_target_country Target country for Google Content API.
	 *
	 * @since 7.4.25
	 */
	protected $google_api_target_country = '';

	/**
	 * Google API Target Language
	 *
	 * @var string $google_api_target_language Target language for Google Content API.
	 *
	 * @since 7.4.25
	 */
	protected $google_api_target_language = '';

    /**
     * Define the core functionality of the plugin.
     *
     * Set the plugin name and the plugin version that can be used throughout the plugin.
     * Load the dependencies, define the locale, and set the hooks for the admin area and
     * the public-facing side of the site.
     * @param $config
     * @param $bypass
     * @since    1.0.0
     */
    public function __construct( $config, $bypass = false, $product_ids = array() )
    {
        $this->products           = [];
        $this->variable_products  = [];
        $this->grouped_products   = [];
        $this->config             = $config;
        $this->is_logging_enabled = is_wpfm_logging_enabled();
        $this->bypass             = $bypass;
        $this->merchant           = $config[ 'merchant' ] ?? '';
        $this->feed_format        = $config[ 'feed_format' ] ?? '';
        $this->wcml               = function_exists( 'wpfm_is_wcml_active' ) && wpfm_is_wcml_active();

        if ( $this->bypass ) {
            $wc_currency                   = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
            $this->id                      = !empty( $config[ 'info' ][ 'post_id' ] ) ? $config[ 'info' ][ 'post_id' ] : 0;
            $this->title                   = !empty( $config[ 'info' ][ 'title' ] ) ? $config[ 'info' ][ 'title' ] : get_bloginfo();
            $this->desc                    = !empty( $config[ 'info' ][ 'desc' ] ) ? $config[ 'info' ][ 'desc' ] : get_bloginfo();
            $this->batch                   = !empty( $config[ 'info' ][ 'batch' ] ) ? (int)$config[ 'info' ][ 'batch' ] : 1;
            $this->tbatch                  = !empty( $config[ 'info' ][ 'total_batch' ] ) ? (int)$config[ 'info' ][ 'total_batch' ] : 1;
            $this->offset                  = isset( $config[ 'info' ][ 'offset' ] ) ? (int)$config[ 'info' ][ 'offset' ] : -1;
            $this->posts_per_page          = !empty( $config[ 'info' ][ 'per_page' ] ) ? (int)$config[ 'info' ][ 'per_page' ] : 200;
            $this->feed_config             = !empty( $config[ 'feed_config' ] ) ? $config[ 'feed_config' ] : [];
            $this->feed_filters            = !empty( $config[ 'feed_filter' ] ) ? $config[ 'feed_filter' ] : [];
            $this->feed_rules              = !empty( $config[ 'feed_rules' ] ) ? $config[ 'feed_rules' ] : [];
            $this->variations              = !empty( $config[ 'include_variations' ] ) ? $config[ 'include_variations' ] : '';
            $this->default_variation       = !empty( $config[ 'include_default_variation' ] ) ? $config[ 'include_default_variation' ] : '';
            $this->highest_variation       = !empty( $config[ 'include_highest_variation' ] ) ? $config[ 'include_highest_variation' ] : '';
            $this->cheapest_variation      = !empty( $config[ 'include_cheapest_variation' ] ) ? $config[ 'include_cheapest_variation' ] : '';
            $this->first_variation         = !empty( $config[ 'include_first_variation' ] ) ? $config[ 'include_first_variation' ] : '';
            $this->last_variation          = !empty( $config[ 'include_last_variation' ] ) ? $config[ 'include_last_variation' ] : '';
            $this->parent_product          = !empty( $config[ 'parent_product' ] ) ? $config[ 'parent_product' ] : '';
            $this->variable_product        = !empty( $config[ 'variable_product' ] ) ? $config[ 'variable_product' ] : '';
            $this->append_variation        = !empty( $config[ 'append_variations' ] ) ? $config[ 'append_variations' ] : '';
            $this->include_out_of_stock    = !empty( $config[ 'include_out_of_stock' ] ) && $config[ 'include_out_of_stock' ] === 'yes';
            $this->include_zero_priced     = !empty( $config[ 'include_zero_price_products' ] ) && $config[ 'include_zero_price_products' ] === 'yes';
            $this->exclude_hidden_products = !empty( $config[ 'exclude_hidden_products' ] ) ? $config[ 'exclude_hidden_products' ] : '';
            $this->exclude_simple_products = !empty( $config[ 'exclude_simple_products' ] ) ? $config[ 'exclude_simple_products' ] : '';
            $this->feed_separator          = !empty( $config[ 'feed_separator' ] ) ? $config[ 'feed_separator' ] : '';
            $this->rex_feed_skip_product   = !empty( $config[ 'skip_product' ] ) ? $config[ 'skip_product' ] : false;
            $this->rex_feed_skip_row       = !empty( $config[ 'skip_row' ] ) ? $config[ 'skip_row' ] : false;
            $this->wpml_language           = !empty( $config[ 'wpml_language' ] ) ? $config[ 'wpml_language' ] : '';
            $this->wcml_currency           = !empty( $config[ 'wcml_currency' ] ) ? $config[ 'wcml_currency' ] : $wc_currency;
            $this->aelia_currency          = !empty( $config[ 'aelia_currency' ] ) ? $config[ 'aelia_currency' ] : $wc_currency;
            $this->curcy_currency          = !empty( $config[ 'curcy_currency' ] ) ? $config[ 'curcy_currency' ] : $wc_currency;
            $this->wmc_currency            = !empty( $config[ 'wmc_currency' ] ) ? $config[ 'wmc_currency' ] : $wc_currency;
            $this->woocs_currency          = !empty( $config[ 'woocs_currency' ] ) ? $config[ 'woocs_currency' ] : $wc_currency;
            $this->analytics               = !empty( $config[ 'analytics' ] ) && ( 'yes' === $config[ 'analytics' ] || 'on' === $config[ 'analytics' ] );
            $this->analytics_params        = !empty( $config[ 'analytics_params' ] ) ? $config[ 'analytics_params' ] : '';
            $this->product_condition       = !empty( $config[ 'product_condition' ] ) ? $config[ 'product_condition' ] : '';
            $this->feed_country            = !empty( $config[ 'feed_country' ] ) ? $config[ 'feed_country' ] : '';
            $this->custom_wrapper          = !empty( $config[ 'custom_wrapper' ] ) ? $config[ 'custom_wrapper' ] : '';
            $this->custom_wrapper_el       = !empty( $config[ 'custom_wrapper_el' ] ) ? $config[ 'custom_wrapper_el' ] : '';
            $this->custom_items_wrapper    = !empty( $config[ 'custom_items_wrapper' ] ) ? $config[ 'custom_items_wrapper' ] : '';
            $this->feed_zip_code           = !empty( $config[ 'feed_zip_code' ] ) ? $config[ 'feed_zip_code' ] : '';
            $this->custom_xml_header       = !empty( $config[ 'custom_xml_header' ] ) ? $config[ 'custom_xml_header' ] : '';
            $this->yandex_company_name     = !empty( $config[ 'yandex_company_name' ] ) ? $config[ 'yandex_company_name' ] : '';
            $this->yandex_old_price        = !empty( $config[ 'yandex_old_price' ] ) ? $config[ 'yandex_old_price' ] : '';
            $this->hotline_firm_id         = !empty( $config[ 'hotline_firm_id' ] ) ? $config[ 'hotline_firm_id' ] : '';
            $this->hotline_firm_name       = !empty( $config[ 'hotline_firm_name' ] ) ? $config[ 'hotline_firm_name' ] : '';
            $this->hotline_exch_rate       = !empty( $config[ 'hotline_exch_rate' ] ) ? $config[ 'hotline_exch_rate' ] : '';
            $this->is_google_content_api   = !empty( $config[ 'is_google_content_api' ] ) ? $config[ 'is_google_content_api' ] : false;
            $this->google_api_target_country = get_post_meta( $this->id, '_rex_feed_google_target_country', true ) ?: 'US';
            $this->google_api_target_language = get_post_meta( $this->id, '_rex_feed_google_target_language', true ) ?: 'en';
	        $this->translatepress_language = !empty( $config[ 'translatepress_language' ] ) ? $config[ 'translatepress_language' ] : '';
	        $this->link                    = esc_url( home_url( '/' ) );

            if ( isset( $config[ 'custom_filter_option' ] ) && 'added' === $config[ 'custom_filter_option' ] ) {
                $this->custom_filter_option = true;
            }
            else {
                $this->custom_filter_option = false;
            }

            if ( isset( $config[ 'feed_rules_button' ] ) && 'added' === $config[ 'feed_rules_button' ] ) {
                $this->feed_rules_option = true;
            }
            else {
                $this->feed_rules_option = false;
            }

            $this->prepare_products_args( $config[ 'info' ] );
        }
        else {
            $this->setup_feed_data( $config[ 'info' ] );
            $this->setup_feed_configs( $config[ 'feed_config' ] );
            $this->setup_feed_meta( $config[ 'feed_config' ] );
            $this->setup_feed_filter_rules( $config[ 'feed_config' ] );
            if( 1 === $this->batch ) {
                $this->save_feed_meta( $config[ 'feed_config' ] );
            }
            $this->prepare_products_args( $config[ 'products' ] );
        }

        $this->setup_products();

        /**
         * log for feed
         */
        if ( $this->is_logging_enabled ) {
            $log = wc_get_logger();
            if ( $this->bypass ) {
                if ( $this->batch === 1 ) {
                    $log->info( __( 'Start feed processing job by cron', 'rex-product-feed' ), array( 'source' => 'WPFM', ) );
                    $log->info( 'Feed ID: ' . $config[ 'info' ][ 'post_id' ], array( 'source' => 'WPFM', ) );
                    $log->info( 'Feed Name: ' . $config[ 'info' ][ 'title' ], array( 'source' => 'WPFM', ) );
                    $log->info( 'Merchant Type: ' . $this->merchant, array( 'source' => 'WPFM', ) );
                }
                $log->info( 'Current Batch: ' . $this->batch, array( 'source' => 'WPFM', ) );
                $log->info( 'Total Batches: ' . $this->tbatch, array( 'source' => 'WPFM', ) );
            }
            else {
                if ( $this->batch === 1 ) {
                    $log->info( __( 'Start feed processing job.', 'rex-product-feed' ), array( 'source' => 'WPFM', ) );
                    $log->info( 'Feed ID: ' . $config[ 'info' ][ 'post_id' ], array( 'source' => 'WPFM', ) );
                    $log->info( 'Feed Name: ' . $config[ 'info' ][ 'title' ], array( 'source' => 'WPFM', ) );
                    $log->info( 'Merchant Type: ' . $this->merchant, array( 'source' => 'WPFM', ) );
                }
                $log->info( 'Current Batch: ' . $this->batch, array( 'source' => 'WPFM', ) );
                $log->info( 'Total Batches: ' . $this->tbatch, array( 'source' => 'WPFM', ) );
            }
        }

        if ( $this->tbatch == $this->batch ) {
            $wp_date_format = 'F j, Y';
            $wp_time_format = 'g:i a';
            update_post_meta( $this->id, 'updated', current_time( $wp_date_format . ' ' . $wp_time_format ) );
        }
    }

    /**
     * Get the feed ID.
     * @return int Feed ID.
     * @since 7.4.77
     */
    public function get_id() {
        return $this->id;
    }

    /**
     * Prepare the Products Query args for retrieving  products.
     * @param $args
     */
    protected function prepare_products_args( $args )
    {
        $this->product_scope = $args[ 'products_scope' ];
        $post_types          = [ 'product' ];

        /**
         * Apply filters to fetch variation products for a feed.
         *
         * This method applies the 'rexfeed_fetch_variation_products' filter hook to allow customization
         * of the list of variation products fetched for the feed based on specific conditions.
         * Includes support for all variation filters: all variations, default, highest, and cheapest.
         *
         * @param bool $fetch_variations Whether to fetch variation products for the feed.
         * @param int $feed_id The ID of the feed being processed.
         * @return bool The filtered value determining whether to fetch variation products.
         *
         * @since 7.4.5
         */
        $should_fetch_variations = $this->variations || $this->default_variation || $this->highest_variation || $this->cheapest_variation || $this->first_variation || $this->last_variation;
        if ( apply_filters( 'rexfeed_fetch_variation_products', $should_fetch_variations, $this->id ) && 'skroutz' !== $this->merchant ) {
            $post_types[] = 'product_variation';
        }

        if ( $this->custom_filter_option ) {
            $valid_filters = Rex_Product_Feed_Data_Handle::filter_valid_custom_filters( is_array( $this->feed_filters ) ? $this->feed_filters : array() );
            foreach ( $valid_filters as $filters ) {
                foreach ( $filters as $filter_key => $filter ) {
                    // Skip the 'cfo' key as it's not a filter condition.
                    if ( 'cfo' === $filter_key || ! is_numeric( $filter_key ) ) {
                        continue;
                    }

                    // Ensure $filter is an array and has the required keys.
                    if ( is_array( $filter ) && isset( $filter['if'] ) ) {
                        $if = $filter['if'];

                        if ( 'product_cats' === $if || 'product_tags' === $if || 'product_brands' === $if ) {
                            unset( $post_types[1] );
                            $this->custom_filter_var_exclude = true;
                            break 2; // Break out of both loops since we found what we're looking for.
                        }
                    }
                }
            }
        }

        $post_status = array( 'publish' );

        $wpfm_allow_private_products = get_option( 'wpfm_allow_private', 'no' );
        if ( $wpfm_allow_private_products === 'yes' ) {
            $post_status[] = 'private';
        }

        $this->products_args = array(
            'post_type'              => $post_types,
            'fields'                 => 'ids',
            'post_status'            => $post_status,
            'posts_per_page'         => $this->posts_per_page,
            'offset'                 => $this->offset,
            'orderby'                => 'ID',
            'order'                  => 'ASC',
            'post__in'               => array(),
            'post__not_in'           => get_option( 'rex_feed_abandoned_child_list', [] ),
            'update_post_term_cache' => true,
            'update_post_meta_cache' => true,
            'cache_results'          => false,
            'suppress_filters'       => false,
        );

        if (
            $args['products_scope'] === 'product_cat' ||
            $args['products_scope'] === 'product_tag' ||
            $args['products_scope'] === 'product_brand'
        ) {
            // Map scope to corresponding argument key
            if ( $args['products_scope'] === 'product_tag' ) {
                $terms_key = 'tags';
            } else if($args['products_scope'] === 'product_cat' ){
                $terms_key = 'cats';
            } else if ( $args['products_scope'] === 'product_brand' ) {
                $terms_key = 'brands';
            }

            $this->products_args['post_type'] = array( 'product' );
            if ( isset( $args[ $terms_key ] ) && is_array( $args[ $terms_key ] ) ) {
                $this->products_args['tax_query'][] = array(
                    'taxonomy' => $args['products_scope'],
                    'field'    => 'slug',
                    'terms'    => $args[ $terms_key ],
                );

                $this->products_args['tax_query']['relation'] = 'OR';

                if ( $this->batch === 1 ) {
                    wp_set_object_terms( $this->id, $args[ $terms_key ], $args['products_scope'] );
                }
            }

            // Free tier: restrict taxonomy filters to the store's initial 200 products.
            if ( ! apply_filters( 'wpfm_is_premium', false ) ) {
                $initial_product_ids = function_exists( 'wpfm_get_free_tier_initial_product_ids' )
                    ? wpfm_get_free_tier_initial_product_ids()
                    : array();

                if ( ! empty( $this->products_args['post__in'] ) ) {
                    $intersection                    = array_values( array_intersect( $this->products_args['post__in'], $initial_product_ids ) );
                    $this->products_args['post__in'] = ! empty( $intersection ) ? $intersection : array( 0 );
                } else {
                    $this->products_args['post__in'] = ! empty( $initial_product_ids ) ? $initial_product_ids : array( 0 );
                }
            }
        }


        if ( $args[ 'products_scope' ] === 'product_filter' ) {

            $ids = get_post_meta( $this->id, '_rex_feed_product_filter_ids', true ) ?: get_post_meta( $this->id, 'rex_feed_product_filter_ids', true );

            if ( !$this->product_filter_condition ) {
                $condition     = get_post_meta( $this->id, '_rex_feed_product_condition' ) ?: get_post_meta( $this->id, 'rex_feed_product_condition' );
                $condition_str = implode( '', $condition );

                if ( is_array( $ids ) && !empty( $ids ) ) {
                    if ( $condition_str == 'inc' ) {
                        $this->products_args[ 'post__in' ] =  array_merge( $ids, $this->products_args[ 'post__in' ] );
                    }
                    else {
                        $this->products_args[ 'post__not_in' ] = array_merge( $ids, $this->products_args[ 'post__not_in' ] );
                    }
                }

            }
            else {

                if ( isset( $args[ 'data' ] ) && is_array( $args[ 'data' ] ) && !empty( $args[ 'data' ] ) ) {
                    if ( $this->product_filter_condition == 'inc' ) {

                        $this->products_args[ 'post__in' ] = array_merge( $args[ 'data' ], $this->products_args[ 'post__in' ] );
                    }
                    else {
                        $this->products_args[ 'post__not_in' ] = array_merge( $args[ 'data' ], $this->products_args[ 'post__not_in' ] );
                    }
                }
                else {
                    if ( is_array( $ids ) && !empty( $ids ) ) {
                        if ( $this->product_filter_condition == 'inc' ) {

                            $this->products_args[ 'post__in' ] =  array_merge( $ids, $this->products_args[ 'post__in' ] );
                        }
                        else {
                            $this->products_args[ 'post__not_in' ] = array_merge( $ids, $this->products_args[ 'post__not_in' ] );
                        }
                    }
                }
            }
        }

        if ( $args[ 'products_scope' ] === 'featured' ) {
            $this->products_args[ 'tax_query' ][] = array(
                'taxonomy' => 'product_visibility',
                'field'    => 'name',
                'terms'    => 'featured',
                'operator' => 'IN',
            );
        }

        $validation_disabled = 'yes' === get_post_meta( $this->id, '_rex_feed_validation_disabled', true );
        $exclude_errors      = get_post_meta( $this->id, '_rex_feed_exclude_error_products', true );

        if ( ! $validation_disabled && 'yes' === $exclude_errors ) {
            $error_product_ids = get_post_meta( $this->id, '_rex_feed_validation_error_product_ids', true );

            // Backfill feeds validated before the complete error-product index existed.
            if ( ! is_array( $error_product_ids ) ) {
                $validation_results = get_post_meta( $this->id, '_rex_feed_validation_results', true );
                $error_product_ids  = array();

                foreach ( (array) $validation_results as $validation_issue ) {
                    if ( 'error' !== ( $validation_issue['severity'] ?? '' ) ) {
                        continue;
                    }

                    $error_product_id = absint( $validation_issue['product_id'] ?? 0 );
                    if ( $error_product_id ) {
                        $error_product_ids[] = $error_product_id;
                    }
                }
            }

            $error_product_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $error_product_ids ) ) ) );

            if ( ! empty( $error_product_ids ) && ! empty( $this->products_args['post__in'] ) ) {
                $included_product_ids = array_values( array_diff( $this->products_args['post__in'], $error_product_ids ) );
                $this->products_args['post__in'] = ! empty( $included_product_ids ) ? $included_product_ids : array( 0 );
            }

            $this->products_args['post__not_in'] = array_values(
                array_unique(
                    array_merge(
                        (array) ( $this->products_args['post__not_in'] ?? array() ),
                        $error_product_ids
                    )
                )
            );
        }
    }

    /**
     * Setup the Feed Related info
     * @param $info
     */
    protected function setup_feed_data( $info )
    {

        $this->tbatch         = isset( $info[ 'total_batch' ] ) ? (int) $info[ 'total_batch' ] : 1;
        $this->posts_per_page = isset( $info[ 'per_batch' ] ) ? $info[ 'per_batch' ] : 0;
        $this->id             = isset( $info[ 'post_id' ] ) ? $info[ 'post_id' ] : 0;
        $this->title          = isset( $info[ 'title' ] ) && '' !== $info[ 'title' ] ? $info[ 'title' ] : get_bloginfo();
        $this->desc           = isset( $info[ 'desc' ] ) && '' !== $info[ 'desc' ] ? $info[ 'desc' ] : get_bloginfo();
        $this->offset         = isset( $info[ 'offset' ] ) ? $info[ 'offset' ] : -1;
        $this->batch          = isset( $info[ 'batch' ] ) ? (int) $info[ 'batch' ] : 1;
        $this->link           = esc_url( home_url( '/' ) );
    }

    /**
     * Parse feed configuration input string (with optional JSON-encoded fc/ff/fr in $this->config).
     *
     * @since 7.16.4
     *
     * @param string|array $info Raw serialized feed config string or already-parsed array.
     * @return array Parsed feed configuration array.
     * @throws Exception If payload is truncated or contains invalid JSON.
     */
    protected function parse_feed_config_input( $info ): array {
        if ( is_array( $info ) ) {
            return $info;
        }

        $payload                = is_array( $this->config ) ? $this->config : array();
        $payload['feed_config'] = is_string( $info ) ? $info : '';

        $parsed = Rex_Product_Feed_Data_Handle::parse_feed_config_payload( $payload );
        if ( is_wp_error( $parsed ) ) {
            if ( function_exists( 'wc_get_logger' ) ) {
                wc_get_logger()->error(
                    sprintf( 'Feed #%d config parse error: %s', (int) $this->id, $parsed->get_error_message() ),
                    array( 'source' => 'WPFM' )
                );
            }
            throw new Exception( $parsed->get_error_message() );
        }

        return $parsed;
    }

    /**
     * Set up the rules
     *
     * @param string|array $info Serialized feed config string or parsed array.
     * @throws Exception If required product scope is missing or payload parsing fails.
     */
    protected function setup_feed_configs( $info )
    {
        $feed_rules = $this->parse_feed_config_input( $info );
        if ( ! isset( $feed_rules['rex_feed_products'] ) ) {
            $error_message = __( 'Feed configuration is incomplete (missing product scope). Please save and try again.', 'rex-product-feed' );
            if ( function_exists( 'wc_get_logger' ) ) {
                wc_get_logger()->error(
                    sprintf( 'Feed #%d batch %d aborted: missing rex_feed_products in feed_config.', (int) $this->id, (int) $this->batch ),
                    array( 'source' => 'WPFM' )
                );
            }
            throw new Exception( $error_message );
        }

        $this->product_scope = $feed_rules[ 'rex_feed_products' ];

        // Only apply UTM parameters when the merchant has enabled campaign tracking.
        if ( $this->batch === 1 ) {
            if ( isset( $feed_rules[ 'rex_feed_analytics_params_options' ] ) ) {
                update_post_meta( $this->id, '_rex_feed_analytics_params_options', $feed_rules[ 'rex_feed_analytics_params_options' ] );
            }
            if ( !empty( $feed_rules[ 'rex_feed_analytics_params' ] ) ) {
                update_post_meta( $this->id, '_rex_feed_analytics_params', $feed_rules[ 'rex_feed_analytics_params' ] );
            }

            $analytics_enabled = isset( $feed_rules[ 'rex_feed_analytics_params_options' ] )
                ? $feed_rules[ 'rex_feed_analytics_params_options' ]
                : ( get_post_meta( $this->id, '_rex_feed_analytics_params_options', true ) ?: get_post_meta( $this->id, 'rex_feed_analytics_params_options', true ) );

            if ( 'yes' === $analytics_enabled ) {
                $this->analytics_params = \RexTheme\Analytics\Attribution\AttributionResolver::fill_defaults( (int) $this->id, (string) $this->merchant );
            } else {
                $this->analytics_params = [];
            }
        }
        else {
            $analytics_enabled = get_post_meta( $this->id, '_rex_feed_analytics_params_options', true ) ?: get_post_meta( $this->id, 'rex_feed_analytics_params_options', true );
            if ( 'yes' === $analytics_enabled ) {
                $this->analytics_params = get_post_meta( $this->id, '_rex_feed_analytics_params', true ) ?: [];
            } else {
                $this->analytics_params = [];
            }
        }


        if ( !empty( $feed_rules[ 'rex_feed_wcml_currency' ] ) ) {
            $this->wcml_currency = $feed_rules[ 'rex_feed_wcml_currency' ];
        }

        if ( function_exists( 'icl_object_id' ) ) {
            if ( !class_exists( 'Polylang' ) ) {
                $language = get_post_meta( $this->id, '_rex_feed_wpml_language', true ) ?: get_post_meta( $this->id, 'rex_feed_wpml_language', true );
                if ( $language ) {
                    $this->wpml_language = $language;
                }
                else {
                    $this->wpml_language = ICL_LANGUAGE_CODE;
                }

                if ( $this->batch === 1 ) {
                    update_post_meta( $this->id, '_rex_feed_wpml_language', ICL_LANGUAGE_CODE );
                }
            }
        }
        else {
            $this->wpml_language = false;
        }

        if ( wpfm_is_wcml_active() ) {
            $wcml_currency = $feed_rules[ 'rex_feed_wcml_currency' ] ?? '';
            update_post_meta( $this->id, '_rex_feed_wcml_currency', $wcml_currency );
        }

        $this->feed_config = isset( $feed_rules['fc'] ) && is_array( $feed_rules['fc'] )
            ? ( function_exists( 'rex_feed_sanitize_row_keys' ) ? rex_feed_sanitize_row_keys( $feed_rules['fc'] ) : $feed_rules['fc'] )
            : array();

        $result = array_filter($this->feed_config, function ($item) {
            return isset($item['attr'], $item['meta_key']) &&
                $item['attr'] === 'google_product_category' &&
                !empty($item['meta_key']);
        });

        if (!empty($result)) {
            $item = reset($result);
            update_post_meta($this->id, '_rex_feed_google_product_category', $item['meta_key']);
        }

        // save the feed_rules into feed post_meta.
        if ( $this->batch === 1 ) {
            update_post_meta( $this->id, '_rex_feed_feed_config', $this->feed_config);
        }
    }

    /**
     * Setup the rules for filter
     * @param $info
     */
    protected function setup_feed_filter_rules( $info )
    {
        $feed_rules_filters = $this->parse_feed_config_input( $info );

        if ( $this->custom_filter_option ) {
            $raw_filters        = ! empty( $feed_rules_filters['ff'] ) && is_array( $feed_rules_filters['ff'] ) ? $feed_rules_filters['ff'] : array();
            $this->feed_filters = Rex_Product_Feed_Data_Handle::filter_valid_custom_filters( $raw_filters );

            if ( function_exists( 'rex_feed_sanitize_row_keys' ) && is_array( $this->feed_filters ) ) {
                $this->feed_filters = rex_feed_sanitize_row_keys( $this->feed_filters, true );
            }

            // Save the feed_rules_filter into feed post_meta.
            if ( 1 == $this->batch ) {
                update_post_meta( $this->id, '_rex_feed_feed_config_filter', $this->feed_filters );
            }
        }

        if ( $this->feed_rules_option ) {
            $raw_rules        = ! empty( $feed_rules_filters['fr'] ) && is_array( $feed_rules_filters['fr'] ) ? $feed_rules_filters['fr'] : array();
            $this->feed_rules = Rex_Product_Feed_Data_Handle::filter_valid_feed_rules( $raw_rules );

            if ( 1 == $this->batch ) {
                update_post_meta( $this->id, '_rex_feed_feed_config_rules', $this->feed_rules );

                if ( empty( $this->feed_rules ) ) {
                    update_post_meta( $this->id, '_rex_feed_feed_rules_button', 'removed' );
                }
            }
        }
    }

    /**
     * Setup the feed meta values
     *
     * @param $config
     */
    protected function setup_feed_meta( $config )
    {
        $wc_currency  = get_woocommerce_currency();
        $feed_configs = $this->parse_feed_config_input( $config );
	    $include_variable_product    = isset( $feed_configs[ 'rex_feed_variable_product' ] ) ? esc_attr( $feed_configs[ 'rex_feed_variable_product' ] ) : '';
	    $include_variations          = isset( $feed_configs[ 'rex_feed_variations' ] ) ? esc_attr( $feed_configs[ 'rex_feed_variations' ] ) : '';
		$include_default_variation   = isset( $feed_configs[ 'rex_feed_default_variation' ] ) ? esc_attr( $feed_configs[ 'rex_feed_default_variation' ] ) : '';
        $include_highest_variation   = isset( $feed_configs[ 'rex_feed_highest_variation' ] ) ? esc_attr( $feed_configs[ 'rex_feed_highest_variation' ] ) : '';
        $include_cheapest_variation  = isset( $feed_configs[ 'rex_feed_cheapest_variation' ] ) ? esc_attr( $feed_configs[ 'rex_feed_cheapest_variation' ] ) : '';
        $include_first_variation     = isset( $feed_configs[ 'rex_feed_first_variation' ] ) ? esc_attr( $feed_configs[ 'rex_feed_first_variation' ] ) : '';
        $include_last_variation      = isset( $feed_configs[ 'rex_feed_last_variation' ] ) ? esc_attr( $feed_configs[ 'rex_feed_last_variation' ] ) : '';
	    $include_parent              = isset( $feed_configs[ 'rex_feed_parent_product' ] ) ? esc_attr( $feed_configs[ 'rex_feed_parent_product' ] ) : '';
	    $include_variations_name     = isset( $feed_configs[ 'rex_feed_variation_product_name' ] ) ? esc_attr( $feed_configs[ 'rex_feed_variation_product_name' ] ) : '';
	    $exclude_hidden_products     = isset( $feed_configs[ 'rex_feed_hidden_products' ] ) ? esc_attr( $feed_configs[ 'rex_feed_hidden_products' ] ) : '';
	    $exclude_simple_products     = isset( $feed_configs[ 'rex_feed_exclude_simple_products' ] ) ? esc_attr( $feed_configs[ 'rex_feed_exclude_simple_products' ] ) : '';
	    $rex_feed_skip_product       = isset( $feed_configs[ 'rex_feed_skip_product' ] ) ? esc_attr( $feed_configs[ 'rex_feed_skip_product' ] ) : '';
	    $rex_feed_skip_row           = isset( $feed_configs[ 'rex_feed_skip_row' ] ) ? esc_attr( $feed_configs[ 'rex_feed_skip_row' ] ) : '';
	    $include_out_of_stock        = isset( $feed_configs[ 'rex_feed_include_out_of_stock' ] ) ? esc_attr( $feed_configs[ 'rex_feed_include_out_of_stock' ] ) : '';
	    $include_zero_priced         = isset( $feed_configs[ 'rex_feed_include_zero_price_products' ] ) ? esc_attr( $feed_configs[ 'rex_feed_include_zero_price_products' ] ) : '';
	    $this->feed_separator        = isset( $feed_configs[ 'rex_feed_separator' ] ) ? esc_attr( $feed_configs[ 'rex_feed_separator' ] ) : '';
	    $this->aelia_currency        = ! empty( $feed_configs[ 'rex_feed_aelia_currency' ] ) ? esc_attr( $feed_configs[ 'rex_feed_aelia_currency' ] ) : $wc_currency;
        $this->curcy_currency        = ! empty( $feed_configs[ 'rex_feed_curcy_currency' ] ) ? esc_attr( $feed_configs[ 'rex_feed_curcy_currency' ] ) : $wc_currency;
	    $custom_filter_option        = isset( $feed_configs[ 'rex_feed_custom_filter_option_btn' ] ) ? esc_attr( $feed_configs[ 'rex_feed_custom_filter_option_btn' ] ) : 'removed';
	    $this->feed_country          = isset( $feed_configs[ 'rex_feed_feed_country' ] ) ? esc_attr( $feed_configs[ 'rex_feed_feed_country' ] ) : '';
	    $this->custom_wrapper        = isset( $feed_configs[ 'rex_feed_custom_wrapper' ] ) ? esc_attr( $feed_configs[ 'rex_feed_custom_wrapper' ] ) : '';
	    $this->custom_wrapper_el     = isset( $feed_configs[ 'rex_feed_custom_wrapper_el' ] ) ? esc_attr( $feed_configs[ 'rex_feed_custom_wrapper_el' ] ) : '';
	    $this->custom_items_wrapper  = isset( $feed_configs[ 'rex_feed_custom_items_wrapper' ] ) ? esc_attr( $feed_configs[ 'rex_feed_custom_items_wrapper' ] ) : '';
	    $this->feed_zip_code         = isset( $feed_configs[ 'rex_feed_zip_codes' ] ) ? esc_attr( $feed_configs[ 'rex_feed_zip_codes' ] ) : '';
	    $this->custom_xml_header     = isset( $feed_configs[ 'rex_feed_custom_xml_header' ] ) ? esc_attr( $feed_configs[ 'rex_feed_custom_xml_header' ] ) : '';
	    $this->yandex_company_name   = isset( $feed_configs[ 'rex_feed_yandex_company_name' ] ) ? esc_attr( $feed_configs[ 'rex_feed_yandex_company_name' ] ) : '';
	    $this->feed_rules_option     = isset( $feed_configs[ 'rex_feed_feed_rules_button' ] ) ? esc_attr( $feed_configs[ 'rex_feed_feed_rules_button' ] ) : 'removed';
	    $this->yandex_old_price      = isset( $feed_configs[ 'rex_feed_yandex_old_price' ] ) ? esc_attr( $feed_configs[ 'rex_feed_yandex_old_price' ] ) : '';
	    $this->hotline_firm_name     = isset( $feed_configs[ 'rex_feed_hotline_firm_name' ] ) ? esc_attr( $feed_configs[ 'rex_feed_hotline_firm_name' ] ) : '';
	    $this->hotline_firm_id       = isset( $feed_configs[ 'rex_feed_hotline_firm_id' ] ) ? esc_attr( $feed_configs[ 'rex_feed_hotline_firm_id' ] ) : '';
	    $this->hotline_exch_rate     = isset( $feed_configs[ 'rex_feed_hotline_exchange_rate' ] ) ? esc_attr( $feed_configs[ 'rex_feed_hotline_exchange_rate' ] ) : '';
	    $this->wcml_currency         = ! empty( $feed_configs[ 'rex_feed_wcml_currency' ] ) ? esc_html( $feed_configs[ 'rex_feed_wcml_currency' ] ) : $wc_currency;
	    $this->wmc_currency          = ! empty( $feed_configs[ 'rex_feed_wmc_currency' ] ) ? esc_html( $feed_configs[ 'rex_feed_wmc_currency' ] ) : $wc_currency;
	    $this->woocs_currency        = ! empty( $feed_configs[ 'rex_feed_woocs_currency' ] ) ? esc_html( $feed_configs[ 'rex_feed_woocs_currency' ] ) : $wc_currency;
	    $this->is_google_content_api = ! empty( $feed_configs[ 'rex_feed_is_google_content_api' ] ) && 'yes' === $feed_configs[ 'rex_feed_is_google_content_api' ] && 'google' === $this->merchant;
	    $this->yandex_old_price      = 'include' === $this->yandex_old_price;
        $this->translatepress_language = ! empty( $feed_configs[ 'rex_feed_translate_press_language' ] ) ? esc_html( $feed_configs[ 'rex_feed_translate_press_language' ] ) : '';
		$this->google_api_target_country = ! empty( $feed_configs[ 'rex_feed_google_target_country' ] ) ? esc_html( $feed_configs[ 'rex_feed_google_target_country' ] ) : '';
		$this->google_api_target_language = ! empty( $feed_configs[ 'rex_feed_google_target_language' ] ) ? esc_html( $feed_configs[ 'rex_feed_google_target_language' ] ) : '';

        if ( isset( $feed_configs[ 'product_filter_condition' ] ) ) {
            $this->product_filter_condition = $feed_configs[ 'product_filter_condition' ];
        }

        $this->variable_product        = 'yes' === $include_variable_product;
        $this->include_out_of_stock    = 'yes' === $include_out_of_stock;
        $this->variations              = 'yes' === $include_variations;
        $this->default_variation       = 'yes' === $include_default_variation;
        $this->highest_variation       = 'yes' === $include_highest_variation;
        $this->cheapest_variation      = 'yes' === $include_cheapest_variation;
        $this->first_variation         = 'yes' === $include_first_variation;
        $this->last_variation          = 'yes' === $include_last_variation;
        $this->parent_product          = 'yes' === $include_parent;
        $this->append_variation        = 'yes' === $include_variations_name;
        $this->exclude_hidden_products = 'yes' === $exclude_hidden_products;
        $this->exclude_simple_products = 'yes' === $exclude_simple_products;
        $this->rex_feed_skip_product   = 'yes' === $rex_feed_skip_product;
        $this->rex_feed_skip_row       = 'yes' === $rex_feed_skip_row;
        $this->include_zero_priced     = 'yes' === $include_zero_priced;
        $this->custom_filter_option    = 'added' === $custom_filter_option;
        $this->feed_rules_option       = 'added' === $this->feed_rules_option;
    }

    /**
     * Saving feed meta into database
     * @param $config
     */
    protected function save_feed_meta( $config ) {
        if( !$this->bypass ) {
            Rex_Product_Feed_Controller::update_feed_status( $this->id, 'processing', false );
        }

        $feed_configs = $this->parse_feed_config_input( $config );

        // Attribute Configs section STARTS.
        $config_keys = [
            'rex_feed_merchant',
            'rex_feed_feed_format',
            'rex_feed_separator',
            'rex_feed_google_destination',
            'rex_feed_google_target_country',
            'rex_feed_google_target_language',
            'rex_feed_google_schedule',
            'rex_feed_google_schedule_month',
            'rex_feed_google_schedule_week_day',
            'rex_feed_google_schedule_time',
            'rex_feed_ebay_seller_site_id',
            'rex_feed_ebay_seller_country',
            'rex_feed_ebay_seller_currency',
            'rex_feed_custom_wrapper',
            'rex_feed_custom_items_wrapper',
            'rex_feed_custom_wrapper_el',
            'rex_feed_custom_xml_header',
            'rex_feed_yandex_company_name',
            'rex_feed_yandex_old_price',
            'rex_feed_hotline_firm_id',
            'rex_feed_hotline_firm_name',
            'rex_feed_hotline_exchange_rate',
            'rex_feed_woocs_currency',
        ];

        foreach ( $config_keys as $key ) {
            if ( isset( $feed_configs[ $key ] ) ) {
                update_post_meta( $this->id, "_$key", $feed_configs[ $key ] );
            }
        }

        $filter_data = Rex_Product_Feed_Data_Handle::get_filter_drawer_data( $feed_configs );
        if( !empty( $filter_data ) ) {
            Rex_Product_Feed_Data_Handle::save_filter_drawer_data( $this->id, $filter_data );
            if ( 'all' !== $filter_data['rex_feed_products'] ) {
                do_action( 'wpfm_filter_rules_applied' );
            }
        }

        $settings_data = Rex_Product_Feed_Data_Handle::get_settings_drawer_data( $feed_configs );
		if ( 'google' !== $this->merchant ) {
			unset( $settings_data[ 'rex_feed_is_google_content_api' ] );
		}
        if( !empty( $settings_data ) ) {
            Rex_Product_Feed_Data_Handle::save_settings_drawer_data( $this->id, $settings_data );
        }

        /**
         * Fires after saving settings drawer data
         *
         * @param string|int $this->id Feed id.
         * @param array $feed_configs Feed configurations.
         *
         * @since 7.3.1
         */
        do_action( 'rex_feed_after_feed_config_saved', $this->id, $feed_configs );
    }

    /**
     * Get the products to generate feed
     */
    protected function setup_products()
    {
        wpfm_switch_site_lang( $this->wpml_language, $this->wcml_currency );

        if ( isset( $this->products_args[ 'post__in' ] ) && $this->products_args[ 'post__in' ] && $this->product_filter_condition ) {
            update_post_meta( $this->id, '_rex_feed_product_condition', $this->product_filter_condition );
        }

        if ( $this->custom_filter_option ) {
            // Build the clause in this request, never from cache: $wpdb->prepare() swaps every `%`
            // for a per-request placeholder hash, so a clause cached by an earlier request (kept
            // byte-for-byte by Redis/Memcached) matches nothing and the feed comes out empty.
            $this->custom_filter_args = Rex_Product_Filter::get_custom_filter_where_query( $this->feed_filters );
            if ( 1 === (int) $this->batch ) {
                if ( ! empty( $this->custom_filter_args['unmatched_terms'] ) ) {
                    update_post_meta( $this->id, '_rex_feed_custom_filter_warnings', $this->custom_filter_args['unmatched_terms'] );
                } else {
                    delete_post_meta( $this->id, '_rex_feed_custom_filter_warnings' );
                }
            }
            if( $this->tbatch === $this->batch ) {
                // Clear clauses cached by older versions so they cannot linger in an object cache.
                wpfm_purge_cached_data( "rexfeed_custom_filter_query_{$this->id}" );
                wpfm_purge_cached_data( 'shipping_methods' );
            }
            add_filter( 'posts_where', array( $this, 'add_custom_filter_where_query' ) );
            add_filter( 'posts_join', array( $this, 'modify_join_query_for_custom_filter' ) );
        } elseif ( 1 === (int) $this->batch ) {
            delete_post_meta( $this->id, '_rex_feed_custom_filter_warnings' );
        }

        add_filter( 'posts_distinct', array( $this, 'set_distinct' ) );
        add_filter( 'posts_where', array( $this, 'modify_where_query_for_multilingual_support' ) );
        add_filter( 'posts_join', array( $this, 'modify_join_query_for_polylang' ) );
        $result         = new WP_Query( $this->products_args );
        $this->products = $result->posts;
        if ( $this->custom_filter_option ) {
            remove_filter( 'posts_where', array( $this, 'add_custom_filter_where_query' ) );
            remove_filter( 'posts_join', array( $this, 'modify_join_query_for_custom_filter' ) );
        }
        remove_filter( 'posts_distinct', array( $this, 'set_distinct' ) );
        remove_filter( 'posts_where', array( $this, 'modify_where_query_for_multilingual_support' ) );
        remove_filter( 'posts_join', array( $this, 'modify_join_query_for_polylang' ) );

        if ( is_array( $this->products ) ) {
            $this->products = array_unique( $this->products );
            if ( $this->batch === 1 ) {
                update_post_meta( $this->id, '_rex_feed_product_ids', $this->products );
            }
            else {
                $product_ids = get_post_meta( $this->id, '_rex_feed_product_ids', true ) ?: get_post_meta( $this->id, 'rex_feed_product_ids', true );
                if ( $product_ids ) {
                    $prev_product_ids = $product_ids;
                    $product_ids      = array_merge( $prev_product_ids, $this->products );
                    update_post_meta( $this->id, '_rex_feed_product_ids', $product_ids );
                }
                else {
                    update_post_meta( $this->id, '_rex_feed_product_ids', $this->products );
                }
            }
        }
    }

    /**
     * Add custom where query for `Custom Filter` feature
     *
     * @param $where
     * @return mixed|string
     * @since 7.3.0
     */
    public function add_custom_filter_where_query( $where ) {
        if( !empty( $this->custom_filter_args[ 'where' ] ) ) {
            return "{$where} AND ({$this->custom_filter_args[ 'where' ]}) ";
        }
        return $where;
    }

    /**
     * Add custom join query for `Custom Filter` feature
     *
     * @param string $join Join query.
     * @return mixed|string
     *
     * @since 7.3.0
     */
    public function modify_join_query_for_custom_filter( $join ) {
        global $wpdb;
        $term_join = '';
        $meta_join = '';

        if( !empty( $this->custom_filter_args[ 'where' ] ) ) {
            $query = $this->custom_filter_args[ 'where' ];

            // JOINs are rebuilt with the WHERE clause on every request so their aliases always match it.
            if( !empty( $this->custom_filter_args[ 'term_exists' ] ) ) {
                $total_join = preg_match_all('/RexTerm/i', $query);
                if( $total_join ) {
                    for( $i = 1; $i <= $total_join; $i++ ) {
                        $term_join .= " LEFT JOIN {$wpdb->term_relationships} AS RexTerm{$i}";
                        $term_join .= " ON ({$wpdb->posts}.ID = RexTerm{$i}.object_id) ";
                    }
                }
            }

            if( !empty( $this->custom_filter_args[ 'meta_keys' ] ) ) {
                $total_meta = count( $this->custom_filter_args[ 'meta_keys' ] );
                if( $total_meta ) {
	                for( $i = 1; $i <= $total_meta; $i++ ) {
		                $meta_key = $this->custom_filter_args[ 'meta_keys' ][$i-1] ?? null;
                        $meta_join .= " LEFT JOIN {$wpdb->postmeta} AS RexMeta{$i}";
                        $meta_join .= " ON ({$wpdb->posts}.ID = RexMeta{$i}.post_id) ";
						if ( !empty( $meta_key ) ) {
                            $meta_join .= $wpdb->prepare( " AND (RexMeta{$i}.meta_key = %s) ", $meta_key );
						}
                    }
                }
            }
        }

        if( $this->tbatch === $this->batch ) {
            // Clear JOINs cached by older versions so they cannot linger in an object cache.
            wpfm_purge_cached_data( "rexfeed_custom_filter_term_join_$this->id" );
            wpfm_purge_cached_data( "rexfeed_custom_filter_meta_join_$this->id" );
        }

        return $join . $term_join . $meta_join;
    }

    /**
     * Modifies wordpress core query requests to DISTINCT results
     *
     * @param $join
     * @return string
     */
    public function set_distinct()
    {
        return 'DISTINCT';
    }


    /**
     * Customize where query for multilingual compatibility
     *
     * @param $where
     * @return array|mixed|string|string[]
     *
     * @since 7.3.0
     */
    public function modify_where_query_for_multilingual_support( $where ) {
        if( wpfm_is_wpml_active() ) {
            global $sitepress;
            $search  = "language_code = '" . $sitepress->get_default_language() . "'";
            $replace = "language_code = '" . $this->wpml_language . "'";
            $where   = str_replace( $search, $replace, $where );
        }
        if( wpfm_is_polylang_active() && $this->bypass ) {
            $this->polylang_taxonomy_ids = get_the_terms( $this->id, 'language' );
            $this->polylang_taxonomy_ids = is_array( $this->polylang_taxonomy_ids ) && !empty( $this->polylang_taxonomy_ids ) ? array_column( $this->polylang_taxonomy_ids, 'term_id' ) : [];
            $this->polylang_taxonomy_ids = implode( ', ', $this->polylang_taxonomy_ids );
            if ( !empty( $this->polylang_taxonomy_ids ) ) {
                $where .= " AND (RexPLL.term_taxonomy_id IN({$this->polylang_taxonomy_ids})) ";
            }
        }
        return $where;
    }

    /**
     * Modifies WordPress core join statements
     * in order to exclude variations with drafted/deleted parent
     *
     * @param $join
     *
     * @return string
     *
     * @since 7.3.0
     */
    public function modify_join_query_for_polylang( $join )
    {
        global $wpdb;
        if ( wpfm_is_polylang_active() && $this->bypass && !empty( $this->polylang_taxonomy_ids ) ) {
            $join .= " LEFT JOIN {$wpdb->term_relationships} AS RexPLL";
            $join .= " ON ({$wpdb->posts}.ID = RexPLL.object_id)";
            $this->polylang_taxonomy_ids = [];
        }
        return $join;
    }

    /**
     * Formerly wrote `_wpfm_product_in_feed` post meta on every product in the feed.
     *
     * The meta had no readers, and looping over every product in one request
     * exhausted memory on large feeds. Kept as a no-op so subclasses that call it do not fatal.
     *
     * @since 7.12.0
     * @deprecated 7.12.7 No replacement; derive product-to-feed mapping from `_rex_feed_product_ids`.
     *
     * @return void
     */
    protected function write_product_in_feed_meta(): void
    {
        _deprecated_function( __METHOD__, '7.12.7' );
    }

    /**
     * Get product data
     * @param WC_Product $product
     * @param $product_meta_keys
     * @return array
     */
    protected function get_product_data( WC_Product $product, $product_meta_keys )
    {
        $retriever_class = 'Rex_Product_Data_Retriever';
        if ( class_exists( 'Rex_Product_Data_Retriever_Pro' ) ) {
            $retriever_class = 'Rex_Product_Data_Retriever_Pro';
        }
        if ( 'etsy' === $this->merchant ) {
            $retriever_class = 'Etsy_Data_Retriever';
        }

        $data     = new $retriever_class( $product, $this, $product_meta_keys );
        $all_data = $data->get_all_data();

        // TikTok requires condition values to be lowercase (new, refurbished, used)
        if ( 'tiktok' === $this->merchant && !empty( $all_data['condition'] ) ) {
            $all_data['condition'] = strtolower( $all_data['condition'] );
        }

        if ( $this->merchant === 'pinterest' && ( $this->feed_format === 'csv' ) ) {
            return $this->additional_img_link_pinterest( $all_data );
        }

        return $all_data;
    }

    /**
     * Converts all additional image link
     * as one string for pinterest.
     *
     * @param $data
     * @return mixed
     */
    protected function additional_img_link_pinterest( $data )
    {
        $additional_image_link_values = array();
        $additional_image_link_keys   = $this->preg_array_key_exists( '/^additional_image_link_/', $data );

        if ( !empty( $additional_image_link_keys ) ) {

            foreach ( $additional_image_link_keys as $key ) {
                $additional_image_link_values[] = $data[ $key ];
                unset( $data[ $key ] );
            }

            $additional_image_link_str       = implode( ', ', $additional_image_link_values );
            $data[ 'additional_image_link' ] = $additional_image_link_str;

            return $data;
        }
        return $data;
    }

    /**
     * Returns keys of an array with matching pattern.
     *
     * @param $pattern
     * @param $array
     * @return array|false
     */
    protected function preg_array_key_exists( $pattern, $array )
    {
        // extract the keys.
        $keys = array_keys( $array );

        // convert the preg_grep() returned array to int..and return.
        // the ret value of preg_grep() will be an array of values.
        // that match the pattern.
        return preg_grep( $pattern, $keys );
    }

    /**
     * Save the feed as XML file
     *
     * @return string
     * @throws RuntimeException When an XML/RSS batch after the first finds its temp file missing (since 7.16.7).
     */
    protected function save_feed( $format )
    {
        $publish_btn = get_post_meta( $this->id, '_rex_feed_publish_btn', true );

        if( 'rex-bottom-preview-btn' === $publish_btn ) {
            $feed_file_name = "preview-feed-{$this->id}";
            $feed_file_meta_key = '_rex_feed_preview_file';
        }
        else {
            $feed_file_name = "feed-{$this->id}";
            $feed_file_meta_key = '_rex_feed_xml_file';
        }

        $prev_feed_name = $this->get_prev_feed_file_name();

        $path    = wp_upload_dir();
        $baseurl = $path[ 'baseurl' ];
        $path    = $path[ 'basedir' ] . '/rex-feed';

        // make directory if not exist
        if ( !file_exists( $path ) ) {
            wp_mkdir_p( $path );
        }

        if ( $this->batch === $this->tbatch ) {
            if( !$this->bypass ) {
                Rex_Product_Feed_Controller::update_feed_status( $this->id, 'completed', true );
            }
            if ( $this->is_logging_enabled ) {
                $log = wc_get_logger();
                $log->info( __( 'Completed feed generation job.', 'rex-product-feed' ), array( 'source' => 'WPFM', ) );
                $log->info( '**************************************************', array( 'source' => 'WPFM', ) );
            }

            // Clean up stale batch transients from previous runs with more batches
            $old_total = (int) get_post_meta( $this->id, '_wpfm_feed_total_batches', true );
            if ( $old_total > $this->tbatch ) {
                Rex_Feed_Generator_Helper::wpfm_delete_stale_batch_transients( $this->id, $this->tbatch, $old_total );
            }
            update_post_meta( $this->id, '_wpfm_feed_total_batches', $this->tbatch );

            // Trigger validation after feed completion
            do_action( 'rex_feed_after_feed_updated', $this->id );

            /**
             * Fires when the final batch of a feed has been processed.
             *
             * @since 7.12.0
             *
             * @param int $feed_id Feed post ID.
             */
            do_action( 'wpfm_feed_completed', $this->id );
        }

        update_post_meta( $this->id, '_rex_feed_feed_format', $this->feed_format );
        update_post_meta( $this->id, '_rex_feed_separator', $this->feed_separator );

        if ( 'xml' === $format || 'rss' === $format ) {
            $file = trailingslashit( $path ) . "temp-{$feed_file_name}." . $format;

            $this->feed = wpfm_replace_special_char( $this->feed );

            // Start every run from a fresh temp file so a stale, corrupt or unwritable leftover cannot block it.
            if ( 1 === (int) $this->batch && ! $this->reset_feed_file( $file ) ) {
                return 'false';
            }

            if ( 1 === (int) $this->batch ) {
                $this->feed = $this->format_xml_batch_items( (string) $this->feed );

                if ( (int) $this->tbatch > 1 ) {
                    $this->footer_replace();
                    $this->feed = rtrim( (string) $this->feed, "\r\n" ) . "\n";
                }
                $written = file_put_contents( $file, $this->feed, LOCK_EX );
            }
            elseif ( file_exists( $file ) ) {
                $feed    = $this->get_items();
                $written = file_put_contents( $file, $feed, FILE_APPEND | LOCK_EX );
            }
            else {
                // The temp file vanished mid-run (another run or an outside cleanup); a new file here would publish a partial feed.
                $this->log_file_error( 'Temp feed file missing mid-run', $file );
                throw new RuntimeException( sprintf( 'Temp feed file %s went missing at batch %d of %d. The live feed was not changed.', esc_html( basename( $file ) ), (int) $this->batch, (int) $this->tbatch ) );
            }

            if ( false === $written ) {
                return $this->fail_file_write( 'Could not write feed batch to temp file', $file );
            }

            if ( $this->batch === $this->tbatch && file_exists( $file ) && function_exists( 'rename' ) ) {
                // Free tier safety check: ensure XML item count and meta totals never exceed WPFM_FREE_MAX_PRODUCT_LIMIT.
                if ( ! apply_filters( 'wpfm_is_premium', false ) ) {
                    $doc = new DOMDocument();
                    if ( @$doc->load( $file ) ) {
                        $item_tag_name = ( 'marktplaats' === $this->merchant ) ? 'ad' : 'item';
                        $items         = $doc->getElementsByTagName( $item_tag_name );
                        if ( $items->length > WPFM_FREE_MAX_PRODUCT_LIMIT ) {
                            for ( $i = $items->length - 1; $i >= WPFM_FREE_MAX_PRODUCT_LIMIT; $i-- ) {
                                $node = $items->item( $i );
                                if ( $node && $node->parentNode ) {
                                    $node->parentNode->removeChild( $node );
                                }
                            }
                            $doc->save( $file );
                        }
                    }

                    $existing_totals = get_post_meta( $this->id, '_rex_feed_total_products', true );
                    if ( is_array( $existing_totals ) && isset( $existing_totals['total'] ) && $existing_totals['total'] > WPFM_FREE_MAX_PRODUCT_LIMIT ) {
                        $excess = (int) $existing_totals['total'] - WPFM_FREE_MAX_PRODUCT_LIMIT;
                        $existing_totals['total'] = WPFM_FREE_MAX_PRODUCT_LIMIT;
                        if ( isset( $existing_totals['variable'] ) && $existing_totals['variable'] >= $excess ) {
                            $existing_totals['variable'] -= $excess;
                        } elseif ( isset( $existing_totals['simple'] ) && $existing_totals['simple'] >= $excess ) {
                            $existing_totals['simple'] -= $excess;
                        }
                        update_post_meta( $this->id, '_rex_feed_total_products', $existing_totals );
                        update_post_meta( $this->id, '_rex_feed_total_products_for_all_feed', WPFM_FREE_MAX_PRODUCT_LIMIT );
                    }
                }

                if ( function_exists( 'rex_feed_is_valid_xml' ) && rex_feed_is_valid_xml( $file, $this->id, $this->merchant ) ) {
                    $live_file = trailingslashit( $path ) . "{$feed_file_name}.{$format}";
                    if ( ! rename( $file, $live_file ) ) {
                        update_post_meta( $this->id, '_rex_feed_temp_xml_file', "{$baseurl}/rex-feed/temp-{$feed_file_name}.{$format}" );
                        return $this->fail_file_write( 'Could not move validated temp file into place', $file, $live_file );
                    }
                    delete_post_meta( $this->id, '_rex_feed_temp_xml_file' );
                    delete_post_meta( $this->id, 'rex_feed_temp_xml_file' );
                    update_post_meta( $this->id, $feed_file_meta_key,  "{$baseurl}/rex-feed/{$feed_file_name}.{$format}" );

                    if( 'publish' === $publish_btn ) {
                        $this->delete_prev_feed_file( "{$feed_file_name}.{$format}", $prev_feed_name, $path );
                    }
                }
                else {
                    update_post_meta( $this->id, '_rex_feed_temp_xml_file', "{$baseurl}/rex-feed/temp-{$feed_file_name}.{$format}" );
                    return 'false';
                }
            }
            return 'true';
        }
        elseif ( $format === 'text' ) {
            if( $this->feed ) {
                $file = trailingslashit( $path ) . "{$feed_file_name}.txt";

                if( (int) $this->batch === 1 && file_exists( $file ) ) {
                    unlink( $file );
                }

                if ( (int) $this->batch > 1 && file_exists( $file ) ) {
                    // Remove the header row from batches 2+ to avoid duplicate headers
                    $feed_lines = explode( "\n", $this->feed );
                    if ( count( $feed_lines ) > 0 ) {
                        // Remove first line (header)
                        array_shift( $feed_lines );
                        $this->feed = implode( "\n", $feed_lines );
                    }
                }

                if( file_exists( $file ) ) {
                    if( $this->batch === 1 ) {
                        file_put_contents( $file, $this->feed, LOCK_EX );
                    }
                    else {
                        $feed = $this->feed;
                        if( $feed ) {
                            file_put_contents( $file, $feed, FILE_APPEND | LOCK_EX );
                        }
                    }
                }
                else {
                    file_put_contents( $file, $this->feed, LOCK_EX );
                }
            }

            if( $this->batch === $this->tbatch ) {
                if( 'publish' === $publish_btn ) {
                    $this->delete_prev_feed_file( "{$feed_file_name}.txt", $prev_feed_name, $path );
                }
                update_post_meta( $this->id, $feed_file_meta_key, $baseurl . "/rex-feed/{$feed_file_name}.txt" );
            }
            return 'true';
        }
        elseif ( $format === 'tsv' ) {
            $this->feed = iconv( "UTF-8", "Windows-1252//IGNORE", $this->feed );

            $file = trailingslashit( $path ) . "{$feed_file_name}.tsv";

            if ( 1 === (int) $this->batch && ! $this->reset_feed_file( $file ) ) {
                return 'false';
            }

            if ( file_exists( $file ) ) {
                if ( 1 === (int)$this->batch ) {
                    file_put_contents( $file, $this->feed, LOCK_EX );
                }
                else {
                    $feed = $this->feed;
                    $first_element = strtok($feed, "\n");
                    $feed = ltrim(str_replace( $first_element, '', $feed ));

                    if ( $feed ) {
                        file_put_contents( $file, $feed, FILE_APPEND | LOCK_EX );
                    }
                }
            }
            else {
                file_put_contents( $file, $this->feed, LOCK_EX );
            }
            if( $this->batch === $this->tbatch ) {
                if( 'publish' === $publish_btn ) {
                    $this->delete_prev_feed_file( "{$feed_file_name}.{$format}", $prev_feed_name, $path );
                }
                update_post_meta( $this->id, $feed_file_meta_key, $baseurl . "/rex-feed/{$feed_file_name}.tsv" );
            }
            return 'true';
        }
        elseif ( $format === 'csv' ) {
            $file = trailingslashit( $path ) . "{$feed_file_name}.csv";

            if( $this->batch === $this->tbatch ) {
                if( 'publish' === $publish_btn ) {
                    $this->delete_prev_feed_file( "{$feed_file_name}.{$format}", $prev_feed_name, $path );
                }
                update_post_meta( $this->id, $feed_file_meta_key, $baseurl . "/rex-feed/{$feed_file_name}.csv" );
            }

            return wpfm_generate_csv_feed( $this->feed, $file, $this->feed_separator, $this->batch );
        }
        elseif ( $format === 'json' ) {
            $file = trailingslashit( $path ) . "{$feed_file_name}.json";

            if( $this->batch === $this->tbatch ) {
                if( 'publish' === $publish_btn ) {
                    $this->delete_prev_feed_file( "{$feed_file_name}.{$format}", $prev_feed_name, $path );
                }
                update_post_meta( $this->id, $feed_file_meta_key, $baseurl . "/rex-feed/{$feed_file_name}.json" );
            }

            if ( 1 === (int) $this->batch && ! $this->reset_feed_file( $file ) ) {
                return 'false';
            }

            if ( file_exists( $file ) ) {
                if ( $this->batch === 1 ) {
                    file_put_contents( $file, $this->feed, LOCK_EX );
                } else {
                    // For batched JSON, merge arrays with exclusive lock to prevent concurrency race conditions
                    $fp = fopen( $file, 'c+' );
                    if ( $fp ) {
                        if ( flock( $fp, LOCK_EX ) ) {
                            $file_size        = filesize( $file );
                            $existing_content = $file_size > 0 ? fread( $fp, $file_size ) : '';
                            $existing_data    = json_decode( $existing_content, true );
                            $new_data         = json_decode( $this->feed, true );

                            if ( is_array( $existing_data ) && is_array( $new_data ) ) {
                                if ( isset( $existing_data['products'] ) && isset( $new_data['products'] ) ) {
                                    $existing_data['products'] = array_merge( $existing_data['products'], $new_data['products'] );
                                } else {
                                    $existing_data = array_merge( $existing_data, $new_data );
                                }
                                $json_output = json_encode( $existing_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
                                ftruncate( $fp, 0 );
                                rewind( $fp );
                                fwrite( $fp, $json_output );
                            } else {
                                fseek( $fp, 0, SEEK_END );
                                fwrite( $fp, $this->feed );
                            }
                            fflush( $fp );
                            flock( $fp, LOCK_UN );
                        }
                        fclose( $fp );
                    }
                }
            } else {
                file_put_contents( $file, $this->feed, LOCK_EX );
            }
            return 'true';
        }
        else {
            $file = trailingslashit( $path ) . "{$feed_file_name}.xml";
            update_post_meta( $this->id, $feed_file_meta_key, $baseurl . "/rex-feed/{$feed_file_name}.xml" );

            $this->feed = wpfm_replace_special_char( $this->feed );

            if ( file_exists( $file ) ) {
                if ( $this->batch === 1 ) {
                    $this->footer_replace();
                    return file_put_contents( $file, $this->feed, LOCK_EX ) ? 'true' : 'false';
                }
                else {
                    $feed = $this->get_items();

                    if ( $this->merchant === 'google' && $this->feed_string_footer !== '' ) {
                        $request        = wp_remote_get($baseurl .'/rex-feed'.  "/{$feed_file_name}." . $format, array('sslverify' => FALSE));
                        if( is_wp_error( $request ) ) {
                            return 'false';
                        }
                        $file_contents  = wp_remote_retrieve_body( $request );
                        if ( !strpos( $file_contents, $this->item_wrapper ) ) {
                            $feed = '';
                        }
                    }

                    file_put_contents( $file, $feed, FILE_APPEND | LOCK_EX );
                    return 'true';
                }
            }
            else {
                return file_put_contents( $file, $this->feed, LOCK_EX ) ? 'true' : 'false';
            }
        }
    }

    /**
     * Remove an existing feed file so the next write recreates it.
     *
     * Deleting needs permission on the directory only, so this recovers from a
     * file left behind by another user (e.g. root) that PHP cannot write to.
     *
     * @param string $file Absolute file path.
     * @return bool True if the file is gone (or never existed), false if it could not be removed.
     */
    private function reset_feed_file( $file ) {
        if ( ! file_exists( $file ) ) {
            return true;
        }

        wp_delete_file( $file );
        clearstatcache( true, $file );

        if ( file_exists( $file ) ) {
            $this->fail_file_write( 'Could not remove existing feed file', $file );
            return false;
        }
        return true;
    }

    /**
     * Report a feed file write failure.
     *
     * Logs the details. In background (Action Scheduler) runs it also throws, so the
     * scheduler marks the run failed, restores the last valid feed and sends the error
     * email. Synchronous AJAX runs keep the 'false' return value they already expect.
     *
     * @param string $message Error summary.
     * @param string $file    File that could not be written or removed.
     * @param string $target  Optional destination path (for rename failures).
     * @return string Always 'false' when not throwing.
     * @throws RuntimeException When running in the background (bypass) mode.
     */
    private function fail_file_write( $message, $file, $target = '' ) {
        $this->log_file_error( $message, $file, $target );

        if ( $this->bypass ) {
            throw new RuntimeException( sprintf( '%s: %s%s', $message, $file, $target ? " -> {$target}" : '' ) );
        }
        return 'false';
    }

    /**
     * Log a feed file write problem with the path and owner details.
     *
     * @param string $message Error summary.
     * @param string $file    File that could not be written or removed.
     * @param string $target  Optional destination path (for rename failures).
     * @return void
     */
    private function log_file_error( $message, $file, $target = '' ) {
        if ( ! $this->is_logging_enabled ) {
            return;
        }

        $owner = 'unknown';
        if ( file_exists( $file ) ) {
            $owner_id = fileowner( $file );
            $owner    = (string) $owner_id;
            if ( false !== $owner_id && function_exists( 'posix_getpwuid' ) ) {
                $info = posix_getpwuid( $owner_id );
                $owner = ! empty( $info['name'] ) ? $info['name'] : $owner;
            }
        }

        $php_user = function_exists( 'posix_geteuid' ) && function_exists( 'posix_getpwuid' ) ? posix_getpwuid( posix_geteuid() ) : array();
        $php_user = ! empty( $php_user['name'] ) ? $php_user['name'] : 'unknown';

        $log = wc_get_logger();
        $log->error(
            sprintf(
                '%s for feed %d (batch %s): %s%s [file owner: %s, PHP user: %s]',
                $message,
                $this->id,
                $this->batch,
                $file,
                $target ? " -> {$target}" : '',
                $owner,
                $php_user
            ),
            array( 'source' => 'WPFM' )
        );
    }

    /**
     * Resolve the XML item element tag name for the current merchant.
     *
     * Shared between batch 1 DOM formatting and batch 2..N item extraction so
     * every XML merchant uses the same item element name across all batches.
     *
     * @since 7.16.6
     *
     * @param DOMDocument $feed Loaded XML document for the current batch.
     * @return string XML element tag name representing a single feed item.
     */
    protected function get_xml_item_tag_name( DOMDocument $feed ): string {
        $item_merchants = array(
            'google', 'facebook', 'tiktok', 'twitter', 'pinterest', 'ciao', 'daisycon', 'instagram', 'whatsapp', 'liveintent',
            'google_shopping_actions', 'google_express', 'doofinder', 'emarts', 'epoq', 'google_local_products_inventory',
            'google_merchant_promotion', 'google_manufacturer_center', 'bing_image', 'rss', 'criteo', 'adcrowd',
            'google_local_inventory_ads', 'compartner', 'bing', 'openai', 'chatgpt_ads', 'google_css_center', 'temu_seller_center',
            'google_local_products', 'reddit_ads', 'drezzy', 'homedeco', 'fashiola', 'datatrics', 'listupp', 'adform',
            'clubic', 'drm', 'job_board_io', 'kleding', 'shopalike', 'ladenzeile', 'whiskymarketplace', 'lyst',
            'leguide', '123i', 'adtraction', 'webgains', 'incurvy', 'hotline', 'heureka_availability',
        );

        if ( in_array( $this->merchant, $item_merchants, true ) ) {
            return 'item';
        }

        if ( 'ebay_mip' === $this->merchant ) {
            return $feed->getElementsByTagName( 'product' )->length > 0 ? 'product' : 'productVariationGroup';
        }

        if ( 'custom' === $this->merchant ) {
            return ! empty( $this->custom_wrapper ) ? (string) $this->custom_wrapper : 'product';
        }

        $merchant_tag_map = array(
            'ceneo'         => 'o',
            'heureka'       => 'SHOPITEM',
            'zbozi'         => 'SHOPITEM',
            'rakuten'       => 'SHOPITEM',
            'domodi'        => 'SHOPITEM',
            'glami'         => 'SHOPITEM',
            'marktplaats'   => 'ad',
            'gulog_gratis'  => 'ad',
            'trovaprezzi'   => 'Offer',
            'yandex'        => 'offer',
            'rozetka'       => 'offer',
            'admitad'       => 'offer',
            'ibud'          => 'offer',
            'homebook'      => 'offer',
            'mirakl'        => 'offer',
            'DealsForU'     => 'offer',
            'google_review' => 'review',
            'winesearcher'  => 'row',
            'grupo_zap'     => 'Listing',
            'hertie'        => 'Artikel',
            'bloomville'    => 'CourseTemplate',
            'indeed'        => 'job',
            'jobbird'       => 'job',
            'joblift'       => 'job',
            'zap_co_il'     => 'PRODUCT',
        );

        if ( isset( $merchant_tag_map[ $this->merchant ] ) ) {
            return $merchant_tag_map[ $this->merchant ];
        }

        return 'product';
    }

    /**
     * Insert line breaks around each top-level item element in an XML batch via DOM.
     *
     * Keeps multi-tag closing wrappers (e.g. `</channel></rss>`) contiguous so
     * merchant `footer_replace()` implementations continue to match, and never
     * touches text or CDATA inside item elements.
     *
     * @since 7.16.6
     *
     * @param string $xml Raw XML string for the current batch.
     * @return string Formatted XML string with one item per line, or the original XML if parsing fails.
     */
    protected function format_xml_batch_items( string $xml ): string {
        if ( '' === trim( $xml ) ) {
            return $xml;
        }

        $previous_use_errors = libxml_use_internal_errors( true );
        $doc                 = new DOMDocument();
        $loaded              = $doc->loadXML( $xml );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous_use_errors );

        if ( ! $loaded ) {
            return $xml;
        }

        $item_tag_name = $this->get_xml_item_tag_name( $doc );
        $items         = $doc->getElementsByTagName( $item_tag_name );
        $top_items     = array();

        for ( $i = 0; $i < $items->length; $i++ ) {
            $item = $items->item( $i );
            if ( ! $item || ! $item->parentNode ) {
                continue;
            }

            // Skip nested elements that share the item tag name with an ancestor item.
            $ancestor  = $item->parentNode;
            $is_nested = false;
            while ( $ancestor && XML_ELEMENT_NODE === $ancestor->nodeType ) {
                if ( $ancestor->localName === $item->localName ) {
                    $is_nested = true;
                    break;
                }
                $ancestor = $ancestor->parentNode;
            }

            if ( ! $is_nested ) {
                $top_items[] = $item;
            }
        }

        foreach ( $top_items as $item ) {
            $parent = $item->parentNode;
            if ( ! $parent ) {
                continue;
            }

            $prev = $item->previousSibling;
            if ( ! $prev || XML_TEXT_NODE !== $prev->nodeType || "\n" !== substr( (string) $prev->nodeValue, -1 ) ) {
                $parent->insertBefore( $doc->createTextNode( "\n" ), $item );
            }

            $next = $item->nextSibling;
            if ( ! $next || XML_TEXT_NODE !== $next->nodeType || "\n" !== substr( (string) $next->nodeValue, 0, 1 ) ) {
                if ( $next ) {
                    $parent->insertBefore( $doc->createTextNode( "\n" ), $next );
                } else {
                    $parent->appendChild( $doc->createTextNode( "\n" ) );
                }
            }
        }

        $formatted = $doc->saveXML( $doc, LIBXML_NOEMPTYTAG );
        return false !== $formatted ? $formatted : $xml;
    }

    /**
     * Get feed item as string
     *
     * @return string
     */
    public function get_items()
    {

        $previous_use_errors = libxml_use_internal_errors( true );
        $feed                = new DOMDocument();
        $loaded              = '' !== trim( (string) $this->feed ) && $feed->loadXML( (string) $this->feed );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous_use_errors );
        $item_tag_name = $this->get_xml_item_tag_name( $feed );

        $google_merchants = [
            'google', 'facebook', 'tiktok', 'twitter', 'pinterest', 'ciao', 'daisycon', 'instagram', 'whatsapp', 'liveintent',
            'google_shopping_actions', 'google_express', 'doofinder', 'emarts', 'epoq', 'google_local_products_inventory',
            'google_merchant_promotion', 'google_manufacturer_center', 'bing_image', 'rss', 'criteo', 'adcrowd',
            'google_local_inventory_ads', 'compartner', 'bing', 'openai', 'chatgpt_ads', 'google_css_center', 'temu_seller_center',
            'google_local_products', 'reddit_ads'
        ];

        if ( in_array( $this->merchant, $google_merchants ) ) {
            $node = $feed->getElementsByTagName( "item" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper       = '<item>';
                $this->feed_string_footer .= '</channel></rss>';
            }
        }
        elseif ( $this->merchant === 'ebay_mip' ) {
            if ( $feed->getElementsByTagName( "product" ) ) {
                $node = $feed->getElementsByTagName( "product" );
                $this->item_wrapper = '<product>';
            }
            else {
                $node = $feed->getElementsByTagName( "productVariationGroup" );
                $this->item_wrapper = '<productVariationGroup>';
            }
            if ( $this->batch === $this->tbatch ) {
                $this->feed_string_footer .= '</productRequest>';
            }
        }
        elseif ( $this->merchant === 'ceneo' ) {
            $node = $feed->getElementsByTagName( "o" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<o>';
                $this->feed_string_footer .= '</offers>';
            }
        }
        elseif ( $this->merchant === 'heureka'
            || $this->merchant === 'zbozi'
            || $this->merchant === 'rakuten'
            || $this->merchant === 'domodi'
            || $this->merchant === 'glami'
        ) {
            $node = $feed->getElementsByTagName( "SHOPITEM" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<SHOPITEM>';
                $this->feed_string_footer .= '</SHOP>';
            }
        }
        elseif ( $this->merchant === 'marktplaats' ) {
            $node = $feed->getElementsByTagName( 'ad' );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<admarkt:ad>';
                $this->feed_string_footer .= '</admarkt:ads>';
            }
        }
        elseif ( $this->merchant === 'trovaprezzi' ) {
            $node = $feed->getElementsByTagName( "Offer" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<Offer>';
                $this->feed_string_footer .= '</Products>';
            }
        }
        elseif( $this->merchant === 'yandex'
            || $this->merchant === 'rozetka'
            || $this->merchant === 'admitad'
            || $this->merchant === 'ibud'
        ) {
            $node = $feed->getElementsByTagName( "offer" );
            if( $this->batch === $this->tbatch ) {
                $this->item_wrapper       = '<offer>';
                $this->feed_string_footer .= '</offers></shop></yml_catalog>';
            }
        }
        elseif ( $this->merchant === 'vivino' ) {
            $node = $feed->getElementsByTagName( "product" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<product>';
                $this->feed_string_footer .= '</vivino-product-list>';
            }
        }
        elseif ( $this->merchant === 'skroutz' ) {
            $node = $feed->getElementsByTagName( "product" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<product>';
                $this->feed_string_footer .= '</products></mywebstore>';
            }
        }
        elseif ( $this->merchant === 'google_review' ) {
            $node = $feed->getElementsByTagName( "review" );

            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<review>';
                $this->feed_string_footer .= '</reviews></feed>';
            }
        }
        elseif ( $this->merchant === 'drezzy'
            || $this->merchant === 'homedeco'
            || $this->merchant === 'fashiola'
            || $this->merchant === 'datatrics'
            || $this->merchant === 'listupp'
            || $this->merchant === 'adform'
            || $this->merchant === 'clubic'
            || $this->merchant === 'drm'
            || $this->merchant === 'job_board_io'
            || $this->merchant === 'kleding'
            || $this->merchant === 'shopalike'
            || $this->merchant === 'ladenzeile'
            || $this->merchant === 'whiskymarketplace'
        ) {
            $node = $feed->getElementsByTagName( "item" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<item>';
                $this->feed_string_footer .= '</items>';
            }
        }
        elseif ( $this->merchant === 'homebook' ) {
            $node = $feed->getElementsByTagName( "offer" );
            if( $this->batch === $this->tbatch ) {
                $this->item_wrapper       = '<offer>';
                $this->feed_string_footer .= '</offers>';
            }
        }
        elseif ( $this->merchant === 'winesearcher' ) {
            $node = $feed->getElementsByTagName( "row" );
            if( $this->batch === $this->tbatch ) {
                $this->item_wrapper       = '<row>';
                $this->feed_string_footer .= '</product-list></wine-searcher-datafeed>';
            }
        }
        elseif ( $this->merchant === 'emag' ) {
            $node = $feed->getElementsByTagName( "product" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<product>';
                $this->feed_string_footer .= '</shop>';
            }
        }
        elseif ( $this->merchant === 'grupo_zap' ) {
            $node = $feed->getElementsByTagName( "Listing" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<Listing>';
                $this->feed_string_footer .= '</Listings></ListingDataFeed>';
            }
        }
        elseif ( $this->merchant === 'lyst' ) {
            $node = $feed->getElementsByTagName( "item" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<item>';
                $this->feed_string_footer .= '</channel>';
            }
        }
        elseif ( $this->merchant === 'hertie' ) {
            $node = $feed->getElementsByTagName( "Artikel" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<Artikel>';
                $this->feed_string_footer .= '</Katalog>';
            }
        }
        elseif ( $this->merchant === 'leguide' || $this->merchant === 'whiskymarketplace' ) {
            $node = $feed->getElementsByTagName( "item" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<item>';
                $this->feed_string_footer .= '</products>';
            }
        }
        elseif ( $this->merchant === '123i' ) {
            $node = $feed->getElementsByTagName( "item" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<item>';
                $this->feed_string_footer .= '</Imoveis></Carga>';
            }
        }
        elseif ( $this->merchant === 'adtraction' || $this->merchant === 'webgains' ) {
            $node = $feed->getElementsByTagName( "item" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<item>';
                $this->feed_string_footer .= '</feed>';
            }
        }
        elseif ( $this->merchant === 'bloomville' ) {
            $node = $feed->getElementsByTagName( "CourseTemplate" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<CourseTemplate>';
                $this->feed_string_footer .= '</CourseTemplates>';
            }
        }
        elseif ( $this->merchant === 'custom' ) {
            $item_wrapper = !empty( $this->custom_wrapper ) ? $this->custom_wrapper : 'product';
            $node = $feed->getElementsByTagName( $item_wrapper );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = "</{$item_wrapper}>";
                $this->feed_string_footer .= '</products>';
                if( $this->custom_items_wrapper ) {
                    $this->feed_string_footer = "</{$this->custom_items_wrapper}>";
                }
                if( $this->custom_wrapper_el ) {
                    $this->feed_string_footer =  "</{$this->custom_wrapper_el}>{$this->feed_string_footer}";
                }
            }
        }
        elseif ( $this->merchant === 'domodi' ) {
            $node = $feed->getElementsByTagName( "SHOP" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<SHOP>';
                $this->feed_string_footer .= '</SHOPITEM>';
            }
        }
        elseif ( $this->merchant === 'incurvy' ) {
            $node = $feed->getElementsByTagName( "item" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<item>';
                $this->feed_string_footer .= '</produkte>';
            }
        }
        elseif ( $this->merchant === 'indeed' ) {
            $node = $feed->getElementsByTagName( "job" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<job>';
                $this->feed_string_footer .= '</source>';
            }
        }
        elseif ( $this->merchant === 'jobbird' ) {
            $node = $feed->getElementsByTagName( "job" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<job>';
                $this->feed_string_footer .= '</jobs>';
            }
        }
        elseif ( $this->merchant === 'joblift' ) {
            $node = $feed->getElementsByTagName( "job" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<job>';
                $this->feed_string_footer .= '</feed>';
            }
        }
        elseif ( $this->merchant === 'ibud' ) {
            $node = $feed->getElementsByTagName( "shop" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<shop>';
                $this->feed_string_footer .= '</shop>';
            }
        }
        elseif ( $this->merchant === 'mirakl' ) {
            $node = $feed->getElementsByTagName( "offer" );
            if ( $this->batch == $this->tbatch ) {
                $this->item_wrapper = '<offer>';
                $this->feed_string_footer .= '</offers></import>';
            }
        }
        elseif ( $this->merchant === 'spartooFr' ) {
            $node = $feed->getElementsByTagName( "product" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<product>';
                $this->feed_string_footer .= '</products></root>';
            }
        }
        elseif ( $this->merchant === 'Bestprice' ) {
            $node = $feed->getElementsByTagName( "product" );
            if ( $this->batch === $this->tbatch ) {
                $this->item_wrapper = '<product>';
                $this->feed_string_footer .= '</products></store>';
            }
        }
        elseif ( $this->merchant === 'DealsForU' ) {
            $node = $feed->getElementsByTagName( "offer" );
            if( $this->batch === $this->tbatch ) {
                $this->item_wrapper       = '<offer>';
                $this->feed_string_footer .= '</offers></import>';
            }
        }
        elseif ($this->merchant === 'gulog_gratis') {
            $node = $feed->getElementsByTagName("ad");

            if($this->batch === $this->tbatch) {
                $this->item_wrapper = '<ad>';
                $this->feed_string_footer .= '</ads>';
            }
        }elseif ($this->merchant === 'zap_co_il') {
            $node = $feed->getElementsByTagName("PRODUCT");

            if($this->batch === $this->tbatch) {
                $this->item_wrapper = '<PRODUCT>';
                $this->feed_string_footer .= '</PRODUCTS></STORE>';
            }
        }elseif ($this->merchant === 'hotline') {
            $node = $feed->getElementsByTagName("item");

            if($this->batch === $this->tbatch) {
                $this->item_wrapper = '<item>';
                $this->feed_string_footer .= '</items></price>';
            }
        }
        elseif ($this->merchant === 'heureka_availability') {
            $node = $feed->getElementsByTagName("item");

            if($this->batch === $this->tbatch) {
                $this->item_wrapper = '<item>';
                $this->feed_string_footer .= '</item_list>';
            }
        }
        else {
            $node = $feed->getElementsByTagName( "product" );
            if( $this->batch === $this->tbatch ) {
                $this->item_wrapper       = '<product>';
                $this->feed_string_footer .= '</products>';
            }
        }
        $node = $loaded ? $feed->getElementsByTagName( $item_tag_name ) : null;
        $str  = '';

        if ( ! empty( $node ) ) {
            for ( $i = 0; $i < $node->length; $i++ ) {
                $item = $node->item( $i );
                if ( null !== $item ) {
                    $str .= $feed->saveXML( $item, LIBXML_NOEMPTYTAG ) . "\n";
                }
            }
        }

        $str .= $this->feed_string_footer;

        return $str;
    }

    /**
     * Gets the feed format of current feed
     *
     * @return mixed|Rex_Product_Feed_Abstract_Generator
     */
    public function get_feed_format() {
        return $this->feed_format;
    }

    /**
     * Gets selected country for the feed
     *
     * @return mixed|string
     * @since 7.2.9
     */
    public function get_shipping() {
        return $this->feed_country;
    }

    /**
     * Gets zip code country for the feed
     *
     * @return mixed|string
     * @since 7.2.18
     */
    public function get_zip_code() {
        return $this->feed_zip_code;
    }

    /**
     * Get previously save for the current feed
     *
     * @return string
     * @since 7.2.12
     */
    private function get_prev_feed_file_name() {
        $prev_feed_url = get_post_meta( $this->id, '_rex_feed_xml_file', true ) ?: get_post_meta( $this->id, 'rex_feed_xml_file', true );

        $feed_file_name = explode( '/', $prev_feed_url );
        return $feed_file_name[ array_key_last( $feed_file_name ) ];
    }

    /**
     * Delete the previous feed file owned by this feed when its filename or format changes.
     *
     * Only unlinks files whose basename starts with `feed-{$this->id}.` so a duplicated
     * or stale meta reference can never delete another feed's file.
     *
     * @since 7.2.12
     * @since 7.16.4 Enforced per-feed filename ownership (`feed-{id}.`) before unlinking.
     *
     * @param string $new_name  Newly generated feed filename.
     * @param string $prev_name Previously stored feed filename.
     * @param string $path      Feed uploads directory path.
     * @return void
     */
    private function delete_prev_feed_file( $new_name, $prev_name, $path ) {
        $feed_id = absint( $this->id );
        if (
            $feed_id > 0
            && $prev_name
            && is_string( $prev_name )
            && $prev_name !== $new_name
            && wp_basename( $prev_name ) === $prev_name
            && 0 === strpos( $prev_name, "feed-{$feed_id}." )
        ) {
            $file_name = trailingslashit( $path ) . $prev_name;
            if ( file_exists( $file_name ) ) {
                unlink( $file_name );
            }
        }
    }

    /**
     * Check if the product is out of stock
     *
     * @param WC_Product $product
     * @return bool
     */
    protected function is_out_of_stock( $product ) {
        if ( ( !$this->include_out_of_stock )
            && ( !$product->is_in_stock()
                || $product->is_on_backorder()
                || (is_integer($product->get_stock_quantity()) && 0 >= $product->get_stock_quantity())
            )
        ) {
            return false;
        }
        return true;
    }

    /**
     * Responsible for creating the feed
     *
     * @return string
     **/
    abstract public function make_feed();

    /**
     * Responsible for replacing feed's footer in every batch
     *
     * @return string
     **/
    abstract public function footer_replace();

    /**
     * Check if variation should be included based on selected variation filter.
     *
     * This method centralizes variation filtering logic for all feed types.
     * It checks which variation filter is active (default, highest, cheapest, or all)
     * and determines if the current variation should be included in the feed.
     *
     * @param WC_Product $product The variation product being processed.
     * @param int $productId The product ID of the variation.
     *
     * @return bool True if variation should be included in feed, false otherwise.
     *
     * @since 7.4.55
     */
    protected function should_include_variation( $product, $productId ) {
        if ( ! $this->is_variation_eligible( $product ) ) {
            return false;
        }

        if ( $this->default_variation ) {
            return $this->is_default_variation( $product, $productId );
        } elseif ( $this->highest_variation ) {
            return $this->is_highest_variation( $product, $productId );
        } elseif ( $this->cheapest_variation ) {
            return $this->is_cheapest_variation( $product, $productId );
        } elseif ( $this->first_variation ) {
            return $this->is_first_variation( $product, $productId );
        } elseif ( $this->last_variation ) {
            return $this->is_last_variation( $product, $productId );
        } elseif ( $this->variations ) {
            // Include all variations
            return true;
        }
        
        return false;
    }

    /**
     * Check whether variation and parent product statuses allow feed output.
     *
     * @param WC_Product $product Variation product.
     * @return bool
     * @since 7.4.78
     */
    protected function is_variation_feedable( $product ) {
        if ( ! $product || ! $product->is_type( 'variation' ) ) {
            return false;
        }

        $allowed_statuses = array( 'publish' );
        if ( 'yes' === get_option( 'wpfm_allow_private', 'no' ) ) {
            $allowed_statuses[] = 'private';
        }

        $variation_status = get_post_status( $product->get_id() );
        if ( ! in_array( $variation_status, $allowed_statuses, true ) ) {
            return false;
        }

        $parent_id = $product->get_parent_id();
        if ( ! $parent_id || 'product' !== get_post_type( $parent_id ) ) {
            return false;
        }

        return in_array( get_post_status( $parent_id ), $allowed_statuses, true );
    }

    /**
     * Check whether variation product is eligible for feed based on status, stock status, and price rules.
     *
     * @param WC_Product $product Variation product.
     * @return bool
     * @since 7.4.82
     */
    protected function is_variation_eligible( $product ) {
        if ( ! $product || ! is_object( $product ) ) {
            return false;
        }

        $variation_id = method_exists( $product, 'get_id' ) ? $product->get_id() : null;
        if ( $variation_id && isset( $this->variation_eligibility_cache[ $variation_id ] ) ) {
            return $this->variation_eligibility_cache[ $variation_id ];
        }

        if ( ! $this->is_variation_feedable( $product ) ) {
            if ( $variation_id ) {
                $this->variation_eligibility_cache[ $variation_id ] = false;
            }
            return false;
        }

        if ( ! $this->is_out_of_stock( $product ) ) {
            if ( $variation_id ) {
                $this->variation_eligibility_cache[ $variation_id ] = false;
            }
            return false;
        }

        if ( ! $this->include_zero_priced ) {
            $product_price = method_exists( $product, 'get_price' ) ? $product->get_price() : rex_feed_get_product_price( $product );
            if ( '' === $product_price || null === $product_price || (float) $product_price <= 0 ) {
                if ( $variation_id ) {
                    $this->variation_eligibility_cache[ $variation_id ] = false;
                }
                return false;
            }
        }

        if ( $variation_id ) {
            $this->variation_eligibility_cache[ $variation_id ] = true;
        }

        return true;
    }

    /**
     * Determine whether variable children should be traversed from parent products.
     *
     * Prevent duplicate variation rows when variation posts are already loaded
     * in the main products query.
     *
     * @return bool
     *
     * @since 7.4.59
     */
    protected function should_process_parent_variations() {
        if ( $this->variable_product ) {
            return false;
        }

        $post_types = $this->products_args['post_type'] ?? [];
        if ( ! is_array( $post_types ) ) {
            $post_types = array( $post_types );
        }

        return ! in_array( 'product_variation', $post_types, true );
    }

    /**
     * Check if variation is the default variation.
     *
     * Determines if the current variation is the default variation of its parent variable product.
     *
     * @param WC_Product $product The variation product.
     * @param int $productId The product ID.
     *
     * @return bool True if this is the default variation, false otherwise.
     *
     * @since 7.4.55
     */
    protected function is_default_variation( $product, $productId ) {
        $parent_id = $product->get_parent_id();
        if ( ! $parent_id ) {
            return false;
        }

        if ( isset( $this->target_variation_cache[ $parent_id ]['default'] ) ) {
            $default_variation_id = $this->target_variation_cache[ $parent_id ]['default'];
            return $default_variation_id && $default_variation_id == $productId;
        }

        $parent_product = wc_get_product( $parent_id );
        
        if ( ! $parent_product || ! $parent_product->is_type( 'variable' ) ) {
            $this->target_variation_cache[ $parent_id ]['default'] = false;
            return false;
        }
        
        $default_variation_id = $this->get_default_variation_id( $parent_product );
        
        return $default_variation_id && $default_variation_id == $productId;
    }

    /**
     * Check if variation is the highest priced variation.
     *
     * Determines if the current variation has the highest price among all variations of its parent product.
     * If multiple variations have the same highest price, returns the first one found.
     *
     * @param WC_Product $product The variation product.
     * @param int $productId The product ID.
     *
     * @return bool True if this is the highest priced variation, false otherwise.
     *
     * @since 7.4.55
     */
    protected function is_highest_variation( $product, $productId ) {
        $parent_id = $product->get_parent_id();
        if ( ! $parent_id ) {
            return false;
        }

        if ( isset( $this->target_variation_cache[ $parent_id ]['highest'] ) ) {
            $highest_variation_id = $this->target_variation_cache[ $parent_id ]['highest'];
            return $highest_variation_id && $highest_variation_id == $productId;
        }

        $parent_product = wc_get_product( $parent_id );
        
        if ( ! $parent_product ) {
            $this->target_variation_cache[ $parent_id ]['highest'] = false;
            return false;
        }
        
        $variations = $this->exclude_hidden_products 
            ? $parent_product->get_visible_children() 
            : $parent_product->get_children();

        if ( empty( $variations ) ) {
            $this->target_variation_cache[ $parent_id ]['highest'] = false;
            return false;
        }
        
        $highest_price = -1.0;
        $highest_variation_id = false;
        
        foreach ( $variations as $variation ) {
            $variation_product = ( $variation == $productId ) ? $product : wc_get_product( $variation );
            if ( $variation_product && $this->is_variation_eligible( $variation_product ) ) {
                $variation_price = (float) $variation_product->get_price();
                // Use strict comparison (>) to ensure we get the first variation if multiple have the same price
                if ( $variation_price > $highest_price ) {
                    $highest_price = $variation_price;
                    $highest_variation_id = $variation;
                }
            }
        }

        $this->target_variation_cache[ $parent_id ]['highest'] = $highest_variation_id;
        
        return $highest_variation_id && $highest_variation_id == $productId;
    }

    /**
     * Check if variation is the cheapest priced variation.
     *
     * Determines if the current variation has the cheapest price among all variations of its parent product.
     * If multiple variations have the same cheapest price, returns the first one found.
     *
     * @param WC_Product $product The variation product.
     * @param int $productId The product ID.
     *
     * @return bool True if this is the cheapest priced variation, false otherwise.
     *
     * @since 7.4.55
     */
    protected function is_cheapest_variation( $product, $productId ) {
        $parent_id = $product->get_parent_id();
        if ( ! $parent_id ) {
            return false;
        }

        if ( isset( $this->target_variation_cache[ $parent_id ]['cheapest'] ) ) {
            $cheapest_variation_id = $this->target_variation_cache[ $parent_id ]['cheapest'];
            return $cheapest_variation_id && $cheapest_variation_id == $productId;
        }

        $parent_product = wc_get_product( $parent_id );
        
        if ( ! $parent_product ) {
            $this->target_variation_cache[ $parent_id ]['cheapest'] = false;
            return false;
        }
        
        $variations = $this->exclude_hidden_products 
            ? $parent_product->get_visible_children() 
            : $parent_product->get_children();

        if ( empty( $variations ) ) {
            $this->target_variation_cache[ $parent_id ]['cheapest'] = false;
            return false;
        }
        
        $cheapest_price = PHP_FLOAT_MAX;
        $cheapest_variation_id = false;
        
        foreach ( $variations as $variation ) {
            $variation_product = ( $variation == $productId ) ? $product : wc_get_product( $variation );
            if ( $variation_product && $this->is_variation_eligible( $variation_product ) ) {
                $variation_price = (float) $variation_product->get_price();
                // Use strict comparison (<) to ensure we get the first variation if multiple have the same price
                if ( $variation_price >= 0 && $variation_price < $cheapest_price ) {
                    $cheapest_price = $variation_price;
                    $cheapest_variation_id = $variation;
                }
            }
        }

        $this->target_variation_cache[ $parent_id ]['cheapest'] = $cheapest_variation_id;
        
        return $cheapest_variation_id && $cheapest_variation_id == $productId;
    }

    /**
     * Check if variation is the first variation.
     *
     * Determines if the current variation is the first variation of its parent variable product.
     *
     * @param WC_Product $product The variation product.
     * @param int $productId The product ID.
     *
     * @return bool True if this is the first variation, false otherwise.
     *
     * @since 7.4.56
     */
    protected function is_first_variation( $product, $productId ) {
        $parent_id = $product->get_parent_id();
        if ( ! $parent_id ) {
            return false;
        }

        if ( isset( $this->target_variation_cache[ $parent_id ]['first'] ) ) {
            $first_variation_id = $this->target_variation_cache[ $parent_id ]['first'];
            return $first_variation_id && $first_variation_id == $productId;
        }

        $parent_product = wc_get_product( $parent_id );
        
        if ( ! $parent_product ) {
            $this->target_variation_cache[ $parent_id ]['first'] = false;
            return false;
        }
        
        $variations = $this->exclude_hidden_products 
            ? $parent_product->get_visible_children() 
            : $parent_product->get_children();
        
        if ( empty( $variations ) ) {
            $this->target_variation_cache[ $parent_id ]['first'] = false;
            return false;
        }
        
        $first_variation_id = false;
        foreach ( $variations as $variation ) {
            $variation_product = ( $variation == $productId ) ? $product : wc_get_product( $variation );
            if ( $variation_product && $this->is_variation_eligible( $variation_product ) ) {
                $first_variation_id = $variation;
                break;
            }
        }

        $this->target_variation_cache[ $parent_id ]['first'] = $first_variation_id;
        
        return $first_variation_id && $first_variation_id == $productId;
    }

    /**
     * Check if variation is the last variation.
     *
     * Determines if the current variation is the last variation of its parent variable product.
     *
     * @param WC_Product $product The variation product.
     * @param int $productId The product ID.
     *
     * @return bool True if this is the last variation, false otherwise.
     *
     * @since 7.4.56
     */
    protected function is_last_variation( $product, $productId ) {
        $parent_id = $product->get_parent_id();
        if ( ! $parent_id ) {
            return false;
        }

        if ( isset( $this->target_variation_cache[ $parent_id ]['last'] ) ) {
            $last_variation_id = $this->target_variation_cache[ $parent_id ]['last'];
            return $last_variation_id && $last_variation_id == $productId;
        }

        $parent_product = wc_get_product( $parent_id );
        
        if ( ! $parent_product ) {
            $this->target_variation_cache[ $parent_id ]['last'] = false;
            return false;
        }
        
        $variations = $this->exclude_hidden_products 
            ? $parent_product->get_visible_children() 
            : $parent_product->get_children();
        
        if ( empty( $variations ) ) {
            $this->target_variation_cache[ $parent_id ]['last'] = false;
            return false;
        }
        
        $last_variation_id = false;
        foreach ( array_reverse( $variations ) as $variation_id ) {
            $variation_product = ( $variation_id == $productId ) ? $product : wc_get_product( $variation_id );
            if ( $variation_product && $this->is_variation_eligible( $variation_product ) ) {
                $last_variation_id = $variation_id;
                break;
            }
        }

        $this->target_variation_cache[ $parent_id ]['last'] = $last_variation_id;
        
        return $last_variation_id && $last_variation_id == $productId;
    }

    /**
     * Get default variation ID for a variable product.
     *
     * This method attempts to find the default variation for a variable product using multiple strategies:
     * 1. First tries WooCommerce's get_default_attributes() method
     * 2. Falls back to post meta if needed
     * 3. Uses WooCommerce's find_matching_product_variation() method
     * 4. Manual attribute matching if automatic matching fails
     * 5. Falls back to first in-stock variation if no defaults are set
     *
     * @param WC_Product_Variable $parent_product The variable product to get default variation from.
     *
     * @return int|false The variation ID if found, false otherwise.
     *
     * @since 7.4.55
     */
    protected function get_default_variation_id( $parent_product ) {
        if ( ! $parent_product || ! $parent_product->is_type( 'variable' ) ) {
            return false;
        }

        $parent_id = $parent_product->get_id();
        if ( ! $parent_id ) {
            return false;
        }

        if ( isset( $this->target_variation_cache[ $parent_id ]['default'] ) ) {
            return $this->target_variation_cache[ $parent_id ]['default'];
        }

        // Step 1: Try to get default attributes from the product
        $default_attributes = $parent_product->get_default_attributes();
        
        // Step 2: If empty, try getting from post meta directly
        if ( empty( $default_attributes ) ) {
            $default_attributes = get_post_meta( $parent_id, '_default_attributes', true );
        }

        // Get all variations (respecting hidden product settings)
        $variations = $this->exclude_hidden_products 
            ? $parent_product->get_visible_children() 
            : $parent_product->get_children();

        if ( empty( $variations ) ) {
            $this->target_variation_cache[ $parent_id ]['default'] = false;
            return false;
        }

        $default_variation_id = false;

        // Step 3: If we have default attributes, try to find matching variation
        if ( ! empty( $default_attributes ) && is_array( $default_attributes ) ) {
            // Try WooCommerce's built-in method first
            $data_store = WC_Data_Store::load( 'product' );
            if ( method_exists( $data_store, 'find_matching_product_variation' ) ) {
                $matched_var_id = $data_store->find_matching_product_variation( $parent_product, $default_attributes );
                if ( $matched_var_id ) {
                    $matched_var = wc_get_product( $matched_var_id );
                    if ( $matched_var && $this->is_variation_eligible( $matched_var ) ) {
                        $default_variation_id = $matched_var_id;
                    }
                }
            }
            
            // Step 4: If that didn't work, try manual matching
            if ( ! $default_variation_id ) {
                foreach ( $variations as $variation_id ) {
                    $variation = wc_get_product( $variation_id );
                    
                    if ( ! $variation || ! $this->is_variation_eligible( $variation ) ) {
                        continue;
                    }
                    
                    // Get variation attributes
                    $variation_attributes = $variation->get_variation_attributes();
                    $match = true;
                    
                    // Check if all default attributes match this variation
                    foreach ( $default_attributes as $attr_key => $attr_value ) {
                        $variation_attr_key = 'attribute_' . $attr_key;
                        
                        // Skip if variation doesn't have this attribute set (any value allowed)
                        if ( ! isset( $variation_attributes[ $variation_attr_key ] ) || 
                             $variation_attributes[ $variation_attr_key ] === '' ) {
                            continue;
                        }
                        
                        // Compare values (case-insensitive)
                        if ( strtolower( $variation_attributes[ $variation_attr_key ] ) !== strtolower( $attr_value ) ) {
                            $match = false;
                            break;
                        }
                    }
                    
                    if ( $match ) {
                        $default_variation_id = $variation_id;
                        break;
                    }
                }
            }
        }

        // Step 5: If still no default found, use first eligible variation as fallback
        if ( ! $default_variation_id ) {
            foreach ( $variations as $variation_id ) {
                $variation = wc_get_product( $variation_id );
                
                if ( $variation && $this->is_variation_eligible( $variation ) ) {
                    $default_variation_id = $variation_id;
                    break;
                }
            }
        }

        $this->target_variation_cache[ $parent_id ]['default'] = $default_variation_id;

        return $default_variation_id;
    }
}
