<?php
if ( ! function_exists( 'wpfm_hierarchical_product_category_tree' ) ) {
	/**
	 * Print hierarchical product categories as category mapping rows.
	 *
	 * Each row has the store category name with its product count, the parent
	 * path (child categories only) and an empty Google category input. The category
	 * mapping script fills the inputs from the map being opened.
	 *
	 * @since 1.0.0
	 * @since 7.14.4 Shows the parent path instead of a `--` prefix; added `$parent_names`.
	 *               `$config` is no longer used (rows are filled by the script).
	 *
	 * @param int      $cat          Parent term ID to list children of (0 = top level).
	 * @param array    $config       Unused; kept for backward compatibility.
	 * @param string[] $parent_names Names of the ancestors of `$cat`, top first.
	 */
	function wpfm_hierarchical_product_category_tree( $cat, $config = array(), $parent_names = array() ) {
		$args = array(
			'parent'        => $cat,
			'hide_empty'    => false,
			'no_found_rows' => true,
		);

		$next = get_terms( 'product_cat', $args );
		if ( $next && ! is_wp_error( $next ) ) :
			foreach ( $next as $cat ) :
				$input_id = 'wpfm-category-' . $cat->term_id;

				ob_start();?>
				<div class='single-category' data-term-id='<?php echo esc_attr( $cat->term_id ); ?>'>
					<label class='label' for='<?php echo esc_attr( $input_id ); ?>'>
						<span class='label__name'><?php echo esc_html( $cat->name ) . ' (' . esc_html( number_format_i18n( (int) $cat->count ) ) . ')'; ?></span>
						<?php if ( $parent_names ) : ?>
							<span class='label__parent'><?php echo esc_html( implode( ' › ', $parent_names ) ); ?></span>
						<?php endif; ?>
					</label>
					<div class='input-field'>
						<input class='category-suggest' type='hidden' name='category-<?php echo esc_attr( $cat->term_id ); ?>' value=''/>
						<button type='button' id='<?php echo esc_attr( $input_id ); ?>' class='wpfm-catmap-combo' aria-haspopup='listbox' aria-expanded='false'>
							<span class='wpfm-catmap-combo__value' hidden>
								<span class='wpfm-catmap-combo__leaf'></span>
								<span class='wpfm-catmap-combo__path'></span>
							</span>
							<span class='wpfm-catmap-combo__placeholder'><?php esc_html_e( 'Select a category', 'rex-product-feed' ); ?></span>
						</button>
					</div>
				</div>
				<?php
				echo ob_get_clean();

				wpfm_hierarchical_product_category_tree( $cat->term_id, $config, array_merge( $parent_names, array( $cat->name ) ) );
			endforeach;
		endif;
	}
}


if ( ! function_exists( 'is_wpfm_logging_enabled' ) ) {
	/**
	 * Check if logging is enabled or not
	 *
	 * @return bool
	 */
	function is_wpfm_logging_enabled() {
		$enable_log = get_option( 'wpfm_enable_log', 'no' ) == 'yes' ? true : false;
		return $enable_log;
	}
}


if ( !function_exists( 'wpfm_get_feed_list' ) ) {
	/**
	 * Get all feed lists
	 *
	 * @param $schedule
	 * @return int[]|WP_Post[]
	 */
	function wpfm_get_feed_list( $schedule ) {
		$args  = array(
			'post_type'      => 'product-feed',
			'post_status'    => array( 'publish' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => 'rex_feed_schedule',
					'value' => $schedule,
				),
			),
		);
		$query = new WP_Query( $args );
		return $query->get_posts();
	}
}


if ( !function_exists( 'wpfm_get_cached_data' ) ) {
	/**
	 * Get wpfm transient by key
	 *
	 * @param $key
	 * @return false|mixed
	 */
	function wpfm_get_cached_data( $key ) {
		if ( empty( $key ) ) {
			return false;
		}
		return get_transient( '_wpfm_cache_' . $key );
	}
}


if ( !function_exists( 'wpfm_set_cached_data' ) ) {
	/**
	 * set wpfm transient by key
	 *
	 * @param $key
	 * @param $value
	 * @param int   $expiration
	 * @return bool
	 */
	function wpfm_set_cached_data( $key, $value, $expiration = 0 ) {
		if ( empty( $key ) ) {
			return false;
		}
		if ( !$expiration ) {
			$expiration = get_option( 'wpfm_cache_ttl', 3 * HOUR_IN_SECONDS );
		}
		$stored = set_transient( '_wpfm_cache_' . $key, $value, $expiration );
		if ( $stored ) {
			wpfm_register_cached_data_key( $key );
		}
		return $stored;
	}
}


if ( ! function_exists( 'wpfm_register_cached_data_key' ) ) {
	/**
	 * Remember a cache key that lives in a persistent object cache.
	 *
	 * Transients kept in Redis/Memcached never reach `wp_options`, so prefix and full purges
	 * cannot find them with SQL. The registry lets `wpfm_purge_cached_data()` delete them by name.
	 *
	 * @since 7.16.1
	 *
	 * @param string $key Cache key without the `_wpfm_cache_` prefix.
	 * @return void
	 */
	function wpfm_register_cached_data_key( $key ) {
		if ( ! wp_using_ext_object_cache() ) {
			return;
		}
		$keys = get_option( 'wpfm_cached_data_keys', array() );
		$keys = is_array( $keys ) ? $keys : array();
		if ( in_array( $key, $keys, true ) ) {
			return;
		}
		$keys[] = (string) $key;
		update_option( 'wpfm_cached_data_keys', $keys, false );
	}
}


if ( ! function_exists( 'wpfm_purge_cached_data' ) ) {
	/**
	 * Purge cached data stored as WordPress options.
	 *
	 * This function deletes cached data stored as WordPress options, with the option to delete either exact matches or use a LIKE query to match option names.
	 *
	 * Also clears matching transients held in a persistent object cache (Redis/Memcached),
	 * which the SQL deletes below cannot reach.
	 *
	 * @param string|null $key  The cache key or part of the key to be purged.
	 * @param bool        $like Set to true to use a LIKE query, or false to perform an exact match.
	 * @since 7.3.0
	 * @since 7.16.1 Clears persistent object cache entries too.
	 */
	function wpfm_purge_cached_data( $key = null, $like = false ) {
		global $wpdb;

		wpfm_purge_object_cached_data( $key, $like );

		if ( !empty( $key ) ) {
			if ( $like ) {
				// Use a LIKE query to delete transient options matching the key pattern.
				$query = "DELETE FROM $wpdb->options WHERE `option_name` LIKE %s OR `option_name` LIKE %s";
				$wpdb->query( $wpdb->prepare( $query, "_transient_timeout__wpfm_cache_{$key}%", "_transient__wpfm_cache_{$key}%" ) );
			} else {
				// Perform an exact match to delete transient options with the key.
				$query = "DELETE FROM $wpdb->options WHERE `option_name` = %s OR `option_name` = %s";
				$wpdb->query( $wpdb->prepare( $query, "_transient_timeout__wpfm_cache_{$key}", "_transient__wpfm_cache_{$key}" ) );
			}
		} else {
			// Purge all cached data when no specific key is provided.
			$query = "DELETE FROM $wpdb->options WHERE ({$wpdb->options}.option_name LIKE %s) OR ({$wpdb->options}.option_name LIKE %s)";
			$query = $wpdb->prepare( $query, '_transient_timeout__wpfm_cache%', '_transient__wpfm_cache_%' );
			$wpdb->query( $query ); // Delete transients matching the specified pattern.
		}
	}
}


if ( ! function_exists( 'wpfm_purge_object_cached_data' ) ) {
	/**
	 * Delete cached data through the transient API so persistent object caches are cleared too.
	 *
	 * An exact key is always deleted with `delete_transient()`. Prefix and full purges use the
	 * key registry kept by `wpfm_register_cached_data_key()`, because object cache entries cannot
	 * be listed with SQL.
	 *
	 * @since 7.16.1
	 *
	 * @param string|null $key  The cache key or key prefix. Empty purges every registered key.
	 * @param bool        $like True when `$key` is a prefix.
	 * @return void
	 */
	function wpfm_purge_object_cached_data( $key = null, $like = false ) {
		if ( ! empty( $key ) && ! $like ) {
			delete_transient( '_wpfm_cache_' . $key );
		}

		if ( ! wp_using_ext_object_cache() ) {
			return;
		}

		$keys = get_option( 'wpfm_cached_data_keys', array() );
		if ( empty( $keys ) || ! is_array( $keys ) ) {
			return;
		}

		$remaining = array();
		foreach ( $keys as $registered_key ) {
			$registered_key = (string) $registered_key;
			$matches        = empty( $key )
				|| ( $like && 0 === strpos( $registered_key, (string) $key ) )
				|| ( ! $like && $registered_key === (string) $key );

			if ( $matches ) {
				delete_transient( '_wpfm_cache_' . $registered_key );
			} else {
				$remaining[] = $registered_key;
			}
		}

		if ( count( $remaining ) !== count( $keys ) ) {
			update_option( 'wpfm_cached_data_keys', $remaining, false );
		}
	}
}


if ( ! function_exists( 'wpfm_safe_unserialize' ) ) {
	/**
	 * Unserialize a value without ever instantiating a class.
	 *
	 * Drop-in replacement for `maybe_unserialize()` / `unserialize()` on data read from the
	 * database, an import file or a remote response. Strings that `is_serialized()` rejects,
	 * including the `C:` custom-serialization format, are returned untouched and never
	 * unserialized. Objects inside serialized input become `__PHP_Incomplete_Class`, so no
	 * `__wakeup()` / `__destruct()` of a real class can run.
	 *
	 * @since 7.14.2
	 *
	 * @param mixed $data Value to unserialize.
	 * @return mixed Unserialized value, `false` when a serialized string is malformed, or
	 *               `$data` itself when it is not serialized.
	 */
	function wpfm_safe_unserialize( $data ) {
		if ( ! is_string( $data ) || ! is_serialized( $data ) ) {
			return $data;
		}

		return @unserialize( trim( $data ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- allowed_classes is false.
	}
}


if ( ! function_exists( 'wpfm_contains_object' ) ) {
	/**
	 * Check whether a value is, or holds at any depth, an object.
	 *
	 * `wpfm_safe_unserialize()` turns objects into `__PHP_Incomplete_Class`, but a nested one
	 * still survives inside the returned array. Re-serializing it keeps the original class name,
	 * so a later read through core's `maybe_unserialize()` would instantiate the real class.
	 * Callers that persist unserialized data use this to reject such payloads.
	 *
	 * @since 7.14.2
	 *
	 * @param mixed $value Value to inspect.
	 * @return bool True when `$value` is an object or an array containing one.
	 */
	function wpfm_contains_object( $value ): bool {
		if ( is_object( $value ) ) {
			return true;
		}

		if ( ! is_array( $value ) ) {
			return false;
		}

		$stack = array( $value );

		while ( $stack ) {
			$current = array_pop( $stack );

			foreach ( $current as $item ) {
				if ( is_object( $item ) ) {
					return true;
				}

				if ( is_array( $item ) ) {
					$stack[] = $item;
				}
			}
		}

		return false;
	}
}


if ( ! function_exists( 'wpfm_replace_special_char' ) ) {
	function wpfm_replace_special_char( $feed ) {
		if ( empty( $feed ) || ! is_string( $feed ) ) {
			return $feed;
		}
		return str_replace(
			array( '&#8226;', '&#8221;', '&#8220;', '&#8217;', '&#8216;', '&trade;', '&amp;trade;', '&reg;', '&amp;reg;', '&deg;', '&amp;deg;', '&#xA9;' ),
			array( '•', '”', '“', '’', '‘', '™', '™', '®', '®', '°', '°', '©' ),
			$feed
		);
	}
}


if ( ! function_exists( 'wpfm_is_aelia_active' ) ) {
	/**
	 * @desc check if aelia is active.
	 *
	 * @return bool
	 * @since 7.0.0
	 */
	function wpfm_is_aelia_active() {
		$active_plugings         = get_option( 'active_plugins' );
		$aelia_plugin            = 'woocommerce-aelia-currencyswitcher/woocommerce-aelia-currencyswitcher.php';
		$aelia_foundation_plugin = 'wc-aelia-foundation-classes/wc-aelia-foundation-classes.php';

		return in_array( $aelia_plugin, $active_plugings ) && in_array( $aelia_foundation_plugin, $active_plugings );
	}
}

if ( ! function_exists( 'wpfm_is_wpml_active' ) ) {
	/**
	 * @desc check if `WPML Multilingual CMS` is active.
	 *
	 * @return bool
	 * @since 7.0.0
	 */
	function wpfm_is_wpml_active() {
		return defined( 'ICL_SITEPRESS_VERSION' );
	}
}

if ( ! function_exists( 'wpfm_is_feed_editor_v2_enabled' ) ) {
	/**
	 * @desc Single source of truth for whether the new (React) feed editor UI
	 *       is enabled. Off by default — the legacy metabox editor remains the
	 *       experience for all existing installs until explicitly opted in.
	 *       Checked by both the new bundle's enqueue gate and the legacy
	 *       metabox suppression gate; keep both consumers pointed at this one
	 *       function rather than re-reading the option directly.
	 *
	 * @return bool
	 * @since 7.5.0
	 */
	function wpfm_is_feed_editor_v2_enabled() {
		return (bool) apply_filters( 'wpfm_feed_editor_v2_enabled', 'yes' === get_option( 'rex_wpfm_feed_editor_v2', 'no' ) );
	}
}

if ( ! function_exists( 'wpfm_is_polylang_active' ) ) {
	/**
	 * @desc check if Polylang is active.
	 *
	 * @return bool
	 * @since 7.0.1
	 */
	function wpfm_is_polylang_active() {
		return defined( 'POLYLANG_VERSION' ) || defined( 'POLYLANG_PRO' );
	}
}


if ( ! function_exists( 'wpfm_is_yoast_active' ) ) {
	/**
	 * @desc check if YOAST is active.
	 *
	 * @return bool
	 * @since 7.0.0
	 */
	function wpfm_is_yoast_active() {
		$active_plugings = get_option( 'active_plugins' );
		$yoast           = 'wordpress-seo/wp-seo.php';

		return in_array( $yoast, $active_plugings );
	}
}


if ( ! function_exists( 'wpfm_is_wmc_active' ) ) {
	/**
	 * @desc check if WooCommerce Multicurrency plugin is active.
	 *
	 * @return bool
	 * @since 7.0.0
	 */
	function wpfm_is_wmc_active() {
		$active_plugings = get_option( 'active_plugins' );
		$wmc             = 'woocommerce-multi-currency/woocommerce-multi-currency.php';
		$wmc_params      = get_option( 'woo_multi_currency_params', array() );
		return in_array( $wmc, $active_plugings ) && !empty( $wmc_params ) && isset( $wmc_params[ 'enable' ] ) && $wmc_params[ 'enable' ];
	}
}


if ( ! function_exists( 'wpfm_generate_csv_feed' ) ) {
	/**
	 * Generates CSV format
	 *
	 * @param $feed
	 * @param $file
	 * @param $separator
	 * @param $batch
	 * @return string
	 * @since 7.0.0
	 */
	function wpfm_generate_csv_feed( $feed, $file, $separator, $batch ) {
		$list = $feed;
		$list = is_array( $list ) ? $list : array();

		if ( $batch == 1 ) {
			if ( file_exists( $file ) ) {
				unlink( $file );
			}
		}
		else {
			array_shift( $list );
		}

		$file = fopen(
			$file,
			/**
			 * Allow developers to modify the file open mode for writing CSV files
			 *
			 * @param string $mode File open mode. (See: https://www.php.net/manual/en/function.fopen.php)
			 *
			 * @since 7.3.21
			 */
			apply_filters( 'rexfeed_csv_fopen_mode', 'a' )
		);

		if ( ! $file ) {
			return 'false';
		}

		flock( $file, LOCK_EX );

		foreach ( $list as $line ) {
			$lines = array();
			foreach ( $line as $l ) {
				$lines[] = wpfm_replace_special_char( $l );
			}

			if ( $separator === 'semi_colon' ) {
				fputcsv( $file, $lines, ';' );
			}
			elseif ( $separator === 'pipe' ) {
				fputcsv( $file, $lines, '|' );
			}
			else {
				fputcsv( $file, $lines );
			}
		}

		fflush( $file );
		flock( $file, LOCK_UN );
		fclose( $file );

		return 'true';
	}
}


if ( ! function_exists( 'wpfm_purge_browser_cache' ) ) {
	/**
	 * Clear browser cache
	 *
	 * @since 7.0.0
	 */
	function wpfm_purge_browser_cache() {
		header( "Expires: Tue, 01 Jan 2000 00:00:00 GMT" );
		header( "Last-Modified: " . gmdate( "D, d M Y H:i:s" ) . " GMT" );
		header( "Cache-Control: no-store, no-cache, must-revalidate, max-age=0" );
		header( "Cache-Control: post-check=0, pre-check=0", false );
		header( "Pragma: no-cache" );
	}
}


if ( ! function_exists( 'wpfm_switch_site_lang' ) ) {
	/**
	 * Switches the site language and WooCommerce Multilingual (WCML) currency if WPML and WCML are active.
	 *
	 * @param string $language      The language to switch to.
	 * @param string $wcml_currency The WCML currency to set.
	 *
	 * @since 7.3.26
	 */
	function wpfm_switch_site_lang( $language, $wcml_currency ) {
		if ( wpfm_is_wpml_active() ) {
			global $sitepress;
			$sitepress->switch_lang( $language );
		}

		if ( wpfm_is_wcml_active() ) {
			global $woocommerce_wpml;

            $woocommerce_wpml->multi_currency->set_client_currency( $wcml_currency );
			/**
			 * Run your custom functions right after the client currency for the front end is switched via AJAX requests.
			 *
			 * @param string $wcml_currency The new currency code is switched to, e.g. “USD”, “EUR”, etc.
			 *
			 * @since 7.3.26
			 */
			do_action('wcml_switch_currency', $wcml_currency);
		}
	}
}


if ( ! function_exists( 'rex_feed_get_roll_back_versions' ) ) {
	/**
	 * Get rollback versions of WPFM from the WordPress.org Plugin Info JSON API.
	 *
	 * Calls the HTTPS 1.2 JSON endpoint via wp_remote_get() instead of plugins_api() so
	 * third-party plugins' plugins_api filters are never invoked on the Settings page.
	 *
	 * @since 7.16.5
	 *
	 * @return string[] List of previous stable version numbers available for rollback.
	 *
	 * @src Inspired from Elementor roll back options
	 */
	function rex_feed_get_roll_back_versions() {
		$rollback_versions = get_transient( 'rex_feed_rollback_versions_' . WPFM_VERSION );
		if ( false === $rollback_versions ) {
			$max_versions = 5;
			$slug         = defined( 'WPFM_SLUG' ) ? sanitize_key( (string) WPFM_SLUG ) : 'best-woocommerce-feed';
			if ( '' === $slug ) {
				return array();
			}

			$url = add_query_arg(
				array(
					'action'  => 'plugin_information',
					'request' => array(
						'slug'   => $slug,
						'fields' => array(
							'sections'    => false,
							'screenshots' => false,
							'versions'    => true,
						),
					),
				),
				'https://api.wordpress.org/plugins/info/1.2/'
			);

			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 5,
				)
			);

			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				return array();
			}

			$plugin_information = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! is_array( $plugin_information ) || empty( $plugin_information['versions'] ) || ! is_array( $plugin_information['versions'] ) ) {
				return array();
			}

			$versions = $plugin_information['versions'];
			natsort( $versions );
			$versions = array_reverse( $versions );

			$rollback_versions = array();

			$current_index = 0;
			foreach ( $versions as $version => $download_link ) {
				if ( $max_versions <= $current_index ) {
					break;
				}

				$lowercase_version         = strtolower( $version );
				$is_valid_rollback_version = ! preg_match( '/(trunk|beta|rc|dev)/i', $lowercase_version );

				/**
				 * Is rollback version is valid.
				 *
				 * Filters the check whether the rollback version is valid.
				 *
				 * @param bool $is_valid_rollback_version Whether the rollback version is valid.
				 */
				$is_valid_rollback_version = apply_filters(
					'rex_feed_is_valid_rollback_version',
					$is_valid_rollback_version,
					$lowercase_version
				);

				if ( ! $is_valid_rollback_version ) {
					continue;
				}

				if ( version_compare( $version, WPFM_VERSION, '>=' ) ) {
					continue;
				}

				$current_index++;
				$rollback_versions[] = $version;
			}

			set_transient( 'rex_feed_rollback_versions_' . WPFM_VERSION, $rollback_versions, WEEK_IN_SECONDS );
		}

		return $rollback_versions;
	}
}


if ( ! function_exists( 'rex_feed_get_default_variable_attributes' ) ) {
	/**
	 * Get variable product default attributes
	 *
	 * @param $product
	 * @return mixed
	 */
	function rex_feed_get_default_variable_attributes( $product ) {
		if ( $product ) {
			if ( method_exists( $product, 'get_default_attributes' ) ) {
				return $product->get_default_attributes();
			}
			else {
				return $product->get_variation_default_attributes();
			}
		}
		return array();
	}
}


if ( ! function_exists( 'rex_feed_find_matching_product_variation' ) ) {
	/**
	 * Get matching variation
	 *
	 * @param $product
	 * @param $attributes
	 * @return mixed
	 * @throws Exception
	 */
	function rex_feed_find_matching_product_variation( $product, $attributes ) {
		foreach ( $attributes as $key => $value ) {
			if ( strpos( $key, 'attribute_' ) === 0 ) {
				continue;
			}
			unset( $attributes[ $key ] );
			$attributes[ sprintf( 'attribute_%s', $key ) ] = $value;
		}
		if ( class_exists( 'WC_Data_Store' ) ) {
			$data_store = WC_Data_Store::load( 'product' );
			return $data_store->find_matching_product_variation( $product, $attributes );
		}
		else {
			return $product->get_matching_variation( $attributes );
		}
	}
}


if ( ! function_exists( 'rex_feed_get_product_price' ) ) {
	/**
	 * Gets product price
	 *
	 * @param $product
	 * @return int|mixed|string
	 * @throws Exception
	 */
	function rex_feed_get_product_price( $product ) {
		if ( $product && !is_wp_error( $product ) ) {
			if ( $product->is_type( 'variable' ) ) {
				$default_variations = rex_feed_get_default_variable_attributes( $product );
				if ( $default_variations ) {
					$variation_id = rex_feed_find_matching_product_variation( $product, $default_variations );
					if ( $variation_id ) {
						$_variation_product = wc_get_product( $variation_id );
						return $_variation_product->get_regular_price();
					}
				}
				else {
					return $product->get_variation_regular_price();
				}
			}
			elseif ( $product->is_type( 'grouped' ) ) {
				return rex_feed_get_grouped_price( $product, '_regular_price' );
			}
			elseif ( $product->is_type( 'composite' ) ) {
				return $product->get_composite_regular_price();
			}
			elseif ( $product->is_type( 'bundle' ) ) {
				return $product->get_bundle_price();
			}
			return $product->get_regular_price();
		}
		return '';
	}
}


if ( ! function_exists( 'rex_feed_get_grouped_price' ) ) {
	/**
	 * Get grouped price
	 *
	 * @since    2.0.3
	 */
	function rex_feed_get_grouped_price( $product, $type ) {
		if ( $product ) {
			$groupProductIds = $product->get_children();
			$price           = 99999999;

			if ( !empty( $groupProductIds ) ) {
				foreach ( $groupProductIds as $id ) {
					if ( get_post_meta( $id, $type, true ) !== '' ) {
						$price = $price > get_post_meta( $id, $type, true ) ? get_post_meta( $id, $type, true ) : $price;
					}
				}
				if ( $price === 99999999 ) {
					$price = '';
				}
			}
			return $price;
		}
		return '';
	}
}


if ( !function_exists( 'rex_feed_get_sanitized_get_post' ) ) {
	/**
	 * Gets sanitized $_GET and $_POST data or given data
	 *
	 * @return array
	 */
	function rex_feed_get_sanitized_get_post( $data = array() ) {
		if ( is_array( $data ) && !empty( $data ) ) {
			return filter_var_array( $data, FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		}
		return array(
			'get'     => filter_input_array( INPUT_GET, FILTER_SANITIZE_FULL_SPECIAL_CHARS ),
			'post'    => filter_input_array( INPUT_POST, FILTER_SANITIZE_FULL_SPECIAL_CHARS ),
			'request' => filter_var_array( $_REQUEST, FILTER_SANITIZE_FULL_SPECIAL_CHARS ),
		);
	}
}


if ( ! function_exists( 'rex_feed_sanitize_row_keys' ) ) {
	/**
	 * Filter feed configuration or filter row arrays to keep only safe row keys.
	 *
	 * Keeps integer keys and string keys matching /^[A-Za-z0-9_-]+$/ and drops
	 * any other keys to prevent DOM/attribute injection via array keys.
	 *
	 * @since 7.16.2
	 *
	 * @param array $rows   Raw configuration or filter rows keyed by row ID.
	 * @param bool  $nested Whether to also sanitize keys of child arrays (for grouped filters).
	 * @return array Sanitized rows with only valid keys retained.
	 */
	function rex_feed_sanitize_row_keys( array $rows, bool $nested = false ): array {
		$sanitized = array();

		foreach ( $rows as $key => $value ) {
			if ( ! is_int( $key ) && ( ! is_string( $key ) || 1 !== preg_match( '/^[A-Za-z0-9_-]+$/', $key ) ) ) {
				continue;
			}

			if ( $nested && is_array( $value ) ) {
				$value = rex_feed_sanitize_row_keys( $value, false );
			}

			$sanitized[ $key ] = $value;
		}

		return $sanitized;
	}
}


if ( !function_exists( 'rex_feed_is_valid_xml' ) ) {
	/**
	 * @desc Check if a given xml file is valid.
	 * @since 7.2.9
	 * @param $file_url
	 * @return mixed|void
	 */
	function rex_feed_is_valid_xml( $file_url, $feed_id, $merchant_name ) {
		if ( 'marktplaats' === $merchant_name ) {
			$namespace = 'http://admarkt.marktplaats.nl/schemas/1.0';
		}
		else {
			$namespace = '';
		}

		libxml_use_internal_errors( true );
		$sxe        = simplexml_load_file( $file_url, 'SimpleXMLElement', 0, $namespace );
		$xml_errors = libxml_get_errors();
		return apply_filters( 'rex_feed_is_valid_xml', $sxe && empty( $xml_errors ), $sxe, $xml_errors, $feed_id );
	}
}


if ( !function_exists( 'rex_feed_is_wpfm_pro_active' ) ) {
	/**
	 * @desc Check if WPFM Pro is activated
	 * @since 7.2.20
	 * @return bool
	 */
	function rex_feed_is_wpfm_pro_active() {
		$active_plugings = get_option( 'active_plugins' );
		$wpfm_pro        = 'best-woocommerce-feed-pro/rex-product-feed-pro.php';
		return in_array( $wpfm_pro, $active_plugings ) || is_plugin_active_for_network( $wpfm_pro );
	}
}


if ( ! function_exists( 'wpfm_is_discount_rules_asana_plugins_active' ) ) {
    /**
     * @desc check if Discount Rules and Dynamic Pricing for WooCommerce
     * by Asana Plugins is active.
     *
     * @return bool
     * @since 7.2.20
     */
    function wpfm_is_discount_rules_asana_plugins_active() {
        $active_plugings  = get_option( 'active_plugins', [] );
        $asana_plugin     = 'easy-woocommerce-discounts/easy-woocommerce-discounts.php';
        $asana_plugin_pro = 'easy-woocommerce-discounts-pro/easy-woocommerce-discounts.php';

        return in_array( $asana_plugin, $active_plugings ) || in_array( $asana_plugin_pro, $active_plugings ) || is_plugin_active_for_network( $asana_plugin ) || is_plugin_active_for_network( $asana_plugin_pro );
    }
}


if ( ! function_exists( 'wpfm_get_abandoned_child' ) ) {
	/**
	 * @desc Get abandoned WooCommerce variation product ids
	 * @param $skip
	 * @param $offset
	 * @param $current_batch
	 * @param $per_batch
	 * @param $total_batch
	 * @param $products
	 * @return array|int[]|WP_Post[]
	 * @since 7.2.0
	 */
	function wpfm_get_abandoned_child( $skip = false, $offset = 0, $current_batch = 1, $per_batch = 0, $total_batch = 0, $products = array() ) {
        $child_ids = [];
		if ( !$skip ) {
			$product_info = Rex_Product_Feed_Ajax::get_product_number( array() );
			$total_batch  = $product_info[ 'total_batch' ];
			$per_batch    = get_option( 'rex-wpfm-product-per-batch', $per_batch );
            $post_status  = [ 'draft' ];
            if ( 'no' === get_option( 'wpfm_allow_private', 'no' ) ) {
                $post_status[] = 'private';
            }

            $query = 'SELECT child.ID FROM %1s AS child ';
            $query .= 'JOIN %1s AS parent ';
            $query .= 'ON child.post_parent = parent.ID ';
            $query .= 'WHERE child.post_type = %s ';
            $query .= 'AND parent.post_type = %s ';
            $query .= 'AND parent.post_status IN(';
            $query .= implode( ', ', array_fill(0, count($post_status), '%s') ) . ')';

            global $wpdb;
            $query = $wpdb->prepare( $query, $wpdb->posts, $wpdb->posts, 'product_variation', 'product', ...$post_status );
			$child_ids = $wpdb->get_col( $query );
		}

		$args = array(
			'post_type'        => 'product_variation',
			'fields'           => 'ids',
			'post_parent'      => 0,
			'post_status'      => 'publish',
			'posts_per_page'   => $per_batch,
			'offset'           => $offset,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'cache_results'    => false,
			'suppress_filters' => true,
		);

		$products = array_merge( get_posts( $args ), $products );
        $products = is_array( $child_ids ) && !empty( $child_ids ) ? array_merge( $child_ids, $products ) : $products;

		if ( $total_batch != $current_batch ) {
			$current_batch = (int) $current_batch + 1;
			$offset        = (int) $offset + (int) $per_batch;
			return wpfm_get_abandoned_child( true, $offset, $current_batch, $per_batch, $total_batch, $products );
		}
		return $products;
	}
}

if ( !function_exists( 'wpfm_get_woocommerce_shop_name' ) ) {
	/**
	 * @desc Get the WooCommerce shop name
	 * @return string
	 * @since 7.2.21
	 */
	function wpfm_get_woocommerce_shop_name() {
		$wc_shop_page_id = get_option( 'woocommerce_shop_page_id' );
		return get_the_title( $wc_shop_page_id );
	}
}

if( !function_exists( 'wpfm_get_woocommerce_shop_name' ) ) {
    /**
     * @desc Get the WooCommerce shop name
     * @return string
     * @since 7.2.21
     */
    function wpfm_get_woocommerce_shop_name() {
        $wc_shop_page_id = get_option( 'woocommerce_shop_page_id' );
        return get_the_title( $wc_shop_page_id );
    }
}

if( !function_exists( 'wpfm_restructure_custom_filter_args' ) ) {
    /**
     * Restructure old version custom filter args structure
     *
     * @param array $filters Custom filter options
     * @return array
     * @since 7.3.0
     */
    function wpfm_restructure_custom_filter_args( $filters ) {
        return isset( $filters[ 0 ][ 0 ] ) ? $filters : [ $filters ];
    }
}
if ( !function_exists( 'wpfm_get_the_term_path' ) ) {

	/**
	 * Get term path
	 *
	 * @param string|int $id ID
	 * @param string     $taxonomy Taxonomy
	 * @param string     $sep Separator
	 * @param bool       $is_visited If already visited
	 *
	 * @return array|string|WP_Error|WP_Term|null
	 */
	function wpfm_get_the_term_path( $id, $taxonomy, $sep = '', $is_visited = false ) {
		$term = get_term( $id, $taxonomy );
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		$name = $term->name;
		if ( $is_visited ) {
			$path = '';
		}
		else {
			$path = 'Home';
		}
		if ( $term->parent && ( $term->parent != $term->term_id ) ) {
			$path .= function_exists( 'wpfm_get_the_term_path' ) ? wpfm_get_the_term_path( $term->parent, $taxonomy, $sep, true ) : '';
		}
		$path .= $sep . $name;
		return $path;
	}
}

if ( !function_exists( 'rex_feed_get_allowed_kseser' ) ) {

	/**
	 * @return array
	 */
	function rex_feed_get_allowed_kseser() {
		$allowed_html_post = wp_kses_allowed_html( 'post' );
		$allowed_html      = array(
			'option' => array(
				'value'    => true,
				'selected' => true,
			),
			'mark'   => array(
				'class' => true,
			),
			'span'   => array(
				'class' => true,
			),
		);

		return array_merge( $allowed_html_post, $allowed_html );
	}
}

if ( !function_exists( 'rexfeed_is_woocommerce_brand_active' ) ) {

	/**
	 * Helper function to check if WooCommerce brand plugin is active
	 *
	 * @return bool
	 * @since 7.3.5
	 */
	function rexfeed_is_woocommerce_brand_active() {
		$woocommerce_brand = 'woocommerce-brands/woocommerce-brands.php';
		$is_active   = false;
		if( is_multisite() ) {
			$plugins = get_site_option( 'active_sitewide_plugins', [] );
			$is_active = isset( $plugins[ $woocommerce_brand ] );
		}
		$plugins = get_option( 'active_plugins', [] );

		return $is_active ?: in_array( $woocommerce_brand, $plugins );
	}
}

if ( ! function_exists( 'wpfm_is_wcml_active' ) ) {
	/**
	 * Check if `WooCommerce Multilingual & Multicurrency` plugin is active
	 *
	 * @return bool
	 * @since 7.3.17
	 */
	function wpfm_is_wcml_active() {
		if ( defined( 'WCML_VERSION' ) ) {
			$wcml_settings = get_option( '_wcml_settings', [] );
			return !empty( $wcml_settings[ 'enable_multi_currency' ] );
		}
		return false;
	}
}

if ( ! function_exists( 'wpfm_is_rex_dynamic_discount_active' ) ) {
    /**
     * check if WooCommerce Dynamic Discount [by RexTheme] is active.
     *
     * @return bool
     * @since 7.4.1
     */
    function wpfm_is_rex_dynamic_discount_active() {
        return defined( 'REX_DYNAMIC_DISCOUNT_VERSION' );
    }
}

if( ! function_exists('wpfm_aioseo_is_active')){
	/**
	 * Check if All in One SEO Pack is active
	 *
	 * @return bool
	 * @since 7.4.10
	 */
	function wpfm_aioseo_is_active(){
		return function_exists( 'aioseo' );
	}
}

if ( ! function_exists( 'wpfm_get_wc_parent_product' ) ) {
	/**
	 * Retrieves the parent product ID for a WooCommerce product.
	 *
	 * @param int $product_id The ID of the product for which to find the parent.
	 *
	 * @global object $wpdb WordPress database access abstraction object.
	 *
	 * @return string|null Returns the parent product ID if found, otherwise null.
	 * @since 7.4.20
	 */
	function wpfm_get_wc_parent_product( $product_id ) {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( "SELECT `post_parent` FROM %i WHERE `ID`=%d", [ $wpdb->posts, $product_id ] ) );
	}
}

if ( ! function_exists( 'wpfm_is_translatePress_active' ) ) {
	/**
	 * @desc check if TranslatePress is active.
	 *
	 * @return bool
	 * @since 7.4.20
	 */
	function wpfm_is_translatePress_active() {
		return defined( 'TRP_PLUGIN_VERSION' );
	}
}

if( ! function_exists( 'wpfm_is_curcy_active' ) ) {
    /**
     * @desc check if WooCommerce Multi Currency is active.
     *
     * @return bool
     * @since 7.4.20
     */
    function wpfm_is_curcy_active() {
        return defined( 'WOOMULTI_CURRENCY_F_VERSION' );
    }
}


if ( !function_exists( 'rexfeed_get_variable_parent_product_price' ) ) {
	/**
	 * Get the price of the default variation for a variable product.
	 *
	 * @param WC_Product $product The variable product object.
	 * @param string $type The type of price to retrieve (e.g., 'regular_price', 'sale_price').
	 *
	 * @return string The price of the default variation or an empty string if not found.
	 *
	 * @since 7.4.24
	 */
	function rexfeed_get_variable_parent_product_price( WC_Product $product, string $type ) {
		$default_attributes = rex_feed_get_default_variable_attributes( $product );

		if ( !empty( $default_attributes ) ) {
			$variation_id = rex_feed_find_matching_product_variation( $product, $default_attributes );
			if ( !empty( $variation_id ) ) {
				$_variation_product = wc_get_product( $variation_id );
				$method             = "get{$type}";
				$product_price      = method_exists( $_variation_product, $method ) ? $_variation_product->$method() : '';
			}
		}
		else {
			$method        = "get_variation{$type}";
			$product_price = method_exists( $product, $method ) ? $product->$method() : '';
		}
		return $product_price ?? '';
	}
}

if ( !function_exists( 'wpfm_utf8_decode' ) ) {
	/**
	 * Decodes a UTF-8 encoded string to ISO-8859-1 encoding.
	 *
	 * @param string $string The string to be decoded.
     *
	 * @return string The decoded string.
     *
     * @since 7.4.24
	 */
    function wpfm_utf8_decode( $string ) {
	    $utf8_to_iso88591 = [
		    "\xC2\xA0" => "\xA0", // Non-breaking space
		    "\xC2\xA1" => "\xA1", // Inverted exclamation mark
		    "\xC2\xA2" => "\xA2", // Cent sign
		    "\xC2\xA3" => "\xA3", // Pound sign
		    "\xC2\xA4" => "\xA4", // Currency sign
		    "\xC2\xA5" => "\xA5", // Yen sign
		    "\xC2\xA6" => "\xA6", // Broken bar
		    "\xC2\xA7" => "\xA7", // Section sign
		    "\xC2\xA8" => "\xA8", // Diaeresis
		    "\xC2\xA9" => "\xA9", // Copyright sign
		    "\xC2\xAA" => "\xAA", // Feminine ordinal indicator
		    "\xC2\xAB" => "\xAB", // Left-pointing double angle quotation mark
		    "\xC2\xAC" => "\xAC", // Not sign
		    "\xC2\xAD" => "\xAD", // Soft hyphen
		    "\xC2\xAE" => "\xAE", // Registered sign
		    "\xC2\xAF" => "\xAF", // Macron
		    "\xC2\xB0" => "\xB0", // Degree sign
		    "\xC2\xB1" => "\xB1", // Plus-minus sign
		    "\xC2\xB2" => "\xB2", // Superscript two
		    "\xC2\xB3" => "\xB3", // Superscript three
		    "\xC2\xB4" => "\xB4", // Acute accent
		    "\xC2\xB5" => "\xB5", // Micro sign
		    "\xC2\xB6" => "\xB6", // Pilcrow sign
		    "\xC2\xB7" => "\xB7", // Middle dot
		    "\xC2\xB8" => "\xB8", // Cedilla
		    "\xC2\xB9" => "\xB9", // Superscript one
		    "\xC2\xBA" => "\xBA", // Masculine ordinal indicator
		    "\xC2\xBB" => "\xBB", // Right-pointing double angle quotation mark
		    "\xC2\xBC" => "\xBC", // Vulgar fraction one quarter
		    "\xC2\xBD" => "\xBD", // Vulgar fraction one half
		    "\xC2\xBE" => "\xBE", // Vulgar fraction three quarters
		    "\xC2\xBF" => "\xBF", // Inverted question mark
		    "\xC3\x80" => "\xC0", // À
		    "\xC3\x81" => "\xC1", // Á
		    "\xC3\x82" => "\xC2", // Â
		    "\xC3\x83" => "\xC3", // Ã
		    "\xC3\x84" => "\xC4", // Ä
		    "\xC3\x85" => "\xC5", // Å
		    "\xC3\x86" => "\xC6", // Æ
		    "\xC3\x87" => "\xC7", // Ç
		    "\xC3\x88" => "\xC8", // È
		    "\xC3\x89" => "\xC9", // É
		    "\xC3\x8A" => "\xCA", // Ê
		    "\xC3\x8B" => "\xCB", // Ë
		    "\xC3\x8C" => "\xCC", // Ì
		    "\xC3\x8D" => "\xCD", // Í
		    "\xC3\x8E" => "\xCE", // Î
		    "\xC3\x8F" => "\xCF", // Ï
		    "\xC3\x90" => "\xD0", // Ð
		    "\xC3\x91" => "\xD1", // Ñ
		    "\xC3\x92" => "\xD2", // Ò
		    "\xC3\x93" => "\xD3", // Ó
		    "\xC3\x94" => "\xD4", // Ô
		    "\xC3\x95" => "\xD5", // Õ
		    "\xC3\x96" => "\xD6", // Ö
		    "\xC3\x97" => "\xD7", // ×
		    "\xC3\x98" => "\xD8", // Ø
		    "\xC3\x99" => "\xD9", // Ù
		    "\xC3\x9A" => "\xDA", // Ú
		    "\xC3\x9B" => "\xDB", // Û
		    "\xC3\x9C" => "\xDC", // Ü
		    "\xC3\x9D" => "\xDD", // Ý
		    "\xC3\x9E" => "\xDE", // Þ
		    "\xC3\x9F" => "\xDF", // ß
		    "\xC3\xA0" => "\xE0", // à
		    "\xC3\xA1" => "\xE1", // á
		    "\xC3\xA2" => "\xE2", // â
		    "\xC3\xA3" => "\xE3", // ã
		    "\xC3\xA4" => "\xE4", // ä
		    "\xC3\xA5" => "\xE5", // å
		    "\xC3\xA6" => "\xE6", // æ
		    "\xC3\xA7" => "\xE7", // ç
		    "\xC3\xA8" => "\xE8", // è
		    "\xC3\xA9" => "\xE9", // é
		    "\xC3\xAA" => "\xEA", // ê
		    "\xC3\xAB" => "\xEB", // ë
		    "\xC3\xAC" => "\xEC", // ì
		    "\xC3\xAD" => "\xED", // í
		    "\xC3\xAE" => "\xEE", // î
		    "\xC3\xAF" => "\xEF", // ï
		    "\xC3\xB0" => "\xF0", // ð
		    "\xC3\xB1" => "\xF1", // ñ
		    "\xC3\xB2" => "\xF2", // ò
		    "\xC3\xB3" => "\xF3", // ó
		    "\xC3\xB4" => "\xF4", // ô
		    "\xC3\xB5" => "\xF5", // õ
		    "\xC3\xB6" => "\xF6", // ö
		    "\xC3\xB7" => "\xF7", // ÷
		    "\xC3\xB8" => "\xF8", // ø
		    "\xC3\xB9" => "\xF9", // ù
		    "\xC3\xBA" => "\xFA", // ú
		    "\xC3\xBB" => "\xFB", // û
		    "\xC3\xBC" => "\xFC", // ü
		    "\xC3\xBD" => "\xFD", // ý
		    "\xC3\xBE" => "\xFE", // þ
		    "\xC3\xBF" => "\xFF", // ÿ
	    ];
	    return strtr($string, $utf8_to_iso88591);
    }
}

if ( !function_exists( 'rexfeed_get_trp_default_language' ) ) {
	/**
	 * Get the default language from TranslatePress settings.
	 *
	 * @return string The default language code.
     *
     * @since 7.4.25
	 */
	function rexfeed_get_trp_default_language() {
		$trp_settings = get_option( 'trp_settings', 'not_set' );
		return $trp_settings[ 'default-language' ] ?? 'en_US';
    }
}

if ( !function_exists( 'rexfeed_get_trp_url_slug' ) ) {
	/**
	 * Get the URL slug for a given language from TranslatePress settings.
	 *
	 * @param string $language The language code.
     *
	 * @return string The URL slug for the given language.
     *
     * @since 7.4.25
	 */
	function rexfeed_get_trp_url_slug( $language ) {
		$trp_settings = get_option( 'trp_settings', 'not_set' );
		return $trp_settings[ 'url-slugs' ][ $language ] ?? '';
    }
}


if( !function_exists('has_cfo_key')) {
    /**
     * Check if a condition/group has a CFO key.
     *
     * @param array $data
     * @return bool
     */
    function has_cfo_key(array $data) {
        foreach ($data as $key => $value) {
            if ($key === 'cfo') {
                return true;
            }

            if (is_array($value) && has_cfo_key($value)) {
                return true;
            }
        }
        return false;
    }
}

if( !function_exists('convert_old_to_new_structure')) {
    /**
     * Convert old structure to new structure
     * @param array $old_structure
     * @return array
     */
    function convert_old_to_new_structure($old_structure)
    {
        $new_structure = [];

        foreach ($old_structure as $key => $group) {
            if (is_numeric($key)) {
                $new_group = [];
                $filter_count = 0;

                foreach ($group as $filter_key => $filter) {
                    if (is_numeric($filter_key)) {
                        $new_group[$filter_count] = $filter;
                        if ($filter_count > 0) {
                            $new_group[$filter_count]['cfo'] = 'AND';
                        }

                        $filter_count++;
                    }
                }

                if (!empty($new_group)) {
                    $new_group['cfo'] = 'OR';
                    $new_structure[$key] = $new_group;
                }
            } else {
                $new_structure[$key] = $group;
            }
        }

        return $new_structure;
    }
}

if ( ! function_exists( 'wpfm_is_google_feed_merchant' ) ) {
    /**
     * Check if a given merchant is a Google feed merchant template.
     *
     * @param string $merchant Merchant identifier.
     * @return bool True if Google merchant template, false otherwise.
     * @since 7.4.35
     */
    function wpfm_is_google_feed_merchant( $merchant ) {
        if ( empty( $merchant ) || ! is_string( $merchant ) ) {
            return false;
        }

        $google_merchants = array(
            'google',
            'google_local_products',
            'google_local_products_inventory',
            'google_custom_search_ads',
            'google_Ad',
            'google_merchant_promotion',
            'google_dsa',
            'google_shopping_actions',
            'google_review',
            'google_manufacturer_center',
            'google_css_center',
            'google_hotel_ads',
            'google_express',
            'google_local_inventory_ads',
            'drm',
            'youtube_shopping',
        );

        return in_array( $merchant, $google_merchants, true ) || strpos( $merchant, 'google' ) === 0;
    }
}

if ( ! function_exists( 'wpfm_get_free_tier_initial_product_ids' ) ) {
	/**
	 * Retrieve the initial 200 product IDs from WooCommerce for the free tier limit.
	 *
	 * Ensures that filtering features in the free version only operate within the
	 * first 200 products of the store, preventing catalog limit bypasses.
	 *
	 * @since 7.13.1
	 *
	 * @return int[] Array of product IDs within the free limit.
	 */
	function wpfm_get_free_tier_initial_product_ids(): array {
		static $initial_ids = null;

		if ( null !== $initial_ids ) {
			return $initial_ids;
		}

		$post_status = array( 'publish' );
		if ( 'yes' === get_option( 'wpfm_allow_private', 'no' ) ) {
			$post_status[] = 'private';
		}

		$limit = defined( 'WPFM_FREE_MAX_PRODUCT_LIMIT' ) ? (int) WPFM_FREE_MAX_PRODUCT_LIMIT : 200;

		$query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => $post_status,
				'posts_per_page'         => $limit,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'cache_results'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$initial_ids = ! empty( $query->posts ) ? array_map( 'absint', (array) $query->posts ) : array();

		/**
		 * Filter the initial product IDs available to the free tier.
		 *
		 * @since 7.13.1
		 *
		 * @param int[] $initial_ids Array of initial product IDs.
		 */
		$initial_ids = apply_filters( 'wpfm_free_tier_initial_product_ids', $initial_ids );

		return $initial_ids;
	}
}
