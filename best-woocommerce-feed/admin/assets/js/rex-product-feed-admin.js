(function ($) {
    "use strict";

    let backup_data = [];
    let progressWidth = 0;
    let productLimitNoticeData = null;
    let productLimitStatusTimer = null;
    let productLimitStatusPollCount = 0;
    let rex_feed_scroll_state = null;
    let is_feed_submitting = false;
    const PRODUCT_LIMIT_NOTICE_TTL = 24 * 60 * 60 * 1000;
    const PRODUCT_LIMIT_NOTICE_STATUS_INTERVAL = 3000;
    const PRODUCT_LIMIT_NOTICE_MAX_STATUS_POLLS = 100;
    const REX_FEED_ATTR_MATCH_THRESHOLD = 0.75;
    const REX_FEED_ATTR_NOISE_WORDS = [
        "product",
        "item",
        "woocommerce",
        "woo",
        "wpfm",
        "default",
        "field",
        "from",
        "db",
        "without",
        "underscore",
        "the",
        "of",
        "with",
        "separator",
        "format",
    ];
    const REX_FEED_ATTR_SYNONYM_CLUSTERS = {
        title: ["title", "name"],
        brand: ["brand", "manufacturer", "make", "vendor", "producer", "oem", "designer"],
        gtin: ["gtin", "upc", "ean", "barcode", "jan", "isbn", "itf", "alg ean", "mantella ean"],
        mpn: ["mpn", "sku", "model", "model number", "part number", "number", "manufacturer part number"],
        weight: ["weight", "shipping weight"],
        length: ["length", "shipping length", "dimension length"],
        width: ["width", "shipping width", "dimension width"],
        height: ["height", "shipping height", "dimension height"],
        color: ["color", "colour", "shade"],
        size: ["size", "dimensions", "apparel size"],
        gender: ["gender", "sex", "target gender"],
        age_group: ["age group", "age", "age range", "target age"],
        material: ["material", "fabric", "composition"],
        pattern: ["pattern", "graphic", "print"],
        image: ["image", "image link", "featured image", "main image", "thumbnail image"],
        additional_image: [
            "additional image",
            "additional image link",
            "additional image 1",
            "additional image link 1",
            "additional image 2",
            "additional image link 2",
            "additional image 3",
            "additional image link 3",
            "additional image 4",
            "additional image link 4",
            "additional image 5",
            "additional image link 5",
            "additional image 6",
            "additional image link 6",
            "additional image 7",
            "additional image link 7",
            "additional image 8",
            "additional image link 8",
            "additional image 9",
            "additional image link 9",
            "additional image 10",
            "additional image link 10",
            "gallery image",
            "gallery image 1",
            "product gallery",
            "extra image",
        ],
        price: ["price", "regular price", "current price", "price tax"],
        sale_price: ["sale price", "discount price", "offer price", "special price", "sale price tax"],
        category: ["type", "category", "categories", "cats", "cats path"],
        stock: ["availability", "stock", "stock status", "in stock", "quantity", "inventory"],
        description: ["description", "body", "details"],
        short_desc: ["short desc", "short description", "excerpt", "summary", "brief"],
        url: ["link", "url", "permalink"],
        condition: ["condition", "state"],
        rating: ["rating", "rating average", "average rating", "rating total", "total rating", "reviews"],
        tax: ["tax", "tax class", "tax rate"],
        shipping: ["shipping", "shipping cost", "shipping class"],
    };
    let config_btn = rex_wpfm_admin_translate_strings.google_cat_map_btn;
    let optimize_pr_title_btn = rex_wpfm_admin_translate_strings.optimize_pr_title_btn;

    // Feed publish intent telemetry timing
    let pfmFeedCreateStartTime = Date.now();
    let pfmFeedActiveTimeMs = 0;
    let pfmFeedLastVisibleStart = Date.now();
    let pfmFeedLastActivity = Date.now();
    let pfmFeedHasTrackedPublish = false;

    if (typeof document !== "undefined" && typeof document.addEventListener === "function") {
        document.addEventListener("visibilitychange", function () {
            if (document.hidden) {
                pfmFeedActiveTimeMs += Date.now() - pfmFeedLastVisibleStart;
            } else {
                pfmFeedLastVisibleStart = Date.now();
            }
        });

        ["mousemove", "keydown", "click", "scroll"].forEach(function (evt) {
            window.addEventListener(evt, function () {
                pfmFeedLastActivity = Date.now();
            }, { passive: true });
        });
    }

    function rex_feed_lock_page_scroll() {
        if ( rex_feed_scroll_state ) {
            return;
        }

        rex_feed_scroll_state = {
            html_overflow: document.documentElement.style.overflow,
            html_height: document.documentElement.style.height,
            body_overflow: document.body.style.overflow,
        };

        $( "html" ).css({
            overflow: "hidden",
            height: "100%",
        });

        $( "body" ).css({
            overflow: "auto",
        });
    }

    function rex_feed_restore_page_scroll() {
        if ( ! rex_feed_scroll_state ) {
            return;
        }

        document.documentElement.style.overflow = rex_feed_scroll_state.html_overflow;
        document.documentElement.style.height = rex_feed_scroll_state.html_height;
        document.body.style.overflow = rex_feed_scroll_state.body_overflow;
        rex_feed_scroll_state = null;
    }

    $(function () {
        $(".meter > span").each(function () {
            $(this)
                .data("origWidth", $(this).width())
                .width(0)
                .animate(
                    {
                        width: $(this).data("origWidth"),
                    },
                    1200
                );
        });
        show_pending_product_limit_notice();
    });

    /**
     * All of the code for your admin-facing JavaScript source
     * should reside in this file.
     *
     * Note: It has been assumed you will write jQuery code here, so the
     * $ function reference has been prepared for usage within the scope
     * of this function.
     *
     * This enables you to define handlers, for when the DOM is ready:
     *
     * $(function() {
     *
     * });
     *
     * When the window is loaded:
     *
     * $( window ).load(function() {
     *
     * });
     *
     * ...and/or other possibilities.
     *
     * Ideally, it is not considered best practise to attach more than a
     * single DOM-ready or window-load handler for a particular page.
     * Although scripts in the WordPress core, Plugins and Themes may be
     * practising this, we should strive to set a better example in our own work.
     */

    $(document).on("ready", function (event) {
        if ( 'rex_feed_edit' === rex_wpfm_ajax.current_screen ) {
            rex_feed_niceselect(event);
            rex_feed_ebay_seller_fields();
            rex_feed_load_config_table(event);
            rex_feed_show_analytics_params(event);
            rex_feed_view_filter_metaboxes(event);
            rex_feed_manage_custom_cron_schedule_fields();
            rex_feed_load_custom_filter(event);
            rexfeed_set_init_form_data();
        } else if ( 'add' === rex_wpfm_ajax.current_screen) {
            rex_feed_load_config_table(event);
            rex_feed_show_analytics_params(event);
            rex_feed_load_custom_filter(event);
            rexfeed_set_init_form_data();
        } else if ( 'product-feed_page_wpfm-settings' === rex_wpfm_ajax.current_screen ) {
            rex_feed_settings_tab(event);
            rex_feed_process_rollback_button();
        }
        const isChecked = $( '#rex_feed_is_google_content_api' ).is( ':checked' );
        showGoogleMerchantContentApiContent( isChecked );
        const merchant = $('select#rex_feed_merchant').children().find( 'option:selected' ).val();
        handleGoogleMerchantApiContent( merchant );
        rex_feed_show_review_request(event);
        rex_feed_merchant_list_select2(event);
        default_category_mapping(event);

        let publish_btn_txt = $("#publish").val();
        $("#rex-bottom-publish-btn").text(publish_btn_txt);

        rex_feed_hide_all_admin_notices();

        rex_feed_delete_publish_btn_id();

        rex_feed_define_select2_fields();
    });

    /**
     * Add a new table-row and update it's
     */

    $(document).on("click", "#rex-new-attr", function () {
        let rowId = $(this).parent().parent().parent().parent().siblings("#config-table").find("tbody tr").last().attr("data-row-id");
        rowId = parseInt(rowId) + 1;
        let lastrow = $(this).parent().parent().parent().parent().siblings("#config-table").find("tbody tr:last");
        let parent = $(this).parent().parent().parent().parent().siblings("#config-table").parent();
        let filter = false;

        if (parent.hasClass("rex-feed-config-filter")) {
            filter = true;
        }

        const prefix_suffix = $(this)
            .parent()
            .parent()
            .parent()
            .parent()
            .siblings("#config-table")
            .find("tbody tr:first")
            .clone()
            .insertAfter(lastrow)
            .attr("data-row-id", rowId)
            .show()
            .children()
            .find('button[data-toggle="dropdown2"]')
            .get(0);

        setupDropdownArea(prefix_suffix);

        let $row = $(this)
            .parent()
            .parent()
            .parent()
            .parent()
            .siblings("#config-table")
            .find("[data-row-id='" + rowId + "']");

        $row.find("ul.dropdown-content.select-dropdown, .caret, .select-dropdown ").remove();
        $row.find("select.type-dropdown").removeClass("disable-custom-dropdown");

        updateFormNameAtts($row, rowId, filter);

        $row.find("select.attr-dropdown").val("");
        $row.find("select.type-dropdown").val("");
        $row.find("select.attr-val-dropdown").val("").removeData("rexFeedSuggestedValue");

        rex_feed_define_custom_fields_select2($row, rowId);
        rex_feed_auto_suggest_attribute_mapping($row, true);

        $('input[name="fc[' + rowId + '][limit]"]').attr("readonly", false);

        $('input[name="fc[' + rowId + '][st_value]"]').attr("readonly", false);

        backup_data[rowId] = {
            "select.attr-dropdown": "",
            "select.type-dropdown": "",
            "select.attr-val-dropdown": "",
            "select.sanitize-dropdown": [""],
            "select.default-sanitize-dropdown": [""],
            "input.attribute-val-static-field": "",
            "input.output-limit-field": 0,
            "input.rex-custom-attribute": "",
            "input.rex-prefix-field": "",
            "input.rex-suffix-field": "",
        };
    });

    /**
     * Add placeholder for dynamic pricing
     */

    $(document).on("click", ".meta-dropdown", function () {
        var is_premium = rex_wpfm_ajax.is_premium;

        if (is_premium == 1) {
            var rowId = $(this).parent().parent().attr("data-row-id");

            $(document).on("change", 'select[name="fc[' + rowId + '][meta_key]"]', function () {
                var value_selected = $(this).val();
                var prices = [
                    "price",
                    "current_price",
                    "sale_price",
                    "price_with_tax",
                    "current_price_with_tax",
                    "sale_price_with_tax",
                    "price_excl_tax",
                    "current_price_excl_tax",
                    "sale_price_excl_tax",
                    "price_db",
                    "current_price_db",
                    "sale_price_db",
                ];

                if ($.inArray(value_selected, prices) !== -1) {
                    $('input[name="fc[' + rowId + '][limit]"]').addClass("dynamic-placeholder");
                    $(this).addClass("dynamic-placeholder");
                } else {
                    $('input[name="fc[' + rowId + '][limit]"]').removeAttr("placeholder");
                    $('input[name="fc[' + rowId + '][limit]"]').removeClass("dynamic-placeholder");
                    $(this).removeClass("dynamic-placeholder");
                }
            });
        }
    });

    /**
     * add new custom attributes
     */
    $(document).on("click", "#rex-new-custom-attr", function () {
        let rowId = $(this).parent().parent().parent().parent().siblings("#config-table").find("tbody tr").last().attr("data-row-id");
        rowId = parseInt(rowId) + 1;
        let lastrow = $(this).parent().parent().parent().parent().siblings("#config-table").find("tbody tr:last");
        let parent = $(this).parent().parent().parent().parent().siblings("#config-table").parent();
        let filter = false;

        if (parent.hasClass("rex-feed-config-filter")) {
            filter = true;
        }

        const prefix_suffix = $(this)
            .parent()
            .parent()
            .parent()
            .parent()
            .siblings("#config-table")
            .find("tbody tr:first")
            .clone()
            .insertAfter(lastrow)
            .attr("data-row-id", rowId)
            .show()
            .children()
            .find('button[data-toggle="dropdown2"]')
            .get(0);

        setupDropdownArea(prefix_suffix);

        var $row = $(this)
            .parent()
            .parent()
            .parent()
            .parent()
            .siblings("#config-table")
            .find("[data-row-id='" + rowId + "']");
        $row.find("ul.dropdown-content.select-dropdown, .caret, .select-dropdown ").remove();
        $row.find("select.type-dropdown").removeClass("disable-custom-dropdown");

        $row.find("td:eq(0)").empty();
        $row.find("td:eq(0)").append(' <div class="attributes-wrapper"><p class="attr-full-name" style="display: none"></p><input type="text" class="rex-custom-attribute" name="fc[0][cust_attr]" value=""></div>');
        updateFormNameAtts($row, rowId, filter);

        $row.find("select.type-dropdown").val("");
        $row.find("select.attr-val-dropdown").val("").removeData("rexFeedSuggestedValue");

        rex_feed_define_custom_fields_select2($row, rowId);

        $('input[name="fc[' + rowId + '][limit]"]').attr("readonly", false);

        $('input[name="fc[' + rowId + '][st_value]"]').attr("readonly", false);

        backup_data[rowId] = {
            "select.attr-dropdown": "",
            "select.type-dropdown": "",
            "select.attr-val-dropdown": "",
            "select.sanitize-dropdown": [""],
            "select.default-sanitize-dropdown": [""],
            "input.attribute-val-static-field": "",
            "input.output-limit-field": 0,
            "input.rex-custom-attribute": "",
            "input.rex-prefix-field": "",
            "input.rex-suffix-field": "",
        };
    });

    /**
     * add new custom filter
     */
    $(document).on("click", "#rex-new-filter", function () {
        let rowId = $(this).siblings("#rex-feed-config-filter .rex__filter-table").children("#config-table").find("tbody tr").last().attr("data-row-id");
        rowId = parseInt(rowId) + 1;
        let lastrow = $(this).siblings("#rex-feed-config-filter .rex__filter-table").children("#config-table").find("tbody tr:last");

        $(this).siblings("#rex-feed-config-filter .rex__filter-table").children("#config-table").find("tbody tr:first").clone().insertAfter(lastrow).attr("data-row-id", rowId).show();

        let $row = $(this)
            .siblings("#rex-feed-config-filter .rex__filter-table")
            .children("#config-table")
            .find("tr[data-row-id='" + rowId + "']");
        $row.find("#rex-feed-config-filter ul.dropdown-content.select-dropdown, .caret, .select-dropdown ").remove();
        $row.find("select").select2();
        updateFormNameAtts($row, rowId, true);
    });

    /**
     * Delete a table-row and update all row-id
     * beneath it and their input attributes names.
     */
    $(document).on("click", "#config-table .delete-row", function () {
        var $nextRows, rowId;

        var table = $(this).closest("table");
        var parent = table.parent();

        // delete row and get it's row-id
        rowId = $(this).closest("tr").remove().data("row-id");

        if (parent.hasClass("rex-feed-config-filter")) {
            var filter = true;
        } else {
            filter = false;
        }

        // Gell the next rows
        if (rowId == 0) {
            $nextRows = $("#config-table tbody").children();
        } else {
            $nextRows = $("#config-table")
                .find("[data-row-id='" + (rowId - 1) + "']")
                .nextAll("tr");
        }

        // Update their row-id and name attributes
        $nextRows.each(function (index, el) {
            if (!$(el).css("display") == "none") {
                $(el).attr("data-row-id", rowId);
                updateFormNameAtts($(el), rowId, filter);
                rowId++;
            }
        });
    });

    $(document).on("click", ".rex-xml-popup__close-btn", function () {
        $("section.rex-xml-popup").hide();
    });

    $(document).on("click", "#wpfm-clear-batch, .wpfm-clear-batch", wpfm_clear_batch);

    $(document).on("click", "#wpfm-log-copy", wpfm_copy_log);

    $(document).on("click", "#publish, #rex-bottom-publish-btn, #rex-bottom-preview-btn", rex_feed_is_google_attribute_missing);

    $(document).on("click", "a#rex_google_missing_attr_okay_btn", get_product_number);

    $(document).on("click", "a#rex_google_missing_attr_cancel_btn, #rex_google_missing_attr_cross_btn", function () {
        $("section#rex_feed_google_req_attr_warning_popup").hide();
    });

    $(document).on("click", "#send-to-google", send_to_google);
    $(document).on("click", "#rex-migrate-to-merchant-api", migrate_to_merchant_api);

    $(document).on("click", ".rex-reset-btn", reset_form);

    $(document).on("click", "#wpfm-purge-cache", purge_transient_cache);

    $(document).on("click", "#btn_on_feed", purge_transient_cache_on_feed);

    $(document).on("click", "#rex_feed_abandoned_child_list_update_button", rex_feed_update_abandoned_child_list);

    $(document).on("click", "#wpfm-cleanup-jobs-btn", wpfm_cleanup_jobs);

    $(document).on("submit", "#wpfm-job-retention-form", wpfm_save_job_retention);

    // Trigger Based Review Request
    $(document).on("click", "#rex_rate_now, #rex_rate_not_now, #rex_rated_already", function (e) {
        let btn_id = $(this).attr("id");
        let show = true;
        let frequency = "";

        if ("rex_rate_now" === btn_id || "rex_rated_already" === btn_id) {
            if ("rex_rated_already" === btn_id) e.preventDefault();

            show = false;
            frequency = "never";
        } else if ("rex_rate_not_now" === btn_id) {
            e.preventDefault();
            show = false;
            frequency = "one_week";
        }

        const payload = {
            show: show,
            frequency: frequency,
        };

        wpAjaxHelperRequest("rexfeed-trigger-review-request", payload)
            .success(function (response) {
                $(".rex-feed-review").fadeOut();
                console.log("Woohoo! Awesome!!");
            })
            .error(function (response) {
                console.log("Uh, oh! Not Awesome!!");
                console.log("response.statusText");
            });
    });
    // Trigger Based Review Request ENDS

    // New changes messages
    $( document ).on( 'click', '#view_changes_btn', function ( e ) {
        wpAjaxHelperRequest( 'rexfeed-new-ui-changes-message' )
            .success( function ( response ) {
                $( '#rex_feed_new_changes_msg_content' ).fadeOut();
                console.log( 'Woohoo! Awesome!!' );
            } )
            .error( function ( response ) {
                console.log( 'Uh, oh! Not Awesome!!' );
                console.log( 'response.statusText' );
            } );
    } );
    // New changes messages ENDS

    $(document).on("click", "#rex-feed-settings-btn", function () {
        rex_feed_lock_page_scroll();

        $(".post-type-product-feed #wpcontent .clear").remove();
        $(".post-type-product-feed #wpcontent").append('<div id="body-overlay"></div>');
        $(".post-type-product-feed #wpcontent").append('<div class="clear"></div>');
        $("#rex_feed_product_settings").addClass("show-settings");

        // Variation options checkboxes exclusivity
        const variationCheckboxes = $('#rex_feed_variations, #rex_feed_default_variation, #rex_feed_cheapest_variation, #rex_feed_highest_variation, #rex_feed_first_variation, #rex_feed_last_variation');

        // Function to enforce exclusivity
        function enforceExclusivity(clickedCheckbox) {
            if ($(clickedCheckbox).is(':checked')) {
                variationCheckboxes.not(clickedCheckbox).prop('checked', false).removeAttr('checked');
            }
        }

        // Attach change event listener
        variationCheckboxes.on('change', function () {
            enforceExclusivity(this);
        });

        // Initial check on page load to handle pre-checked boxes
        let lastChecked = null;
        variationCheckboxes.each(function() {
            if ($(this).is(':checked')) {
                lastChecked = this;
            }
        });

        if (lastChecked) {
            enforceExclusivity(lastChecked);
        }
    });


    $(document).on("click", ".feed-settings .wpfm-switcher.disabled, .rexfeed-pro-disabled, .single-merchant.wpfm-pro .single-merchant__button", function (e) {
        e.preventDefault();
        
        // Track paywall hit event
        var feature_name = 'Unknown Feature';
        
        // Try to extract feature name from nearby elements
        if ($(this).closest('.single-merchant').length) {
            feature_name = $(this).closest('.single-merchant').find('.title').first().text().trim() || 'Pro Feature';
        } else if ($(this).attr('id')) {
            feature_name = $(this).attr('id').replace(/_/g, ' ');
        } else if ($(this).siblings('label').length) {
            feature_name = $(this).siblings('label').text().trim();
        }
        
        // Track the paywall hit event
        var payload = {
            action: 'rex_feed_track_paywall_hit',
            feature_name: feature_name,
            nonce: rex_wpfm_ajax.ajax_nonce
        };
        
        $.ajax({
            url: rex_wpfm_ajax.ajax_url,
            type: 'POST',
            data: payload
        });
        
        $("#rex_premium_feature_popup").show();
    });
    
    $(document).on("click", "#rex_premium_feature_close", function () {
        $("#rex_premium_feature_popup").hide();
    });
    
    // Track upgrade button clicks
    $(document).on("click", ".rex-premium-feature__btn, a[href*='pricing'], .wpfm-pro-cta", function (e) {
        var button_text = $(this).text().trim() || 'Upgrade Link';
        var button_location = 'unknown';
        
        // Determine button location
        if ($(this).hasClass('rex-premium-feature__btn')) {
            button_location = 'premium_feature_popup';
        } else if ($(this).hasClass('wpfm-pro-cta')) {
            button_location = 'settings_page';
        } else if ($(this).closest('.features-btn-area').length) {
            button_location = 'features_section';
        }
        
        // Track the upgrade clicked event
        var payload = {
            action: 'rex_feed_track_upgrade_clicked',
            button_text: button_text,
            button_location: button_location,
            nonce: rex_wpfm_ajax.ajax_nonce
        };
        
        $.ajax({
            url: rex_wpfm_ajax.ajax_url,
            type: 'POST',
            data: payload
        });
    });
    
    $(document).on("click", "#rex-pr-filter-btn", function () {
        rex_feed_lock_page_scroll();

        $(".post-type-product-feed #wpcontent .clear").remove();
        $(".post-type-product-feed #wpcontent").append('<div id="body-overlay"></div>');
        $(".post-type-product-feed #wpcontent").append('<div class="clear"></div>');
        $("#rex_feed_product_filters").addClass("show-filters");
    });

    $(document).on("click", "#rex_feed_filter_modal_close_btn", rexfeed_handle_filters_drawer_close );

    $(document).on("click", "#rex_feed_filter_save_btn", rexfeed_save_filters_data );

    $(document).on("click", "#rex_feed_settings_modal_close_btn", rex_close_settings_drawer );

    $(document).on( 'click', '#rex_abort_filter_changes', rex_close_filter_drawer );

    $(document).on( 'click', '#rex_abort_settings_changes', rex_close_settings_drawer );

    $(document).on( 'click', '#rex_save_filters', rexfeed_save_filters_data );

    $(document).on( 'click', '#rex_save_settings', rexfeed_save_settings_data );

    $(document).on("click", "ul.rex-settings__tabs li", rex_feed_settings_tab);

    $(document).on("click", ".rex-feed-rollback-button", rex_feed_rollback_confirmation);

    //   video setup wizard__video
    $(document).on("click", ".box-video", function () {
        $("iframe", this)[0].src += "&amp;autoplay=1";
        $(this).addClass("open");
    });

    $(document).on("click", "#rex_feed_custom_filter_button", rex_feed_load_custom_filter);

    $(document).on("click", "#rex-feed-system-status-copy-btn", rex_feed_copy_system_status);

    $(document).on("click", "#rex-feed-tour-guide-popup-no-thanks-btn, .rex-take-alert__close-btn", rex_feed_disable_tour_guide_popup);

    $(document).on("click", "a.wpfm-config-table-row-edit", rex_feed_enable_table_row_fields);

    $(document).on("click", "a.wpfm-config-table-row-edit-submit", rex_feed_submit_row_fields);

    $(document).on("click", "a.wpfm-config-table-row-edit-cancel", rex_feed_reset_row_fields);

    $(document).on("click", ".rex-feed-custom-filter__delete", rex_feed_remove_feed_filter_section);

    $(document).on("click", "div.flex-table-or-button-area button.custom-table-row-add,button.custom-table-row-and", rex_feed_add_or_condition);

    $(document).on("click", "span#rex_filters_changes_close, span#rex_settings_changes_close", function () {
        $( this ).parent().parent().parent().hide();
    } );

    $(document).on("click", "#rex_feed_product_settings input[type=checkbox], #rex_feed_product_filters input[type=checkbox]", function () {
        if ( $(this).is(':checked') ) {
            $(this).attr('checked', 'true');
        }
        else {
            $(this).removeAttr('checked');
        }
    } );

    /**
     * Event listener for Analytics Parameter options functionality.
     */
    $(document).on("change", "#rex_feed_analytics_params_options", rex_feed_show_analytics_params);

    /**
     * Event listener for footer UTM notice toggle synchronization.
     */
    $(document).on("change", "#rex-feed-footer-utm-toggle", function () {
        var checked = $(this).prop("checked");
        var $drawerToggle = $("#rex_feed_analytics_params_options");
        if ($drawerToggle.length && $drawerToggle.prop("checked") !== checked) {
            $drawerToggle.prop("checked", checked).trigger("change");
        }
    });

    /**
     * Auto-populate default UTM source and campaign when merchant is selected on a new feed.
     */
    $(document).on("change", "#rex_feed_merchant", function () {
        var merchant = $(this).val();
        if (merchant && merchant !== "-1") {
            var $sourceInput = $("#rex_feed_analytics_params_utm_source");
            var $campaignInput = $("#rex_feed_analytics_params_utm_campaign");
            var prevSource = "";
            if ($sourceInput.length) {
                prevSource = $sourceInput.val().trim();
                if (!prevSource || prevSource === "feed") {
                    $sourceInput.val(merchant);
                }
                $sourceInput.attr("placeholder", merchant);
            }
            if ($campaignInput.length) {
                var currentCampaign = $campaignInput.val().trim();
                if (!currentCampaign || currentCampaign === "auto-draft" || currentCampaign === "feed" || (prevSource && currentCampaign === prevSource)) {
                    $campaignInput.val(merchant);
                }
                $campaignInput.attr("placeholder", merchant);
            }
        }
    });

    /**
     * Event listener for Attribute type change functionality.
     */
    $(document).on("change", "select.type-dropdown", function () {
        let selected = $(this).find("option:selected").val();
        if (selected === "static") {
            $(this).closest("td").next("td").find(".meta-dropdown").hide();
            $(this).closest("td").next("td").find(".static-input").show();
        } else {
            $(this).closest("td").next("td").find(".static-input").hide();
            $(this).closest("td").next("td").find(".meta-dropdown").show();

            if (selected === "meta") {
                rex_feed_auto_suggest_attribute_mapping($(this).closest("tr"), false);
            }
        }
    });

    /**
     * Event listener for Filter Product.
     */
    $(document).on("change", "#rex_feed_products", rex_feed_view_filter_metaboxes);

    /**
     * Event listener for Merchant change functionality.
     */
    $(document).on("change", "#rex_feed_merchant", function () {
        rex_feed_load_config_table();
        rex_feed_ebay_seller_fields();
    });

    $(document).on("change", "#rex_feed_merchant", function () {
        let feed_merchant = $(this).find(":selected").val();


        if (feed_merchant === "custom") {
            if ("xml" === $("#rex_feed_feed_format").find(":selected").val()) {
                $(".rex_feed_custom_items_wrapper, .rex_feed_custom_wrapper, .rex_feed_custom_wrapper").fadeIn();
            }
        } else {
            $(".rex_feed_custom_items_wrapper, .rex_feed_custom_wrapper, .rex_feed_custom_wrapper").fadeOut();
        }
    });

    // Event listener on feed merchant option change
    // to hide/show yandex old price dropdown field
    $(document).on("change", "#rex_feed_merchant", function () {
        let feed_merchant = $(this).find(":selected").val();

        if ("yandex" === feed_merchant) {
            $(".rex_feed_yandex_old_price, .rex_feed_yandex_company_name").fadeIn();
        } else {
            $(".rex_feed_yandex_old_price, .rex_feed_yandex_company_name").fadeOut();
        }
    });

    /**
     * Triggers on feed merchant option change to hide/show hotline attribute dropdown field
     *
     * @event change
     *
     * @since 7.3.2
     */
    $(document).on("change", "#rex_feed_merchant", function () {
        let feed_merchant = $(this).find(":selected").val();

        if ("hotline" === feed_merchant) {
            $(".rex_feed_hotline_content").fadeIn();
        } else {
            $(".rex_feed_hotline_content").fadeOut();
        }
    });

    /**
     * Triggers on Google schedule change to handle dependent fields.
     *
     * @event change
     *
     * @since 7.3.2
     */
    $(document).on("change", "#rex_feed_google_schedule", function () {
        let schedule = $("#rex_feed_google_schedule").find(":selected").val();

        if (schedule === "monthly") {
            $("#rex_feed_google_schedule_month__content").show().children("select").select2();
            $("#rex_feed_google_schedule_week_day__content").hide();
            $("#rex_feed_google_schedule_time__content").hide();
        } else if (schedule === "weekly") {
            $("#rex_feed_google_schedule_month__content").hide();
            $("#rex_feed_google_schedule_week_day__content").show().children("select").select2();
            $("#rex_feed_google_schedule_time__content").hide();
        } else if (schedule === "hourly") {
            $("#rex_feed_google_schedule_month__content").hide();
            $("#rex_feed_google_schedule_week_day__content").hide();
            $("#rex_feed_google_schedule_time__content").show().children("select").select2();
        }
    });

    /**
     * Event listener for Feed format change for CSV functionality.
     */
    $(document).on("change", "#rex_feed_feed_format", function () {
        let feed_format = $(this).find(":selected").val();

        if (feed_format === "csv") {
            $(".rex-feed-feed-separator").show();
        } else {
            $(".rex-feed-feed-separator").hide();
        }
    });

    $(document).on("change", "#rex_feed_feed_format", function () {
        let feed_format = $(this).find(":selected").val();

        if (feed_format === "xml") {
            if ("custom" === $("#rex_feed_merchant").find(":selected").val()) {
                $(".rex_feed_custom_items_wrapper, .rex_feed_custom_wrapper, .rex_feed_custom_wrapper").fadeIn();
            }
        } else {
            $(".rex_feed_custom_items_wrapper, .rex_feed_custom_wrapper, .rex_feed_custom_wrapper").fadeOut();
        }
    });

    $(document).on("change", "#wpfm_fb_pixel", enable_fb_pixel);

    $(document).on("change", "#remove_plugin_data", remove_plugin_data);

    $(document).on("change", "#wpfm_enable_log", wpfm_enable_log);
    $(document).on("change", "#wpfm_allow_tracking", wpfm_allow_tracking);
    $(document).on("change", "#pfm_already_reviewed", pfm_mark_already_reviewed);

    $(document).on("change", "#rex-product-allow-private", allow_private);

    $(document).on("change", 'input[name="rex_feed_schedule"]', rex_feed_manage_custom_cron_schedule_fields);

    $(document).on("change", ".attr-val-dropdown", render_custom_buttons_on_change);

    $(document).on("change", "select#wpfm_rollback_options", rex_feed_process_rollback_button).trigger("change");

    $(document).on("change", "input#wpfm_hide_char", rex_feed_save_character_limit_option);

    $(document).on("change", "select.sanitize-dropdown, select.default-sanitize-dropdown", rex_feed_update_multiple_filter_counter);

    $(document).on("change", "#rex_feed_cats_check_all_btn, #rex_feed_tags_check_all_btn, #rex_feed_brands_check_all_btn", rex_feed_check_uncheck_all_tax);
    $(document).on("change", ".rex_feed_cats, .rex_feed_tags, .rex_feed_brands", rex_feed_sync_check_all_tax);

    $(document).on("change", "select.attr-dropdown", function () {
        const $row = $(this).closest("tr");
        rex_feed_auto_suggest_attribute_mapping($row, true);
    });

    $(document).on("change", "select.attr-val-dropdown", function (_event, changeSource) {
        if (changeSource !== "rex-feed-auto-suggest") {
            $(this).removeData("rexFeedSuggestedValue");
        }
    });

    $(document).on("input propertychange", "input.rex-custom-attribute", function () {
        const $input = $(this);
        const oldTimer = $input.data("rexFeedSuggestionTimer");

        if (oldTimer) {
            window.clearTimeout(oldTimer);
        }

        $input.data(
            "rexFeedSuggestionTimer",
            window.setTimeout(function () {
                $input.removeData("rexFeedSuggestionTimer");
                rex_feed_auto_suggest_attribute_mapping($input.closest("tr"), true);
            }, 250)
        );
    });

    $(document).on("submit", "#rex-google-merchant", save_google_merchant_settings);

    $(document).on("submit", "#wpfm-per-batch", update_per_batch);

    $(document).on("submit", "#wpfm-frontend-fields", save_wpfm_custom_fields_data);

    $(document).on("submit", "#wpfm-error-log-form", show_wpfm_error_log);

    $(document).on("submit", "#wpfm-fb-pixel", save_fb_pixel_id );

    $(document).on("submit", "#wpfm-tiktok-pixel", save_tiktok_pixel_id );

    $(document).on("submit", "#wpfm-transient-settings", save_wpfm_transient);

    $(document).on("select2:open", rex_feed_focus_merchant_search_bar);

    $(document).on("mousedown", rex_feed_close_prefix_suffix_dropdown);

    $(document).on("mouseenter", 'td[data-title="Attributes : "]', rex_feed_show_tooltips);

    $(document).on("mouseleave", 'td[data-title="Attributes : "]', rex_feed_remove_tooltips);

    // ==================================================================

    function rex_feed_niceselect(event) {
        $("#rex_feed_products select").niceSelect();
        if ($("#rex_feed_xml_file").val() === "") {
            $("#rex_feed_file_link").slideUp("fast");
        }

        //---------popup when click disabled input-------
        $(".single-merchant.wpfm-pro .wpfm-pro-cta").on("click", function (e) {
            e.preventDefault();
            $(".premium-merchant-alert").addClass("show-alert");
        });

        $(".premium-merchant-alert .close, .premium-merchant-alert button.close, .premium-merchant-alert").on("click", function () {
            $(".premium-merchant-alert").removeClass("show-alert");
        });

        $(".premium-merchant-alert .alert-box").on("click", function (e) {
            e.stopPropagation();
        });
    }

    /**
     * Function for updating select and input box name
     * attribute under a table-row.
     */
    function updateCustomFilterAndConditionAttr($row, parentId, rowId) {
        let name, $el;
        $el = $row.find("input, select");
        $el.each(function (_index, item) {
            name = $(item).attr("name");
            if ($(item).parent().hasClass("static-input")) {
                $(item).parent().hide();
            }
            if (name !== undefined) {
                let copy = name.match("\\[\\d+\\]\\[\\d+\\]\\[[a-z]")[0];
                copy = copy.replace(/^\[\d+\]\[\d+\]/, "[" + parentId + "][" + rowId + "]");
                name = name.replace(name.match("\\[\\d+\\]\\[\\d+\\]\\[[a-z]")[0], copy);
                $(item).attr("name", name);
            }
        });
    }

    /**
     * Function for updating select and input box name
     * attribute under a table-row.
     */
    function updateFormNameAtts($row, rowId, filter) {
        let name, $el;
        $el = $row.find("input, select");
        $el.each(function (index, item) {
            name = $(item).attr("name");
            if ($(item).parent().hasClass("static-input")) {
                $(item).parent().hide();
            }
            if (name !== undefined) {
                // get new name via regex
                if (filter) {
                    name = name.replace(/^ff\[\d+\]/, "ff[" + rowId + "]");
                    name = name.replace(/^fr\[\d+\]/, "fr[" + rowId + "]");
                    $(item).attr("name", name);
                } else {
                    name = name.replace(/^fc\[\d+\]/, "fc[" + rowId + "]");
                    $(item).attr("name", name);
                }
            }
        });
    }

    /**
     * Function for updating select and input box name
     * attributes in custom filter.
     */
    function updateCustomFilterOrConditionAttr($row, rowId) {
        let name, $el;
        $el = $row.find("input, select");

        $el.each(function (_index, item) {
            name = $(item).attr("name");
            if ($(item).parent().hasClass("static-input")) {
                $(item).parent().hide();
            }

            if (name !== undefined) {
                name = name.replace(/^ff\[\d+\]\[\d+\]/, "ff[" + rowId + "][0]");
                $(item).attr("name", name);
            }
        });
    }

    function rex_feed_show_analytics_params(event) {
        var checked = $("#rex_feed_analytics_params_options").prop("checked");

        if (checked === true) {
            $(".rex_feed_analytics_params").show();
        } else {
            $(".rex_feed_analytics_params").hide();
        }

        var $footerToggle = $("#rex-feed-footer-utm-toggle");
        if ($footerToggle.length && $footerToggle.prop("checked") !== checked) {
            $footerToggle.prop("checked", checked);
        }
    }

    function rex_feed_load_config_table( event ) {
        const $confBox = $( '#rex_feed_config_heading .inside' );
        const merchant_name = $( '#rex_feed_merchant' ).find( ':selected' ).val();

        if ( merchant_name !== '-1' ) {
            const markups = '<div class="rex-loading-spinner" style="margin-left: -20px"><div class="sk-folding-cube"><div class="sk-cube1 sk-cube"></div><div class="sk-cube2 sk-cube"></div><div class="sk-cube4 sk-cube"></div><div class="sk-cube3 sk-cube"></div></div></div>';
            $("#wpbody-content").append(markups);

            const $payload = {
                merchant: $( '#rex_feed_merchant' ).find( ':selected' ).val(),
                post_id: $( '#post_ID' ).val(),
            };

            wpAjaxHelperRequest( 'rexfeed-load-config-table', $payload )
                .done( function ( response ) {
                    if ( response ) {
                        $( '.rex-feed-feed-format' ).find( '.rex_feed_feed-format option' ).each( function () {
                            let option_value = $( this ).val();
                            if ( jQuery.inArray( option_value, response.feed_format ) === -1 ) {
                                $( this ).removeAttr( 'selected' );
                                $( this ).attr( 'disabled', 'disabled' );
                            } else {
                                $( this ).removeAttr( 'disabled' );
                            }
                        } );

                        $( '.rex-feed-feed-separator' ).find( '#rex_feed_separator option' ).each( function () {
                            let option_value = $( this ).val();
                            if ( jQuery.inArray( option_value, response.feed_separator ) === -1 ) {
                                $( this ).removeAttr( 'selected' );
                                $( this ).attr( 'disabled', 'disabled' );
                            } else {
                                $( this ).removeAttr( 'disabled' );
                            }
                        } );

                        let selected = $( '.rex-feed-feed-format' ).find( '.rex_feed_feed-format' ).val();
                        let selected_sep = $( '.rex-feed-feed-separator' ).find( '#rex_feed_separator' ).val();

                        if ( !selected ) {
                            $( '.rex-feed-feed-format' ).find( '.rex_feed_feed-format' ).val( response.feed_format[ 0 ] );
                        }
                        if ( !selected_sep ) {
                            $( '.rex-feed-feed-separator' ).find( '#rex_feed_separator' ).val( response.feed_separator[ 0 ] );
                        }

                        if ( selected === 'csv' ) {
                            $( '.rex-feed-feed-separator' ).fadeIn();
                        }
                        else if ( merchant_name === 'trovino' || merchant_name === 'cercavino' ) {
                            $( '.rex-feed-feed-separator' ).fadeIn();
                        }
                        else {
                            $( '.rex-feed-feed-separator' ).fadeOut();
                        }
                    }

                    $confBox.fadeOut();
                    let configTable = document.getElementsByClassName( "wpfm-field-mappings" )[ 0 ];
                    configTable.innerHTML = response.html;

                    $("#wpbody-content").children("div.rex-loading-spinner").remove();
                    $confBox.fadeIn().parent().fadeIn();
                    $confBox.find( '#config-table' ).fadeIn();

                    $confBox.find( '.rex-loading-spinner' ).css( 'display', 'none' );
                    $confBox.parent().find( '#rex-feed-footer-btn' ).show().css( 'border-radius', '0 0 10px 10px' );

                    $( '#rex_feed_conf .rex-feed-config-heading' ).css( 'display', 'block' );
                    $( '#rex-new-attr, #rex-new-custom-attr' ).css( 'display', 'inline-block' );

                    rex_feed_hide_char_limit_col();
                    dynamic_pricing( event );
                    render_custom_buttons( event );
                    rex_feed_hide_separators_group( event );
                    rex_feed_define_after_table_load_select2();
                    rex_feed_render_multiple_filter_counter();

                    document.querySelectorAll("[data-toggle~=dropdown2]").forEach(setupDropdownArea);

                    const $feed_format = $( '#rex_feed_feed_format' );
                    if ( merchant_name === response?.saved_merchant ) {
                        $feed_format.val( response?.select );
                    }
                    $feed_format.trigger( 'change.select2' );

                    disable_all_config_table_fields();

                    // To track if any changes have been made.
                    rexfeed_set_init_form_data();

                    init_accordions();
                } )
                .fail( function ( response ) {
                    $confBox.find( '.rex-loading-spinner' ).css( 'display', 'none' );
                    console.log( 'Uh, oh! Merchant change returned error!' );
                } );
        }
        else {
            $confBox.find( '#config-table' ).css( 'display', 'none' );
            $( '#rex_feed_config_heading #rex-feed-footer-btn' ).css( 'border-radius', '11px' );
        }
    }

    function rex_feed_view_filter_metaboxes(event) {
        let $payload = {
            feed_id: rex_wpfm_ajax.feed_id,
        };

        $("#rex-feed-product-taxonomies").hide();
        $(".rex-feed-tags-wrapper").hide();
        $(".rex-feed-product-filter-ids__area").hide();
        $("#rex_feed_product_filters .inside .rex-loading-spinner").fadeIn();

        wpAjaxHelperRequest("rex-feed-load-taxonomies", $payload)
            .done(function (response) {
                if (response) {
                    if (response.success) {
                        let selected = $("#rex_feed_products").find(":selected").val();

                        if ("all" === selected || "featured" === selected) {
                            $("#rex_feed_product_filters .inside .rex-loading-spinner").hide();
                            $("#rex-feed-product-taxonomies").hide();
                            $("#rex-feed-product-taxonomies #rex-feed-product-taxonomies-contents").remove();
                            $(".rex-feed-tags-wrapper").hide();
                            $(".rex-feed-product-filter-ids__area").hide();

                            if ("all" === selected) {
                                $("div#rex-feed-featured-product").hide();
                                $("div#rex-feed-published-product").show();
                            } else {
                                $("div#rex-feed-published-product").hide();
                                $("div#rex-feed-featured-product").show();
                            }

                        } else if (selected === "filter") {
                            $("#rex_feed_product_filters .inside .rex-loading-spinner").hide();
                            $("#rex-feed-product-taxonomies").hide();
                            $("#rex-feed-product-taxonomies #rex-feed-product-taxonomies-contents").remove();
                            $(".rex-feed-product-filter-ids__area").hide();
                            $("div#rex-feed-published-product").hide();
                            $("div#rex-feed-featured-product").hide();
                            $("#rex-feed-config-rules").show();

                        } else if (
                            selected === "product_cat" ||
                            selected === "product_tag" ||
                            selected === "product_brand"
                        ) {
                            let tax_contents = $("#rex-feed-product-taxonomies-contents");
                            if (tax_contents.length === 0) {
                                $("#rex-feed-product-taxonomies").append(response.html_content);
                            }

                            $("#rex_feed_product_filters .inside .rex-loading-spinner").hide();
                            $(".rex-feed-product-filter-ids__area").hide();
                            $("div#rex-feed-published-product").hide();
                            $("div#rex-feed-featured-product").hide();
                            $("#rex-feed-product-taxonomies").show();

                            if (selected === "product_cat") {
                                $("#rex-feed-product-tags").hide();
                                $("#rex-feed-product-brands").hide();
                                $("#rex-feed-product-cats").show();
                            } else if (selected === "product_tag") {
                                $("#rex-feed-product-cats").hide();
                                $("#rex-feed-product-brands").hide();
                                $("#rex-feed-product-tags").show();
                            } else {
                                $("#rex-feed-product-cats").hide();
                                $("#rex-feed-product-tags").hide();
                                $("#rex-feed-product-brands").show();
                            }

                        } else if (selected === "product_filter") {
                            $("#rex_feed_product_filters .inside .rex-loading-spinner").hide();
                            $("#rex-feed-product-taxonomies").hide();
                            $("#rex-feed-product-taxonomies #rex-feed-product-taxonomies-contents").remove();
                            $("div#rex-feed-published-product").hide();
                            $("div#rex-feed-featured-product").hide();
                            $(".rex-feed-product-filter-ids__area").show()
                                .children("div.rex-feed-product-filter-selected__area")
                                .children("select.product_filter_condition")
                                .select2();
                        }


                        $("#rex_feed_product_filters .inside .rex-loading-spinner").fadeOut();
                        if ( 'ready' === event.type) {
                            localStorage.setItem("rex_feed_form_init_filters", $('#rex_feed_product_filters').clone().get(0).outerHTML);
                        }
                    }
                }
            })
            .fail(function (response) {
                $("#rex_feed_product_filters .inside .rex-loading-spinner").fadeOut();

                $("#rex_feed_product_filters .inside .rex-loading-spinner").hide();
                $("#rex-feed-product-taxonomies").hide();
                $(".rex-feed-tags-wrapper").hide();
                $(".rex-feed-product-filter-ids__area").hide();

                console.log("Uh, oh!");
            });
    }

    /**
     * Dynamic pricing
     * @param event
     */
    function dynamic_pricing(event) {
        var is_premium = rex_wpfm_ajax.is_premium;

        if (is_premium) {
            var meta_value_selects = $("div.meta-dropdown").children();
            var rows = meta_value_selects.length - 1;

            for (var rowId = 0; rowId < rows; rowId++) {
                var selected_val = $('select[name="fc[' + rowId + '][meta_key]"]').val();
                var limit_row = $('input[name="fc[' + rowId + '][limit]"]');
                var meta_row = $('select[name="fc[' + rowId + '][meta_key]"]');
                var prices = [
                    "price",
                    "current_price",
                    "sale_price",
                    "price_with_tax",
                    "current_price_with_tax",
                    "sale_price_with_tax",
                    "price_excl_tax",
                    "current_price_excl_tax",
                    "sale_price_excl_tax",
                    "price_db",
                    "current_price_db",
                    "sale_price_db",
                ];

                if ($.inArray(selected_val, prices) !== -1) {
                    limit_row.addClass("dynamic-placeholder");
                    meta_row.addClass("dynamic-placeholder");
                } else {
                    limit_row.removeAttr("placeholder");
                    limit_row.removeClass("dynamic-placeholder");
                    meta_row.removeClass("dynamic-placeholder");
                }
            }
        }
        // Dynamic pricing
    }

    /**
     * Build a custom action link paragraph as DOM nodes to avoid HTML injection.
     *
     * @since 7.16.2
     * @param {string} id         Element ID attribute.
     * @param {string} url        Destination URL for the link.
     * @param {string} label      Link text.
     * @param {string} marginLeft CSS margin-left value.
     * @return {jQuery} Paragraph jQuery element containing the anchor.
     */
    function build_custom_button(id, url, label, marginLeft) {
        const $anchor = $("<a>")
            .attr("href", url)
            .attr("target", "_blank")
            .addClass("rex_cat_map")
            .css("font-size", "10px")
            .text(label);

        return $("<p>")
            .attr("id", id)
            .addClass("rex_cat_map")
            .css({ "margin-top": "5px", "margin-left": marginLeft })
            .append($anchor);
    }

    /**
     * Category mapping button
     * @param event
     */
    function render_custom_buttons(event) {
        let attr_tr = $("div#rex_feed_config_heading").children("div.inside").children("table#config-table").children("tbody").children("tr");

        attr_tr.each(function (index, _element) {
            if (index) {
                let row_id = $(this).attr("data-row-id");
                if (typeof row_id === "undefined") {
                    return;
                }
                let $meta_select = $(this).find("select.attr-val-dropdown").first();
                let opt_group_label = $meta_select.find(":selected").parent().attr("label");
                let meta_val = $meta_select.val();

                if ("Category Map" === opt_group_label) {
                    let url = rex_wpfm_ajax.category_mapping_url + "&wpfm-expand=" + encodeURIComponent(meta_val || "");
                    $meta_select
                        .parent()
                        .append(build_custom_button("rex_cat_map_" + row_id, url, config_btn, "0px"));
                }

                if ("title" === meta_val) {
                    let url = "https://rextheme.com/docs/how-to-merge-multiple-attributes-values-together-with-the-combined-fields-feature/?utm_source=plugin&utm_medium=combined_attributes_link&utm_campaign=pfm_plugin";
                    $meta_select
                        .parent()
                        .append(build_custom_button("rex_opt_title_btn_" + row_id, url, optimize_pr_title_btn, "0px"));
                }
            }
        });
        // Google category mapping button ENDS
    }

    /**
     * @desc Render custom button on attribute value change
     * @since 7.2.19
     */
    function render_custom_buttons_on_change() {
        let rowId = $(this).closest("tr").attr("data-row-id");
        if (typeof rowId === "undefined") {
            return;
        }
        let selected_val = $(this).val();
        let opt_group_label = $("option:selected", this).parent().attr("label");
        let cat_map_selector = "#" + $.escapeSelector("rex_cat_map_" + rowId);
        let opt_title_selector = "#" + $.escapeSelector("rex_opt_title_btn_" + rowId);

        if ("Category Map" === opt_group_label) {
            let url = rex_wpfm_ajax.category_mapping_url + "&wpfm-expand=" + encodeURIComponent(selected_val || "");

            $(cat_map_selector).remove();
            $(this)
                .parent()
                .append(build_custom_button("rex_cat_map_" + rowId, url, config_btn, "5px"));
        } else {
            $(cat_map_selector).remove();
        }

        if ("title" === selected_val) {
            let url = "https://rextheme.com/docs/how-to-merge-multiple-attributes-values-together-with-the-combined-fields-feature/?utm_source=plugin&utm_medium=combined_attributes_link&utm_campaign=pfm_plugin";

            $(opt_title_selector).remove();
            $(this)
                .parent()
                .append(build_custom_button("rex_opt_title_btn_" + rowId, url, optimize_pr_title_btn, "5px"));
        } else {
            $(opt_title_selector).remove();
        }
    }

    /**
     * Event listener for Merchant change for eBay sellers functionality.
     */
    function rex_feed_ebay_seller_fields() {
        var merchant = $("#rex_feed_merchant").find(":selected").val();

        if (merchant === "ebay_seller" || merchant === "ebay_seller_tickets") {
            $(".rex_feed_ebay_seller_fields").fadeIn();
        } else {
            $(".rex_feed_ebay_seller_fields").fadeOut();
        }
    }

    function get_checkbox_val(name) {
        var items = 'input[name="rex_feed_' + name + '[]"]';
        var vals = [];

        $(items).each(function () {
            if ($(this).prop("checked") == true) {
                vals.push($(this).val());
            }
        });

        return vals;
    }

    /**
     * @desc Check if any required attribute(s) is/are missing
     * @since 7.2.19
     * @param event
     */
    function rex_feed_is_google_attribute_missing(event) {
        if (is_feed_submitting) {
            return;
        }

        event.preventDefault();
        let is_attr_missing = rex_feed_render_missing_attr_popup();
        if ("rex-bottom-preview-btn" === $(this).attr("id")) {
            $("#rex_google_missing_attr_okay_btn").addClass("bottom-preview-btn");
        }

        if (!is_attr_missing) {
            get_product_number($(this));
        }
    }

    /**
     * Insert a form field value into a nested object/array structure using PHP-style bracket paths.
     *
     * @since 7.16.4
     *
     * @param {Object} root  Target root object for the top-level prefix (fc, ff, or fr).
     * @param {string} path  Bracket-delimited key path after the root prefix (e.g. "[0][escape][]").
     * @param {string} value Form field value.
     */
    function rex_feed_assign_bracket_path(root, path, value) {
        var segments = [];
        var regex = /\[([^\]]*)\]/g;
        var match;
        while ((match = regex.exec(path)) !== null) {
            segments.push(match[1]);
        }
        if (!segments.length) {
            return;
        }

        var cursor = root;
        for (var i = 0; i < segments.length; i++) {
            var seg = segments[i];
            var isLast = i === segments.length - 1;
            var nextSeg = isLast ? null : segments[i + 1];

            if (isLast) {
                if ("" === seg) {
                    if (Array.isArray(cursor)) {
                        cursor.push(value);
                    }
                } else {
                    cursor[seg] = value;
                }
            } else {
                if ("" === nextSeg) {
                    if (!Array.isArray(cursor[seg])) {
                        cursor[seg] = [];
                    }
                } else if (typeof cursor[seg] !== "object" || cursor[seg] === null || Array.isArray(cursor[seg])) {
                    cursor[seg] = {};
                }
                cursor = cursor[seg];
            }
        }
    }

    /**
     * Serialize the classic feed editor form into a max_input_vars-safe AJAX payload.
     *
     * Extracts fc[...], ff[...], and fr[...] fields into JSON strings so large attribute
     * mappings, custom filters, and feed rules bypass PHP's max_input_vars limit, while
     * keeping scalar form fields in feed_config along with their pair count.
     *
     * @since 7.16.4
     *
     * @return {{feed_config: string, feed_config_var_count: number, fc_json: string, ff_json: string, fr_json: string}}
     */
    function rex_feed_serialize_form_payload() {
        var fields = $("form :input").filter(function () {
            var fieldName = this.name || "";
            if (fieldName.indexOf("ff[") === 0) {
                var groupEl = this.closest ? this.closest(".rex-or-markup-area") : null;
                if (groupEl && groupEl.style && "none" === groupEl.style.display) {
                    return false;
                }
                var innerEl = this.closest ? this.closest(".flex-table-group-and-or-box-content") : null;
                if (innerEl && innerEl.style && "none" === innerEl.style.display) {
                    return false;
                }
            } else if (fieldName.indexOf("fr[") === 0) {
                var rowEl = this.closest ? this.closest(".flex-table-row") : null;
                if (rowEl && (rowEl.classList.contains("rexfeed-hidded-section") || (rowEl.style && "none" === rowEl.style.display))) {
                    return false;
                }
            }
            return true;
        }).serializeArray();
        var scalarFields = [];
        var fcObj = {};
        var ffObj = {};
        var frObj = {};

        for (var i = 0; i < fields.length; i++) {
            var name = fields[i].name || "";
            var val = fields[i].value;

            if (name.indexOf("fc[") === 0) {
                rex_feed_assign_bracket_path(fcObj, name.slice(2), val);
            } else if (name.indexOf("ff[") === 0) {
                rex_feed_assign_bracket_path(ffObj, name.slice(2), val);
            } else if (name.indexOf("fr[") === 0) {
                rex_feed_assign_bracket_path(frObj, name.slice(2), val);
            } else {
                scalarFields.push(fields[i]);
            }
        }

        var scalarQuery = $.param(scalarFields);
        var scalarCount = scalarFields.length;

        // Explicitly check and append variation settings if they are checked.
        var variationSettings = [
            "rex_feed_variations",
            "rex_feed_default_variation",
            "rex_feed_cheapest_variation",
            "rex_feed_highest_variation",
            "rex_feed_first_variation",
            "rex_feed_last_variation"
        ];

        variationSettings.forEach(function (setting) {
            if ($("#" + setting).is(":checked") && scalarQuery.indexOf(setting + "=yes") === -1) {
                scalarQuery += (scalarQuery ? "&" : "") + setting + "=yes";
                scalarCount++;
            }
        });

        var result = {
            feed_config: scalarQuery,
            feed_config_var_count: scalarCount,
        };

        if (Object.keys(fcObj).length > 0) {
            result.fc_json = JSON.stringify(fcObj);
        }
        if (Object.keys(ffObj).length > 0) {
            result.ff_json = JSON.stringify(ffObj);
        }
        if (Object.keys(frObj).length > 0) {
            result.fr_json = JSON.stringify(frObj);
        }

        return result;
    }

    /**
     * Display a feed save or generation error in the progress bar UI and reset controls.
     *
     * @since 7.16.4
     *
     * @param {string} message Human-readable error message.
     */
    function rex_feed_show_generation_error(message) {
        var errorText = message || "Feed generation failed. Please try again.";
        clear_product_limit_notice($("#post_ID").val() || rex_wpfm_ajax.feed_id);
        $(".post-type-product-feed #rex_feed_progress_bar").fadeIn();
        $(".rex-feed-progressbar, .progress-msg").fadeIn();
        $(".progressbar-bar").css("background", "#ff0000");
        $(".progressbar-bar").css("border-color", "#ff0000");
        $(".progress-msg span").css("color", "#ff0000");
        $(".progress-msg i").css("color", "#ff0000");
        $(".progress-msg span").text(errorText);
        rex_feed_feed_generation_error_helper();
    }

    /**
     * Start the feed processing
     * @param event
     */
    function get_product_number($this) {
        $("section#rex_feed_google_req_attr_warning_popup").hide();
        let merchant_name = $("#rex_feed_merchant").find(":selected").val();
        let feed_title = $(".post-type-product-feed input#title").val();
        let submit_button = "";
        let is_preview = "";

        try {
            submit_button = $this.attr("id");
            is_preview = $this.hasClass("bottom-preview-btn");
        } catch (e) {
            submit_button = $(this).attr("id");
            is_preview = $(this).hasClass("bottom-preview-btn");
        }

        if ("-1" === merchant_name) {
            alert("Please choose a merchant!");
            return;
        }

        let activeSec = 0;
        let totalSec = 0;
        let isAbandoned = 0;

        if (!is_preview && !pfmFeedHasTrackedPublish) {
            pfmFeedHasTrackedPublish = true;
            try {
                let now = Date.now();
                totalSec = Math.max(1, Math.round((now - pfmFeedCreateStartTime) / 1000));
                let currentVisible = (typeof document !== "undefined" && document.hidden) ? 0 : (now - pfmFeedLastVisibleStart);
                activeSec = Math.max(1, Math.round((pfmFeedActiveTimeMs + currentVisible) / 1000));
                isAbandoned = (now - pfmFeedLastActivity) > (5 * 60 * 1000) ? 1 : 0;
            } catch (e) {
                // Silently ignore
            }
        }

        if ($(".wpfm-field-mappings").find("tbody tr:first").css("display") == "none") {
            $(".wpfm-field-mappings").find("tbody tr:first").remove();
        }

        $("#wpfm-feed-clock").stopwatch().stopwatch("start");

        if (is_preview && "rex_google_missing_attr_okay_btn" === submit_button) {
            submit_button = "rex-bottom-preview-btn";
        }

        var serializedForm = rex_feed_serialize_form_payload();
        let $payload = {
            feed_id: $("#post_ID").val() || rex_wpfm_ajax.feed_id,
            feed_config: serializedForm.feed_config,
            feed_config_var_count: serializedForm.feed_config_var_count,
            button_id: submit_button,
            feed_title: feed_title,
        };

        if (serializedForm.fc_json) {
            $payload.fc_json = serializedForm.fc_json;
        }
        if (serializedForm.ff_json) {
            $payload.ff_json = serializedForm.ff_json;
        }
        if (serializedForm.fr_json) {
            $payload.fr_json = serializedForm.fr_json;
        }

        if (activeSec > 0) {
            $payload.active_duration_seconds = activeSec;
            $payload.total_duration_seconds = totalSec;
            $payload.was_tab_abandoned = isAbandoned;
        }

        function request_total_products() {
            wpAjaxHelperRequest( 'rexfeed-get-total-products', $payload )
                .done( function ( response ) {
                    if ( 'duplicate' === response.feed_title ) {
                        $( '.post-type-product-feed input#title' ).css( 'border', '1px solid red' );
                        alert( 'Please set an unique feed title!' );
                    }
                    else {
                        productLimitNoticeData = !is_preview && response.product_limit
                            ? response.product_limit
                            : null;
                        if (!productLimitNoticeData && !is_preview) {
                            clear_product_limit_notice($("#post_ID").val() || rex_wpfm_ajax.feed_id);
                        }

                        $( '#publishing-action span.spinner' ).addClass( 'is-active' );
                        $( '.post-type-product-feed input#publish' ).addClass( 'disabled' );
                        $(".rex-feed-publish-btn span.spinner").addClass("is-active");

                        $("#rex-bottom-publish-btn, #rex-bottom-preview-btn").css("cursor", "not-allowed");
                        $("#rex-bottom-publish-btn, #rex-bottom-preview-btn").css("background-color", "#f6f7f7");
                        $("#rex-bottom-publish-btn, #rex-bottom-preview-btn").css("border", "1px solid #e9e9ea");
                        $("#rex-bottom-publish-btn, #rex-bottom-preview-btn").css("color", "#a7aaad");

                        $(".post-type-product-feed #rex_feed_progress_bar").fadeIn();
                        $(".rex-feed-progressbar, .progress-msg").fadeIn();
                        $(".progress-msg span").html("Calculating products.....");

                        $(".post-type-product-feed input#title").css("border", "unset");

                        let per_batch = 0;
                        if (is_preview) {
                            per_batch = 10;
                            generate_feed(response.products, 0, 1, per_batch, 1, 0);
                        } else {
                            per_batch = response.per_batch ? parseInt(response.per_batch) : 200;
                            // Configuration was already saved by rexfeed-save-feed-config.
                            // Run batch 1 synchronously; remaining batches dispatch to AS.
                            generate_feed(response.products, 0, 1, per_batch, response.total_batch, 0);
                        }
                    }
                })
                .fail(function (response) {
                    rex_feed_show_generation_error(response && response.statusText ? response.statusText : "Failed to calculate eligible products.");
                    console.log("Uh, oh!");
                });
        }

        if (is_preview) {
            request_total_products();
        } else {
            wpAjaxHelperRequest('rexfeed-save-feed-config', $payload)
                .done(function (saveResponse) {
                    if (saveResponse && saveResponse.saved === true) {
                        request_total_products();
                    } else {
                        var errMsg = (saveResponse && saveResponse.error_msg)
                            ? saveResponse.error_msg
                            : "Could not save feed configuration. Please try again.";
                        rex_feed_show_generation_error(errMsg);
                        alert(errMsg);
                    }
                })
                .fail(function (xhr) {
                    var errMsg = (xhr && xhr.statusText)
                        ? "Failed to save feed configuration: " + xhr.statusText
                        : "Failed to save feed configuration. Please try again.";
                    rex_feed_show_generation_error(errMsg);
                    alert(errMsg);
                });
        }
    }

    // Validation Fix modal uses same generation pipeline as publish button.
    $(document).on("rex-feed-regenerate-after-validation-fix", function () {
        var generateButton = $("#rex-bottom-publish-btn");

        if (!generateButton.length) {
            generateButton = $("#publish");
        }

        get_product_number(generateButton);
    });

    /**
     * Display the product-limit message as a standard WordPress admin notice.
     *
     * @param {Object} notice Product-limit notice data.
     */
    function show_product_limit_notice(notice) {
        var $container = $("#wpbody-content");

        if (!$container.length) {
            return;
        }

        dismiss_product_limit_notice(false);

        var $notice = $("<div>", {
            class: "notice notice-warning is-dismissible rex-feed-notice rex-feed-product-limit-notice",
            role: "alert",
        });
        var $warning = $("<img>", {
            class: "rex-feed-product-limit-notice__warning",
            src: notice.warning_icon,
            alt: "",
            width: 23,
            height: 22,
        });
        var $copy = $("<p>", {
            class: "rex-feed-product-limit-notice__copy",
        });
        var $heading = $("<strong>", {
            text: notice.heading,
        });
        var $message = $("<span>", {
            text: " " + notice.message,
        });
        var $button = $("<a>", {
            class: "btn waves-effect waves-light btn-default rex-feed-product-limit-notice__button",
            href: notice.button_url,
            text: notice.button_label,
        });
        if (notice.crown_icon) {
            $button.prepend($("<img>", {
                src: notice.crown_icon,
                alt: "",
                width: 17,
                height: 14,
            }));
        }
        var $close = $("<button>", {
            class: "notice-dismiss",
            type: "button",
        });
        var $closeLabel = $("<span>", {
            class: "screen-reader-text",
            text: "Dismiss this notice.",
        });

        if (notice.button_external) {
            $button.attr({
                target: "_blank",
                rel: "noopener noreferrer",
            });
        }

        $copy.append($heading, $message);
        $close.append($closeLabel);
        $close.on("click", function () {
            $notice.remove();
        });
        $notice.append($warning, $copy, $button, $close);

        var $messageNotice = $container.find("#message").first();
        if ($messageNotice.length) {
            $messageNotice.after($notice);
        } else {
            $container.append($notice);
        }
    }

    /**
     * Remove the product-limit notice.
     */
    function dismiss_product_limit_notice() {
        clearTimeout(productLimitStatusTimer);
        $(".rex-feed-product-limit-notice").remove();
    }

    /**
     * Save the feed's pending or completed product-limit notice.
     *
     * @param {boolean} isReady Whether feed generation has completed.
     */
    function store_product_limit_notice(isReady) {
        var feedId = $("#post_ID").val() || rex_wpfm_ajax.feed_id;
        var storage = get_product_limit_notice_storage();

        if (!productLimitNoticeData || !feedId || !storage) {
            return;
        }

        var storageKey = "rex_feed_product_limit_notice_" + feedId;
        var storedRecord = read_product_limit_notice_record(storageKey);
        var createdAt = storedRecord && storedRecord.created_at
            ? storedRecord.created_at
            : Date.now();

        write_product_limit_notice_record(storageKey, {
            notice: productLimitNoticeData,
            state: isReady ? "ready" : "pending",
            created_at: createdAt,
        });
    }

    /**
     * Return persistent storage for a pending product-limit notice.
     *
     * localStorage keeps the notice available when background generation outlives
     * the current tab. Fall back to sessionStorage when persistent storage is
     * unavailable.
     *
     * @return {Storage|null} Browser storage.
     */
    function get_product_limit_notice_storage() {
        try {
            if (typeof localStorage !== "undefined") {
                var testKey = "rex_feed_product_limit_storage_test";
                localStorage.setItem(testKey, "1");
                localStorage.removeItem(testKey);
                return localStorage;
            }
        } catch (error) {
            // Access may be blocked by the browser's privacy settings.
        }

        try {
            if (typeof sessionStorage !== "undefined") {
                return sessionStorage;
            }
        } catch (error) {
            // Access may be blocked by the browser's privacy settings.
        }

        return null;
    }

    /**
     * Read and normalize a stored product-limit notice.
     *
     * @param {string} storageKey Storage key.
     * @return {Object|null} Normalized storage record.
     */
    function read_product_limit_notice_record(storageKey) {
        var storage = get_product_limit_notice_storage();
        if (!storage) {
            return null;
        }

        try {
            var storedValue = storage.getItem(storageKey);
            if (!storedValue) {
                return null;
            }

            var parsedValue = JSON.parse(storedValue);
            if (parsedValue && parsedValue.notice) {
                parsedValue.created_at = Number.isFinite(Number(parsedValue.created_at))
                    ? Number(parsedValue.created_at)
                    : Date.now();
                parsedValue.state = "pending" === parsedValue.state ? "pending" : "ready";
                return parsedValue;
            }

            // Backward compatibility with the original unwrapped notice shape.
            return {
                notice: parsedValue,
                state: "ready",
                created_at: Date.now(),
            };
        } catch (error) {
            clear_product_limit_notice(storageKey.replace("rex_feed_product_limit_notice_", ""));
            return null;
        }
    }

    /**
     * Write a product-limit notice record.
     *
     * @param {string} storageKey Storage key.
     * @param {Object} record Notice record.
     */
    function write_product_limit_notice_record(storageKey, record) {
        var storage = get_product_limit_notice_storage();
        if (!storage) {
            return;
        }

        try {
            storage.setItem(storageKey, JSON.stringify(record));
        } catch (error) {
            console.error("Unable to store the product limit notice.", error);
        }
    }

    /**
     * Remove a product-limit notice from all supported storage types.
     *
     * @param {string|number} feedId Feed ID.
     */
    function clear_product_limit_notice(feedId) {
        var storageKey = "rex_feed_product_limit_notice_" + feedId;

        try {
            if (typeof localStorage !== "undefined") {
                localStorage.removeItem(storageKey);
            }
        } catch (error) {
            // Ignore blocked storage and continue with the fallback.
        }

        try {
            if (typeof sessionStorage !== "undefined") {
                sessionStorage.removeItem(storageKey);
            }
        } catch (error) {
            // Ignore blocked storage.
        }
    }

    /**
     * Poll a background generation until its pending notice is ready.
     *
     * @param {string|number} feedId Feed ID.
     * @param {string} storageKey Storage key.
     * @param {Object} noticeRecord Stored notice record.
     */
    function wait_for_product_limit_notice(feedId, storageKey, noticeRecord) {
        clearTimeout(productLimitStatusTimer);
        productLimitStatusPollCount++;

        wpAjaxHelperRequest("rexfeed-get-feed-generation-status", {feed_id: feedId})
            .done(function (response) {
                if (response && "completed" === response.status) {
                    noticeRecord.state = "ready";
                    write_product_limit_notice_record(storageKey, noticeRecord);

                    try {
                        sessionStorage.setItem("rex_feed_just_generated_" + feedId, "true");
                    } catch (error) {
                        // Validation can still be run manually when storage is blocked.
                    }
                    window.location.reload();
                    return;
                }

                if (response && ("error" === response.status || "failed" === response.status)) {
                    clear_product_limit_notice(feedId);
                    return;
                }

                if (
                    productLimitStatusPollCount < PRODUCT_LIMIT_NOTICE_MAX_STATUS_POLLS &&
                    Date.now() - noticeRecord.created_at < PRODUCT_LIMIT_NOTICE_TTL
                ) {
                    productLimitStatusTimer = setTimeout(function () {
                        wait_for_product_limit_notice(feedId, storageKey, noticeRecord);
                    }, PRODUCT_LIMIT_NOTICE_STATUS_INTERVAL);
                } else if (Date.now() - noticeRecord.created_at >= PRODUCT_LIMIT_NOTICE_TTL) {
                    clear_product_limit_notice(feedId);
                }
            })
            .fail(function () {
                if (
                    productLimitStatusPollCount < PRODUCT_LIMIT_NOTICE_MAX_STATUS_POLLS &&
                    Date.now() - noticeRecord.created_at < PRODUCT_LIMIT_NOTICE_TTL
                ) {
                    productLimitStatusTimer = setTimeout(function () {
                        wait_for_product_limit_notice(feedId, storageKey, noticeRecord);
                    }, PRODUCT_LIMIT_NOTICE_STATUS_INTERVAL);
                } else if (Date.now() - noticeRecord.created_at >= PRODUCT_LIMIT_NOTICE_TTL) {
                    clear_product_limit_notice(feedId);
                }
            });
    }

    /**
     * Display a product-limit notice only after the capped feed has completed.
     */
    function show_pending_product_limit_notice() {
        var feedId = $("#post_ID").val() || rex_wpfm_ajax.feed_id;

        if (!feedId) {
            return;
        }

        if (!get_product_limit_notice_storage()) {
            return;
        }

        var storageKey = "rex_feed_product_limit_notice_" + feedId;
        var noticeRecord = read_product_limit_notice_record(storageKey);

        if (!noticeRecord || !noticeRecord.notice) {
            return;
        }

        if (Date.now() - noticeRecord.created_at >= PRODUCT_LIMIT_NOTICE_TTL) {
            clear_product_limit_notice(feedId);
            return;
        }

        if ("ready" !== noticeRecord.state) {
            wait_for_product_limit_notice(feedId, storageKey, noticeRecord);
            return;
        }

        var validationFlag = null;
        try {
            validationFlag = sessionStorage.getItem("rex_feed_just_generated_" + feedId);
        } catch (error) {
            // Show the notice immediately when validation storage is unavailable.
        }
        var hasActiveValidator = $(".rex-feed-validation-wrapper:not([data-validation-disabled='1'])").length > 0;

        // Supported validators perform one additional reload after their
        // automatic validation. Keep the notice pending until that reload
        // finishes so the user has time to read and act on it.
        if ("true" === validationFlag && hasActiveValidator) {
            return;
        }

        clear_product_limit_notice(feedId);
        show_product_limit_notice(noticeRecord.notice);
    }

    /**
     * Generate feed
     * @param product
     * @param offset
     * @param batch
     * @param per_batch
     * @param total_batch
     */
    function generate_feed(product, offset, batch, per_batch, total_batch, retryCount) {
        per_batch = typeof per_batch !== "undefined" ? per_batch : 50;
        retryCount = typeof retryCount !== "undefined" ? retryCount : 0;
        var MAX_BATCH_RETRIES = 3;
        $("#rex-feed-progress").show();
        var serializedForm = rex_feed_serialize_form_payload();
        let $payload = {
            merchant: $("#rex_feed_merchant").find(":selected").val(),
            feed_format: $("#rex_feed_feed_format").find(":selected").val(),
            localization: $("#rex_feed_ebay_mip_localization").find(":selected").val(),
            ebay_cat_id: $("#rex_feed_ebay_seller_category").val(),

            info: {
                post_id: $("#post_ID").val(),
                title: $("#title").val(),
                desc: $("#title").val(),
                offset: offset,
                batch: batch,
                total_batch: total_batch,
                per_batch: per_batch,
            },

            products: {
                products_scope: $("#rex_feed_products").find(":selected").val(),
                tags: get_checkbox_val("tags"),
                cats: get_checkbox_val("cats"),
                brands: get_checkbox_val("brands"),
                data: $("#rex_feed_product_filter_ids").val(),
            },

            feed_config: serializedForm.feed_config,
            feed_config_var_count: serializedForm.feed_config_var_count,
        };

        if (serializedForm.fc_json) {
            $payload.fc_json = serializedForm.fc_json;
        }
        if (serializedForm.ff_json) {
            $payload.ff_json = serializedForm.ff_json;
        }
        if (serializedForm.fr_json) {
            $payload.fr_json = serializedForm.fr_json;
        }

        var batches = total_batch;
        console.log("Total Batch: " + batches);
        console.log("Total Product(s): " + product);
        console.log("Processing Batch Number: " + batch);
        console.log("Offset Number: " + offset);

        if (retryCount === 0) {
            var progressbar = 100 / batches;
            progressWidth = progressWidth + progressbar;
            if (progressWidth > 100) {
                progressWidth = 100;
            }
        }

        if (progressWidth >= 100) {
            $(".progress-msg span").html("Generating feed. Please wait....");
        } else {
            $(".progress-msg span").html("Processing feed....");
        }

        wpAjaxHelperRequest("rexfeed-generate-feed", $payload)
            .done(function (response) {
                console.log("Woohoo!");
                if (productLimitNoticeData) {
                    store_product_limit_notice(false);
                }
                if (response == "false" || response == "" || response === null || typeof response === "undefined") {
                    if (retryCount < MAX_BATCH_RETRIES) {
                        generate_feed(product, offset, batch, per_batch, total_batch, retryCount + 1);
                    } else {
                        rex_feed_show_generation_error("Feed generation failed after multiple retries. Your configuration has been saved — please try again.");
                    }
                } else if (response && response.msg == "error") {
                    var errText = response.error_msg || "Feed generation failed. Please try again.";
                    rex_feed_show_generation_error(errText);
                    return false;
                } else if (response.msg == "finish") {
                    if ( response?.error_msg ) {
                        alert( response?.error_msg );
                    }
                    rex_feed_feed_progressBar(progressWidth);
                    $("#wpfm-feed-clock").stopwatch().stopwatch("stop");

                    // Set flag to auto-trigger validation after page reload
                    store_product_limit_notice(true);
                    var feedId = $("#post_ID").val() || rex_wpfm_ajax.feed_id;
                    if (typeof(sessionStorage) !== "undefined") {
                        sessionStorage.setItem('rex_feed_just_generated_' + feedId, 'true');
                    }

                    rex_feed_submit_and_navigate(feedId);
                } else if (response.msg == "failForInvalidEntry") {
                    clear_product_limit_notice($("#post_ID").val() || rex_wpfm_ajax.feed_id);
                    alert("Please set proper values for the mandatory field like Shipping Id, Who made, When made, Taxonomy Id.");
                    rex_feed_feed_generation_error_helper();
                    $(".post-type-product-feed #rex_feed_progress_bar").fadeOut();
                    return false;
                } else if (response.msg == "failToAuthorize") {
                    clear_product_limit_notice($("#post_ID").val() || rex_wpfm_ajax.feed_id);
                    alert("No Authorization detected, Need Authorization From Etsy first.");
                    rex_feed_feed_generation_error_helper();
                    $(".post-type-product-feed #rex_feed_progress_bar").fadeOut();
                    return false;
                } else if (response.msg == "failForAuthExpire") {
                    clear_product_limit_notice($("#post_ID").val() || rex_wpfm_ajax.feed_id);
                    alert("Expire you authorization with etsy, Need Authorization From Etsy first.");
                    rex_feed_feed_generation_error_helper();
                    $(".post-type-product-feed #rex_feed_progress_bar").fadeOut();
                    return false;
                } else if (response.msg == "failForEmptyProduct") {
                    clear_product_limit_notice($("#post_ID").val() || rex_wpfm_ajax.feed_id);
                    alert("Product sending failed - No available products");
                    rex_feed_feed_generation_error_helper();
                    $(".post-type-product-feed #rex_feed_progress_bar").fadeOut();
                    return false;
                } else {
                    if (batch < batches) {
                        // Batch 1 saved meta. Dispatch remaining batches to AS
                        // so we don't hold HTTP connections open for large catalogs.
                        var nextBatch = batch + 1;
                        rex_feed_feed_progressBar(progressWidth);
                        wpAjaxHelperRequest("rexfeed-dispatch-feed-generation", {
                            feed_id:       $("#post_ID").val() || rex_wpfm_ajax.feed_id,
                            start_batch:   nextBatch,
                            total_batches: batches,
                            per_batch:     per_batch,
                        })
                        .done(function (dispatchResponse) {
                            if (dispatchResponse && dispatchResponse.dispatched === true) {
                                $(window).off('beforeunload');
                                window.onbeforeunload = null;
                                $(".progress-msg span").html("Feed is generating in the background. You can safely close this tab &mdash; it will finish on its own.");
                                poll_feed_generation_status(batches);
                            } else {
                                // AS unavailable — continue sync
                                offset = offset + per_batch;
                                batch++;
                                generate_feed(product, offset, batch, per_batch, total_batch);
                            }
                        })
                        .fail(function () {
                            offset = offset + per_batch;
                            batch++;
                            generate_feed(product, offset, batch, per_batch, total_batch);
                        });
                    }
                }
            })
            .fail(function (response) {
                clear_product_limit_notice($("#post_ID").val() || rex_wpfm_ajax.feed_id);
                $(".progressbar-bar").css("background", "#ff0000");
                $(".progressbar-bar").css("border-color", "#ff0000");
                $(".progress-msg span").css("color", "#ff0000");
                $(".progress-msg i").css("color", "#ff0000");
                $(".progress-msg span").html(response.statusText);
                $("#publishing-action span.spinner").removeClass("is-active");
                $("#publish").removeClass("disabled");
                $("#wpfm-feed-clock").stopwatch().stopwatch("stop");
                console.log("Uh, oh!");
            });
    }

    function rexfeed_check_pending_async_generation() {
        var feedId = $("#post_ID").val() || rex_wpfm_ajax.feed_id;
        if (typeof sessionStorage === "undefined" || !feedId) {
            return;
        }
        var flagKey  = "rex_feed_pending_generation_" + feedId;
        var flagData = sessionStorage.getItem(flagKey);
        if (!flagData) {
            return;
        }

        // Clear flag immediately so it doesn't re-trigger on next reload
        sessionStorage.removeItem(flagKey);

        var info       = JSON.parse(flagData);
        var total      = info.total_batch || 1;

        // Show progress UI
        $(".post-type-product-feed #rex_feed_progress_bar").fadeIn();
        $(".rex-feed-progressbar, .progress-msg").fadeIn();
        $(".progress-msg span").html("Queueing feed generation...");
        $("#wpfm-feed-clock").stopwatch().stopwatch("start");
        $("#publish, #rex-bottom-publish-btn, #rex-bottom-preview-btn").addClass("disabled");

        // Post meta now in DB — dispatch AS jobs
        wpAjaxHelperRequest("rexfeed-dispatch-feed-generation", { feed_id: feedId })
            .done(function (dispatchResponse) {
                if (dispatchResponse && dispatchResponse.dispatched === true) {
                    poll_feed_generation_status(dispatchResponse.total_batches || total);
                } else {
                    // AS unavailable — fall back to sync generation
                    $(".progress-msg span").html("Processing feed....");
                    generate_feed(0, 0, 1, info.per_batch || 200, total);
                }
            })
            .fail(function () {
                generate_feed(0, 0, 1, info.per_batch || 200, total);
            });
    }

    function poll_feed_generation_status(total_batches) {
        var feedId      = $("#post_ID").val() || rex_wpfm_ajax.feed_id;
        var pollPayload = { feed_id: feedId };
        var pollCount   = 0;
        var QUEUED_TIMEOUT_POLLS = 10; // 30s at 3s interval — if still queued/0 progress, release UI

        var pollInterval = setInterval(function () {
            wpAjaxHelperRequest("rexfeed-get-feed-generation-status", pollPayload)
                .done(function (res) {
                    if (!res || res.status === "error" || res.status === "failed") {
                        clearInterval(pollInterval);
                        $(".progressbar-bar").css("background", "#ff0000");
                        $(".progressbar-bar").css("border-color", "#ff0000");
                        $(".progress-msg span").css("color", "#ff0000");
                        var errMsg = (res && res.message) ? res.message : "Feed generation failed.";
                        $(".progress-msg span").html(errMsg);
                        rex_feed_feed_generation_error_helper();
                        return;
                    }

                    pollCount++;
                    var current = res.current_batch || 0;
                    var total   = total_batches || res.total_batches || 1;
                    var pct     = Math.min(Math.ceil((current / total) * 100), 99);

                    if (res.status === "processing" || res.status === "In queue") {
                        $(window).off('beforeunload');
                        window.onbeforeunload = null;
                        rex_feed_feed_progressBar(pct);

                        // If no progress after timeout, submit post or navigate to edit screen — post already saved, AS will process in background
                        if (pollCount >= QUEUED_TIMEOUT_POLLS && current === 0) {
                            clearInterval(pollInterval);
                            $(".progress-msg span").html("Feed queued for background processing. Redirecting...");
                            setTimeout(function () {
                                rex_feed_submit_and_navigate(feedId);
                            }, 1000);
                            return;
                        }

                        $(".progress-msg span").html("Feed is generating in the background (" + pct + "% complete). You can safely close this tab.");
                    }

                    if (res.status === "completed") {
                        clearInterval(pollInterval);
                        rex_feed_feed_progressBar(100);
                        $(".progress-msg span").html("Generating feed. Please wait....");
                        $("#wpfm-feed-clock").stopwatch().stopwatch("stop");

                        store_product_limit_notice(true);
                        if (typeof sessionStorage !== "undefined") {
                            sessionStorage.setItem("rex_feed_just_generated_" + feedId, "true");
                        }

                        // Submit form to save post and redirect to edit page like Ajax mode.
                        rex_feed_submit_and_navigate(feedId);
                    }
                })
                .fail(function () {
                    clearInterval(pollInterval);
                    $(".progressbar-bar").css("background", "#ff0000");
                    $(".progressbar-bar").css("border-color", "#ff0000");
                    $(".progress-msg span").css("color", "#ff0000");
                    $(".progress-msg span").html("Feed generation status check failed.");
                    rex_feed_feed_generation_error_helper();
                });
        }, 3000);
    }

    /**
     * Submit the post form and navigate to the feed edit screen upon generation completion.
     *
     * @since 7.12.6
     *
     * @param {string|number} [feedId] Feed post ID fallback if form submission is unavailable.
     */
    function rex_feed_submit_and_navigate(feedId) {
        var resolvedFeedId = feedId || $("#post_ID").val() || rex_wpfm_ajax.feed_id;
        is_feed_submitting = true;
        setTimeout(function () {
            is_feed_submitting = false;
        }, 5000);
        $(window).off('beforeunload');
        window.onbeforeunload = null;
        $("#publish, #rex-bottom-publish-btn, #rex-bottom-preview-btn").removeClass("disabled");
        $(document).off("click", "#publish, #rex-bottom-publish-btn, #rex-bottom-preview-btn", rex_feed_is_google_attribute_missing);

        if ($("#publish").length) {
            $("#publish").trigger("click");
        } else if ($("form#post").length) {
            $("form#post")[0].submit();
        } else {
            window.location.href = "post.php?post=" + resolvedFeedId + "&action=edit";
        }
    }

    function rex_feed_feed_generation_error_helper() {
        is_feed_submitting = false;
        $("#publishing-action span.spinner").removeClass("is-active");
        $("#publish").removeClass("disabled");
        $(".rex-feed-publish-btn span.spinner").removeClass("is-active");
        $("#rex-bottom-publish-btn, #rex-bottom-preview-btn").css({
            cursor: "",
            "background-color": "",
            border: "",
            color: ""
        });
        $("#wpfm-feed-clock").stopwatch().stopwatch("stop");
        $("#rex-feed-progress").hide();
    }

    function rex_feed_feed_progressBar(width) {
        var deferred = $.Deferred();

        $(".progressbar-bar").animate(
            {
                width: Math.ceil(width) + "%",
            },
            500
        );
        $(".progressbar-bar-percent").html(Math.ceil(width) + "%");
        return deferred.promise();
    }

    /*
     * google merchant settings
     */
    function save_google_merchant_settings(event) {
        event.preventDefault();
        $("#rex_feed_config_heading .inside .rex-loading-spinner").css("display", "flex");
        var payload = {
            client_id: $(this).find("#client_id").val(),
            client_secret: $(this).find("#client_secret").val(),
            merchant_id: $(this).find("#merchant_id").val(),
            merchant_settings: true,
        };
        wpAjaxHelperRequest("rexfeed-google-merchant-settings", payload)
            .success(function (response) {
                $("#rex_feed_config_heading .inside .rex-loading-spinner").css("display", "none");
                
                // Show success message
                if (response.data && response.data.message) {
                    alert(response.data.message);
                }
                
                // Only reload if credentials changed or not authorized
                if (response.data && response.data.needs_auth) {
                    location.reload(true);
                }
            })
            .error(function (response) {
                console.log("Error saving credentials:", response);
                $("#rex_feed_config_heading .inside .rex-loading-spinner").css("display", "none");
                var errorMessage = 'Failed to save credentials. ';
                if (response.responseJSON && response.responseJSON.data && response.responseJSON.data.message) {
                    errorMessage += response.responseJSON.data.message;
                } else {
                    errorMessage += 'Please check your Client ID, Client Secret, and Merchant ID.';
                }
                alert(errorMessage);
            });
    }

    /*
     * Send feed to Google
     * Merchant Center
     */
    function gmcErrorHtml(response) {
        var type    = response.error_type || 'api_error';
        var message = response.message    || 'Unknown error.';
        var url     = response.action_url || '';

        if ( type === 'registration_complete' ) {
            return '<p class="rex-gmc-error-title" style="color:#0a6b00;">&#10003; Setup complete</p>' +
                '<p>' + message + '</p>';
        }

        if ( type === 'service_disabled' ) {
            var html = '<p class="rex-gmc-error-title">&#9888; Merchant API not enabled in your GCP project</p>';
            if ( url ) {
                html += '<a href="' + url + '" target="_blank" rel="noopener" class="button button-secondary">Enable in Google Cloud Console &rarr;</a>';
            }
            return html;
        }

        // Generic: linkify any URLs in the message.
        var linked = message.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>');
        return '<p class="rex-gmc-error-title">Feed not sent to Google</p><p>' + linked + '</p>';
    }

    var GMC_BLOCKING_ERRORS = ['registration_complete', 'service_disabled'];

    function gmcSetStatus($el, type, html, errorType) {
        $el.removeClass('info success warning error').addClass(type).html(html).show();
        var $btn = $('#send-to-google');
        if ( errorType && GMC_BLOCKING_ERRORS.indexOf(errorType) !== -1 ) {
            $btn.addClass('rex-gmc-btn-blocked');
        } else {
            $btn.removeClass('rex-gmc-btn-blocked');
        }
    }

    function send_to_google(event) {
        event.preventDefault();
        $('#send-to-google').removeClass('rex-gmc-btn-blocked');
        $("#rex_feed_config_heading .inside .rex-loading-spinner").css("display", "flex");

        const $scheduleSelectedOption = $( '#rex_feed_google_schedule option:selected' );
        let payload = {
            feed_id: $("#post_ID").val(),
            schedule: $scheduleSelectedOption.val(),
            hour: $("#rex_feed_google_schedule_time option:selected").val(),
            country: $("#rex_feed_google_target_country").val(),
            language: $("#rex_feed_google_target_language").val(),
        };
        if ( 'monthly' === $scheduleSelectedOption.val() ) {
            payload["month"] = $("#rex_feed_google_schedule_month option:selected").val();
            payload["day"] = "";
        } else if ( 'weekly' === $scheduleSelectedOption.val() ) {
            payload["day"] = $("#rex_feed_google_schedule_week_day option:selected").val();
            payload["month"] = "";
        } else {
            payload["month"] = "";
            payload["day"] = "";
        }
        const $rexGoogleStatus = $( '.rex-google-status' );
        gmcSetStatus($rexGoogleStatus, 'info', '<p>Sending feed to Google&hellip; please wait.</p>', null);
        wpAjaxHelperRequest("rexfeed-send-to-google", payload)
            .success(function (response) {
                if (response.success && response.migrated) {
                    var migMsg = response.message || 'Feed automatically migrated to Merchant API v1 and sent to Google Merchant Center.';
                    gmcSetStatus($rexGoogleStatus, 'success', '<p>&#10003; ' + migMsg + '</p>', null);
                    // Hide any stale migration banner since the feed is now on Merchant API.
                    $('#rex-merchant-api-migration-banner').hide();
                    setTimeout(function () { location.reload(); }, 3000);
                } else if (response.success) {
                    gmcSetStatus($rexGoogleStatus, 'success', '<p>&#10003; Feed sent to Google successfully.</p>', null);
                    location.reload();
                } else if ( response.error_type === 'registration_complete' ) {
                    gmcSetStatus($rexGoogleStatus, 'info', gmcErrorHtml(response), response.error_type);
                    console.log('[GMC registration complete]', response);
                } else {
                    gmcSetStatus($rexGoogleStatus, 'warning', gmcErrorHtml(response), response.error_type);
                    console.log('[GMC send error]', response);
                }
            })
            .error(function (jqXHR) {
                var errRes  = jqXHR.responseJSON || {};
                var errHtml = errRes.error_type ? gmcErrorHtml(errRes) :
                    '<p class="rex-gmc-error-title">Unexpected server error</p><p>' +
                    ( errRes.message || jqXHR.statusText || 'No details available.' ) + '</p>';
                gmcSetStatus($rexGoogleStatus, 'error', errHtml, errRes.error_type || null);
                console.log('[GMC server error]', jqXHR);
            });
    }

    function migrate_to_merchant_api(event) {
        event.preventDefault();
        var $btn    = $(this);
        var feedId  = $btn.data("feed-id") || $("#post_ID").val();
        var $status = $("#rex-migration-status");
        var $banner = $("#rex-merchant-api-migration-banner");

        $btn.prop("disabled", true).text(rex_wpfm_admin_translate_strings.migrating || "Migrating…");
        $status.hide().removeClass("notice notice-success notice-error");

        wpAjaxHelperRequest("rexfeed-migrate-to-merchant-api", { feed_id: feedId })
            .success(function (response) {
                // wp_send_json_error() wraps payload in .data; wp_send_json_success() does the same.
                var data    = response.data || response;
                var msg     = data.message  || '';
                var errType = data.error_type || '';
                if (response.success) {
                    $banner.hide();
                    $status.addClass("notice notice-success")
                           .html("<p>" + (msg || "Feed migrated to Merchant API v1.") + "</p>")
                           .show();
                } else if ( errType === 'registration_complete' ) {
                    $btn.prop("disabled", false).text("Migrate Now");
                    $status.addClass("notice notice-warning")
                           .html("<p>&#10003; " + msg + "</p>")
                           .show();
                } else {
                    $btn.prop("disabled", false).text("Migrate Now");
                    $status.addClass("notice notice-error")
                           .html("<p>" + (msg || "Migration failed. Please try again.") + "</p>")
                           .show();
                }
            })
            .error(function (jqXHR) {
                $btn.prop("disabled", false).text("Migrate Now");
                var errRes = (jqXHR && jqXHR.responseJSON) ? (jqXHR.responseJSON.data || jqXHR.responseJSON) : {};
                var msg = errRes.message || (jqXHR && jqXHR.statusText) || "Migration failed. Please try again.";
                $status.addClass("notice notice-error")
                       .html("<p>" + msg + "</p>")
                       .show();
            });
    }

    function reset_form(event) {
        event.preventDefault();
        if (!confirm(rex_wpfm_admin_translate_strings.reset_credentials_confirm)) {
            return;
        }
        
        $("#rex_feed_config_heading .inside .rex-loading-spinner").css("display", "flex");
        
        // Clear the form fields
        $(this).closest("form").find("input[type=text]").not(":disabled").val("");
        $(this).closest("form").find("button[type=submit]").prop("disabled", false);
        
        // Make AJAX request to clear stored credentials and tokens
        var payload = {
            reset_credentials: true
        };
        
        wpAjaxHelperRequest("rexfeed-reset-google-credentials", payload)
            .success(function (response) {
                console.log("Credentials reset successfully");
                $("#rex_feed_config_heading .inside .rex-loading-spinner").css("display", "none");
                location.reload();
            })
            .error(function (response) {
                console.log("Error resetting credentials:", response);
                $("#rex_feed_config_heading .inside .rex-loading-spinner").css("display", "none");
                var errorMessage = rex_wpfm_admin_translate_strings.reset_credentials_error;
                if (response.responseJSON && response.responseJSON.data && response.responseJSON.data.message) {
                    errorMessage += response.responseJSON.data.message;
                } else {
                    errorMessage += rex_wpfm_admin_translate_strings.please_try_again;
                }
                alert(errorMessage);
            });
    }

    /**
     * Update product per batch
     * @param e
     */
    function update_per_batch(e) {
        e.preventDefault();
        var $form = $(this);
        $form.find("button.save-batch span").hide();
        $form.find("button.save-batch i").show();
        var per_batch = $form.find("#wpfm_product_per_batch").val();
        wpAjaxHelperRequest("rex-product-update-batch-size", per_batch)
            .success(function (response) {
                $form.find("button.save-batch i").hide();
                $form.find("button.save-batch span").show();
                console.log("woohoo!");
            })
            .error(function (response) {
                $form.find("button.save-batch i").hide();
                $form.find("button.save-batch span").show();
                console.log("uh, oh!");
            });
    }

    /**
     * Save WPFM custom meta fields to show the values in the front end
     * @param e
     */
    function save_wpfm_custom_fields_data(e) {
        e.preventDefault();
        var $form = $(this);
        $form.find("button.save-wpfm-fields-show span").hide();
        $form.find("button.save-wpfm-fields-show i").show();

        let fields_value = $.map($('input[name="wpfm_product_custom_fields_frontend[]"]:checked'), function (c) {
            return c.value;
        });
        let payload = {
            security: rex_wpfm_ajax.ajax_nonce,
            fields_value: fields_value,
        };

        wpAjaxHelperRequest("rex-product-save-custom-fields-data", payload)
            .success(function (response) {
                $form.find("button.save-wpfm-fields-show i").hide();
                $form.find("button.save-wpfm-fields-show span").show();
                console.log("woohoo!");
            })
            .error(function (response) {
                $form.find("button.save-wpfm-fields-show i").hide();
                $form.find("button.save-wpfm-fields-show span").show();
                console.log("uh, oh!");
            });
    }

    /**
     * @desc Clear all scheduled background processes
     * @param e
     */
    function wpfm_cleanup_jobs(e) {
        e.preventDefault();
        var $btn = $(this);
        var $notice = $('#wpfm-cleanup-notice');
        var originalText = $btn.find('span').text();

        $btn.prop('disabled', true).find('span').text('Cleaning…');
        $btn.find('i').show();
        $notice.hide().removeClass('notice-info notice-success notice-warning notice-error');

        wpAjaxHelperRequest('wpfm-cleanup-jobs')
            .success(function (response) {
                $btn.prop('disabled', false).find('span').text(originalText);
                $btn.find('i').hide();
                var data = response.data || {};
                var deleted = data.deleted || 0;
                var hasMore = data.has_more || false;

                if (deleted === 0) {
                    $notice.text('No stale job records found.').addClass('notice notice-info').show();
                } else if (hasMore) {
                    $notice.html('Cleaned up ' + deleted + ' job records. <a href="#" id="wpfm-cleanup-again">More records remain — run again?</a>').addClass('notice notice-warning').show();
                } else {
                    $notice.text('Cleaned up ' + deleted + ' job records.').addClass('notice notice-success').show();
                }
            })
            .error(function () {
                $btn.prop('disabled', false).find('span').text(originalText);
                $btn.find('i').hide();
                $notice.text('Cleanup failed — please try again.').addClass('notice notice-error').show();
            });
    }

    $(document).on('click', '#wpfm-cleanup-again', function (e) {
        e.preventDefault();
        $('#wpfm-cleanup-jobs-btn').trigger('click');
    });

    function wpfm_save_job_retention(e) {
        e.preventDefault();
        var $form = $(this);
        var $btn  = $form.find('button[type="submit"]');
        var days  = parseInt($('#wpfm_job_history_retention_days').val(), 10);
        var originalText = $btn.find('span').text();

        if (!days || days < 1) {
            alert('Retention period must be at least 1 day.');
            return;
        }

        $btn.prop('disabled', true).find('span').text('Saving…');

        wpAjaxHelperRequest('wpfm-save-job-retention', { wpfm_job_history_retention_days: days })
            .success(function () {
                $btn.prop('disabled', false).find('span').text('Saved!');
                setTimeout(function () {
                    $btn.find('span').text(originalText);
                }, 2000);
            })
            .error(function () {
                $btn.prop('disabled', false).find('span').text(originalText);
                alert('Failed to save. Please try again.');
            });
    }

    function wpfm_clear_batch(e) {
        e.preventDefault();
        var $btn = $(this);
        var originalText = $btn.find('span').text() || 'Clear Batch';
        $btn.addClass('is-loading').prop('disabled', true).find('span').text('Working…');
        $btn.find('i').hide();

        var feedId = $btn.data('feed-id') || $btn.attr('data-feed-id') || $('#post_ID').val() || $('#feed_id').val() || '';
        var payload = feedId ? { feed_id: feedId } : {};

        wpAjaxHelperRequest("rex-product-clear-batch", payload)
            .success(function () {
                $btn.removeClass('is-loading').addClass('is-success').find('span').text('Done!');
                if (feedId && $('#post_ID').length) {
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    setTimeout(function () {
                        $btn.removeClass('is-success').prop('disabled', false).find('span').text(originalText);
                    }, 2000);
                }
            })
            .error(function () {
                $btn.removeClass('is-loading').addClass('is-error').find('span').text('Error — try again');
                setTimeout(function () {
                    $btn.removeClass('is-error').prop('disabled', false).find('span').text(originalText);
                }, 3000);
            });
    }

    //----------setting tab-------
    function rex_feed_settings_tab(event) {
        var url = window.location.href;
    
        // Check if there's a stored tab ID in localStorage
        var savedTab = localStorage.getItem("currentTab");
        if('tab5' === savedTab && $('#tab5').length === 0){
            localStorage.setItem('currentTab', 'tab1');
            savedTab = 'tab1';
        }
        if ($(this).length > 0) {
            var tab_id = $(this).attr("data-tab");
            
            // Save the current tab ID to localStorage
            localStorage.setItem("currentTab", tab_id);
    
            $("ul.rex-settings__tabs li").removeClass("active");
            $(".rex-settings__tab-contents .tab-content").removeClass("active");
    
            $(this).addClass("active");
            $("#" + tab_id).addClass("active");
        } else if (url.includes("page=wpfm-settings&tab=merchants")) {
            $("ul.rex-settings__tabs li[data-tab=tab4]").removeClass("active");
            $(".rex-settings__tab-contents #tab4").removeClass("active");
    
            $("ul.rex-settings__tabs li[data-tab=tab2]").addClass("active");
            $("#tab2").addClass("active");
        }
    
        // If there's a saved tab in localStorage, activate it
        if (savedTab) {
            $("ul.rex-settings__tabs li").removeClass("active");
            $(".rex-settings__tab-contents .tab-content").removeClass("active");
    
            $("ul.rex-settings__tabs li[data-tab=" + savedTab + "]").addClass("active");
            $("#" + savedTab).addClass("active");
        }
    }
    
    // Attach the event handler to the tabs
    $(document).ready(function() {
        $("ul.rex-settings__tabs li").on("click", rex_feed_settings_tab);

        // Trigger the function to check for saved tab on page load
        rex_feed_settings_tab();
    });

    // Filter Settings — real-time search across Controls tab rows
    $(document).on('input', '#wpfm-settings-filter', function () {
        var query = $(this).val().toLowerCase().trim();

        if (!query) {
            $('.feed-settings .single-merchant[data-label]').show();
            $('.feed-settings .wpfm-settings-section h3').show();
            return;
        }

        $('.feed-settings .single-merchant[data-label]').each(function () {
            var label = $(this).attr('data-label').toLowerCase();
            $(this).toggle(label.indexOf(query) !== -1);
        });

        $('.feed-settings .wpfm-settings-section').each(function () {
            var $rows = $(this).find('.single-merchant[data-label]');
            var anyVisible = $rows.filter(':visible').length > 0;
            $(this).find('> h3').toggle(anyVisible);
        });
    });

    // Sticky Save Bar — tracks dirty save-required fields and saves them on click
    (function () {
        var dirtyForms = new Set();
        var saveFormMap = {
            '#wpfm-per-batch':            '#wpfm-per-batch',
            '#wpfm-transient-settings':   '#wpfm-transient-settings',
            '#wpfm-fb-pixel':             '#wpfm-fb-pixel',
            '#wpfm-tiktok-pixel':         '#wpfm-tiktok-pixel',
            '#wpfm-user-email':           '#wpfm-user-email'
        };

        function showStickyBar() {
            $('#wpfm-sticky-save-bar').css('display', 'flex');
        }

        function hideStickyBar() {
            $('#wpfm-sticky-save-bar').hide();
            dirtyForms.clear();
        }

        // Watch for changes to inputs inside save-required forms
        Object.keys(saveFormMap).forEach(function (formSel) {
            $(document).on('change input', formSel + ' input, ' + formSel + ' select', function () {
                dirtyForms.add(formSel);
                showStickyBar();
            });
        });

        // "Save Changes" fires each dirty form's existing submit handler in sequence
        $(document).on('click', '#wpfm-sticky-save-btn', function () {
            if (!dirtyForms.size) {
                hideStickyBar();
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true).text('Saving…');

            var pending = Array.from(dirtyForms);
            var idx = 0;

            function saveNext() {
                if (idx >= pending.length) {
                    $btn.prop('disabled', false).text('Save Changes');
                    hideStickyBar();
                    return;
                }
                var formSel = pending[idx++];
                var $form = $(formSel);
                if ($form.length) {
                    $form.trigger('submit');
                    // Allow the AJAX request time to dispatch before firing next
                    setTimeout(saveNext, 400);
                } else {
                    saveNext();
                }
            }

            saveNext();
        });
    }());



    /**
     * WPFM error log
     */
    function show_wpfm_error_log(e) {
        e.preventDefault();
        var $form = $(this);
        var log_key = $form.find("#wpfm-error-log option:selected").val();
        var payload = {
            logKey: log_key,
        };
        if (!log_key) {
            $("#wpfm-log-copy").hide();
            $("#log-viewer pre").html("");
        } else {
            wpAjaxHelperRequest("rex-product-feed-show-log", payload)
                .success(function (response) {
                    console.log("woohoo!");

                    $("#log-viewer pre").html(response.content);
                    if (log_key) {
                        $("#wpfm-log-copy").show();
                    }
                    $("#log-download").attr("href", response.file_url);
                })
                .error(function (response) {
                    console.log("uh, oh!");
                });
        }
    }

    /**
     * Copy wpfm logs data
     *
     * @param event
     */
    function wpfm_copy_log(event) {
        event.preventDefault();
        var elm = document.getElementById("wpfm-log-content");
        if (document.body.createTextRange) {
            var range = document.body.createTextRange();
            range.moveToElementText(elm);
            range.select();
            document.execCommand("Copy");
            alert("Copied div content to clipboard");
        } else if (window.getSelection) {
            var selection = window.getSelection();
            var range = document.createRange();
            range.selectNodeContents(elm);
            selection.removeAllRanges();
            selection.addRange(range);
            document.execCommand("Copy");
            alert("Copied div content to clipboard");
        }
    }

    /**
     * Enable/disable facebook pixel
     * @param event
     */
    function enable_fb_pixel(event) {
        event.preventDefault();
        var payload = {};
        if ($('#wpfm_fb_pixel').is(":checked")) {
            payload = {
                wpfm_fb_pixel_enabled: "yes",
            };
        } else {
            payload = {
                wpfm_fb_pixel_enabled: "no",
            };
        }
        wpAjaxHelperRequest("wpfm-enable-fb-pixel", payload)
            .success(function (response) {
                if (response.data == "enabled") {
                    $(".wpfm-fb-pixel-field").removeClass("is-hidden");
                } else {
                    $(".wpfm-fb-pixel-field").addClass("is-hidden");
                }
            })
            .error(function (response) {
                console.log("Uh, oh!");
            });
    }

    /**
     * Update option for plugin data removal
     * @param event
     */
    function remove_plugin_data(event) {
        event.preventDefault();
        var payload = {};
        if ($(this).is(":checked")) {
            payload = {
                wpfm_remove_plugin_data: "yes",
            };
        } else {
            payload = {
                wpfm_remove_plugin_data: "no",
            };
        }
        wpAjaxHelperRequest("wpfm-remove-plugin-data", payload)
            .success(function (response) {
                console.log("Saved");
            })
            .error(function (response) {
                console.log("Uh, oh!");
            });
    }

    /**
     * Self-report "I've already reviewed PFM" — one-way, only checking has
     * an effect. Locks the checkbox once saved so it can't be un-toggled
     * client-side (the server-side status it sets is permanent).
     * @param event
     */
    function pfm_mark_already_reviewed(event) {
        event.preventDefault();
        if (!$(this).is(":checked")) {
            return;
        }
        var $el = $(this);
        wpAjaxHelperRequest("pfm-review-already-reviewed", { checked: "yes" })
            .success(function (response) {
                $el.prop("disabled", true);
                console.log("Saved");
            })
            .error(function (response) {
                console.log("Uh, oh!");
            });
    }

    /**
     * Save FB pixel ID
     * @param e
     */
    function save_fb_pixel_id(e) {
        e.preventDefault();
        var $form = $(this);
        var value = $form.find("#wpfm_fb_pixel_id").val();
        if(!value){
            alert("Please enter a valid Facebook Pixel ID.");
            $('.wpfm-fb-pixel-field').show();
            return;
        }
        $form.find("button.save-fb-pixel i").show();
        wpAjaxHelperRequest("rexfeed-save-fb-pixel-value", value)
            .success(function (response) {
                $form.find("button.save-fb-pixel i").hide();
                $('.wpfm-fb-pixel-field').show();
                console.log("woohoo!");
            })
            .error(function (response) {
                $form.find("button.save-fb-pixel i").hide();
                $('.wpfm-fb-pixel-field').show();
                console.log("uh, oh!");
            });
    }
    /**
     * Save FB pixel ID
     * @param e
     */
    function save_tiktok_pixel_id(e) {
        e.preventDefault();
        var $form = $(this);

        var value = $form.find("#wpfm_tiktok_pixel").val();
        if(!value){
            alert("Please enter a valid Tiktok Pixel ID.");
            $('.wpfm-tiktok-pixel-field').show();
            return;
        }
        $form.find("button.save-tiktok-pixel i").show();
        wpAjaxHelperRequest("rexfeed-save-tiktok-pixel-value", value)
            .success(function (response) {
                $form.find("button.save-tiktok-pixel i").hide();
                $('.wpfm-tiktok-pixel-field').show();
                console.log("woohoo!");
            })
            .error(function (response) {
                $form.find("button.save-tiktok-pixel i").hide();
                $('.wpfm-tiktok-pixel-field').show();
                console.log("uh, oh!");
            });
    }

    /**
     * Log settings
     */
    function wpfm_enable_log() {
        var payload = {};
        if ($(this).is(":checked")) {
            payload = {
                wpfm_enable_log: "yes",
            };
        } else {
            payload = {
                wpfm_enable_log: "no",
            };
        }
        wpAjaxHelperRequest("rex-enable-log", payload)
            .success(function (response) {
                console.log("Woohoo!");
            })
            .error(function (response) {
                console.log("Uh, oh!");
            });
    }

    /**
     * Usage Tracking
     */
    function wpfm_allow_tracking() {
        var consent = '0';
        if ($(this).is(":checked")) {
            consent = '1';
        }
        
        var $el = $(this);
        $el.attr("disabled", true);
        
        $.post( rex_wpfm_ajax.ajax_url, {
            action:   'pfm_save_consent',
            security: rex_wpfm_ajax.ajax_nonce,
            consent:  consent
        })
        .done(function() {
            $el.attr("disabled", false);
            console.log("Consent saved.");
        } )
        .fail(function() {
            $el.attr("disabled", false);
            console.log("Failed to save consent.");
        } );
    }

    /**
     * Save WPFM transient TTL
     * @param e
     */
    function save_wpfm_transient(e) {
        e.preventDefault();
        var $form = $(this);
        $form.find("button.save-transient-button span").hide();
        $form.find("button.save-transient-button i").show();
        var value = $form.find("#wpfm_cache_ttl").val();
        var payload = {
            value: value,
        };
        wpAjaxHelperRequest("rexfeed-save-wpfm-transient", payload)
            .success(function (response) {
                $form.find("button.save-transient-button i").hide();
                $form.find("button.save-transient-button span").show();
                console.log("woohoo!");
            })
            .error(function (response) {
                $form.find("button.ssave-fb-pixel i").hide();
                $form.find("button.save-transient-button span").show();
                console.log("uh, oh!");
            });
    }

    /**
     * purge WPFM cache
     *
     * @param e
     */
    function purge_transient_cache(e) {
        e.preventDefault();
        var payload = {};
        var $btn = $(this);
        var originalText = $btn.find('span').text() || 'Purge Cache';
        $btn.addClass('is-loading').prop('disabled', true).find('span').text('Working…');
        $btn.find('i').hide();

        wpAjaxHelperRequest("rexfeed-purge-wpfm-transient-cache", payload)
            .success(function (response) {
                $btn.removeClass('is-loading').addClass('is-success').find('span').text('Done!');
                setTimeout(function () {
                    $btn.removeClass('is-success').prop('disabled', false).find('span').text(originalText);
                }, 2000);
            })
            .error(function (response) {
                $btn.removeClass('is-loading').addClass('is-error').find('span').text('Error — try again');
                setTimeout(function () {
                    $btn.removeClass('is-error').prop('disabled', false).find('span').text(originalText);
                }, 3000);
            });
    }

    function purge_transient_cache_on_feed(e) {
        e.preventDefault();
        let status = $("#publish").val();

        if ("Publish" === status) {
            var answer = window.confirm("All data will be lost?");
            if (answer) {
                var payload = {};
                var $el = $(this);
                $el.find("i").show();

                wpAjaxHelperRequest("rexfeed-purge-wpfm-transient-cache", payload)
                    .success(function (response) {
                        $el.find("i").hide();
                        console.log("woohoo!");
                        location.reload();
                    })
                    .error(function (response) {
                        $el.find("i").hide();
                        console.log("uh, oh!");
                    });
            }
        } else {
            var payload = {};
            var $el = $(this);
            $el.find("i").show();

            wpAjaxHelperRequest("rexfeed-purge-wpfm-transient-cache", payload)
                .success(function (response) {
                    $el.find("i").hide();
                    console.log("woohoo!");
                    location.reload();
                })
                .error(function (response) {
                    $el.find("i").hide();
                    console.log("uh, oh!");
                });
        }
    }

    /**
     * Enable private products
     */
    function allow_private() {
        var payload = {};
        if ($(this).is(":checked")) {
            payload = {
                allow_private: "yes",
            };
        } else {
            payload = {
                allow_private: "no",
            };
        }
        wpAjaxHelperRequest("rexfeed-allow-private-products", payload)
            .success(function (response) {
                console.log("Woohoo!");
            })
            .error(function (response) {
                console.log("Uh, oh!");
            });
    }

    /**
     * Manage fields for cron custom scheduling
     */
    function rex_feed_manage_custom_cron_schedule_fields() {
        let selected_cron = $('input[name="rex_feed_schedule"]:checked').val();

        if ($('#rex_feed_custom_time').length) {
            $('#rex_feed_custom_time').select2({
                dropdownParent: $('.rex-feed-custom-time-field-area')
            });
        }

        if (selected_cron === "custom") {
            $(".rex_feed_custom_time_fields").show();
        } else {
            $(".rex_feed_custom_time_fields").hide();
        }
        

        if ("no" === selected_cron) {
            $("input#rex_feed_update_on_product_change").prop("disabled", true);
            $("input#rex_feed_update_on_product_change").css({
                "border-color": "#c3c4cf",
                cursor: "not-allowed",
            });
        } else {
            $("input#rex_feed_update_on_product_change").prop("disabled", false);
            $("input#rex_feed_update_on_product_change").css({
                "border-color": "#1db2fb",
                cursor: "pointer",
            });
        }
    }

    function rex_feed_show_review_request(e) {
        let is_published = $("#publish").val();
        if (is_published !== "Publish") {
            $(".rex-feed-review").fadeIn();
        }
    }

    function rex_feed_merchant_list_select2(e) {
        var url = window.location.href;

        if (url.includes("&rex_feed_merchant=")) {
            url = new URL(url);
            var feed_merchant = url.searchParams.get("rex_feed_merchant");
            $(".rex-merchant-list-select2").val(feed_merchant).trigger("change").select2({
                placeholder: "Please Select your merchant",
            });
        } else {
            $(".rex-merchant-list-select2, .rex-setup-wizard-merchant-select2").select2({
                placeholder: "Please Select your merchant",
            });
        }
    }

    /**
     * @desc Renders missing attributes warning popup
     * for Google Shopping Feed
     * @since 7.2.19
     * @returns {boolean}
     */
    function rex_feed_render_missing_attr_popup() {
        let merchant_name = $("#rex_feed_merchant").find(":selected").val();
        let status = false;

        if (merchant_name === "google") {
            let missing_attr = [];
            let payload = {
                feed_config: $("form[id=post]").serialize(),
            };

            $.ajax({
                type: "POST",
                url: rex_wpfm_ajax.ajax_url,
                data: {
                    action: 'check_for_missing_attributes',
                    security: rex_wpfm_ajax.ajax_nonce,
                    payload: payload,
                },
                dataType: "JSON",
                async: false,

                success: function (response) {
                    let attr_inx = 0;

                    let req_attr = response.data.req_attr;
                    let feed_attr = response.data.feed_attr;
                    let feed_config = response.data.feed_config;
                    let labels = response.data.labels;

                    for (let i = 0; i < req_attr.length; i++) {
                        if (!feed_attr.includes(req_attr[i])) {
                            if ((req_attr[i] === "gtin" && !feed_attr.includes("mpn")) || (req_attr[i] === "mpn" && !feed_attr.includes("gtin"))) {
                                missing_attr[attr_inx++] = labels[req_attr[i]];
                            } else if (req_attr[i] !== "gtin" && req_attr[i] !== "mpn") {
                                missing_attr[attr_inx++] = labels[req_attr[i]];
                            }
                        } else {
                            for (var j = 0; j < feed_config.length; j++) {
                                if (feed_config[j]["attr"] === req_attr[i]) {
                                    if (feed_config[j]["type"] === "meta" && feed_config[j]["meta_key"] === "") {
                                        missing_attr[attr_inx++] = labels[req_attr[i]];
                                    } else if (feed_config[j]["type"] === "static" && feed_config[j]["st_value"] === "") {
                                        missing_attr[attr_inx++] = labels[req_attr[i]];
                                    } else if (feed_config[j]["type"] === "") {
                                        missing_attr[attr_inx++] = labels[req_attr[i]];
                                    }
                                }
                            }
                        }
                    }

                    if (missing_attr.length > 0) {
                        let html = "";
                        missing_attr.forEach((attribute) => {
                            html += '<li class="rex-google-shopping__list">';
                            html += "<p>" + attribute + "</p>";
                            html += '<a href="https://rextheme.com/docs/google-shopping-product-feed-specification-attributes-list/" target="_blank">Learn more</a>';
                            html += "</li>";
                        });
                        if ("" !== html) {
                            $("ul.rex-google-shopping__lists-area li").remove();
                            $("ul.rex-google-shopping__lists-area").append(html);

                            $("section#rex_feed_google_req_attr_warning_popup").show();
                            status = true;
                        }
                    }
                },
                error: function (response) {
                    alert("Error occured");
                },
            });
        }
        return status;
    }

    function default_category_mapping( e ) {
        let default_name = 'Google Product Category [Default]';
        let default_value = "category-75=&category-134=&category-39=&category-142=&category-83=&category-82=&category-88=&category-118=&category-107=&category-222=&category-161=&category-56=&category-76=&category-51=&category-90=&category-183=&category-89=&category-207=&category-121=&category-52=&category-77=&category-108=&category-119=&category-63=&category-210=&category-64=&category-124=&category-32=&category-30=&category-91=&category-184=&category-78=&category-197=&category-38=&category-120=&category-55=&category-95=&category-117=&category-65=&category-139=&category-81=&category-153=&category-96=&category-86=&category-31=&category-116=&category-60=&category-62=&category-50=&category-181=&category-33=&category-57=&category-15=&category-61=&category-87=&category-138=&category-37=&category-16=&category-19=&category-18=&category-17=&category-21=&category-20=";
        let $payload = {
            map_name: default_name,
            cat_map: default_value,
            hash: "wpfm_google_product_category_default",
            feed_id: $('#post_ID').val(),
            track: 'no'
        };

        wpAjaxHelperRequest( 'rexfeed-save-category-mapping', $payload )
            .success( function( response ) {
                if ( response === 'reload' ) {
                    location.reload();
                }
                console.log("Woohoo!");
            })
            .error(function (response) {
                console.log("Uh, oh!");
            });
    }

    function rex_feed_focus_merchant_search_bar(e) {
        let aria_controls = $("input.select2-search__field").attr("aria-controls");
        if ("select2-rex_feed_merchant-results" === aria_controls) {
            $("input.select2-search__field").get(0).focus();
        } else {
            // reg expression that starts with `select2-fc[any 3 digits numbers]meta_key-`
            const regex = new RegExp("^select2-fc[0-9]|[0-9][0-9]|[0-9][0-9][0-9]meta_key-");
            if (regex.test(aria_controls)) {
                $("input.select2-search__field").get(0).focus();
            }
        }
    }

    /**
     * rollback feature for WPF
     */
    function rex_feed_process_rollback_button() {
        var $this = $("select#wpfm_rollback_options"),
            $rollbackButton = $this.next(".rex-feed-rollback-button"),
            placeholderText = $rollbackButton.data("placeholder-text"),
            placeholderUrl = $rollbackButton.data("placeholder-url");

        $rollbackButton.html(placeholderText.replace("{VERSION}", $this.val()));
        $rollbackButton.attr("href", placeholderUrl.replace("VERSION", $this.val()));
    }

    function rex_feed_rollback_confirmation(event) {
        event.preventDefault();
        let $this = $(this);
        if (confirm("You might loose your previous data. Are you really sure that you want to rollback to previous version?")) {
            $this.addClass("show-loader");
            $this.addClass("loading");
            location.href = $this.attr("href");
        }
    }

    function rex_feed_load_custom_filter(event) {
        const $this = $(this);
        const feed_id = rex_feed_get_feed_id();
        const event_type = event.type;
        let payload = {
            feed_id: feed_id,
            event: event_type,
        };

        wpAjaxHelperRequest("rex-feed-handle-custom-filters-content", payload)
            .success(function (response) {
                if (response.status && response.markups) {
                    $this.hide();
                    $("#rex-feed-config-filter").fadeIn().children().find("div.flex-table-body").empty().append(response.markups).children().find("select.filter-select2").select2();

                    if ("click" === event_type) {
                        $("#rex-feed-config-filter").children().find("div.accordion").addClass("accordion__active");
                    }
                    $('input[name="rex_feed_custom_filter_option_btn"]').val("added");

                    if ( 'ready' === event_type ) {
                        rexfeed_set_init_form_data();
                    }

                    $('.rex-custom-filter-dropdown__menu').css('display', 'none');
                    updateRemoveButtons();

                }
            })
            .error(function (response) {
                console.log("Failed to load!");
            });
    }

    function updateRemoveButtons() {
        const $firstGroup = $('.rex-or-markup-area[data-row-id="0"]');
        if ($firstGroup.length) {
            // ✅ Only consider rows that are visible (not display:none)
            const $rows = $firstGroup.find('.flex-table-group-and-or-box-content').filter(function () {
                return $(this).css("display") !== "none";
            });

            if ($rows.length === 1) {
                // Hide remove button for the only visible row
                $rows.find('.remove-field.delete-row.delete-condition').hide();
            } else {
                // Show remove button if more than one visible row
                $rows.find('.remove-field.delete-row.delete-condition').show();
            }
        }
    }


    function rex_feed_remove_feed_filter_section() {
        $(this).parent().parent().parent().parent().fadeOut();
        $(this).parent().parent().parent().children().find("span.select2-container--default").remove();
        $("#rex_feed_custom_filter_button").show();
        $( this ).siblings( 'div.accordion__list' ).children().find( 'div.flex-table-body' ).empty();
        $('input[name="rex_feed_custom_filter_option_btn"]').val("removed");
    }

    function rex_feed_add_or_condition() {
        // 1️⃣ Get the previous row's data-row-id and increment it
        let newRowId = $(this).parent().prev().attr("data-row-id");
        newRowId = parseInt(newRowId) + 1;
    
        // 2️⃣ Determine if this is AND or OR condition
        const selectedValue = $(this).hasClass("custom-table-row-and") ? "AND" : "OR";
    
        // 3️⃣ Clone the first sibling `.flex-table-and-box.or-markup` and insert it
        const new_row = $(this)
            .parent()
            .siblings(":first")
            .clone()
            .insertAfter($(this).parent().prev())
            .show()
            .attr("data-row-id", newRowId); // set parent data-row-id
    
        // 4️⃣ Reset ALL nested `.flex-table-group-and-or-box-content` inside clone
        new_row.find(".flex-table-group-and-or-box-content").attr("data-row-id", 0);
    
        // 5️⃣ Re-init Select2 dropdowns
        new_row.find("select").each(function () {
            if ($(this).hasClass("select2-hidden-accessible")) {
                $(this).select2('destroy');
            }
            $(this).select2();
        });
    
        // 6️⃣ Update custom dropdown options (set AND/OR correctly)
        new_row.find(".rex-custom-filter-dropdown").each(function () {
            const dropdown = $(this);
    
            dropdown.find(".rex-custom-filter-dropdown__option").each(function () {
                const opt = $(this);
                const checkmark = opt.find(".rex-custom-filter-dropdown__checkmark");
    
                if (opt.data("value") === selectedValue) {
                    opt.addClass("rex-custom-filter-dropdown__option--selected");
                    checkmark.show();
                } else {
                    opt.removeClass("rex-custom-filter-dropdown__option--selected");
                    checkmark.hide();
                }
            });
    
            // Update visible text
            dropdown.find(".rex-custom-filter-dropdown__text").text(selectedValue);
        });
    
        addCustomFilterOuterHiddenSelectInputField(new_row, newRowId, selectedValue);
        updateCustomFilterOrConditionAttr(new_row, newRowId);
    }
    
    
    function addCustomFilterOuterHiddenSelectInputField(row, newRowId, value) {
        const $row = $(row);
    
        // Remove any existing hidden input for this row to avoid duplicates
        $row.find(`input[type="hidden"][name^="outerff[${newRowId}]"]`).remove();
    
        // Create new hidden input
        const hiddenInput = $('<input>', {
            type: 'hidden',
            name: `outerff[${newRowId}][ocfo]`,
            value: value
        });
    
        // Append it to the row
        $row.append(hiddenInput);
    }
function addCustomFilterOuterHiddenSelectInputField(row, newRowId, value) {
    const $row = $(row);

    // Remove any existing hidden input for this row to avoid duplicates
    $row.find(`input[type="hidden"][name^="ff[${newRowId}]"]`).remove();

    // Create new hidden input
    const hiddenInput = $('<input>', {
        type: 'hidden',
        name: `ff[${newRowId}][cfo]`,
        value: value
    });

    // Append it to the row
    $row.append(hiddenInput);
}
    
    
    




    /**
     * Gets feed id from URL parameter
     * @returns {number|*}
     */
    function rex_feed_get_feed_id() {
        let feed_id = 0;
        let url = window.location.href;

        if (url.includes("post-new.php?post_type=product-feed")) {
            return feed_id;
        }

        url = url.split("?");
        url = url[1].split("&");

        for (const key in url) {
            if (url[key].search("post") > -1) {
                feed_id = url[key].split("=");
                return feed_id[1];
            }
        }
        return feed_id;
    }

    /**
     * Copies system status to clipboard with visual feedback
     * @param {Event} event - Click event object
     * @returns {Promise<void>}
     */
    async function rex_feed_copy_system_status(event) {
        event.preventDefault();

        const button = $("#rex-feed-system-status-copy-btn");
        const status_area = $("#rex-feed-system-status-area");
        
        try {
            // Show status area if hidden
            status_area.css("display", "block");
            
            // Try modern Clipboard API first
            if (navigator.clipboard && window.isSecureContext) {
                const text = status_area.val() || status_area.text();
              
                await navigator.clipboard.writeText(text);
            } else {
                // Fallback for older browsers
                status_area.select();
                const success = document.execCommand("copy");
                if (!success) {
                    throw new Error("Copy command failed");
                }
            }

            // Visual feedback on success
            button.text("Copied!");
            button.addClass("success");
            
        } catch (err) {
            // Error handling
            console.error("Failed to copy text:", err);
          
            button.addClass("error");
            button.text("Failed to Copy");

            setTimeout(() => {
                button.text("Copy System Status");
                button.removeClass("success error");
                status_area.css("display", "none");
            },1000);
            
        } finally {
            // Reset button and hide status area
            setTimeout(() => {
                button.text("Copy System Status");
                button.removeClass("success error");
                status_area.css("display", "none");
            }, 1000);
        }
    }

    /**
     * @desc Removes separator dropdown group from regular
     * attribute options other than combined fields
     *
     * @since 7.2.8
     */
    function rex_feed_hide_separators_group(event) {
        $("select.attr-val-dropdown").find('optgroup[label="Attributes Separator"]').remove();
    }

    /**
     * @desc Disable tour guide popup on on-boarding page
     * after clicking 'No, Thanks' button or Cross [X] button
     * @since 7.2.10
     */
    function rex_feed_disable_tour_guide_popup() {
        let url = window.location.href;

        if (url.includes("plugin_activated")) {
            window.history.pushState({}, "", url.replace("&plugin_activated=1", ""));
            location.reload();
        }
    }

    /**
     * @desc Hide all admin notices from WPFM pages [except our own notices]
     * @since 7.2.10
     */
    function rex_feed_hide_all_admin_notices() {
        $.each($(".notice"), function () {
            if (false === $(this).hasClass("rex-feed-notice") && false === $(this).find('p').text().includes( 'Product feed' )) {
                $(this).hide();
            }
        });
    }

    /**
     * @desc Increase/decrease the multiple output filter counter
     * on filter option change
     * @since 7.2.12
     */
    function rex_feed_update_multiple_filter_counter() {
        let $this = $(this);
        let selected = $this.find("option:selected").length;

        if (1 < selected) {
            let is_def_selected = $this.children("option[value=default]").attr("selected");
            if ("selected" === is_def_selected) {
                $this.children("option[value=default]").removeAttr("selected");
                $this.trigger("change.select2");
                selected = selected - 1;
            }
            if (1 < selected) {
                selected = selected - 1;
                $this.siblings("span.rex-product-picker-count").show();
                $this.siblings("span.rex-product-picker-count").html("+" + selected + "..");
            }
        } else {
            $this.siblings("span.rex-product-picker-count").hide();
        }
        if (0 === selected) {
            $this.find("option:eq(1)").prop("selected", true);
            $this.trigger("change.select2");
        } else {
            $this.find("option:eq(1)").prop("selected", false);
            $this.trigger("change.select2");
        }
    }

    /**
     * @desc Increase/decrease the multiple output filter counter
     * on document ready
     * @since 7.2.12
     */
    function rex_feed_render_multiple_filter_counter() {
        let output_filter = $("div#rex_feed_config_heading").children("div.inside").children("table#config-table").children("tbody").children("tr");
        let $select_field = "";
        let selected = 0;

        output_filter.each(function (index, _element) {
            if (index) {
                let row_id = $(this).attr("data-row-id");

                $select_field = $('select[name="fc[' + row_id + '][escape][]"]');
                selected = $select_field.find("option:selected").length;

                if (1 < selected) {
                    selected = selected - 1;
                    $select_field.siblings("span.rex-product-picker-count").show();
                    $select_field.siblings("span.rex-product-picker-count").html("+" + selected + "..");
                }
            }
        });
    }

    /**
     * @desc Helper function to save option
     * to hide/view character limit field
     */
    function rex_feed_save_character_limit_option() {
        let opt_val = $(this).is(":checked");
        opt_val = opt_val ? "on" : "off";

        wpAjaxHelperRequest("rex-feed-save-char-limit-option", opt_val)
            .success(function (response) {
                console.log("Woohoo! Awesome!!");
            })
            .error(function (response) {
                console.log("Uh, oh! Not Awesome!!");
            });
    }

    /**
     * @desc Check/Uncheck All Categories/Tags
     * option in product filters section
     * @since 7.2.18
     */
    function rex_feed_check_uncheck_all_tax() {
        let button_id = $(this).attr("id");
        if ("rex_feed_cats_check_all_btn" === button_id) {
            rex_feed_check_uncheck_all_cats(button_id);
        } else if ("rex_feed_tags_check_all_btn" === button_id) {
            rex_feed_check_uncheck_all_tags(button_id);
        } else if ("rex_feed_brands_check_all_btn" === button_id) {
                rex_feed_check_uncheck_all_brands(button_id);
        }
    }

    /**
     * @desc Check/Uncheck All Categories
     * option in product filters section
     * @since 7.2.18
     */
    function rex_feed_check_uncheck_all_cats(button_id) {
        if (1 <= $("input#" + button_id + ":checked").length) {
            $("input.rex_feed_cats").prop("checked", true);
        } else {
            $("input.rex_feed_cats").prop("checked", false);
        }
    }

    /**
     * @desc Check/Uncheck All Tags
     * option in product filters section
     * @since 7.2.18
     */
    function rex_feed_check_uncheck_all_tags(button_id) {
        if (1 <= $("input#" + button_id + ":checked").length) {
            $("input.rex_feed_tags").prop("checked", true);
        } else {
            $("input.rex_feed_tags").prop("checked", false);
        }
    }

    /**
     * @desc Check/Uncheck All Brands
     * option in product filters section
     * @since 7.4.45
     */
    function rex_feed_check_uncheck_all_brands(button_id){
        if (1 <= $("input#" + button_id + ":checked").length) {
            $("input.rex_feed_brands").prop("checked", true);
        } else {
            $("input.rex_feed_brands").prop("checked", false);
        }
    }

    
    /**
     * @desc Synchronize Check All button state based on individual items
     * @since 7.4.45
     */
    function rex_feed_sync_check_all_tax() {
        let $this = $(this);
        let button_id = "";
        let item_class = "";

        if ($this.hasClass("rex_feed_cats")) {
            button_id = "rex_feed_cats_check_all_btn";
            item_class = "rex_feed_cats";
        } else if ($this.hasClass("rex_feed_tags")) {
            button_id = "rex_feed_tags_check_all_btn";
            item_class = "rex_feed_tags";
        } else if ($this.hasClass("rex_feed_brands")) {
            button_id = "rex_feed_brands_check_all_btn";
            item_class = "rex_feed_brands";
        }

        if (button_id) {
            let total = $("input." + item_class).length;
            let checked = $("input." + item_class + ":checked").length;
            $("#" + button_id).prop("checked", total === checked);
        }
    }

    /**
     * @desc Deletes publish button id on document ready
     * @since 7.2.18
     */
    function rex_feed_delete_publish_btn_id() {
        let url = new URL(window.location.href);
        let feed_id = url.searchParams.get("post");

        wpAjaxHelperRequest("rex-feed-delete-publish-btn-id", feed_id)
            .success(function (response) {
                console.log("Woohoo! Button id deleted!");
            })
            .error(function (response) {
                console.log("Uh, oh! Not Awesome!!");
                console.log("response.statusText");
            });
    }

    /**
     * @desc hide character limit column
     * after mapping table load
     * @since 7.2.18
     */
    function rex_feed_hide_char_limit_col() {
        wpAjaxHelperRequest("rex-feed-hide-char-limit-col")
            .success(function (response) {
                if ("on" === response.hide_char) {
                    $("th#rex_feed_output_limit_head").hide();
                    $('td[data-title="Output Limit : "]').hide();
                }
            })
            .error(function (response) {
                console.log("Uh, oh! Not Awesome!!");
            });
    }

    /**
     * @desc Update abandone child list ajax
     */
    function rex_feed_update_abandoned_child_list() {
        let $el = $(this);
        $el.find("span").hide();
        $el.find("i").show();

        wpAjaxHelperRequest("rex-feed-update-abandoned-child-list")
            .success(function (response) {
                $el.find("i").hide();
                $el.find("span").show();
                console.log("woohoo!");
            })
            .error(function (response) {
                $el.find("i").hide();
                $el.find("span").show();
                console.log("uh, oh!");
            });
    }

    /**
     * Normalizes an attribute key or label for deterministic matching.
     *
     * @param {string} str Raw attribute key or label.
     * @return {string} Normalized attribute name.
     */
    function rex_feed_normalize_attr_name(str) {
        if (!str || typeof str !== "string") {
            return "";
        }

        let normalized = str.toLowerCase().trim();
        normalized = normalized.replace(/\[[^\]]*\]/g, " ");
        normalized = normalized.replace(/\([^\)]*\)/g, " ");
        normalized = normalized.replace(/^(?:bwf_attr_pa_|custom_attributes__wpfm_product_|custom_attributes__|custom_attributes_|pa_|woo_product_|woo_|_alg_|_mantella_)+/g, "");
        normalized = normalized.replace(/^[_-]+|[_-]+$/g, "");
        normalized = normalized.replace(/[^a-z0-9]+/g, " ");

        return normalized
            .split(/\s+/)
            .filter(function (token) {
                return token && REX_FEED_ATTR_NOISE_WORDS.indexOf(token) === -1;
            })
            .join(" ");
    }

    /**
     * Resolves a normalized attribute name to an ecommerce synonym cluster.
     * Exact aliases avoid substring collisions such as age/image and price/sale_price.
     *
     * @param {string} token Normalized attribute name.
     * @return {string} Synonym cluster key, or an empty string.
     */
    function rex_feed_get_synonym_cluster(token) {
        if (!token) {
            return "";
        }

        for (const cluster in REX_FEED_ATTR_SYNONYM_CLUSTERS) {
            if (
                Object.prototype.hasOwnProperty.call(REX_FEED_ATTR_SYNONYM_CLUSTERS, cluster) &&
                REX_FEED_ATTR_SYNONYM_CLUSTERS[cluster].indexOf(token) !== -1
            ) {
                return cluster;
            }
        }

        return "";
    }

    /**
     * Calculates Sorensen-Dice character bigram similarity.
     *
     * @param {string} a First normalized string.
     * @param {string} b Second normalized string.
     * @return {number} Similarity from 0 to 1.
     */
    function rex_feed_dice_similarity(a, b) {
        if (!a || !b) {
            return 0;
        }
        if (a === b) {
            return 1;
        }
        if (a.length < 2 || b.length < 2) {
            return 0;
        }

        const bigramCounts = {};
        let matches = 0;

        for (let i = 0; i < a.length - 1; i++) {
            const bigram = a.substring(i, i + 2);
            bigramCounts[bigram] = (bigramCounts[bigram] || 0) + 1;
        }

        for (let i = 0; i < b.length - 1; i++) {
            const bigram = b.substring(i, i + 2);
            if (bigramCounts[bigram]) {
                matches++;
                bigramCounts[bigram]--;
            }
        }

        return (2 * matches) / (a.length + b.length - 2);
    }

    /**
     * Calculates match confidence between a feed attribute and WooCommerce field.
     *
     * @param {string} srcKey Feed attribute key.
     * @param {string} srcLabel Feed attribute label.
     * @param {string} targetVal WooCommerce option value.
     * @param {string} targetLabel WooCommerce option label.
     * @param {string} targetGroup WooCommerce option group.
     * @return {number} Confidence score from 0 to 1.
     */
    function rex_feed_calculate_attr_match_score(srcKey, srcLabel, targetVal, targetLabel, targetGroup) {
        const sourceNames = [rex_feed_normalize_attr_name(srcKey), rex_feed_normalize_attr_name(srcLabel)].filter(function (name, index, names) {
            return name && names.indexOf(name) === index;
        });
        const targetNames = [rex_feed_normalize_attr_name(targetVal), rex_feed_normalize_attr_name(targetLabel)].filter(function (name, index, names) {
            return name && names.indexOf(name) === index;
        });

        if (!sourceNames.length || !targetNames.length) {
            return 0;
        }

        if (
            srcKey === "google_product_category" ||
            sourceNames.indexOf("google product category") !== -1 ||
            sourceNames.indexOf("google category") !== -1
        ) {
            if (targetGroup === "Category Map") {
                return 0.95;
            }
            return 0;
        }

        let score = 0;
        let sourceCluster = "";
        const targetClusters = [];

        sourceNames.forEach(function (sourceName) {
            sourceCluster = sourceCluster || rex_feed_get_synonym_cluster(sourceName);

            targetNames.forEach(function (targetName) {
                if (sourceName === targetName) {
                    score = Math.max(score, 0.95);
                }
            });
        });

        targetNames.forEach(function (targetName) {
            const cluster = rex_feed_get_synonym_cluster(targetName);
            if (cluster && targetClusters.indexOf(cluster) === -1) {
                targetClusters.push(cluster);
            }
        });

        if (sourceCluster && targetClusters.indexOf(sourceCluster) !== -1) {
            score = Math.max(score, 0.92);
        }

        sourceNames.forEach(function (sourceName) {
            const sourceTokens = sourceName.split(" ").filter(Boolean);

            targetNames.forEach(function (targetName) {
                const targetTokens = targetName.split(" ").filter(Boolean);
                const sharedTokens = sourceTokens.filter(function (token, index, tokens) {
                    return tokens.indexOf(token) === index && targetTokens.indexOf(token) !== -1;
                });

                if (sharedTokens.length) {
                    score = Math.max(score, (sharedTokens.length / Math.min(sourceTokens.length, targetTokens.length)) * 0.85);
                } else {
                    score = Math.max(score, rex_feed_dice_similarity(sourceName.replace(/\s+/g, ""), targetName.replace(/\s+/g, "")) * 0.8);
                }
            });
        });

        if (
            ["Primary Attributes", "Price Attributes", "Image Attributes", "Shipping Attributes", "Tax Attributes", "Date Attributes"].indexOf(targetGroup) !== -1
        ) {
            score += 0.05;
        } else if (
            ["Product Attributes", "Product Custom Attributes", "Product Variation Attributes", "Product Custom Taxonomies", "WPFM Custom Attributes"].indexOf(targetGroup) !== -1
        ) {
            score += 0.04;
        }

        const sourceText = sourceNames.join(" ");
        const targetText = targetNames.join(" ");
        const sourceTokens = sourceText.split(" ");
        const targetTokens = targetText.split(" ");

        // Prefer canonical feed values where multiple semantic matches tie.
        if (sourceCluster === "title" && targetVal === "title") {
            score += 0.08;
        } else if (sourceCluster === "mpn" && targetVal === "sku") {
            score += 0.08;
        } else if (sourceCluster === "category" && targetVal === "product_cats") {
            score += 0.04;
        } else if (sourceCluster === "category" && targetVal === "product_cats_path") {
            score += 0.02;
        } else if (sourceCluster === "image" && sourceNames.indexOf("image link") !== -1 && targetVal === "featured_image") {
            score += 0.04;
        } else if (sourceCluster === "additional_image" && targetVal === "additional_image_1") {
            score += 0.04;
        }

        const srcNumber = (sourceText.match(/\b(\d+)\b/) || [])[1];
        const targetNumber = (targetText.match(/\b(\d+)\b/) || [])[1];
        if (srcNumber && targetNumber) {
            if (srcNumber === targetNumber) {
                score += 0.05;
            } else {
                score -= 0.30;
            }
        }

        if (sourceNames.indexOf("image link") !== -1 && targetVal === "main_image") {
            score -= 0.02;
        }

        if (sourceTokens.indexOf("image") !== -1 && (targetVal === "link" || targetVal === "url" || targetClusters.indexOf("url") !== -1)) {
            score -= 0.50;
        }
        if (sourceTokens.indexOf("sale") === -1 && targetTokens.indexOf("sale") !== -1) {
            score -= 0.25;
        }
        if (sourceTokens.indexOf("tax") === -1 && targetTokens.indexOf("tax") !== -1) {
            score -= 0.25;
        }
        if (sourceTokens.indexOf("download") === -1 && targetTokens.indexOf("download") !== -1) {
            score -= 0.25;
        }

        return Math.min(1, Math.max(0, score));
    }

    /**
     * Finds highest-confidence WooCommerce field in a row's full option list.
     *
     * @param {string} srcKey Feed attribute key.
     * @param {string} srcLabel Feed attribute label.
     * @param {jQuery} $valDropdown Assigned Values dropdown.
     * @return {string} Suggested option value, or an empty string.
     */
    function rex_feed_find_suggested_attribute_match(srcKey, srcLabel, $valDropdown) {
        let bestValue = "";
        let highestScore = 0;

        $valDropdown.find("option").each(function () {
            const $option = $(this);
            const value = $option.val();

            if (!value || $option.is(":disabled")) {
                return;
            }

            const score = rex_feed_calculate_attr_match_score(
                srcKey,
                srcLabel,
                value,
                $option.text(),
                $option.parent("optgroup").attr("label") || ""
            );

            if (score > highestScore) {
                highestScore = score;
                bestValue = value;
            }
        });

        return highestScore >= REX_FEED_ATTR_MATCH_THRESHOLD ? bestValue : "";
    }

    /**
     * Suggests an Assigned Value while preserving explicit user selections.
     *
     * @param {jQuery} $row Feed configuration row.
     * @param {boolean} forceOverride Re-evaluate after source attribute changes.
     * @return {void}
     */
    function rex_feed_auto_suggest_attribute_mapping($row, forceOverride) {
        if (!$row || !$row.length || $row.find("select.type-dropdown").val() !== "meta") {
            return;
        }

        const $valDropdown = $row.find("select.attr-val-dropdown");
        if (!$valDropdown.length) {
            return;
        }

        const currentValue = $valDropdown.val() || "";
        const previousSuggestedValue = $valDropdown.data("rexFeedSuggestedValue") || "";

        if (currentValue && !forceOverride && currentValue !== previousSuggestedValue) {
            return;
        }

        const $attrDropdown = $row.find("select.attr-dropdown");
        const $customInput = $row.find("input.rex-custom-attribute");
        const customValue = $customInput.length ? $.trim($customInput.val()) : "";
        let sourceKey = $attrDropdown.val() || "";
        let sourceLabel = $attrDropdown.find("option:selected").text() || "";

        if (customValue) {
            sourceKey = customValue;
            sourceLabel = customValue;
        }

        const matchedValue = sourceKey || sourceLabel ? rex_feed_find_suggested_attribute_match(sourceKey, sourceLabel, $valDropdown) : "";

        if (matchedValue === currentValue) {
            $valDropdown.data("rexFeedSuggestedValue", matchedValue);
            return;
        }

        $valDropdown.data("rexFeedSuggestedValue", matchedValue);
        $valDropdown.val(matchedValue).trigger("change", ["rex-feed-auto-suggest"]);
    }

    function disable_all_config_table_fields() {
        $("span.select2-selection.select2-selection--single").addClass("disable-custom-dropdown");
        $("span.select2-selection.select2-selection--multiple").addClass("disable-custom-dropdown");
    }

    function rex_feed_enable_table_row_fields() {
        const row_data = $(this).parent("div").parent("td").parent("tr");
        const attr_value_type = $(row_data).children().find("select.type-dropdown").find("option:selected").val();
        const row_id = $(this).parent("div").parent("td").parent("tr").attr("data-row-id");
        const sanitize = $(row_data).find("select.sanitize-dropdown").find("option:selected");
        const custom_sanitize = $(row_data).find("select.default-sanitize-dropdown").find("option:selected");

        $(row_data).children("td").children("div").children("select.attr-dropdown, select.combined-attr-val-dropdown").select2();
        $(row_data).children("td").children("select.type-dropdown").select2();
        $(this).hide();
        $(row_data).addClass("edit-mode");
        if ("combined" === attr_value_type) {
            $(row_data).addClass("combined-field-edit");
        }
        $(this).siblings("a.wpfm-config-table-row-edit-cancel, a.wpfm-config-table-row-edit-submit").show();

        backup_data[row_id] = {
            "select.attr-dropdown": $(row_data).find("select.attr-dropdown").find("option:selected").val(),
            "select.type-dropdown": $(row_data).find("select.type-dropdown").find("option:selected").val(),
            "select.attr-val-dropdown": $(row_data).find("select.attr-val-dropdown").find("option:selected").val(),
            "select.sanitize-dropdown":
                0 !== sanitize.length
                    ? $(row_data)
                          .find("select.sanitize-dropdown")
                          .find("option:selected")
                          .map(function (_index, el) {
                              return "default" === $(el).val() ? "" : $(el).val();
                          })
                          .get()
                    : [""],
            "select.default-sanitize-dropdown":
                0 !== custom_sanitize.length
                    ? $(row_data)
                          .find("select.default-sanitize-dropdown")
                          .find("option:selected")
                          .map(function (_index, el) {
                              return "default" === $(el).val() ? "" : $(el).val();
                          })
                          .get()
                    : [""],
            "input.attribute-val-static-field": $(row_data).find("input.attribute-val-static-field").val(),
            "input.output-limit-field": $(row_data).find("input.output-limit-field").val(),
            "input.rex-custom-attribute": $(row_data).find("input.rex-custom-attribute").val(),
            "input.rex-prefix-field": $(row_data).find("input.rex-prefix-field").val(),
            "input.rex-suffix-field": $(row_data).find("input.rex-suffix-field").val(),
        };

        $(row_data)
            .find("select, input, .select2-selection.select2-selection--single, .select2-selection.select2-selection--multiple, button.dropdown-toggle")
            .removeAttr("readonly")
            .removeClass("disable-custom-dropdown")
            .removeClass("disable-custom-id-dropdown");

        $(row_data).find("select.combined-attr-val-dropdown").show();

        $(row_data).find("div.rex-prefix-dropdown-area").css("visibility", "visible");
    }

    function rex_feed_submit_row_fields() {
        const row_data = $(this).parent("div").parent("td").parent("tr");
        const attr_dropdown = $(row_data).children("td").children("div").children("select.attr-dropdown");
        const comb_dropdown = $(row_data).children("td").children("div").children("select.combined-attr-val-dropdown");

        if ("none" !== $(attr_dropdown).css("display")) {
            $(attr_dropdown).select2("destroy");
        }
        if ("none" !== $(comb_dropdown).parent().css("display")) {
            $(comb_dropdown).select2("destroy").hide();
        }

        $(this).hide();
        $(row_data).removeClass("edit-mode").removeClass("combined-field-edit");
        $(this).siblings("a.wpfm-config-table-row-edit-cancel, a.wpfm-config-table-row-edit-submit").hide();
        $(this).siblings("a.wpfm-config-table-row-edit").show();

        $(row_data).find("div.rex-prefix-dropdown-area").css("visibility", "hidden");

        $(row_data)
            .find("select, input, .select2-selection.select2-selection--single, .select2-selection.select2-selection--multiple, button.dropdown-toggle, input.output-limit-field")
            .addClass("disable-custom-dropdown")
            .addClass("disable-custom-id-dropdown")
            .attr("readonly", true);
    }

    function rex_feed_reset_row_fields() {
        const row_data = $(this).parent("div").parent("td").parent("tr");
        const row_id = $(this).parent("div").parent("td").parent("tr").attr("data-row-id");
        const row_fields = backup_data[row_id];
        const attr_dropdown = $(row_data).children("td").children("div").children("select.attr-dropdown");
        const comb_dropdown = $(row_data).children("td").children("div").children("select.combined-attr-val-dropdown");

        if ("none" !== $(attr_dropdown).css("display")) {
            $(attr_dropdown).select2("destroy");
        }
        if ("none" !== $(comb_dropdown).parent().css("display")) {
            $(comb_dropdown).select2("destroy").hide();
        }
        $(row_data).children("td").children("select.type-dropdown").select2("destroy");

        for (const class_name in row_fields) {
            $(row_data).find(class_name).val(row_fields[class_name]);

            if ("select.sanitize-dropdown" === class_name || "select.attr-val-dropdown" === class_name) {
                $(row_data).find(class_name).trigger("change");
            }
            if ("select.default-sanitize-dropdown" === class_name) {
                $(row_data)
                    .find("select#sanitize-dropdown-" + row_id)
                    .trigger("change");
            }

            if ("select.type-dropdown" === class_name) {
                switch (row_fields[class_name]) {
                    case "static":
                        $(row_data).find("div.combined-dropdown").hide();
                        $(row_data).find("div.meta-dropdown").hide();
                        $(row_data).find("div.static-input").show();
                        break;
                    case "combined":
                        $(row_data).find("div.meta-dropdown").hide();
                        $(row_data).find("div.static-input").hide();
                        $(row_data).find("div.combined-dropdown").show();
                        break;
                    case "meta":
                    default:
                        $(row_data).find("div.static-input").hide();
                        $(row_data).find("div.combined-dropdown").hide();
                        $(row_data).find("div.meta-dropdown").show();
                        break;
                }

                if ("" !== row_fields[class_name]) {
                    $(row_data)
                        .find(class_name)
                        .find("option[value=" + row_fields[class_name] + "]")
                        .attr("selected", true);
                }
            }
        }

        $(this).hide();
        $(row_data).removeClass("edit-mode").removeClass("combined-field-edit");
        $(this).siblings("a.wpfm-config-table-row-edit-cancel, a.wpfm-config-table-row-edit-submit").hide();
        $(this).siblings("a.wpfm-config-table-row-edit").show();

        $(row_data).find("div.rex-prefix-dropdown-area").css("visibility", "hidden");

        $(row_data)
            .find("select, input, .select2-selection.select2-selection--single, .select2-selection.select2-selection--multiple, button.dropdown-toggle, input.output-limit-field")
            .addClass("disable-custom-dropdown")
            .addClass("disable-custom-id-dropdown")
            .attr("readonly", true);
    }

    function rex_feed_close_prefix_suffix_dropdown(event) {
        const markup = $("div.rex-prefix-dropdown-area div.rex-dropdown");
        const dropdown_button = $("div.rex-prefix-dropdown-area div.rex-dropdown button.dropdown-toggle");
        const dropdown = $("div.rex-prefix-dropdown-area div.rex-dropdown div.dropdown-menu");
        const prefix = $("div.rex-prefix-dropdown-area div.rex-dropdown div.dropdown-menu input.rex-prefix-field");
        const suffix = $("div.rex-prefix-dropdown-area div.rex-dropdown div.dropdown-menu input.rex-suffix-field");
        const label = $("div.rex-prefix-dropdown-area div.rex-dropdown div.dropdown-menu p");

        if (!dropdown_button.is(event.target) && !dropdown.is(event.target) && !prefix.is(event.target) && !suffix.is(event.target) && !label.is(event.target)) {
            $(markup).children("button.dropdown-toggle").attr("aria-expanded", "false");
            $(markup).children("div.dropdown-menu").attr("aria-hidden", "true");
            $(markup).removeClass("dropdown-on");
        }
    }

    function rex_feed_define_select2_fields() {
        $(
            "select#rex_feed_feed_format, select#rex_feed_separator, select#rex_feed_tax_id, select#rex_feed_custom_xml_header, select#rex_feed_google_schedule, select#rex_feed_feed_country, select#rex_feed_products, select#rex_feed_google_schedule_time, select#rex_feed_google_schedule_month, select#rex_feed_google_schedule_week_day"
        ).select2({
            minimumResultsForSearch: Infinity,
        });

        $("div#rex-feed-config-filter").find("select.filter-select2").select2();
    }

    function rex_feed_define_after_table_load_select2(rowId) {
        $(".sanitize-dropdown").select2({
            closeOnSelect: false,
        });
        $("select.select2-attr-dropdown").select2();
        $("select.type-dropdowns").select2({
            minimumResultsForSearch: -1,
        });

        $("#config-table tbody tr").each(function () {
            const $row = $(this);
            const type = $row.find("select.type-dropdowns, select.type-dropdown").val();
            const $valDropdown = $row.find("select.attr-val-dropdown");

            if (type === "meta" && !$valDropdown.val()) {
                rex_feed_auto_suggest_attribute_mapping($row, false);
            }
        });
    }

    function rex_feed_define_custom_fields_select2($row, rowId) {
        $row.find("select.default-sanitize-dropdown").select2({
            closeOnSelect: false,
        });
        $row.find("select.type-dropdown").select2();
        $row.find("select.attr-dropdown").select2();
        $row.find("select.attr-val-dropdown").select2();
    }

    function rex_feed_show_tooltips(event) {
        const target = event.target;
        let value = $(target).children("div.attributes-wrapper").children("select.attr-dropdown").find("option:selected").text();
        value = !value ? $(target).children("div.attributes-wrapper").children("input.rex-custom-attribute").val() : value;

        if (value) {
            $(target).children("div.attributes-wrapper").children("p.attr-full-name").text(value).show();
        }
    }

    function rex_feed_remove_tooltips(event) {
        const target = event.target;
        $("p.attr-full-name").text("").hide();
    }

    /**
     * Close settings drawer
     *
     * @param e
     */
    function rex_close_settings_drawer(e) {
        e.preventDefault();
        $(".post-type-product-feed #wpcontent #body-overlay").remove();
        $("#rex_feed_product_settings").removeClass("show-settings");
        $("section#rex_settings_changes_save_warning_popup").hide();
        rex_feed_restore_page_scroll();
    }

    /**
     * Close filter drawer
     *
     * @param e
     */
    function rex_close_filter_drawer(e) {
        if (e && typeof e.preventDefault === "function") {
            e.preventDefault();
        }
        const custom_filter = $("#rex-feed-config-filter");
        $("section#rex_filter_changes_save_warning_popup").hide();

        $(custom_filter)
            .find("select.select2-hidden-accessible:hidden")
            .prop("disabled", true);
        $(".post-type-product-feed #wpcontent #body-overlay").remove();
        $("#rex_feed_product_filters").removeClass("show-filters");
        rex_feed_restore_page_scroll();
    }
    

    /**
     * Perform restoration for filter drawer
     * @param e
     * @returns {Promise<void>}
     */
    async function rex_abort_filter_changes(e) {
        await restore_filters_drawer()
            .then( () => rex_close_filter_drawer(e) )
            .then( () => init_accordions() )
            .then( () => rexfeed_reinit_select2_filter_fields() );
    }

    /**
     * Perform restoration for settings drawer
     * @param e
     * @returns {Promise<void>}
     */
    async function rex_abort_settings_changes(e) {
        await restore_settings_drawer()
            .then( () => rex_close_settings_drawer(e) )
            .then( () => init_accordions() )
            .then( () => rexfeed_reinit_select2_setting_fields() );
    }

    /**
     * Restore settings drawer changes
     * @returns {Promise<void>}
     */
    async function restore_settings_drawer() {
        const initSettings = localStorage.getItem( 'rex_feed_form_init_settings' );
        const $settings = $( '#rex_feed_product_settings' );
        $settings.empty();
        $settings.replaceWith(initSettings);
    }

    /**
     * Restore filter drawer changes
     * @returns {Promise<void>}
     */
    async function restore_filters_drawer() {
        const initFilters = localStorage.getItem( 'rex_feed_form_init_filters' );
        const $filters = $( '#rex_feed_product_filters' );
        $filters.empty();
        $filters.replaceWith(initFilters);
    }

    function rexfeed_reinit_select2_setting_fields() {
        const selectCountryField = $( 'select#rex_feed_feed_country' );
        selectCountryField
            .removeAttr('data-select2-id')
            .removeAttr('tabindex')
            .removeAttr('aria-hidden')
            .removeClass('select2-hidden-accessible')
            .siblings( 'span' )
            .remove();
        selectCountryField.select2().trigger('change');

        const selectCustomTimeField = $( '.rex_feed_custom_time_fields select' );
        selectCustomTimeField
            .removeAttr('data-select2-id')
            .removeAttr('tabindex')
            .removeAttr('aria-hidden')
            .removeClass('select2-hidden-accessible')
            .siblings( 'span' )
            .remove();
        selectCustomTimeField.select2().trigger('change');
    }

    /**
     * Reinitialize select2 fields in filter drawer after restoring changes
     */
    function rexfeed_reinit_select2_filter_fields() {
        const selectProductsField = $( 'select#rex_feed_products' );
        selectProductsField
            .removeAttr('data-select2-id')
            .removeAttr('tabindex')
            .removeAttr('aria-hidden')
            .removeClass('select2-hidden-accessible')
            .siblings( 'span' )
            .remove();
        selectProductsField.select2().trigger('change');

        const selectFilterFields = $( '.rex-feed-custom-filter .flex-table-and-box .flex-table-row select.filter-select2' );
        selectFilterFields
            .removeAttr('data-select2-id')
            .removeAttr('tabindex')
            .removeAttr('aria-hidden')
            .removeClass('select2-hidden-accessible')
            .siblings( 'span' )
            .remove();
        selectFilterFields.select2().trigger('change');

        const selectRulesFields = $( '.rex-feed-rules-area .flex-table-body .flex-table-row select.rules-select2' );
        selectRulesFields
            .removeAttr('data-select2-id')
            .removeAttr('tabindex')
            .removeAttr('aria-hidden')
            .removeClass('select2-hidden-accessible')
            .siblings( 'span' )
            .remove();
        selectRulesFields.select2().trigger('change');

        const selectProductsFields = $( '#rex_feed_product_filter_ids' );
        selectProductsFields
            .removeAttr('data-select2-id')
            .removeAttr('tabindex')
            .removeAttr('aria-hidden')
            .removeClass('select2-hidden-accessible')
            .siblings( 'span' )
            .remove();

        selectProductsFields.select2(
            {
                placeholder: "Select your products",
                minimumInputLength: 3,
                allowClear: true,
                ajax: {
                    url: wpfmProObj.ajax_url,
                    data: function (params) {
                        return {
                            term: params.term,
                            action: 'woocommerce_json_search_products_and_variations',
                            security: $(this).attr('data-security'),
                        };
                    }, processResults: function (data) {
                        let terms = [];
                        if (data) {
                            $.each(data, function (id, text) {
                                terms.push({id: id, text: text});
                            });
                        }
                        return {results: terms};
                    }, cache: true
                }
            }
        ).trigger('change');

        const selectProductFilterConditionFields = $( '.product_filter_condition' );
        selectProductFilterConditionFields
            .removeAttr('data-select2-id')
            .removeAttr('tabindex')
            .removeAttr('aria-hidden')
            .removeClass('select2-hidden-accessible')
            .siblings( 'span' )
            .remove();
        selectProductFilterConditionFields.select2().trigger('change');
    }

    function rexfeed_set_init_form_data() {
        localStorage.setItem( 'rex_feed_form_init_data', $('form').serialize() );
        localStorage.setItem( 'rex_feed_form_init_filters', $('#rex_feed_product_filters').clone().get(0).outerHTML);
        localStorage.setItem( 'rex_feed_form_init_settings', $('#rex_feed_product_settings').clone().get(0).outerHTML);
    }

    function rexfeed_save_filters_data (e) {
        if (e && typeof e.preventDefault === "function") {
            e.preventDefault();
            e.stopPropagation();
        }
        const $payload = {
            feed_data: $( 'form' ).serialize(),
            feed_id: $( '#post_ID' ).val(),
        };
        const $loader = $( '#rex_save_filters, #rex_feed_filter_save_btn' ).find( 'i' );

        $loader.show();

        wpAjaxHelperRequest( 'rex-feed-save-filters-data', $payload )
            .done( function ( response ) {
                if ( response ) {
                    $loader.hide();
                    rex_close_filter_drawer(e);
                    rexfeed_set_init_form_data();
                }
            } )
            .fail( function () {
                $loader.hide();
            } );
    }

    function rexfeed_save_settings_data(e) {
        if (e && typeof e.preventDefault === "function") {
            e.preventDefault();
            e.stopPropagation();
        }
        const $payload = {
            feed_data: $( 'form' ).serialize(),
            feed_id: $( '#post_ID' ).val(),
        };
        const $loader = $( 'a#rex_save_settings' ).children( 'i' );

        $loader.show();

        wpAjaxHelperRequest( 'rex-feed-save-settings-data', $payload )
            .done( function ( response ) {
                if ( response ) {
                    $loader.hide();
                    rex_close_settings_drawer(e);
                    rexfeed_set_init_form_data();
                }
            } )
            .fail( function () {
                $loader.hide();
            } );
    }

    async function rexfeed_is_filter_changed() {
        const payload = {
            prev_data: localStorage.getItem( 'rex_feed_form_init_data' ),
            latest_data: $( 'form' ).serialize(),
        };
        let updated = false;

        await wpAjaxHelperRequest("rex-feed-is-filter-changed", payload)
            .success(function (response) {
                if ( response?.status ) {
                    updated = response?.status;
                }
            })
            .error(function (response) {});

        return updated;
    }

    async function rexfeed_is_settings_changed() {
        const payload = {
            prev_data: localStorage.getItem( 'rex_feed_form_init_data' ),
            latest_data: $( 'form' ).serialize(),
        };
        let updated = false;

       await wpAjaxHelperRequest("rex-feed-is-settings-changed", payload)
            .success(function (response) {
                if ( response?.status ) {
                    updated = response?.status;
                }
            })
            .error(function (response) {});

        return updated;
    }

    /**
     * Handle settings drawer while closing
     * @param e
     * @returns {Promise<void>}
     * @since 7.3.1
     */
    async function rexfeed_handle_settings_drawer_close( e ) {
        const is_new_feed = 'Add New Product Feed' === $( 'h1.wp-heading-inline' ).text().trim();
        const is_draft_feed = 'Publish' === $( 'input#publish' ).val().trim();
        const settings_updated = await rexfeed_is_settings_changed().then( (response) => {
            return response;
        });

        if ( !is_new_feed && !is_draft_feed && settings_updated ) {
            $("section#rex_settings_changes_save_warning_popup").show();
        }
        else {
            rex_close_settings_drawer(e);
        }
    }

    /**
     * Handle filters drawer while closing
     * @param e
     * @returns {Promise<void>}
     * @since 7.3.1
     */
    async function rexfeed_handle_filters_drawer_close( e ) {
        const is_new_feed = 'Add New Product Feed' === $( 'h1.wp-heading-inline' ).text().trim();
        const is_draft_feed = 'Publish' === $( 'input#publish' ).val().trim();
        const filter_updated = await rexfeed_is_filter_changed().then( (response) => {
            return response;
        });

        if ( !is_new_feed && !is_draft_feed && filter_updated ) {
            $( 'section#rex_filter_changes_save_warning_popup' ).show();
        }
        else {
            rex_close_filter_drawer(e);
        }
    }

    function init_accordions() {
        const accordions = document.querySelectorAll(".accordion");

        accordions.forEach(function (accordion) {
            const heading = accordion.querySelector("span");
            const accordionContentWrap = accordion.querySelector(".accordion__content-wrap");

            const originalHeight = accordionContentWrap?.offsetHeight;
            accordionContentWrap.style.height = 0;

            let accordionActiveClass = "accordion__active";

            heading.addEventListener("click", function () {
                if (this.parentNode.classList.contains(accordionActiveClass)) {
                    handleClass(this.parentNode, accordionActiveClass, "remove");
                    accordionContentWrap.style.height = 0 + "px";
                } else {
                    handleClass(this.parentNode, accordionActiveClass);
                    accordionContentWrap.style.height = originalHeight + "px";
                }
            });
        });
    }

    /**
     * Ts .Custom filter row add
     */
    $(document).on("click", ".add-condition, .add-and-condition, .add-or-condition", function () {
        // Get the last filter row in this group
        const parent = $(this).closest(".flex-table-and-box-area").children(".flex-table-group-and-or-box-content:last, .flex-table-and-box-content:last");
        const parentId = $(parent).attr("data-row-id");
        let newRowId = parseInt(parentId) + 1;

        // Determine AND/OR selection
        const selectedValue = $(this).hasClass("add-or-condition") ? "OR" : "AND";

        // Clone the first row/template
        const get_element = $(this).closest(".flex-table-and-box-area").children(".flex-table-group-and-or-box-content:first, .flex-table-and-box-content:first");

        // Destroy select2 on template to avoid conflicts
        get_element.find("select").each(function () {
            if ($(this).hasClass("select2-hidden-accessible")) {
                $(this).select2("destroy");
            }
        });

        // Clone the template
        const cloned_element = get_element.clone();
        get_element.find("select").select2();
        cloned_element.find("select")
            .val(null) // clears value
            .trigger("change") // notify Select2
            .select2(); // reinit if needed
        cloned_element.find("input, textarea").val('');
        cloned_element.find(".rex-custom-filter-dropdown").removeAttr("style");

        // Update dropdowns in cloned element
        cloned_element.find(".rex-custom-filter-dropdown").each(function () {
            const dropdown = $(this);

            // Set selected option and checkmark
            dropdown.find(".rex-custom-filter-dropdown__option").each(function () {
                const option = $(this);
                const checkmark = option.find(".rex-custom-filter-dropdown__checkmark");

                if (option.data("value") === selectedValue) {
                    option.addClass("rex-custom-filter-dropdown__option--selected");
                    checkmark.show();
                } else {
                    option.removeClass("rex-custom-filter-dropdown__option--selected");
                    checkmark.hide();
                }
            });

            // Update displayed text
            dropdown.find(".rex-custom-filter-dropdown__text").text(selectedValue);
        });

        const new_row = cloned_element.insertAfter(parent).attr("data-row-id", newRowId);

        new_row.find("select").select2();

        createHiddenInputFieldForCustomSelect(
            new_row,
            $(parent).closest(".rex-or-markup-area").attr("data-row-id"),
            newRowId,
            selectedValue
        );
        updateCustomFilterAndConditionAttr(
            new_row,
            $(parent).closest(".rex-or-markup-area").attr("data-row-id"),
            newRowId
        );
        updateRemoveButtons();
    });


    
    function createHiddenInputFieldForCustomSelect($row, parentRow, newRowId, value) {

        $row.find('input[type="hidden"][name^="ff"]').remove();

        const hiddenInput = $('<input>', {
            type: 'hidden',
            name: `ff[${parentRow}][${newRowId}][cfo]`,
            value: value
        });
    
        // Append to the row
        $row.append(hiddenInput);
    }



    $(document).on("click", ".group-add-and-condition, .group-add-or-condition", function () {

        const parent = $(this).closest(".flex-table-and-box-btn-area").siblings(".flex-table-group-and-or-box-content:last");
        const parentId = $(parent).attr("data-row-id");
        let newRowId = parseInt(parentId) + 1;

        const selectedValue = $(this).hasClass("group-add-or-condition") ? "OR" : "AND";

        const firstElement = $(this).closest(".flex-table-and-box-btn-area").siblings(".flex-table-group-and-or-box-content:first");

        firstElement.find("select").each(function () {
            if ($(this).hasClass("select2-hidden-accessible")) {
                $(this).select2("destroy");
            }
        });
        
        firstElement.find("input, textarea").val('');

        const cloned_element = firstElement.clone(false, false);

        cloned_element.find(".rex-custom-filter-dropdown").each(function () {
            const dropdown = $(this);

            dropdown.find(".rex-custom-filter-dropdown__option")
                .removeClass("rex-custom-filter-dropdown__option--selected")
                .find(".rex-custom-filter-dropdown__checkmark").hide();

            const option = dropdown.find(`.rex-custom-filter-dropdown__option[data-value="${selectedValue}"]`);
            option.addClass("rex-custom-filter-dropdown__option--selected");
            option.find(".rex-custom-filter-dropdown__checkmark").show();

            dropdown.find(".rex-custom-filter-dropdown__text").text(selectedValue);
        });

        cloned_element.insertAfter(parent).attr("data-row-id", newRowId).show();

        cloned_element.find("select").each(function () {
            $(this).val("").select2();
        });

        firstElement.find("select").each(function () {
            $(this).val("").select2();
        });

        createHiddenInputFieldForCustomSelect(
            cloned_element,
            $(parent).closest(".rex-or-markup-area").attr("data-row-id"),
            newRowId,
            selectedValue
        );
        updateCustomFilterAndConditionAttr(
            cloned_element,
            $(parent).closest(".rex-or-markup-area").attr("data-row-id"),
            newRowId
        );
    });

    
    
    // Dropdown toggle
    $(document).on('click', '.rex-custom-filter-dropdown__selected', function() {
        $(this).siblings('.rex-custom-filter-dropdown__menu').toggle();
    });

    // Dropdown option select
    $(document).on('click', '.rex-custom-filter-dropdown__option', function() {
        const $option = $(this);
        const selectedValue = $option.data('value'); // Get the value of clicked option
        const $dropdown = $option.closest('.rex-custom-filter-dropdown');
    
        // Update the visible text in the dropdown
        $dropdown.find('.rex-custom-filter-dropdown__text').text(selectedValue);
    
        // Remove selected class from all options
        $dropdown.find('.rex-custom-filter-dropdown__option')
            .removeClass('rex-custom-filter-dropdown__option--selected');
    
        // Add selected class to clicked option
        $option.addClass('rex-custom-filter-dropdown__option--selected');
    
        // Hide all checkmarks
        $dropdown.find('.rex-custom-filter-dropdown__checkmark').hide();
    
        // Show checkmark only for the clicked (selected) option
        $option.find('.rex-custom-filter-dropdown__checkmark').show();
    
        // Close the dropdown menu
        $dropdown.find('.rex-custom-filter-dropdown__menu').hide();

        let hiddenInput = null;

        // Check first, second, and third parent for the hidden input
        for (let i = 1; i <= 3; i++) {
            hiddenInput = $option.parents().eq(i - 1).find('input[type="hidden"][name^="ff"]');
            if (hiddenInput.length) {
                hiddenInput.val(selectedValue);
                return;
            }
        }
    });
    
    // Remove row
    $(document).on('click', '.delete-row', function() {
        const $row = $(this).closest('.flex-table-and-box-content');
        $row.remove();
    });

    // Close dropdown when clicking outside
    $(document).click(function(e) {
        if (!$(e.target).closest('.rex-custom-filter-dropdown').length) {
            $('.rex-custom-filter-dropdown__menu').hide();
        }
    });


    

    /**
     * Delete a flex-table-row from custom filter
     */
    $(document).on("click", "div.rex-feed-custom-filter div.flex-row span.delete-row", function () {
        const row = $(this).closest(".flex-table-group-and-or-box-content");
        const group = row.closest(".rex-or-markup-area");
        const allGroups = $(".rex-or-markup-area");

        const visibleRowsInGroup = group.find(".flex-table-group-and-or-box-content").filter(function () {
            return $(this).css("display") !== "none";
        });

        const isLastRowInGroup = visibleRowsInGroup.length === 1;
        const isNotLastGroup = allGroups.length > 1;

        if (isLastRowInGroup) {
            if (isNotLastGroup) {
                group.remove();
            } else {
                row.remove();
            }
        } else {
            row.remove();
            const newFirstRow = group.find(".flex-table-group-and-or-box-content").filter(function () {
                return $(this).css("display") !== "none";
            }).first();

            if (newFirstRow.length) {
                newFirstRow.find(".rex-custom-filter-dropdown").hide();
                newFirstRow.siblings(".flex-table-group-and-or-box-content").find(".rex-custom-filter-dropdown").show();
            }
        }
        updateRemoveButtons();
    });


    

    $( document ).on( 'change', '.rex-custom-filter-if', function () {
        const selectedValue = $( this ).find( 'option:selected' ).val();
        const $inputField = $(this).parent().parent().children( ':nth-child(3)' ).children( 'input' );

        if ( 'post_date_gmt' === selectedValue
            || 'post_modified_gmt' === selectedValue
            || 'sale_price_dates_from' === selectedValue
            || 'sale_price_dates_to' === selectedValue
        ) {
            $inputField.attr( 'type', 'date' );
        }
        else {
            $inputField.attr( 'type', 'text' );
        }
    });

   $( '#rex_feed_merchant' ).on( 'change', function () {
       const merchant = $('select#rex_feed_merchant').children().find( 'option:selected' ).val();
       handleGoogleMerchantApiContent( merchant );
   });

    $(document).on("change", "#rex_feed_merchant", function () {
        let feed_merchant = $(this).find(":selected").val();
        if (feed_merchant === "facebook") {
            $("#rex_feed_feed_format").val("csv").trigger("change");
        }

        if (feed_merchant === "openai") {
            $("#rex_feed_feed_format").val("json").trigger("change");
        }

        if (feed_merchant === "chatgpt_ads") {
            $("#rex_feed_feed_format").val("csv").trigger("change");
        }

    });

    $(document).on('change', 'select', function(e) {
         let selectInputValue = $(this).val();
        const urlPattern = /^video\[\d+\]\.url$/;
        if (urlPattern.test(selectInputValue)) {
            const $formatSelect = $('#rex_feed_feed_format');
            if ($formatSelect.length) {
                const selectedValue = $formatSelect.select2('val') || $formatSelect.val();
                if (selectedValue !== 'csv') {
                    alert('You have added video field that is only suported for CSV. Please select CSV type feed!');
                    $("#rex_feed_feed_format").val("csv").trigger("change");
                    const $select2Container = $formatSelect.next('.select2-container');
                    const $scrollTarget = $select2Container.length > 0 ? $select2Container : $formatSelect;

                    $('html, body').animate({
                        scrollTop: $scrollTarget.offset().top - 100
                    }, 600);

                    // Optional: Open Select2 dropdown to draw attention
                    $formatSelect.select2('open');
                    setTimeout(function() {
                        $formatSelect.select2('close');
                    }, 2000);
                }
            }
        }

        if (selectInputValue === 'xml') {
            let selectedMarchent = $('#rex_feed_merchant').val();
            if ((selectedMarchent === 'facebook' && hasVideoUrlSpan()) ||  $('optgroup[label="Video Attributes"] option:selected').length > 0 ) {
                alert('You have added video field that is only supported for CSV. Please select CSV type feed!');
                $("#rex_feed_feed_format").val("csv").trigger("change");
                const $formatSelect = $('#rex_feed_format'); // Make sure this references your actual format select element
                const $select2Container = $formatSelect.next('.select2-container');
                const $scrollTarget = $select2Container.length > 0 ? $select2Container : $formatSelect;

                $('html, body').animate({
                    scrollTop: $scrollTarget.offset().top - 100
                }, 600);

                // Optional: Open Select2 dropdown to draw attention
                $formatSelect.select2('open');
                setTimeout(function () {
                    $formatSelect.select2('close');
                }, 2000);
            }
        }

        function hasVideoUrlSpan() {
            return $('.attributes-wrapper span').filter(function () {
                const title = $(this).attr('title');
                return /^Video \d+ URL \[video\[\d+\]\.url\]$/.test(title);
            }).length > 0;
        }

    });

   const handleGoogleMerchantApiContent = ( merchant ) => {
       if ('google' === merchant) {
           $('.rex_feed_is_google_content_api').show();
           const isChecked = $( '#rex_feed_is_google_content_api' ).is( ':checked' );
           showGoogleMerchantContentApiContent( isChecked );
       } else {
           $( '#rex_feed_google_merchant' ).hide();
           $('.rex_feed_is_google_content_api').hide();
       }
   }

    $( '#rex_feed_is_google_content_api' ).on( 'change', function () {
        const isChecked = $( this ).is( ':checked' );
        showGoogleMerchantContentApiContent( isChecked );
    });
   
    const showGoogleMerchantContentApiContent = ( isChecked ) => {
        const merchant = $('select#rex_feed_merchant').val() || $('select#rex_feed_merchant option:selected').val();
        if ('google' !== merchant) {
            $( '#rex_feed_google_merchant' ).hide();
            return;
        }

        $( '#rex_feed_google_merchant' ).show();
        if ( isChecked ) {
            $( '#rex_feed_google_merchant .rex_feed_google_schedule_all__content' ).hide();
            $( '#send-to-google' ).hide();
            $( '#rex_feed_google_merchant .rex_feed_google_desc__area, #rex_feed_google_merchant .rex_feed_google_target__area, #rex_feed_google_merchant .google-status-area, #rex_feed_google_merchant h2' ).show();
        } else {
            $( '#send-to-google' ).show();
            $( '#rex_feed_google_merchant .rex_feed_google_desc__area, #rex_feed_google_merchant .rex_feed_google_target__area, #rex_feed_google_merchant .rex_feed_google_schedule_all__content, #rex_feed_google_merchant .google-status-area, #rex_feed_google_merchant h2' ).show();
        }
    }


    $(document).ready(function($) {
        $(document).on('change', '.rex-feed-config-filter .rex-feed-custom-filter .flex-row select', function(e) {
            e.preventDefault();
            applySelectBehavior($(this));
        });
        $(document).on('click', '.rex-feed-config-filter .rex-feed-custom-filter .accordion span', function(e) {
            e.preventDefault();
            $('.rex-feed-config-filter .rex-feed-custom-filter .flex-row select').each(function() {
                if ($(this).attr('name') && $(this).attr('name').indexOf('condition') !== -1) {
                    let selectedValue = $(this).val();
                    if (selectedValue === 'is_empty' || selectedValue === 'is_not_empty') {
                        $(this).parent().parent().children(':nth-child(3)').children('input').val('');
                        $(this).parent().parent().children(':nth-child(3)').children('input').attr('readonly', true);
                    }
                }
            });
        });
    });

    function applySelectBehavior($select) {
        let selectedValue = $select.val();
        let $input = $select.parent().parent().children(':nth-child(3)').children('input');
        if (selectedValue === 'is_empty' || selectedValue === 'is_not_empty') {
            $input.val('');
            $input.attr('readonly', true);
        } else {
            $input.removeAttr('readonly');
        }
    }

})(jQuery);

// accordion section

function handleClass(node, className, action = "add") {
    node.classList[action](className);
}



/**
 * Text click  Prefix and suffix dropdown show
 * @author ts
 * @param event
 */
function setupDropdownArea(dropdownToggle) {
    dropdownToggle.setAttribute("aria-haspopup", "true");
    dropdownToggle.setAttribute("aria-expanded", "false");

    let dropdownMenu = dropdownToggle.parentNode.querySelector(".dropdown-menu");

    dropdownMenu.setAttribute("aria-hidden", "true");

    dropdownToggle.onclick = toggleDropdown;

    function toggleDropdown() {
        if (dropdownToggle.getAttribute("aria-expanded") === "true") {
            dropdownToggle.setAttribute("aria-expanded", "false");
            dropdownMenu.setAttribute("aria-hidden", "true");
            dropdownToggle.parentNode.classList.remove("dropdown-on");
            return;
        }

        dropdownToggle.setAttribute("aria-expanded", "true");
        dropdownMenu.setAttribute("aria-hidden", "false");
        dropdownToggle.parentNode.classList.add("dropdown-on");
        dropdownMenu.children[0].focus();
        return;
    }
}

document.addEventListener("DOMContentLoaded", () => {

    const button = document.querySelector(".rex-feed-attr-dropdown-toggle");
    const dropdown = document.querySelector(".rex-feed-attr-dropdown-menu");

    if (button && dropdown) {
        const open = () => {
            button.classList.add("open-button");
            dropdown.classList.add("open-dropdown");
        };

        const close = () => {
            button.classList.remove("open-button");
            dropdown.classList.remove("open-dropdown");
        };

        button.addEventListener("click", (event) => {
            event.preventDefault();
            if (!button.classList.contains("open-button")) {
                open();
            } else {
                close();
            }
        });

        document.addEventListener("click", (event) => {
            let isClickInsideButton = button.contains(event.target);
            let isClickInsideDropdown = dropdown.contains(event.target);

            if (!isClickInsideButton && !isClickInsideDropdown) {
                close();
            }
        });

        const newAttr = document.getElementById("rex-new-attr");
        const newCustomAttr = document.getElementById("rex-new-custom-attr");
        
        if (newAttr) {
          newAttr.addEventListener("click", () => {
            close();
          });
        }
        
        if (newCustomAttr) {
          newCustomAttr.addEventListener("click", () => {
            close();
          });
        }



    }

    
 
    const productList = document.getElementById("rex-settings__merchant-lists");

    if (productList && productList.children.length > 0) {
        // Convert the list of products into an array for easier manipulation
        const products = Array.from(productList.getElementsByClassName("single-merchant"));
        const searchInput = document.getElementById("search"); // Get the search input field
        const searchButton = document.getElementById("search-button"); // Get the search button
        
        // Create a "No results found" message element and hide it initially
        const noResultsMessage = document.createElement("p");
        noResultsMessage.className = "rex-wpfm-no-result-found";
        noResultsMessage.textContent = "No Merchant found";
        noResultsMessage.style.display = "none";
        productList.appendChild(noResultsMessage);

        // Function to handle real-time search input filtering
        function handleSearch() {
            const searchTerm = searchInput.value.toLowerCase();
            let found = false; // Tracks if any matching product is found
        
            // Loop through each product to check if it matches the search term
            products.forEach((product) => {
                const productText = product.textContent.toLowerCase();
                if (searchTerm.length && productText.includes(searchTerm)) {
                    product.style.display = "flex"; // Show matching products
                    found = true;
                } else if (!searchTerm.length) {
                    product.style.display = "flex"; // Show all products when search is cleared
                    found = true;
                } else {
                    product.style.display = "none"; // Hide non-matching products
                }
            });
        
            // Display "No results found" message if no products match the search term
            noResultsMessage.style.display = found ? "none" : "block";
        }

        // Function to toggle the visibility of products based on search button click
        function toggleContentVisibility() {
            const isSearchEmpty = !searchInput.value.trim(); // Check if the search input is empty
            let found = false; // Tracks if any matching product is found
        
            // Loop through each product to show or hide it based on the search term
            products.forEach((product) => {
                if (isSearchEmpty) {
                    product.style.display = "flex"; // Show all products if search is empty
                    found = true;
                } else {
                    const productText = product.textContent.toLowerCase();
                    if (productText.includes(searchInput.value.toLowerCase())) {
                        product.style.display = "flex"; // Show matching products
                        found = true;
                    } else {
                        product.style.display = "none"; // Hide non-matching products
                    }
                }
            });
        
            // Display "No results found" message if no products match the search term
            noResultsMessage.style.display = found ? "none" : "block";
        }

        // Add event listener for real-time search input filtering
        searchInput.addEventListener("input", handleSearch);

        // Add event listener for search button to trigger content visibility toggle
        searchButton.addEventListener("click", function () {
            toggleContentVisibility();
        });

        // Initialize the display of products when the page loads (show all initially)
        toggleContentVisibility();
    }
});
