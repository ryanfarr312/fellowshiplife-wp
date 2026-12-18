<?php
// This file will create Custom Rest API End Points.
class PAC_DEC_REST_ROUTE
{
    public function __construct()
    {
        add_action('rest_api_init', [$this, 'dec_create_rest_routes']);
    }
    // Create Rest Api
    public function dec_create_rest_routes()
    {
        register_rest_route('dec/v1', '/decGetUserDetails', [
            'methods' => 'GET',
            'callback' => [$this, 'dec_get_user_details'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decGetGeneralDetails', [
            'methods' => 'GET',
            'callback' => [$this, 'dec_get_general_details'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decUpdateGeneralDetails', [
            'methods' => 'POST',
            'callback' => [$this, 'dec_update_general_details'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decGetTempLoginDetails', [
            'methods' => 'GET',
            'callback' => [$this, 'dec_get_temp_login_details'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decUpdateTempLoginDetails', [
            'methods' => 'POST',
            'callback' => [$this, 'dec_update_temp_login_details'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decGetInstalledPluginsDetails', [
            'methods' => 'GET',
            'callback' => [$this, 'dec_get_installed_plugins_details'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decGetNewsLetterData', [
            'methods' => 'GET',
            'callback' => [$this, 'dec_get_news_letter_data'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decGetPluginNews', [
            'methods' => 'GET',
            'callback' => [$this, 'dec_get_plugin_news'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decGetChangelog', [
            'methods' => 'GET',
            'callback' => [$this, 'dec_get_changelog'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decSendFeatuteRequest', [
            'methods' => 'POST',
            'callback' => [$this, 'dec_send_featute_request'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decGetLicenseData', [
            'methods' => 'GET',
            'callback' => [$this, 'dec_get_license_data'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decActivateLicense', [
            'methods' => 'POST',
            'callback' => [$this, 'dec_activate_license'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decDeactivateLicense', [
            'methods' => 'POST',
            'callback' => [$this, 'dec_deactivate_license'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decForceLicenseCheck', [
            'methods' => 'POST',
            'callback' => [$this, 'dec_force_license_check'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
        register_rest_route('dec/v1', '/decActivatePlugin', [
            'methods' => 'POST',
            'callback' => [$this, 'dec_activate_plugin'],
            'permission_callback' => [$this, 'dec_rest_route_permission']
        ]);
    }

    // Get News Letter Data
    public function dec_get_news_letter_data()
    {
        $newsletterPosts = [];
        $transient_key = 'pac_newsletter_data';
        $cached = get_transient($transient_key);
        if ($cached !== false) {
            return rest_ensure_response($cached);
        } else {
            $response = wp_remote_get('https://www.peeayecreative.com/wp-content/uploads/pac-api/posts/all-posts.json?getNew=' . wp_rand(1, 99999));
            if (!is_wp_error($response) || 200 === wp_remote_retrieve_response_code($response)) {
                $data = json_decode(wp_remote_retrieve_body($response), true);
                if (!empty($data) && !is_wp_error($data)) {
                    foreach ($data as $ind => $val) {
                        if (!empty(array_intersect(['376'], $val['categories']))) {
                            $newsletterPosts[] = $val;
                            if (count($newsletterPosts) >= 6) {
                                break;
                            }
                        }
                    }
                    set_transient($transient_key, $newsletterPosts, 12 * HOUR_IN_SECONDS);
                    return rest_ensure_response($newsletterPosts);
                }
            }
        }
        return rest_ensure_response(null);
    }

    // Get Plugin News
    public function dec_get_plugin_news()
    {
        $transient_key = 'pac_dec_plugin_news_data';
        $cached = get_transient($transient_key);

        if ($cached !== false) {
            $pluginPosts = $cached;
        } else {
            $response = wp_remote_get('https://www.peeayecreative.com/wp-content/uploads/pac-api/posts/divi-events-calendar.json?getNew=' . wp_rand(1, 99999));
            if (!is_wp_error($response) || 200 === wp_remote_retrieve_response_code($response)) {
                $data = json_decode(wp_remote_retrieve_body($response), true);
                if (!empty($data) && !is_wp_error($data)) {
                    $pluginPosts = $data;
                    set_transient($transient_key, $data, 12 * HOUR_IN_SECONDS);
                }
            }
        }
        return rest_ensure_response($pluginPosts);
    }

    // Get Installed Plugins details
    public function dec_get_installed_plugins_details()
    {
        // delete options in general php
        $transient_key = 'pac_plugin_data';
        $cached = get_option($transient_key, false);
        $pacPlugins = [];
        if ($cached !== false) {
            $pacPlugins = $cached;
        }else {
            $remote_url = 'https://www.peeayecreative.com/wp-content/uploads/pac-api/releases/all-plugins.json';
            $response = wp_remote_get( $remote_url, [ 'timeout' => 15, 'sslverify' => true, ]);

            if ( is_wp_error( $response ) ) {
                return [
                    'success' => false,
                    'message' => 'Failed to fetch remote plugins list.',
                    'error'   => $response->get_error_message(),
                ];
            }

            $body = wp_remote_retrieve_body( $response );
            $remote_plugins = json_decode( $body, true );

            if ( empty( $remote_plugins ) || ! is_array( $remote_plugins ) ) {
                return [
                    'success' => false,
                    'message' => 'Remote JSON returned invalid or empty data.',
                ];
            }

            foreach ($remote_plugins as $key => $plugin) {
                $plugin['status'] = 'notinstalled'; // Set default
                $plugin['title'] = $plugin['name'];
                unset($plugin['name']);
                unset($plugin['banners']);
                unset($plugin['homepage']);
                unset($plugin['version']);
                $slug = $plugin['slug'];
                unset($plugin['slug']);
                if($slug !== 'divi-image-helper'){
                    $pacPlugins[$slug] = $plugin;
                }
            }

            // Get Plugins Data
            if (!function_exists('get_plugins')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            $allPlugins = get_plugins();
            foreach ($allPlugins as $key => $plugin) {
                $ind = explode('/', $key)[0]; // plugin slug
                if (isset($pacPlugins[$ind])) {
                    $pacPlugins[$ind]['status'] = is_plugin_active($key) ? 'active' : 'inactive';
                    $pacPlugins[$ind]['key'] = $key;
                }
            }
            update_option($transient_key, $pacPlugins);
        }
        return rest_ensure_response($pacPlugins);
    }

    // Get User details
    public function dec_get_user_details()
    {
        $userData = [];
        $userData['name'] = PAC_DEC_CURRENT_USERNAME;
        $userData['avatar'] = esc_url(get_avatar_url(PAC_DEC_CURRENT_USER_EMAIL));

        return rest_ensure_response($userData);
    }

    // Get General Data
    public function dec_get_general_details()
    {
        $generalData = [];
        $generalData['data'] = json_decode(get_option('pac_dec_data', '{"review":true,"license":true}'));
        $generalData['licenseAlert'] = pac_dec_et_license_alert_payload( 'divi-event-calendar-module/divi-event-calendar-module.php', 'Divi Events Calendar' );
        $generalData['hideTSA'] = PAC_DEC_CURRENT_USERLOGIN === 'peeayecreativesupportteam' ? true : false;
        // Independent version check for the header badge. Reuses the cached
        // release JSON, so this adds no extra outbound request.
        $generalData['versionStatus'] = pac_dec_version_status_payload();
        return rest_ensure_response($generalData);
    }

    // Update Dashboard Cards
    public function dec_update_general_details($req)
    {
        $card = sanitize_text_field($req['card']);
        $allowed_cards = ['review', 'license'];
        if (!in_array($card, $allowed_cards, true)) {
            return new WP_Error('invalid_card', 'Invalid card name.', ['status' => 400]);
        }
        $generalData = json_decode(get_option('pac_dec_data', '{"review":true,"license":true}'));
        $generalData->{$card} = false;
        update_option('pac_dec_data', wp_json_encode($generalData));
        return rest_ensure_response($generalData);
    }

    // Get Temp Login Data
    public function dec_get_temp_login_details()
    {
        $data = json_decode(get_option('pac_dec_temp_login_data', '{"enable":false,"accessLink":"","loginTime":"","failLoginCount":0}'));

        // Decrypt the stored ciphertext so the frontend receives the plaintext token
        // (used to build the displayed URL). The DB retains only the ciphertext.
        if ( ! empty( $data->accessLink ) ) {
            $plain = pac_dec_decrypt_token( $data->accessLink );
            $data->accessLink = ( false !== $plain ) ? $plain : '';
        }

        return rest_ensure_response($data);
    }

    // Update Temp Login Data
    public function dec_update_temp_login_details($req)
    {
        $data = $req['data']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON decoded and individual fields used.
        $dataVal = json_decode($data);
        if ( ! is_object( $dataVal ) ) {
            return new WP_Error( 'invalid_data', 'Invalid data.', array( 'status' => 400 ) );
        }

        // Load the currently stored record so we can preserve an existing token
        // and set every security-sensitive field (token, loginTime, failLoginCount)
        // on the server. Nothing the client sends for those fields is trusted.
        $stored = json_decode( get_option( 'pac_dec_temp_login_data', '{"enable":false,"accessLink":"","loginTime":"","failLoginCount":0}' ) );
        if ( ! is_object( $stored ) ) {
            $stored = new stdClass();
        }
        $stored_cipher  = isset( $stored->accessLink ) ? $stored->accessLink : '';
        $stored_enabled = ! empty( $stored->enable );

        if ( boolval( $dataVal->enable ) ) {
            $user_data = array(
                'user_login' => 'peeayecreativesupportteam',
                'user_email' => 'support@peeayecreative.com',
                'first_name' => 'Pee-Aye Creative Support Team',
                'user_pass' => wp_generate_password(),
                'role' => 'administrator',
                'locale' => 'en_US'
            );
            if (!email_exists('support@peeayecreative.com')) {
                $user_id = wp_insert_user($user_data);
            }

            // The access token is ALWAYS generated on the server; any accessLink
            // supplied in the request is ignored, so a caller can never choose it.
            // Reuse the stored token while access stays enabled; mint a fresh one
            // when enabling, when no token exists yet, or when the stored token
            // can't be decrypted (e.g. a plaintext record saved by an older
            // release), so an old record never leaves the link stuck.
            // The access window always comes from the server, never the request.
            $can_reuse = $stored_enabled && ! empty( $stored_cipher ) && ! empty( $stored->loginTime ) && false !== pac_dec_decrypt_token( (string) $stored_cipher );
            if ( $can_reuse && ! empty( $dataVal->reset ) ) {
                // "Reset Link": new server-made token, same access window, so a
                // reset can never extend how long support access stays open.
                $plain_token = wp_generate_password( 64, false );
                $encrypted   = pac_dec_encrypt_token( $plain_token );
                $dataVal->accessLink = ( false !== $encrypted ) ? $encrypted : $plain_token;
                $dataVal->loginTime  = (int) $stored->loginTime;
                $stored->failLoginCount = 0;
            } elseif ( $can_reuse ) {
                $dataVal->accessLink = $stored_cipher;
                $dataVal->loginTime  = (int) $stored->loginTime;
            } else {
                $plain_token = wp_generate_password( 64, false );
                $encrypted   = pac_dec_encrypt_token( $plain_token );
                // If sodium is unavailable $encrypted is false; fall back to the
                // plaintext token rather than silently breaking logins.
                $dataVal->accessLink = ( false !== $encrypted ) ? $encrypted : $plain_token;
                $dataVal->loginTime  = time();
            }
            // failLoginCount is server-managed; never accept it from the client.
            $dataVal->failLoginCount = isset( $stored->failLoginCount ) ? (int) $stored->failLoginCount : 0;
            if ( ! $stored_enabled ) {
                $dataVal->failLoginCount = 0;
            }
        } else {
            if (email_exists('support@peeayecreative.com')) {
                $user = get_user_by('email', 'support@peeayecreative.com');
                wp_delete_user($user->ID);
            }
            $dataVal->accessLink     = '';
            $dataVal->loginTime      = '';
            $dataVal->failLoginCount = 0;
        }

        // Store only the four known fields, never anything else from the request.
        $dataVal = (object) array(
            'enable'         => (bool) $dataVal->enable,
            'accessLink'     => (string) $dataVal->accessLink,
            'loginTime'      => $dataVal->loginTime,
            'failLoginCount' => (int) $dataVal->failLoginCount,
        );

        update_option('pac_dec_temp_login_data', wp_json_encode($dataVal));

        // Return the record with the DECRYPTED token so the dashboard can build
        // and display the magic link. The DB retains only the ciphertext.
        $response = clone $dataVal;
        if ( ! empty( $response->accessLink ) ) {
            $plain = pac_dec_decrypt_token( $response->accessLink );
            $response->accessLink = ( false !== $plain ) ? $plain : '';
        }
        return rest_ensure_response( $response );
    }

    public function pac_dec_change_date_format($date)
    {
        $date = explode("-", $date);
        switch ($date[0]) {
            case "01":
                $date[0] = "January";
                break;
            case "02":
                $date[0] = "February";
                break;
            case "03":
                $date[0] = "March";
                break;
            case "04":
                $date[0] = "April";
                break;
            case "05":
                $date[0] = "May";
                break;
            case "06":
                $date[0] = "June";
                break;
            case "07":
                $date[0] = "July";
                break;
            case "08":
                $date[0] = "August";
                break;
            case "09":
                $date[0] = "September";
                break;
            case "10":
                $date[0] = "October";
                break;
            case "11":
                $date[0] = "November";
                break;
            case "12":
                $date[0] = "December";
                break;
            default:
                break;
        }
        if (isset($date[1])) {
            $date[1] = $date[1] . ',';
        }
        $date = implode(" ", $date);
        return $date;
    }

    // Get Changelog
    public function dec_get_changelog($req)
    {
        $points = [];
        $data = [];
        $changelog = [];
        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if (!WP_Filesystem()) {
            return rest_ensure_response(null);
        }
        global $wp_filesystem;
        if(PAC_DEC_COMBINED_FILE ?? false){
            $fh = $wp_filesystem->get_contents(PAC_DEC_PLUGIN_PATH . ".." . DIRECTORY_SEPARATOR . 'readme.txt');
        }else{
            $fh = $wp_filesystem->get_contents(PAC_DEC_PLUGIN_PATH . 'readme.txt');
        }
        if (false !== $fh) {
            $lines = explode("\n", $fh);
            $start = 0;
            foreach ($lines as $index => $line) {
                if (trim($line) === '== Changelog ==') {
                    $start = $index + 2; // Skip the "== Changelog ==" line itself
                    break;
                }
            }

            $lines = array_slice($lines, $start);
            foreach ($lines as $line) {
                if (trim($line) === '= Unreleased =') {
                    $version = 'Unreleased';
                    $date = null;
                } else if (strlen($line) !== 0 && str_contains($line, '.') && !str_contains($line, '*')) {
                    $line = explode(" ", $line);
                    $version = $line[1];
                } else if (strlen($line) !== 0 && str_contains($line, '-') && !str_contains($line, '*')) {
                    $line = explode(" ", $line);
                    $date = $this->pac_dec_change_date_format($line[1]);
                } else if (strlen($line) !== 0) {
                    $line = str_replace("*", "", $line);
                    $points[] = rtrim($line);
                } else if (strlen($line) === 0) {
                    if ($points !== null) {
                        $data['version'] = isset($version) ? $version : null;
                        $data['date'] = isset($date) ? $date : null;
                        $data['points'] = $points;
                        $changelog[] = $data;
                        $points = null;
                        $data = null;
                    }
                }
            }
            if ($points !== null) {
                $data['version'] = $version;
                $data['date'] = $date;
                $data['points'] = $points;
                $changelog[] = $data;
                $points = null;
                $data = null;
            }
            return rest_ensure_response($changelog);
        } else {
            return rest_ensure_response(null);
        }
    }

    // Send Feature Request
    public function dec_send_featute_request($req)
    {
        $from_name = sanitize_text_field($req['name']);
        $title = 'Divi Events Calendar Feature Request: ' . sanitize_text_field($req['title']);
        $body = wp_strip_all_tags(sanitize_text_field($req['message']));
        $from_email = sanitize_email(PAC_DEC_CURRENT_USER_EMAIL);
        $result = wp_mail('nelson@peeayecreative.com', $title, $body, "From: $from_name <$from_email>");
        return rest_ensure_response($result);
    }

    // Get License Data
    public function dec_get_license_data($req)
    {
        $licence_data = get_site_option('slt_dec_license');
        if (!is_array($licence_data)) {
            $licence_data = array();
        }

        if(!isset($licence_data['licence_status']) && isset($licence_data['key'])){

            $default = array(
                'key' => '',
                'last_check' => '',
                'licence_status' => '',
                'licence_expire' => ''
            );
            $licence_data = wp_parse_args($licence_data, $default);

            // args for the request query
            $args = array(
                'woo_sl_action' => 'activate',
                'licence_key' => is_scalar($licence_data['key']) ? (string) $licence_data['key'] : '',
                'product_unique_id' => 'PA-DEC',
                'domain' => defined('PAC_DEC_NETWORK_SITE_URL') ? (string) PAC_DEC_NETWORK_SITE_URL : ''
            );
            $request_uri = PAC_DEC_PRODUCT_URL . '?' . http_build_query($args, '', '&');
            $data = wp_remote_get($request_uri);

            if (is_wp_error($data) || $data['response']['code'] != 200) {
                return rest_ensure_response($licence_data);
            }
            $response_block = json_decode($data['body']);
            if (!is_array($response_block) || count($response_block) < 1) {

                //save the license
                $licence_data['key'] = '';
                $licence_data['last_check'] = time();
                update_site_option('slt_dec_license', $licence_data);
                return rest_ensure_response($licence_data);
            }
            //retrieve the last message within the $response_block
            $response_block = $response_block[count($response_block) - 1];

            if (isset($response_block->status)) {
                if ($response_block->status == 'success' && ($response_block->status_code == 's100' || $response_block->status_code == 's101')) {
                    //save the license
                    $licence_data['last_check'] = time();
                    $licence_data['licence_status'] = $response_block->licence_status;
                    $licence_data['licence_expire'] = $response_block->licence_expire;

                    update_site_option('slt_dec_license', $licence_data);
                    return rest_ensure_response($licence_data);
                } else {
                    return rest_ensure_response($licence_data);
                }
            } else {
                return rest_ensure_response($licence_data);
            }

            return rest_ensure_response($licence_data);
        }else{
            $default = array(
                'key' => '',
                'last_check' => '',
                'licence_status' => '',
                'licence_expire' => ''
            );
            $licence_data = wp_parse_args($licence_data, $default);
        }
        return rest_ensure_response($licence_data);
    }

    // Check and Save License Key
    public function dec_activate_license($req)
    {
        $key = sanitize_text_field($req['key']);

        $licence_data = get_site_option('slt_dec_license');
        $default = array(
            'key' => '',
            'last_check' => '',
            'licence_status' => '',
            'licence_expire' => ''
        );
        $licence_data = wp_parse_args($licence_data, $default);

        // args for the request query
        $args = array(
            'woo_sl_action' => 'activate',
            'licence_key' => $key,
            'product_unique_id' => 'PA-DEC',
            'domain' => PAC_DEC_NETWORK_SITE_URL
        );
        $request_uri = PAC_DEC_PRODUCT_URL . '?' . http_build_query($args, '', '&');
        $data = wp_remote_get($request_uri);

        if (is_wp_error($data) || $data['response']['code'] != 200) {
            return rest_ensure_response('There was a problem connecting to ' . PAC_DEC_PRODUCT_URL);
        }
        $response_block = json_decode($data['body']);
        if (!is_array($response_block) || count($response_block) < 1) {

            //save the license
            $licence_data['key'] = '';
            $licence_data['last_check'] = time();
            update_site_option('slt_dec_license', $licence_data);
            return rest_ensure_response('There was a problem connecting to ' . PAC_DEC_PRODUCT_URL);
        }
        //retrieve the last message within the $response_block
        $response_block = $response_block[count($response_block) - 1];

        if (isset($response_block->status)) {
            if ($response_block->status == 'success' && ($response_block->status_code == 's100' || $response_block->status_code == 's101')) {
                //save the license
                $licence_data['key'] = $key;
                $licence_data['last_check'] = time();
                $licence_data['licence_status'] = $response_block->licence_status;
                $licence_data['licence_expire'] = $response_block->licence_expire;

                update_site_option('slt_dec_license', $licence_data);
                return rest_ensure_response($response_block);
            } else {
                return rest_ensure_response('There was a problem activating the license: ' . $response_block->message);
            }
        } else {
            return rest_ensure_response('There was a problem with the data block received from ' . PAC_DEC_PRODUCT_URL);
        }

        return rest_ensure_response('There was a problem with the data block received from ' . PAC_DEC_PRODUCT_URL);
    }

    // Deactivate License Key
    public function dec_deactivate_license($req)
    {
        $request = sanitize_text_field($req['request']);
        $licence_data = get_site_option('slt_dec_license');
        $default = array(
            'key' => '',
            'last_check' => '',
            'licence_status' => '',
            'licence_expire' => ''
        );
        $licence_data = wp_parse_args($licence_data, $default);
        if ($request !== 'deactivate' || $licence_data['key'] == '' || $licence_data['licence_status'] !== 'active') {
            return rest_ensure_response('There was a problem while deactivating.');
        }

        // args for the request query
        $args = array(
            'woo_sl_action' => 'deactivate',
            'licence_key' => $licence_data['key'],
            'product_unique_id' => 'PA-DEC',
            'domain' => PAC_DEC_NETWORK_SITE_URL
        );
        $request_uri = PAC_DEC_PRODUCT_URL . '?' . http_build_query($args, '', '&');
        $data = wp_remote_get($request_uri);

        if (is_wp_error($data) || $data['response']['code'] != 200) {
            return rest_ensure_response('There was a problem connecting to ' . PAC_DEC_PRODUCT_URL);
        }
        $response_block = json_decode($data['body']);
        if (!is_array($response_block) || count($response_block) < 1) {

            //save the license
            $licence_data['key'] = '';
            $licence_data['last_check'] = time();
            update_site_option('slt_dec_license', $licence_data);
            return rest_ensure_response('There was a problem connecting to ' . PAC_DEC_PRODUCT_URL);
        }
        //retrieve the last message within the $response_block
        $response_block = $response_block[count($response_block) - 1];

        if (isset($response_block->status)) {
            if ($response_block->status == 'success' && ($response_block->status_code == 's201' || $response_block->status_code == 'e002' || $response_block->status_code == 'e104')) {
                //save the license
                $licence_data['key'] = '';
                $licence_data['last_check'] = time();
                $licence_data['licence_status'] = '';
                $licence_data['licence_expire'] = '';

                update_site_option('slt_dec_license', $licence_data);
                return rest_ensure_response($response_block);
            } else {
                return rest_ensure_response('There was a problem deactivating the license: ' . $response_block->message);
            }
        } else {
            return rest_ensure_response('There was a problem with the data block received from ' . PAC_DEC_PRODUCT_URL);
        }

        return rest_ensure_response('There was a problem with the data block received from ' . PAC_DEC_PRODUCT_URL);
    }

    // Force Check license
    public function dec_force_license_check($req)
    {
         return rest_ensure_response([
             'status' => 'error',
             'message' => 'License checks are not included in this build.',
         ]);
    }

    // Activate Plugin
    public function dec_activate_plugin($req)
    {
        $plugin_file = sanitize_text_field($req['plugin_file']);

        // Validate against the known installed-plugin list rather than trusting
        // the path. This rejects traversal payloads (e.g. "../../..") that could
        // otherwise reach file_exists()/activate_plugin() outside the plugins dir.
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $installed_plugins = array_keys(get_plugins());
        if (!in_array($plugin_file, $installed_plugins, true)) {
            return new WP_Error('invalid_plugin', 'Unknown plugin.', ['status' => 400]);
        }

        if (file_exists(WP_PLUGIN_DIR . '/' . $plugin_file) && !is_plugin_active($plugin_file)) {
            $result = activate_plugin($plugin_file);
            if (is_wp_error($result)) {
                return new WP_Error('activation_failed', $result->get_error_message(), ['status' => 500]);
            }
            return rest_ensure_response(true);
        }else {
            return rest_ensure_response(false);
        }
    }

    // Premission Function
    public function dec_rest_route_permission()
    {
        // Capability MUST be checked at dispatch time so WordPress's REST cookie
        // + nonce authentication runs first. Never fall back to a constant that
        // was resolved on `init` from the cookie (before the nonce is verified),
        // otherwise a cross-site request carrying an admin's cookies but no
        // X-WP-Nonce would pass this check (CSRF). The dashboard JS sends the
        // wp_rest nonce with every request.
        return current_user_can('manage_options');
    }
}
new PAC_DEC_REST_ROUTE();