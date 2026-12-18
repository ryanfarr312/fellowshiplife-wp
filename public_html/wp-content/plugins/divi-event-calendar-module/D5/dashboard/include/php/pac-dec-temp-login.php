<?php
defined('ABSPATH') or die('HEY, WHAT ARE YOU DOING HERE? YOU SILLY HUMAN!');
if (!class_exists('PAC_DEC_Temp_Login')) {
    class PAC_DEC_Temp_Login
    {
        private static $_instance;

        private $auth_cookie_remaining;

        public static function instance()
        {
            if (self::$_instance === null) {
                self::$_instance = new self();
            }

            return self::$_instance;
        }

        public function init()
        {
            $data = json_decode(get_option('pac_dec_temp_login_data', '{"enable":false,"loginTime":null,"accessLink":null}'));
            $enable = $data->enable ?? false;
            $loginTime = $data->loginTime ?? null;

            if ($enable && $loginTime !== null) {
                $currentTime = time();
                $isNotExpired = ($currentTime - $loginTime) < WEEK_IN_SECONDS;

                if ($isNotExpired) {
                    add_action('template_redirect', [$this, 'maybe_login_user']);
                    add_action('init', [$this, 'check_cookie_token']);
                    add_action('wp_logout', [$this, 'clear_temp_token_cookie']);
                } else {
                    $this->expire_temp_login();
                }
            }
        }

        public function maybe_login_user()
        {
            $pactlfs_token = isset($_GET['pactlfs_token']) ? sanitize_text_field(wp_unslash($_GET['pactlfs_token'])) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Magic-link token is the credential; no nonce can exist pre-authentication.

            $data = json_decode(get_option('pac_dec_temp_login_data', '{"accessLink":null}'));
            $storedCipher = $data->accessLink ?? null;

            if ( $pactlfs_token === null || $storedCipher === null ) {
                return;
            }

            // Decrypt the stored ciphertext to get the plaintext token for comparison.
            // A failed decrypt means salts rotated or sodium unavailable — not a wrong guess,
            // so do NOT increment failLoginCount.
            $storedToken = pac_dec_decrypt_token( $storedCipher );
            if ( false === $storedToken ) {
                return;
            }

            if ( hash_equals( $storedToken, $pactlfs_token ) ) {
                if (!function_exists('get_user_by')) {
                    require_once ABSPATH . 'wp-includes/pluggable.php';
                }

                $user = get_user_by('email', 'support@peeayecreative.com');

                if ( $user instanceof WP_User ) {
                    $loginTime = (int) ( $data->loginTime ?? 0 );
                    $window_ends_at = $loginTime + WEEK_IN_SECONDS;
                    $remaining = max( HOUR_IN_SECONDS, $window_ends_at - time() );

                    wp_clear_auth_cookie();
                    wp_set_current_user($user->ID, $user->user_login);
                    $this->auth_cookie_remaining = $remaining;
                    add_filter('auth_cookie_expiration', [$this, 'filter_auth_cookie_expiration'], PHP_INT_MAX);
                    wp_set_auth_cookie($user->ID, true);
                    remove_filter('auth_cookie_expiration', [$this, 'filter_auth_cookie_expiration'], PHP_INT_MAX);
                    do_action( 'wp_login', $user->user_login, $user );

                    // Store plaintext token in cookie for session validation.
                    setcookie('pac_da_temp_token', $pactlfs_token, [
                        'expires'  => time() + $remaining,
                        'path'     => COOKIEPATH,
                        'domain'   => COOKIE_DOMAIN,
                        'secure'   => is_ssl(),
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);

                    wp_safe_redirect(admin_url());
                    exit;
                }

            } else {
                // Wrong token — count the failed attempt.
                $data = json_decode(get_option('pac_dec_temp_login_data', '{"failLoginCount":0}'));
                $count = (int)($data->failLoginCount ?? 0) + 1;
                $data->failLoginCount = $count;
                update_option('pac_dec_temp_login_data', wp_json_encode($data));
                if ($count >= 3) {
                    $this->expire_temp_login();
                }
            }
        }

        /**
         * One-shot callback for the support magic-link login only. Added and
         * removed immediately around the single wp_set_auth_cookie() call above.
         */
        public function filter_auth_cookie_expiration()
        {
            return $this->auth_cookie_remaining;
        }

        public function check_cookie_token()
        {
            if (!is_user_logged_in()) {
                return;
            }

            $current_user = wp_get_current_user();

            // Only apply to the support user.
            if ($current_user->user_email !== 'support@peeayecreative.com') {
                return;
            }

            $cookie_token = isset($_COOKIE['pac_da_temp_token']) ? sanitize_text_field(wp_unslash($_COOKIE['pac_da_temp_token'])) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- value compared with hash_equals, not used as output.
            $data = json_decode(get_option('pac_dec_temp_login_data', '{"accessLink":null}'));
            $storedCipher = $data->accessLink ?? null;

            if ( ! $cookie_token || ! $storedCipher ) {
                wp_logout();
                wp_safe_redirect(home_url());
                exit;
            }

            // Decrypt stored ciphertext and compare with the cookie (plaintext).
            $storedToken = pac_dec_decrypt_token( $storedCipher );
            if ( false === $storedToken || ! hash_equals( $storedToken, $cookie_token ) ) {
                wp_logout();
                wp_safe_redirect(home_url());
                exit;
            }
        }

        public function clear_temp_token_cookie()
        {
            setcookie('pac_da_temp_token', '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN);
        }

        // Public so the plugin-deactivation hook can invoke the same teardown.
        public function expire_temp_login()
        {
            // Reset options
            $data = json_decode(get_option('pac_dec_temp_login_data', '{}'));
            $data->enable = false;
            $data->accessLink = null;
            $data->loginTime = null;
            $data->failLoginCount = 0;
            update_option('pac_dec_temp_login_data', wp_json_encode($data));

            // Delete temp user if exists
            if (!function_exists('email_exists')) {
                require_once ABSPATH . 'wp-includes/user.php';
            }
            if (!function_exists('wp_delete_user')) {
                require_once ABSPATH . 'wp-admin/includes/user.php';
            }
            if (!function_exists('get_user_by')) {
                require_once ABSPATH . 'wp-includes/pluggable.php';
            }

            if (email_exists('support@peeayecreative.com')) {
                $user = get_user_by('email', 'support@peeayecreative.com');
                wp_delete_user($user->ID);
            }
        }

        public static function on_plugin_deactivate()
        {
            $data = json_decode( get_option( 'pac_dec_temp_login_data', '{"enable":false}' ) );
            if ( ! is_object( $data ) || empty( $data->enable ) ) {
                return; // feature not active, nothing to do
            }

            $current_user = wp_get_current_user();
            if ( $current_user->ID !== 0 && $current_user->user_email === 'support@peeayecreative.com' ) {
                return; // the support account's own session is deactivating -> preserve
            }

            // Revoking after the plugin is off still works because expire_temp_login()
            // writes DB state (option + wp_delete_user), not runtime state.
            self::instance()->expire_temp_login();
        }
    }

    // Initialize
    PAC_DEC_Temp_Login::instance()->init();

    // Disable Temporary Support Access when the plugin is deactivated:
    // turn off the feature, clear the stored token, and remove the support
    // user, so reactivating never resumes a previously-open access window.
    // Uses the root plugin file of the combined D4/D5 build (WordPress always
    // registers activation/deactivation against that root file, not the
    // D4/ or D5/ sub-file this code lives in).
    // Registered against both the historical (possibly-stale) basename and the
    // real basename constant, de-duplicated, so this fires regardless of which
    // root filename a given build actually ships as.
    foreach ( array_unique( array( 'divi-event-calendar-module/divi-event-calendar-module.php', PAC_DEC_PLUGIN_BASENAME ) ) as $pac_dec_deactivation_target ) {
        register_deactivation_hook( $pac_dec_deactivation_target, array( 'PAC_DEC_Temp_Login', 'on_plugin_deactivate' ) );
    }
}
