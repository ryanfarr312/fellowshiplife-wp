<?php
defined('ABSPATH') or die('HEY, WHAT ARE YOU DOING HERE? YOU SILLY HUMAN!');

/**
 * Token encryption helpers.
 *
 * Protects: DB-only compromise (SQLi, leaked dump, exposed phpMyAdmin).
 * Does NOT protect: full-site backups that include wp-config.php, RCE, or an
 * attacker who resets the link and reads the fresh token from the REST response.
 *
 * Key source: wp_salt('secure_auth') — always defined, never a placeholder,
 * falls back to a DB-stored random value on installs that skipped the salt generator.
 *
 * Sodium fallback: if sodium_crypto_secretbox is unavailable (some hardened
 * cPanel builds compile it out), both functions return false so callers can
 * detect the condition and degrade gracefully instead of silently storing plaintext.
 */
function pac_dec_token_key(): string {
    return substr( hash( 'sha256', wp_salt( 'secure_auth' ), true ), 0, SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
}

function pac_dec_encrypt_token( string $plain ) {
    if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
        return false;
    }
    $nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
    return base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, pac_dec_token_key() ) );
}

function pac_dec_decrypt_token( string $stored ) {
    if ( ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
        return false;
    }
    $raw = base64_decode( $stored, true );
    if ( false === $raw || strlen( $raw ) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
        return false;
    }
    $nonce = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
    $cipher = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
    return sodium_crypto_secretbox_open( $cipher, $nonce, pac_dec_token_key() );
}

function pac_dec_et_license_status( string $plugin_file ): array {
    $result = [
        'state'             => 'not_linked',
        'installed_version' => '',
        'new_version'       => '',
        'package'           => '',
        'url'               => '',
        'account_status'    => '',
        'api_key_status'    => '',
    ];

    if ( ! function_exists( 'get_plugins' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $all_plugins                 = get_plugins();
    $result['installed_version'] = $all_plugins[ $plugin_file ]['Version'] ?? '';

    // 1. ET credentials
    $et_options = get_site_option( 'et_automatic_updates_options',
                      get_option( 'et_automatic_updates_options', [] ) );

    if ( empty( $et_options['username'] ) || empty( $et_options['api_key'] ) ) {
        $result['state'] = 'no_credentials';
        return $result;
    }

    // 2. Account-level status
    $account_status           = get_site_option( 'et_account_status', get_option( 'et_account_status', '' ) );
    $api_key_status           = get_site_option( 'et_account_api_key_status', '' );
    $result['account_status'] = $account_status;
    $result['api_key_status'] = $api_key_status;

    if ( in_array( $account_status, [ 'expired', 'not_found' ], true ) ) {
        $result['state'] = 'account_expired';
        return $result;
    }

    if ( in_array( $api_key_status, [ 'invalid', 'deactivated' ], true ) ) {
        $result['state'] = 'invalid_api_key';
        return $result;
    }

    // 3. ET update transient — empty or missing = not_linked
    $et_update_plugins = get_site_transient( 'et_update_plugins' );

    if ( empty( $et_update_plugins ) ) {
        $result['state'] = 'not_linked';
        return $result;
    }

    $in_response  = isset( $et_update_plugins->response[ $plugin_file ] );
    $in_no_update = isset( $et_update_plugins->no_update[ $plugin_file ] );

    // Not returned by ET API at all = not_linked
    if ( ! $in_response && ! $in_no_update ) {
        $result['state'] = 'not_linked';
        return $result;
    }

    $plugin_data = $in_response
        ? $et_update_plugins->response[ $plugin_file ]
        : $et_update_plugins->no_update[ $plugin_file ];

    $package                = (string) ( $plugin_data->package    ?? '' );
    $url                    = (string) ( $plugin_data->url         ?? '' );
    $result['package']      = $package;
    $result['url']          = $url;
    $result['new_version']  = (string) ( $plugin_data->new_version ?? '' );

    // Up to date = active
    if ( $in_no_update && ! $in_response ) {
        $result['state'] = 'active';
        return $result;
    }

    // In response — check package
    if ( $in_response ) {
        if ( empty( $package ) && false !== strpos( $url, '/wp-json/api/v1/changelog/product_id/' ) ) {
            $result['state'] = 'expired';
            return $result;
        }

        if ( ! empty( $package ) ) {
            $result['state'] = 'active';
            return $result;
        }
    }

    // Anything else = not_linked
    $result['state'] = 'not_linked';
    return $result;
}

/**
 * Map a license state to alert props for the frontend.
 *
 * @return array{ show: bool, title: string, description: string }
 */
function pac_dec_et_license_alert( string $state ): array {
    $alerts = [
        'active' => [
            'show'        => false,
            'title'       => '',
            'description' => '',
        ],
        'expired' => [
            'show'        => true,
            'title'       => __( 'Your Divi Marketplace License Has Expired', 'decm-divi-event-calendar-module' ),
            'description' => __( 'This plugin will continue working on your website, but you will no longer receive updates or support until your license is renewed. To restore updates and support, log in to your Elegant Themes account and renew your license.', 'decm-divi-event-calendar-module' ),
        ],
        'no_credentials' => [
            'show'        => true,
            'title'       => __( 'Connect Your Elegant Themes Account', 'decm-divi-event-calendar-module' ),
            'description' => __( 'This plugin is not currently connected to an Elegant Themes account, so updates and support are unavailable. To activate your license, enter your Elegant Themes username and API key in Divi Theme Options.', 'decm-divi-event-calendar-module' ),
        ],
        'account_expired' => [
            'show'        => true,
            'title'       => __( 'Your Elegant Themes Account Has Expired', 'decm-divi-event-calendar-module' ),
            'description' => __( 'Your Elegant Themes account is no longer active, which means updates and support for this plugin are unavailable. To restore access, renew your Elegant Themes subscription. If you have questions about your account, please contact Elegant Themes support.', 'decm-divi-event-calendar-module' ),
        ],
        'invalid_api_key' => [
            'show'        => true,
            'title'       => __( 'Check Your Elegant Themes Username And API Key', 'decm-divi-event-calendar-module' ),
            'description' => __( 'We were unable to verify the Elegant Themes username and API key entered in Divi Theme Options. Please double-check that both values are correct and try again. If the issue continues, contact Elegant Themes support for help.', 'decm-divi-event-calendar-module' ),
        ],
        'not_linked' => [
            'show'        => true,
            'title'       => __( 'This Plugin Was Not Found In Your Elegant Themes Account', 'decm-divi-event-calendar-module' ),
            'description' => __( 'We could not verify that this plugin is associated with the Elegant Themes account you are currently using. This usually happens when the plugin was purchased using a different account. Log in to the Elegant Themes Members Area and confirm that you are using the correct account. If you still believe this is a mistake, contact Elegant Themes support for assistance.', 'decm-divi-event-calendar-module' ),
        ],
    ];

    return $alerts[ $state ] ?? $alerts['not_linked'];
}

/**
 * Build the full alert payload for one plugin.
 */
function pac_dec_et_license_alert_payload( string $plugin_file, string $plugin_name ): array {
    $status = pac_dec_et_license_status( $plugin_file );
    $alert  = pac_dec_et_license_alert( $status['state'] );

    return [
        'plugin'            => $plugin_name,
        'plugin_file'       => $plugin_file,
        'state'             => $status['state'],
        'installed_version' => $status['installed_version'],
        'new_version'       => $status['new_version'],
        // The three props your frontend needs:
        'show_alert'        => $alert['show'],
        'alert_title'       => $alert['title'],
        'alert_description' => $alert['description'],
    ];
}

/* -------------------------------------------------------------------------
 * Independent version check
 *
 * Purpose: tell the customer they are running an outdated version even when
 * the normal WordPress update mechanism has silently stopped working
 * (license typo, expired account, wrong ET account, broken updater endpoint).
 *
 * This does NOT replace the WP update system. It is a second opinion that
 * shares as little machinery with the updater as possible.
 *
 * Channel routing — never compare a Marketplace install against the website
 * version. ET has a review queue, so the website can be ahead of what the
 * Marketplace is actually serving. Flagging those customers as outdated
 * would be a false positive they cannot act on.
 *
 *   website     -> release JSON "version"
 *   marketplace -> ET's own new_version (per-customer, authoritative)
 *                  falling back to release JSON "marketplace_version"
 *                  when ET data is unavailable (which is exactly the
 *                  broken-license case we most want to catch).
 *
 * Failure policy: fail loudly. If the fetch fails, or the JSON is for a
 * different product, return 'unknown' — never silently imply "up to date".
 * Silence is the failure mode that created this problem.
 * ---------------------------------------------------------------------- */

/**
 * Fetch a product's release JSON, cached per slug for 2 days.
 *
 * Slug-parameterised so one implementation serves every plugin.
 */
function pac_dec_fetch_release_json( string $slug ): array {
    $transient_key = 'pac_release_json_' . $slug;
    $data          = get_transient( $transient_key );

    if ( false === $data ) {
        $response = wp_remote_get(
            'https://www.peeayecreative.com/wp-content/uploads/pac-api/releases/' . $slug . '.json?v=' . wp_rand( 1, 99999 ),
            [ 'timeout' => 10 ]
        );

        $data = [];

        if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( is_array( $body ) ) {
                $data = $body;
            }
        }

        set_transient( $transient_key, $data, 2 * DAY_IN_SECONDS );
    }

    return is_array( $data ) ? $data : [];
}

/**
 * Which sales channel is this install from?
 *
 * Reads the registered plugin's "Update URI" header via get_plugins(), which
 * always resolves the ROOT plugin file. Do not use __FILE__ here — in the
 * combined D4/D5 build the constants can point at a subfolder file that has
 * no plugin header, which would silently misclassify every install.
 *
 * @return array{channel:string, installed:string, update_uri:string}
 */
function pac_dec_install_channel(): array {
    return [
        // Anything not explicitly ours is treated as Marketplace. Defaulting the
        // other way would compare ET customers against website versions.
        'channel'    => ( false !== strpos( PAC_DEC_UPDATE_URI, 'peeayecreative' ) ) ? 'website' : 'marketplace',
        'installed'  => PAC_DEC_PLUGIN_VERSION,
        'update_uri' => PAC_DEC_UPDATE_URI,
    ];
}

/**
 * Compare the installed version against the latest version for this channell.
 *
 * @return array{
 *   state:string, installed:string, latest:string, channel:string,
 *   reason:string, last_success:int, et_state:string, et_updates_url:string
 * }
 */
function pac_dec_version_status(): array {
    $install = pac_dec_install_channel();
    $channel = $install['channel'];

    $status = [
        'state'        => 'unknown',
        'installed'    => $install['installed'],
        'latest'       => '',
        'channel'      => $channel,
        'reason'       => '',
        'last_success' => (int) get_option( 'pac_dec_version_check_last_success', 0 ),
        // Always present so the JS payload has a stable shape. Only the
        // Marketplace branch populates it.
        'et_state'     => '',
        // Divi Theme Options -> Updates tab, where ET username + API key are
        // entered. This is where a Marketplace customer reconnects their license.
        'et_updates_url' => admin_url( 'admin.php?page=et_divi_options' ) . '#wrap-updates',
    ];

    // Target plugin is not installed — nothing to report.
    if ( '' === $status['installed'] ) {
        $status['reason'] = 'not_installed';
        return $status;
    }

    // Release JSON for the target product, cached 2 days per slug.
    $remote = pac_dec_fetch_release_json( PAC_DEC_PRODUCT_SLUG );

    // Guard against a mistyped/misrouted endpoint returning another product's
    // JSON. This is the exact bug class that stranded Divi Assistant and
    // Divi Tabs Maker customers, so it must surface rather than pass silently.
    $remote_slug  = (string) ( $remote['slug'] ?? '' );
    $remote_valid = ! empty( $remote ) && ( '' === $remote_slug || in_array( $remote_slug, array( PAC_DEC_PRODUCT_SLUG, 'divi-event-calendar-module' ), true ) );

    if ( ! empty( $remote ) && ! $remote_valid ) {
        $status['reason'] = 'slug_mismatch';
        return $status;
    }

    if ( 'website' === $channel ) {
        $latest = (string) ( $remote['version'] ?? '' );
    } else {
        // Marketplace: prefer ET's own answer — it is per-customer and accounts
        // for the review queue.
        // Root plugin file of the combined D4/D5 build (the D5 file has no plugin header).
        $et     = pac_dec_et_license_status( 'divi-event-calendar-module/divi-event-calendar-module.php' );
        $latest = (string) ( $et['new_version'] ?? '' );

        // Surface ET's license state so the popup can explain WHY updates stopped.
        $status['et_state'] = (string) ( $et['state'] ?? '' );

        // ET returns nothing when the license is broken/unlinked — which is
        // precisely the population we want to warn. Fall back to the
        // Marketplace version the website publishes.
        if ( '' === $latest ) {
            $latest = (string) ( $remote['marketplace_version'] ?? '' );
            if ( '' === $latest ) {
                $status['reason'] = 'no_marketplace_data';
                return $status;
            }
        }
    }

    if ( '' === $latest ) {
        $status['reason'] = 'fetch_failed';
        return $status;
    }

    $status['latest'] = $latest;

    // We reached a real answer — record it so a check that has been failing
    // for months is visible instead of looking like "everything is fine".
    update_option( 'pac_dec_version_check_last_success', time(), false );
    $status['last_success'] = time();

    $compare = version_compare( $status['installed'], $latest );

    if ( $compare < 0 ) {
        $status['state'] = 'outdated';
    } elseif ( 0 === $compare ) {
        $status['state'] = 'current';
    } else {
        // Installed is AHEAD of latest. Either a beta/internal build, or the
        // product has two version lines (e.g. the D4 line reached 3.x while
        // the D5 rewrite restarted at 1.x). Comparing across lines is
        // meaningless, so report unknown rather than a confident wrong answer.
        $status['state']  = 'unknown';
        $status['reason'] = 'version_line_mismatch';
    }

    return $status;
}

/**
 * Frontend payload: adds the copy and CTA config for the header badge popup.
 */
function pac_dec_version_status_payload(): array {
    $status  = pac_dec_version_status();
    $channel = $status['channel'];

    $show    = false;
    $title   = '';
    $message = '';

    if ( 'current' === $status['state'] ) {
        // Up to date — a reassuring confirmation, not an alarm.
        $show  = true;
        $title = __( "You're Up To Date", 'decm-divi-event-calendar-module' );
        $message = sprintf(
            /* translators: %s: installed version */
            __( 'Great news! You already have the latest version %s of this plugin installed. This means you have access to the latest features, bug fixes, and improvements.', 'decm-divi-event-calendar-module' ),
            $status['installed']
        );
    } elseif ( 'outdated' === $status['state'] ) {
        $show  = true;
        $title = __( 'A Newer Version Is Available', 'decm-divi-event-calendar-module' );

        // Deliberately does not assert WHY they are behind — it could be an
        // expired license, a blocked request, or a broken updater. Asserting
        // the wrong cause creates the support ticket we are trying to avoid.
        $message = sprintf(
            /* translators: 1: installed version, 2: latest version */
            __( 'You are running version %1$s, but version %2$s is available. Because many issues are already fixed in newer releases, we ask that you update to the latest version before requesting support. If no update is showing on your Plugins screen, your license may need to be renewed or your updates may not be connecting correctly.', 'decm-divi-event-calendar-module' ),
            $status['installed'],
            $status['latest']
        );
    } elseif ( 'marketplace' === $channel && 'no_marketplace_data' === $status['reason'] ) {
        // Marketplace install whose Elegant Themes license is not connected.
        // ET returns no version data, so we cannot say whether the plugin is
        // current or outdated. Deliberately show NO badge — the header icon is
        // hidden entirely in this state rather than showing an uncertain popup.
        $show = false;
    } elseif ( 'unknown' === $status['state'] && in_array( $status['reason'], [ 'fetch_failed', 'slug_mismatch' ], true ) ) {
        // Surface the failure instead of hiding it.
        $show    = true;
        $title   = __( 'Unable To Verify Your Version', 'decm-divi-event-calendar-module' );
        $message = __( 'We could not confirm whether this plugin is up to date. This usually means the update check is being blocked or your license is not connecting. Please check for updates on your Plugins screen, and contact support if the problem continues.', 'decm-divi-event-calendar-module' );
    }

    return array_merge( $status, [
        'show_badge'   => $show,
        'badge_title'  => $title,
        'badge_message' => $message,
        'is_marketplace' => ( 'marketplace' === $channel ),
    ] );
}


add_filter( 'map_meta_cap', 'pac_dec_restrict_support_user', 10, 4 );
function pac_dec_restrict_support_user( $caps, $cap, $user_id, $args ) {
    $denied = array(
        'create_users', 'add_users', 'promote_users',
        'delete_users', 'delete_user', 'remove_users',
        'edit_users', 'edit_user',
    );

    // map_meta_cap runs on every capability check, and Divi performs a large
    // number of them while rendering modules on the frontend. Bail out early
    // for unrelated capabilities so we never touch the database for them.
    if ( ! in_array( $cap, $denied, true ) ) {
        return $caps;
    }

    // Cache the support-user lookup for the lifetime of the PHP request. A
    // missing support user is not cached by WordPress, so without this static
    // the same query would run on every restricted capability check.
    static $support_user_id = null;

    if ( null === $support_user_id ) {
        $support         = get_user_by( 'email', 'support@peeayecreative.com' );
        $support_user_id = $support ? (int) $support->ID : 0;
    }

    if ( 0 === $support_user_id || (int) $user_id !== $support_user_id ) {
        return $caps;
    }
    $caps[] = 'do_not_allow';
    return $caps;
}