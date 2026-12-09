<?php
defined( 'ABSPATH' ) || exit;

/**
 * Includes feed preview-popup markup
 * if preview button is triggered
 */
$get = rex_feed_get_sanitized_get_post();
if ( isset( $get['get']['post'] ) ) {
	$feed_id = absint( $get['get']['post'] );
	if ( $feed_id > 0 && 'product-feed' === get_post_type( $feed_id ) && current_user_can( 'edit_post', $feed_id ) ) {
		$publish_btn_id = get_post_meta( $feed_id, '_rex_feed_publish_btn', true );
		if ( 'rex-bottom-preview-btn' === $publish_btn_id ) {
			$format       = (string) get_post_meta( $feed_id, '_rex_feed_feed_format', true );
			$preview_file = Rex_Product_CPT::resolve_preview_file_path( $feed_id, $format );

			if ( null !== $preview_file ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading validated local preview file inside uploads/rex-feed/.
				$feed_string = file_get_contents( $preview_file );
				if ( false !== $feed_string ) {
					$normalized_format = strtolower( trim( $format ) );
					if ( 'xml' === $normalized_format || 'rss' === $normalized_format ) {
						$previous_libxml_state    = libxml_use_internal_errors( true );
						$feed                     = new DOMDocument();
						$feed->preserveWhiteSpace = false;
						if ( $feed->loadXML( $feed_string ) ) {
							$feed->formatOutput = true;
							$formatted_xml      = $feed->saveXML();
							if ( false !== $formatted_xml ) {
								$feed_string = $formatted_xml;
							}
						}
						libxml_clear_errors();
						libxml_use_internal_errors( $previous_libxml_state );
					}

					// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Deleting validated local preview file inside uploads/rex-feed/.
					unlink( $preview_file );
					include_once plugin_dir_path( __FILE__ ) . 'rex-product-feed-xml-preview-popup.php';
				}
			}
		}
	}
}


include_once plugin_dir_path( __FILE__ ) . 'rex-product-feed-google-missing-attribute-warning-popup.php';
?>

<table id="config-table" class="responsive-table wpfm-field-mappings">
</table>

<div id="rex-feed-footer-btn" class="rex-feed-footer-btn" style="display: none;">
    <div class="rex-feed-attr-btn-area">
       
        <div class="rex-dropdown rex-feed-attr-dropdown">
            <button
                class="button rex-feed-attr-dropdown-toggle"
                type="button">
                <?php echo esc_attr__( 'Add New Attribute', 'rex-product-feed' ) ?>
                <div class="icon-overlay">
                    <?php include WPFM_PLUGIN_ASSETS_FOLDER_PATH . 'icon/icon-svg/arrow-down.php';?>
                </div>
            </button>
            
            <div class="rex-feed-attr-dropdown-menu">
                <button type="button" id="rex-new-attr">
                    <?php echo esc_attr__( 'New Attribute', 'rex-product-feed' ) ?>
                </button>
                <button type="button" id="rex-new-custom-attr">
                    <?php echo esc_attr__( 'New Custom Attribute', 'rex-product-feed' ) ?>
                </button>
            </div>
        </div>

    </div>

    <?php
    $current_feed_id    = isset( $get[ 'get' ][ 'post' ] ) ? absint( $get[ 'get' ][ 'post' ] ) : get_the_ID();
    $is_new_feed        = empty( $current_feed_id ) || 'auto-draft' === get_post_status( $current_feed_id ) || ( isset( $GLOBALS['pagenow'] ) && 'post-new.php' === $GLOBALS['pagenow'] );
    $saved_value        = get_post_meta( $current_feed_id, '_rex_feed_analytics_params_options', true );
    $saved_value        = $saved_value ?: get_post_meta( $current_feed_id, 'rex_feed_analytics_params_options', true );
    $should_show_notice = $is_new_feed || 'yes' !== $saved_value;

    if ( $should_show_notice ) :
        if ( $is_new_feed ) {
            $utm_notice_msg = __( 'UTM is enabled by default for analytics', 'rex-product-feed' );
            $utm_checked    = 'checked="checked"';
        } else {
            $utm_notice_msg = __( 'Enable UTM tracking for analytics', 'rex-product-feed' );
            $utm_checked    = '';
        }
    ?>
    <div class="rex-feed-utm-mapping-notice">
        <span class="rex-feed-utm-notice-badge"><?php echo esc_html( $utm_notice_msg ); ?></span>
        <div class="wpfm-switcher">
            <input class="switch-input" type="checkbox" id="rex-feed-footer-utm-toggle" <?php echo esc_attr( $utm_checked ); ?>>
            <label class="lever" for="rex-feed-footer-utm-toggle"></label>
        </div>
    </div>
    <?php endif; ?>

    <div class="rex-feed-publish-btn">
        <span class="spinner"></span>
        <a id="rex-bottom-preview-btn" class="bottom-preview-btn">
            <?php echo esc_attr__( 'Preview Feed', 'rex-product-feed' ) ?>
        </a>
        <a id="rex-bottom-publish-btn" class="rex-new-custom-btn bottom-publish-btn">
            <?php echo esc_attr__( 'Publish', 'rex-product-feed' ) ?>
        </a>
    </div>
</div>
