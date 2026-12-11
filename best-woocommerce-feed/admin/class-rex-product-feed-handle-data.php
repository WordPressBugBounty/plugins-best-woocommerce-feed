<?php
/**
 * Class Rex_Product_Feed_Ajax
 *
 * @link       https://rextheme.com
 * @since      1.0.0
 *
 * @package    Rex_Product_Metabox
 * @subpackage Rex_Product_Feed/admin
 */

/**
 * The admin-specific functionality of the plugin
 *
 * @link       https://rextheme.com
 * @since      1.0.0
 *
 * @package    Rex_Product_Metabox
 * @subpackage Rex_Product_Feed/admin
 */
class Rex_Product_Feed_Data_Handle {

    /**
     * Retrieves and filters specific data from the given feed data.
     *
     * This function takes an array of feed data and filters out specific data items
     * based on their keys. The filtered data is stored in a new array and returned.
     * The function ensures that empty feed data is handled gracefully by returning
     * an empty array.
     *
     * @param array $feed_data The feed data array to filter.
     * @return array The filtered data array.
     * @since 7.3.1
     */
    public static function get_filter_drawer_data( $feed_data ) {
        if( empty( $feed_data ) ) {
            return [];
        }
        $filter_data = [];

        if( !empty( $feed_data[ 'rex_feed_products' ] ) ) {
            $filter_data[ 'rex_feed_products' ] = $feed_data[ 'rex_feed_products' ];
        }
        if( !empty( $feed_data[ 'rex_feed_feed_rules_button' ] ) ) {
            $filter_data[ 'rex_feed_feed_rules_button' ] = $feed_data[ 'rex_feed_feed_rules_button' ];
        }
        if( !empty( $feed_data[ 'rex_feed_custom_filter_option_btn' ] ) ) {
            $filter_data[ 'rex_feed_custom_filter_option_btn' ] = $feed_data[ 'rex_feed_custom_filter_option_btn' ];
        }
        if( !empty( $feed_data[ 'rex_feed_cats' ] ) ) {
            $filter_data[ 'rex_feed_cats' ] = $feed_data[ 'rex_feed_cats' ];
        }
        if( !empty( $feed_data[ 'rex_feed_tags' ] ) ) {
            $filter_data[ 'rex_feed_tags' ] = $feed_data[ 'rex_feed_tags' ];
        }
        if( !empty( $feed_data[ 'rex_feed_brands' ] ) ) {
            $filter_data[ 'rex_feed_brands' ] = $feed_data[ 'rex_feed_brands' ];
        }
        if( !empty( $feed_data[ 'rex_feed_product_filter_ids' ] ) ) {
            $filter_data[ 'rex_feed_product_filter_ids' ] = $feed_data[ 'rex_feed_product_filter_ids' ];
        }
        if( !empty( $feed_data[ 'product_filter_condition' ] ) ) {
            $filter_data[ 'product_filter_condition' ] = $feed_data[ 'product_filter_condition' ];
        }
        if( !empty( $feed_data[ 'rex_feed_cats_check_all_btn' ] ) ) {
            $filter_data[ 'rex_feed_cats_check_all_btn' ] = $feed_data[ 'rex_feed_cats_check_all_btn' ];
        }
        if( !empty( $feed_data[ 'rex_feed_tags_check_all_btn' ] ) ) {
            $filter_data[ 'rex_feed_tags_check_all_btn' ] = $feed_data[ 'rex_feed_tags_check_all_btn' ];
        }

        if( !empty( $feed_data[ 'rex_feed_brands_check_all_btn' ] ) ) {
            $filter_data[ 'rex_feed_brands_check_all_btn' ] = $feed_data[ 'rex_feed_brands_check_all_btn' ];
        }
        if( !empty( $feed_data[ 'fr' ] ) ) {
            $filter_data[ 'fr' ] = $feed_data[ 'fr' ];
        }
        if( !empty( $feed_data[ 'ff' ] ) ) {
            $filter_data[ 'ff' ] = $feed_data[ 'ff' ];
        }

        /**
         * Filter the list of filters drawer data to save.
         *
         * @param array $filter_data A list of the filters drawer data.
         * @param array $feed_data A list of the all feed data.
         *
         * @since 7.3.1
         */
        return apply_filters( 'rexfeed_filters_drawer_data', $filter_data, $feed_data );
    }

    /**
     * Saves the filter drawer data for a specific feed.
     *
     * This function takes a feed ID and a data array and saves the relevant filter drawer
     * data for that feed. The function updates post meta values and sets object terms
     * based on the provided data. If either the feed ID or the data is empty, the function
     * does nothing.
     *
     * @param int    $feed_id The ID of the feed to save the data for.
     * @param array  $data    The filter drawer data to save.
     * @return void
     * @since 7.3.1
     */
    public static function save_filter_drawer_data( $feed_id, $data ) {
        if( !$feed_id || empty( $data ) ) {
            return;
        }
        if( isset( $data[ 'rex_feed_products' ] ) ) {

            // Map select values to human-readable feature names
            $filter_names = array(
                'all'            => 'All Published Products Filter',
                'featured'       => 'All Featured Products Filter',
                'product_cat'    => 'Category Filter',
                'product_tag'    => 'Tag Filter',
                'product_brand'  => 'Brand Filter',
                'product_filter' => 'Product Filter',
            );
            
            $filter_value = $data[ 'rex_feed_products' ];
            $feature_name = isset( $filter_names[ $filter_value ] ) ? $filter_names[ $filter_value ] : $filter_value;
            
            do_action( 'rex_product_feed_advanced_feature_used', $feed_id, [
                'feature' => $feature_name,
            ] );

            update_post_meta( $feed_id, '_rex_feed_products', $data[ 'rex_feed_products' ] );            
        }
        if( isset( $data[ 'rex_feed_feed_rules_button' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_feed_rules_button', $data[ 'rex_feed_feed_rules_button' ] );

            if ( 'removed' === $data[ 'rex_feed_feed_rules_button' ] ) {
                update_post_meta( $feed_id, '_rex_feed_feed_config_rules', array() );
            }
        }
        if( isset( $data[ 'rex_feed_custom_filter_option_btn' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_custom_filter_option', $data[ 'rex_feed_custom_filter_option_btn' ] );
        }
        if( isset( $data[ 'rex_feed_product_filter_ids' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_product_filter_ids', $data[ 'rex_feed_product_filter_ids' ] );
        }
        if( isset( $data[ 'product_filter_condition' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_product_condition', $data[ 'product_filter_condition' ] );
        }

        if ( isset( $data['fr'] ) && is_array( $data['fr'] ) ) {
            $feed_rules = self::filter_valid_feed_rules( $data['fr'] );

            update_post_meta( $feed_id, '_rex_feed_feed_config_rules', $feed_rules );

            if ( empty( $feed_rules ) ) {
                update_post_meta( $feed_id, '_rex_feed_feed_rules_button', 'removed' );
            }

            do_action( 'rex_product_feed_advanced_feature_used', $feed_id, [
                'feature' => 'Feed rules',
            ] );
        }

        if ( isset( $data['ff'] ) && is_array( $data['ff'] ) ) {
            $feed_filters = self::filter_valid_custom_filters( $data['ff'] );
            update_post_meta( $feed_id, '_rex_feed_feed_config_filter', $feed_filters );
            do_action( 'rex_product_feed_advanced_feature_used', $feed_id, [
                'feature' => 'Custom Filter',
            ] );
        }

        if( isset( $data[ 'rex_feed_cats_check_all_btn' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_cats_check_all_btn', $data[ 'rex_feed_cats_check_all_btn' ] );
        }
        else {
            delete_post_meta( $feed_id, '_rex_feed_cats_check_all_btn' );
        }
        if( isset( $data[ 'rex_feed_tags_check_all_btn' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_tags_check_all_btn', $data[ 'rex_feed_tags_check_all_btn' ] );
        }
        else {
            delete_post_meta( $feed_id, '_rex_feed_tags_check_all_btn' );
        }

        if( isset( $data[ 'rex_feed_brands_check_all_btn' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_brands_check_all_btn', $data[ 'rex_feed_brands_check_all_btn' ] );
        }
        else {
            delete_post_meta( $feed_id, '_rex_feed_brands_check_all_btn' );
        }

        if( isset( $data[ 'rex_feed_cats' ] ) ) {
            $cats = array();
            foreach( $data[ 'rex_feed_cats' ] as $cat ) {
                $term = is_numeric( $cat ) ? get_term_by( 'id', (int) $cat, 'product_cat' ) : get_term_by( 'slug', (string) $cat, 'product_cat' );
                if ( $term && ! is_wp_error( $term ) ) {
                    $cats[] = $term->term_id;
                }
            }
            wp_set_object_terms( $feed_id, $cats, 'product_cat' );
        }
        else {
            wp_set_object_terms( $feed_id, array(), 'product_cat' );
        }
        if( isset( $data[ 'rex_feed_tags' ] ) ) {
            $tags = array();
            foreach( $data[ 'rex_feed_tags' ] as $tag ) {
                $term = is_numeric( $tag ) ? get_term_by( 'id', (int) $tag, 'product_tag' ) : get_term_by( 'slug', (string) $tag, 'product_tag' );
                if ( $term && ! is_wp_error( $term ) ) {
                    $tags[] = $term->term_id;
                }
            }
            wp_set_object_terms( $feed_id, $tags, 'product_tag' );
        }
        else {
            wp_set_object_terms( $feed_id, array(), 'product_tag' );
        }

        if( isset( $data[ 'rex_feed_brands' ] ) ) {
            $brands = array();
            foreach( $data[ 'rex_feed_brands' ] as $brand ) {
                $term = is_numeric( $brand ) ? get_term_by( 'id', (int) $brand, 'product_brand' ) : get_term_by( 'slug', (string) $brand, 'product_brand' );
                if ( $term && ! is_wp_error( $term ) ) {
                    $brands[] = $term->term_id;
                }
            }
            wp_set_object_terms( $feed_id, $brands, 'product_brand' );
        }
        else {
            wp_set_object_terms( $feed_id, array(), 'product_brand' );
        }
    }

    /**
     * Retrieves the settings drawer data for a specific feed.
     *
     * This function takes a feed data array and extracts the relevant settings drawer
     * data from it. The function checks for specific keys in the feed data and populates
     * the settings data array accordingly. If the feed data is empty, an empty array is
     * returned. The function applies a filter 'rexfeed_settings_drawer_data' to the
     * settings data before returning it.
     *
     * @param array  $feed_data The feed data array.
     * @return array The settings drawer data extracted from the feed data.
     * @since 7.3.1
     */
    public static function get_settings_drawer_data( $feed_data ) {
        if( empty( $feed_data ) ) {
            return [];
        }
        $settings_data = [];

        if( !empty( $feed_data[ 'rex_feed_schedule' ] ) ) {
            $settings_data[ 'rex_feed_schedule' ] = $feed_data[ 'rex_feed_schedule' ];
        }
        if( !empty( $feed_data[ 'rex_feed_include_out_of_stock' ] ) ) {
            $settings_data[ 'rex_feed_include_out_of_stock' ] = $feed_data[ 'rex_feed_include_out_of_stock' ];
        }
        if( !empty( $feed_data[ 'rex_feed_variable_product' ] ) ) {
            $settings_data[ 'rex_feed_variable_product' ] = $feed_data[ 'rex_feed_variable_product' ];
        }
        if( !empty( $feed_data[ 'rex_feed_variations' ] ) ) {
            $settings_data[ 'rex_feed_variations' ] = $feed_data[ 'rex_feed_variations' ];
        }
        if( !empty( $feed_data[ 'rex_feed_default_variation' ] ) ) {
            $settings_data[ 'rex_feed_default_variation' ] = $feed_data[ 'rex_feed_default_variation' ];
        }

        if( !empty( $feed_data[ 'rex_feed_highest_variation' ] ) ) {
            $settings_data[ 'rex_feed_highest_variation' ] = $feed_data[ 'rex_feed_highest_variation' ];
        }

        if( !empty( $feed_data[ 'rex_feed_cheapest_variation' ] ) ) {
            $settings_data[ 'rex_feed_cheapest_variation' ] = $feed_data[ 'rex_feed_cheapest_variation' ];
        }

        if( !empty( $feed_data[ 'rex_feed_first_variation' ] ) ) {
            $settings_data[ 'rex_feed_first_variation' ] = $feed_data[ 'rex_feed_first_variation' ];
        }

        if( !empty( $feed_data[ 'rex_feed_last_variation' ] ) ) {
            $settings_data[ 'rex_feed_last_variation' ] = $feed_data[ 'rex_feed_last_variation' ];
        }

        if( !empty( $feed_data[ 'rex_feed_parent_product' ] ) ) {
            $settings_data[ 'rex_feed_parent_product' ] = $feed_data[ 'rex_feed_parent_product' ];
        }
        if( !empty( $feed_data[ 'rex_feed_variation_product_name' ] ) ) {
            $settings_data[ 'rex_feed_variation_product_name' ] = $feed_data[ 'rex_feed_variation_product_name' ];
        }
        if( !empty( $feed_data[ 'rex_feed_hidden_products' ] ) ) {
            $settings_data[ 'rex_feed_hidden_products' ] = $feed_data[ 'rex_feed_hidden_products' ];
        }
        if( !empty( $feed_data[ 'rex_feed_exclude_simple_products' ] ) ) {
            $settings_data[ 'rex_feed_exclude_simple_products' ] = $feed_data[ 'rex_feed_exclude_simple_products' ];
        }
        if( !empty( $feed_data[ 'rex_feed_skip_product' ] ) ) {
            $settings_data[ 'rex_feed_skip_product' ] = $feed_data[ 'rex_feed_skip_product' ];
        }
        if( !empty( $feed_data[ 'rex_feed_skip_row' ] ) ) {
            $settings_data[ 'rex_feed_skip_row' ] = $feed_data[ 'rex_feed_skip_row' ];
        }
        if( !empty( $feed_data[ 'rex_feed_include_zero_price_products' ] ) ) {
            $settings_data[ 'rex_feed_include_zero_price_products' ] = $feed_data[ 'rex_feed_include_zero_price_products' ];
        }
        if( !empty( $feed_data[ 'rex_feed_analytics_params_options' ] ) ) {
            $settings_data[ 'rex_feed_analytics_params_options' ] = $feed_data[ 'rex_feed_analytics_params_options' ];
        }
        if( !empty( $feed_data[ 'rex_feed_curcy_currency' ] ) ) {
            $settings_data[ 'rex_feed_curcy_currency' ] = $feed_data[ 'rex_feed_curcy_currency' ];
        }
        if( !empty( $feed_data[ 'rex_feed_curcy_currency' ] ) ) {
            $settings_data[ 'rex_feed_curcy_currency' ] = $feed_data[ 'rex_feed_curcy_currency' ];
        }
        if( !empty( $feed_data[ 'rex_feed_wmc_currency' ] ) ) {
            $settings_data[ 'rex_feed_wmc_currency' ] = $feed_data[ 'rex_feed_wmc_currency' ];
        }
        if( !empty( $feed_data[ 'rex_feed_wcml_currency' ] ) ) {
            $settings_data[ 'rex_feed_wcml_currency' ] = $feed_data[ 'rex_feed_wcml_currency' ];
        }
        if( !empty( $feed_data[ 'rex_feed_aelia_currency' ] ) ) {
            $settings_data[ 'rex_feed_aelia_currency' ] = $feed_data[ 'rex_feed_aelia_currency' ];
        }
        if( !empty( $feed_data[ 'rex_feed_woocs_currency' ] ) ) {
            $settings_data[ 'rex_feed_woocs_currency' ] = $feed_data[ 'rex_feed_woocs_currency' ];
        }
        if( !empty( $feed_data[ 'rex_feed_analytics_params' ] ) ) {
            $settings_data[ 'rex_feed_analytics_params' ] = $feed_data[ 'rex_feed_analytics_params' ];
        }
        if( !empty( $feed_data[ 'rex_feed_feed_country' ] ) ) {
            $settings_data[ 'rex_feed_feed_country' ] = $feed_data[ 'rex_feed_feed_country' ];
        }
        if( !empty( $feed_data[ 'rex_feed_update_on_product_change' ] ) ) {
            $settings_data[ 'rex_feed_update_on_product_change' ] = $feed_data[ 'rex_feed_update_on_product_change' ];
        }
        if( !empty( $feed_data[ 'rex_feed_tax_id' ] ) ) {
            $settings_data[ 'rex_feed_tax_id' ] = $feed_data[ 'rex_feed_tax_id' ];
        }
        if( !empty( $feed_data[ 'rex_feed_is_google_content_api' ] ) ) {
            $settings_data[ 'rex_feed_is_google_content_api' ] = $feed_data[ 'rex_feed_is_google_content_api' ];
        }

        if( !empty( $feed_data[ 'rex_feed_translate_press_language' ] ) ) {
            $settings_data[ 'rex_feed_translate_press_language' ] = $feed_data[ 'rex_feed_translate_press_language' ];
        }


        /**
         * Filter the list of settings drawer data to save.
         *
         * @param array $settings_data A list of the settings drawer data.
         * @param array $feed_data A list of the all feed data.
         *
         * @since 7.3.1
         */
        return apply_filters( 'rexfeed_settings_drawer_data', $settings_data, $feed_data );
    }

    /**
     * Saves the filter drawer data for a specific feed.
     *
     * This function takes a feed ID and a data array and saves the relevant filter drawer
     * data for that feed. The function updates post meta values and sets object terms
     * based on the provided data. If either the feed ID or the data is empty, the function
     * does nothing.
     *
     * @param int    $feed_id The ID of the feed to save the data for.
     * @param array  $data    The filter drawer data to save.
     * @return void
     * @since 7.3.1
     */
    public static function save_settings_drawer_data( $feed_id, $data ) {
        if( !$feed_id || empty( $data ) ) {
            return;
        }

        if( isset( $data[ 'rex_feed_schedule' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_schedule', $data[ 'rex_feed_schedule' ] );
            delete_post_meta( $feed_id, 'rex_feed_schedule' );
        }
        if( isset( $data[ 'rex_feed_include_out_of_stock' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_include_out_of_stock', $data[ 'rex_feed_include_out_of_stock' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_include_out_of_stock', 'no' );
        }
        if( isset( $data[ 'rex_feed_variable_product' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_variable_product', $data[ 'rex_feed_variable_product' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_variable_product', 'no' );
        }
        if( isset( $data[ 'rex_feed_variations' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_variations', $data[ 'rex_feed_variations' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_variations', 'no' );
        }
        if( isset( $data[ 'rex_feed_default_variation' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_default_variation', $data[ 'rex_feed_default_variation' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_default_variation', 'no' );
        }


        if( isset( $data[ 'rex_feed_highest_variation' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_highest_variation', $data[ 'rex_feed_highest_variation' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_highest_variation', 'no' );
        }

        if( isset( $data[ 'rex_feed_cheapest_variation' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_cheapest_variation', $data[ 'rex_feed_cheapest_variation' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_cheapest_variation', 'no' );
        }   

        if( isset( $data[ 'rex_feed_first_variation' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_first_variation', $data[ 'rex_feed_first_variation' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_first_variation', 'no' );
        }

        if( isset( $data[ 'rex_feed_last_variation' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_last_variation', $data[ 'rex_feed_last_variation' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_last_variation', 'no' );
        }

        if( isset( $data[ 'rex_feed_default_variation' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_default_variation', $data[ 'rex_feed_default_variation' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_default_variation', 'no' );
        }
        if( isset( $data[ 'rex_feed_parent_product' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_parent_product', $data[ 'rex_feed_parent_product' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_parent_product', 'no' );
        }
        if( isset( $data[ 'rex_feed_variation_product_name' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_variation_product_name', $data[ 'rex_feed_variation_product_name' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_variation_product_name', 'no' );
        }
        if( isset( $data[ 'rex_feed_hidden_products' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_hidden_products', $data[ 'rex_feed_hidden_products' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_hidden_products', 'no' );
        }
        if( isset( $data[ 'rex_feed_exclude_simple_products' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_exclude_simple_products', $data[ 'rex_feed_exclude_simple_products' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_exclude_simple_products', 'no' );
        }
        if( isset( $data[ 'rex_feed_skip_product' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_skip_product', $data[ 'rex_feed_skip_product' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_skip_product', 'no' );
        }
        if( isset( $data[ 'rex_feed_skip_row' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_skip_row', $data[ 'rex_feed_skip_row' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_skip_row', 'no' );
        }
        if( isset( $data[ 'rex_feed_include_zero_price_products' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_include_zero_price_products', $data[ 'rex_feed_include_zero_price_products' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_include_zero_price_products', 'no' );
        }
        if( isset( $data[ 'rex_feed_analytics_params_options' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_analytics_params_options', $data[ 'rex_feed_analytics_params_options' ] );
        }
        else {
            update_post_meta( $feed_id, '_rex_feed_analytics_params_options', 'no' );
        }

        if( isset( $data[ 'rex_feed_curcy_currency' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_curcy_currency', $data[ 'rex_feed_curcy_currency' ] );
        }
        if( isset( $data[ 'rex_feed_wmc_currency' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_wmc_currency', $data[ 'rex_feed_wmc_currency' ] );
        }
        if( isset( $data[ 'rex_feed_wcml_currency' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_wcml_currency', $data[ 'rex_feed_wcml_currency' ] );
        }
        if( isset( $data[ 'rex_feed_aelia_currency' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_aelia_currency', $data[ 'rex_feed_aelia_currency' ] );
        }
        if( isset( $data[ 'rex_feed_woocs_currency' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_woocs_currency', $data[ 'rex_feed_woocs_currency' ] );
        }
        if( isset( $data[ 'rex_feed_analytics_params' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_analytics_params', $data[ 'rex_feed_analytics_params' ] );
        }
        if( isset( $data[ 'rex_feed_feed_country' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_feed_country', $data[ 'rex_feed_feed_country' ] );
        }
        if( isset( $data[ 'rex_feed_tax_id' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_tax_id', $data[ 'rex_feed_tax_id' ] );
        }
        if( isset( $data[ 'rex_feed_is_google_content_api' ] ) ) {
            update_post_meta( $feed_id, '_rex_feed_is_google_content_api', $data[ 'rex_feed_is_google_content_api' ] );
        }
        else {
	        update_post_meta( $feed_id, '_rex_feed_is_google_content_api', 'no' );
        }

        if( isset( $data['rex_feed_translate_press_language'] ) ){
            update_post_meta( $feed_id, '_rex_feed_translate_press_language', $data[ 'rex_feed_translate_press_language' ] );
        }else{
            delete_post_meta( $feed_id, '_rex_feed_translate_press_language');
        }

        // Send settings options data to OpenPanel via action hook.
        $features    = [];
        $feature_map = [
            // 'rex_feed_schedule'                    => 'Schedule Feed: ' . $data['rex_feed_schedule'],
            'rex_feed_include_out_of_stock'        => 'Include Out of Stock Products',
            'rex_feed_variable_product'            => 'Variable Product',
            'rex_feed_variations'                  => 'Include Variations',
            'rex_feed_default_variation'           => 'Include Default Variation',
            'rex_feed_highest_variation'           => 'Include Highest Variation',
            'rex_feed_cheapest_variation'          => 'Include Cheapest Variation',
            'rex_feed_first_variation'             => 'Include First Variation',
            'rex_feed_last_variation'              => 'Include Last Variation',
            'rex_feed_parent_product'              => 'Include Parent Product',
            'rex_feed_variation_product_name'      => 'Variation Product Name',
            'rex_feed_hidden_products'             => 'Include Hidden Products',
            'rex_feed_exclude_simple_products'     => 'Exclude Simple Products',
            'rex_feed_skip_product'                => 'Skip Product',
            'rex_feed_skip_row'                    => 'Exclude empty attributes (XML feeds only)',
            'rex_feed_include_zero_price_products' => 'Include Products with No Price',
            'rex_feed_analytics_params_options'    => 'UTM',
            'rex_feed_curcy_currency'              => 'CURCY - Multi Currency',
            'rex_feed_wmc_currency'                => 'WooCommerce Multi-Currency',
            'rex_feed_wcml_currency'               => 'WooCommerce Multilingual',
            'rex_feed_tax_id'                      => 'Tax ID',
            'rex_feed_is_google_content_api'       => 'Google Content API',
            'rex_feed_translate_press_language'    => 'TranslatePress Language',
        ];


        foreach ( $feature_map as $key => $label ) {
            if ( isset( $data[ $key ] ) && 'no' !== $data[ $key ] ) {
                $features[] = $label;
            }
        }

        foreach ( $features as $label ) {
            do_action( 'rex_product_feed_advanced_feature_used', $feed_id, [
                'feature_setting' => $label,
            ] );
        }

    }

    /**
     * Filter out empty feed rule rows (including hidden template rows) and reindex valid rules.
     *
     * @since 7.16.5
     *
     * @param array $rules Raw feed rules from form submission or post meta.
     * @return array Reindexed array of valid feed rules.
     */
    public static function filter_valid_feed_rules( array $rules ): array {
        $valid_rules = array_filter(
            $rules,
            static function ( $rule ) {
                if ( ! is_array( $rule ) ) {
                    return false;
                }

                $rule_if = ! empty( $rule['rules_if'] ) ? $rule['rules_if'] : ( $rule['cust_rules_if'] ?? '' );

                return '' !== $rule_if
                    && ! empty( $rule['rules_condition'] )
                    && ! empty( $rule['rules_then'] );
            }
        );

        return array_values( $valid_rules );
    }

    /**
     * Filter out empty custom filter rows and template groups while preserving valid AND/OR groups.
     *
     * Replaces position-based template removal so reordered keys (e.g. JSON-encoded payloads)
     * and legacy reindexed empty template groups are dropped by content rather than position.
     *
     * @since 7.16.5
     *
     * @param array $groups Raw custom filter groups from form submission or post meta.
     * @return array Reindexed array of valid custom filter groups.
     */
    public static function filter_valid_custom_filters( array $groups ): array {
        $valid_groups = array();

        foreach ( $groups as $group ) {
            if ( ! is_array( $group ) ) {
                continue;
            }

            $clean_group = array();
            if ( isset( $group['cfo'] ) && is_string( $group['cfo'] ) && '' !== $group['cfo'] ) {
                $clean_group['cfo'] = $group['cfo'];
            }

            $has_valid_condition = false;
            $condition_index     = 0;

            foreach ( $group as $filter_key => $filter ) {
                if ( 'cfo' === $filter_key || ! is_array( $filter ) ) {
                    continue;
                }

                $has_value = isset( $filter['value'] ) || ( ! empty( $filter['condition'] ) && in_array( $filter['condition'], array( 'is_empty', 'is_not_empty' ), true ) );

                if ( ! empty( $filter['if'] ) && ! empty( $filter['condition'] ) && ! empty( $filter['then'] ) && $has_value ) {
                    $clean_group[ $condition_index ] = $filter;
                    ++$condition_index;
                    $has_valid_condition = true;
                }
            }

            if ( $has_valid_condition ) {
                $valid_groups[] = $clean_group;
            }
        }

        return $valid_groups;
    }

    /**
     * Parse a feed configuration payload with max_input_vars truncation detection
     * and JSON decoding for attribute mappings (fc), custom filters (ff), and feed rules (fr).
     *
     * @since 7.16.4
     *
     * @param array    $payload        AJAX payload containing feed_config and optional fc_json/ff_json/fr_json.
     * @param int|null $max_input_vars Optional max_input_vars override for testing. Defaults to PHP ini value.
     * @return array|WP_Error Parsed configuration array, or WP_Error on truncation or invalid JSON.
     */
    public static function parse_feed_config_payload( array $payload, ?int $max_input_vars = null ) {
        $limit      = null !== $max_input_vars ? $max_input_vars : (int) ini_get( 'max_input_vars' );
        $raw_config = isset( $payload['feed_config'] ) && is_string( $payload['feed_config'] ) ? $payload['feed_config'] : '';

        $raw_pair_count = '' !== $raw_config ? ( substr_count( $raw_config, '&' ) + 1 ) : 0;
        $reported_count = isset( $payload['feed_config_var_count'] ) ? absint( $payload['feed_config_var_count'] ) : 0;

        if ( $limit > 0 && ( $raw_pair_count > $limit || $reported_count > $limit ) ) {
            return new WP_Error(
                'rex_feed_max_input_vars_exceeded',
                __( "Your server's max_input_vars is too low to save this feed.", 'rex-product-feed' )
            );
        }

        $parsed = array();
        if ( '' !== $raw_config ) {
            wp_parse_str( $raw_config, $parsed );
        }

        $json_fields = array(
            'fc_json' => 'fc',
            'ff_json' => 'ff',
            'fr_json' => 'fr',
        );

        foreach ( $json_fields as $json_key => $target_key ) {
            if ( ! isset( $payload[ $json_key ] ) || ! is_string( $payload[ $json_key ] ) || '' === $payload[ $json_key ] ) {
                continue;
            }

            $decoded = self::decode_json_rows( $payload[ $json_key ] );
            if ( is_wp_error( $decoded ) ) {
                return $decoded;
            }

            $parsed[ $target_key ] = $decoded;
        }

        return $parsed;
    }

    /**
     * Decode and sanitize a JSON-encoded row structure (fc, ff, or fr).
     *
     * @since 7.16.4
     *
     * @param string $json Raw JSON string from the request payload.
     * @return array|WP_Error Decoded and sanitized rows array, or WP_Error on invalid JSON.
     */
    public static function decode_json_rows( string $json ) {
        $unslashed = function_exists( 'wp_unslash' ) ? wp_unslash( $json ) : stripslashes( $json );
        $decoded   = json_decode( $unslashed, true );

        if ( JSON_ERROR_NONE !== json_last_error() ) {
            $decoded = json_decode( $json, true );
        }

        if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
            return new WP_Error(
                'rex_feed_invalid_json_rows',
                __( 'Invalid feed configuration payload. Please reload the page and try again.', 'rex-product-feed' )
            );
        }

        return self::sanitize_decoded_rows( $decoded );
    }

    /**
     * Recursively sanitize decoded row arrays while preserving intentional
     * leading/trailing spaces in prefix and suffix values.
     *
     * @since 7.16.4
     *
     * @param array $rows Decoded row array.
     * @return array Sanitized row array.
     */
    private static function sanitize_decoded_rows( array $rows ): array {
        $sanitized = array();

        foreach ( $rows as $key => $value ) {
            $clean_key = is_int( $key ) ? $key : sanitize_key( (string) $key );

            if ( is_array( $value ) ) {
                $sanitized[ $clean_key ] = self::sanitize_decoded_rows( $value );
                continue;
            }

            if ( ! is_scalar( $value ) && null !== $value ) {
                continue;
            }

            $string_val = null === $value ? '' : (string) $value;
            if ( 'prefix' === $clean_key || 'suffix' === $clean_key ) {
                $string_val              = wp_check_invalid_utf8( $string_val );
                $sanitized[ $clean_key ] = wp_strip_all_tags( $string_val );
            } else {
                $sanitized[ $clean_key ] = sanitize_text_field( $string_val );
            }
        }

        return $sanitized;
    }
}
