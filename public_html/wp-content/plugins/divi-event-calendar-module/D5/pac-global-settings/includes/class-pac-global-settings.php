<?php
if (!defined('ABSPATH')) {
    exit;
}
if (!class_exists('PAC_Global_Settings')):
    /**
     * One settings page shared by every Pee-Aye Creative plugin: the name and icon of
     * the "Pee-Aye Creative" admin menu, and which roles may use the AI Agent
     * Resources window in the Divi 5 builder. Saved once for the whole site.
     */
    class PAC_Global_Settings
    {
        public const OPTION = 'pac_global_settings';
        public const PAGE = 'pac-global-settings';
        public const PARENT = 'pee-aye-creative';

        /** @var string Admin page hook of the settings page. */
        private static $hook = '';

        /** @var string Icon the menu had before any custom icon was applied. */
        private static $default_icon = '';

        public static function init(): void
        {
            add_action('admin_init', [self::class, 'register_setting']);
            // After every PAC plugin has added its own submenu page; placed first in the submenu.
            add_action('admin_menu', [self::class, 'add_page'], 100);
            // After the plugins remove the duplicate default submenu (999).
            add_action('admin_menu', [self::class, 'brand_menu'], 1000);
            add_action('admin_head', [self::class, 'menu_icon_style']);
            add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
            add_filter('admin_body_class', [self::class, 'body_class']);

            require_once __DIR__.'/class-pac-global-settings-transfer.php';
            PAC_Global_Settings_Transfer::init();
        }

        /**
         * @return array{menu_name: string, menu_icon: int, ai_resources_roles: string[]}
         */
        public static function get(): array
        {
            $saved = get_option(self::OPTION, []);
            $saved = is_array($saved) ? $saved : [];

            return [
                'menu_name' => isset($saved['menu_name']) ? (string) $saved['menu_name'] : '',
                'menu_icon' => isset($saved['menu_icon']) ? absint($saved['menu_icon']) : 0,
                'ai_resources_roles' => isset($saved['ai_resources_roles']) && is_array($saved['ai_resources_roles'])
                    ? array_values(array_map('strval', $saved['ai_resources_roles']))
                    : ['administrator'],
            ];
        }

        /**
         * Whether the current user may see and use the AI Agent Resources window.
         * Only the roles ticked on the settings page (Administrator by default). A network
         * super admin counts as an Administrator.
         */
        public static function user_can_see_ai_resources(): bool
        {
            if (!is_user_logged_in()) {
                return false;
            }
            $allowed = self::get()['ai_resources_roles'];
            if (is_multisite() && is_super_admin() && in_array('administrator', $allowed, true)) {
                return true;
            }

            return (bool) array_intersect($allowed, (array) wp_get_current_user()->roles);
        }

        /**
         * Roles that can edit posts, the only ones that can open the Divi builder.
         *
         * @return array<string, string> Role key => role name.
         */
        public static function builder_roles(): array
        {
            $roles = [];
            foreach (wp_roles()->roles as $role => $details) {
                if (!empty($details['capabilities']['edit_posts'])) {
                    $roles[$role] = (string) $details['name'];
                }
            }

            return $roles;
        }

        public static function icon_url(int $attachment_id): string
        {
            if (!$attachment_id) {
                return '';
            }
            // SVG has no thumbnail size, so fall back to the file itself.
            $url = wp_get_attachment_image_url($attachment_id, 'thumbnail') ?: wp_get_attachment_url($attachment_id);

            return $url ? (string) $url : '';
        }

        public static function register_setting(): void
        {
            register_setting(self::PAGE, self::OPTION, [
                'type' => 'array',
                'sanitize_callback' => [self::class, 'sanitize'],
                'default' => [],
            ]);
        }

        /**
         * @param mixed $input
         *
         * @return array{menu_name: string, menu_icon: int, ai_resources_roles: string[]}
         */
        public static function sanitize($input): array
        {
            $input = is_array($input) ? $input : [];

            $name = isset($input['menu_name']) ? sanitize_text_field((string) $input['menu_name']) : '';
            $icon = isset($input['menu_icon']) ? absint($input['menu_icon']) : 0;
            // Any image in the Media Library, SVG included (wp_attachment_is_image() rejects SVG).
            if ($icon && 0 !== strpos((string) get_post_mime_type($icon), 'image/')) {
                $icon = 0;
            }

            $roles = isset($input['ai_resources_roles']) ? array_map('sanitize_key', (array) $input['ai_resources_roles']) : [];
            $roles = array_intersect($roles, array_keys(self::builder_roles()));

            return [
                'menu_name' => mb_substr($name, 0, 40),
                'menu_icon' => $icon,
                'ai_resources_roles' => array_values(array_unique($roles)),
            ];
        }

        public static function add_page(): void
        {
            self::$hook = (string) add_submenu_page(
                self::PARENT,
                __('Global Settings', 'pac-global-settings'),
                __('Global Settings', 'pac-global-settings'),
                'manage_options',
                self::PAGE,
                [self::class, 'render_page'],
                0
            );
        }

        /**
         * Applies the saved name and icon to the "Pee-Aye Creative" top-level menu, which
         * whichever PAC plugin loads first creates.
         */
        public static function brand_menu(): void
        {
            global $menu;
            if (!is_array($menu)) {
                return;
            }
            $settings = self::get();
            $icon_url = self::icon_url($settings['menu_icon']);

            foreach ($menu as $position => $item) {
                if (!isset($item[2]) || self::PARENT !== $item[2]) {
                    continue;
                }
                self::$default_icon = isset($item[6]) ? (string) $item[6] : '';
                if ('' !== $settings['menu_name']) {
                    $menu[$position][0] = esc_html($settings['menu_name']); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress has no other way to rename or re-icon a top-level menu another PAC plugin created.
                    $menu[$position][3] = esc_html($settings['menu_name']); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress has no other way to rename or re-icon a top-level menu another PAC plugin created.
                }
                if ($icon_url) {
                    $menu[$position][6] = esc_url_raw($icon_url); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress has no other way to rename or re-icon a top-level menu another PAC plugin created.
                }
                break;
            }
        }

        // A custom icon can be any size; keep it to the 20px the admin menu expects.
        public static function menu_icon_style(): void
        {
            if ('' === self::icon_url(self::get()['menu_icon'])) {
                return;
            }
            echo '<style>#adminmenu #toplevel_page_pee-aye-creative .wp-menu-image img{width:20px;height:20px;padding-top:7px;object-fit:contain;}</style>';
        }

        // Changes whenever the file changes, so browsers never keep an old copy.
        private static function asset_version(string $file): string
        {
            $mtime = @filemtime(PAC_GLOBAL_SETTINGS_DIR.'/assets/'.$file);

            return PAC_GLOBAL_SETTINGS_VERSION.($mtime ? '.'.$mtime : '');
        }

        public static function enqueue(string $hook): void
        {
            if ('' === self::$hook || $hook !== self::$hook) {
                return;
            }
            wp_enqueue_media();
            $loader = PAC_GLOBAL_SETTINGS_DIR.'/pac-global-settings.php';
            // Same font the Pee-Aye Creative plugin dashboards use.
            wp_enqueue_style('pac-global-settings-font', 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap', [], null);
            wp_enqueue_style('pac-global-settings', plugins_url('assets/global-settings.css', $loader), ['pac-global-settings-font'], self::asset_version('global-settings.css'));
            wp_enqueue_script(
                'pac-global-settings',
                plugins_url('assets/global-settings.js', $loader),
                ['jquery'],
                self::asset_version('global-settings.js'),
                true
            );
            wp_localize_script('pac-global-settings', 'pacGlobalSettings', [
                'chooseTitle' => __('Choose Menu Icon', 'pac-global-settings'),
                'chooseButton' => __('Use This Icon', 'pac-global-settings'),
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce(PAC_Global_Settings_Transfer::NONCE),
                'i18n' => [
                    'working' => __('Working…', 'pac-global-settings'),
                    'downloaded' => __('File downloaded.', 'pac-global-settings'),
                    'copied' => __('Settings copied. Paste them in Import Settings on the other site.', 'pac-global-settings'),
                    'copyManual' => __('Copy the text below (Ctrl+C or Cmd+C), then paste it on the other site.', 'pac-global-settings'),
                    'failed' => __('Something went wrong. Reload the page and try again.', 'pac-global-settings'),
                    'readFailed' => __('This file could not be read.', 'pac-global-settings'),
                    'ready' => __('Will be imported', 'pac-global-settings'),
                    'notInstalled' => __('Skipped: this plugin is not active on this site', 'pac-global-settings'),
                    'nothing' => __('Nothing to import', 'pac-global-settings'),
                    'notInFile' => __('Not in the file', 'pac-global-settings'),
                    /* translators: 1: version in the file, 2: version on this site. */
                    'versions' => __('File from version %1$s, this site has %2$s', 'pac-global-settings'),
                    /* translators: 1: site address, 2: date. */
                    'fileFrom' => __('Exported from %1$s on %2$s.', 'pac-global-settings'),
                    'noneReady' => __('None of the plugins in this file are active on this site, so there is nothing to import.', 'pac-global-settings'),
                ],
            ]);
        }

        // Marks the page so other plugins' notices can be hidden, as on the PAC plugin dashboards.
        /**
         * Button icons, the same ones the Pee-Aye Creative plugin dashboards use (shared plugin UI:
         * DownloadIcon, CopyIcon, CheckmarkIcon, UploadIcon).
         */
        private static function icon(string $name): string
        {
            $icons = [
                'download' => '<svg width="22" height="22" viewBox="0 0 26 26" fill="none" aria-hidden="true" focusable="false"><path d="M20.6611 11.7979C20.8868 11.8008 21.1021 11.8922 21.2617 12.0518C21.4213 12.2113 21.5127 12.4267 21.5156 12.6523V17.208C21.5156 18.0386 21.1859 18.8355 20.5986 19.4229C20.0113 20.0102 19.2143 20.3407 18.3838 20.3408H8.13184C7.30126 20.3407 6.5043 20.0102 5.91699 19.4229C5.32976 18.8355 5 18.0386 5 17.208V12.6523C5 12.4258 5.0898 12.2081 5.25 12.0479C5.4102 11.8876 5.62793 11.7979 5.85449 11.7979C6.08005 11.8009 6.29557 11.8922 6.45508 12.0518C6.6145 12.2113 6.70604 12.4268 6.70898 12.6523V17.208C6.70898 17.5856 6.85897 17.9478 7.12598 18.2148C7.39286 18.4816 7.75448 18.6317 8.13184 18.6318H18.3838C18.7611 18.6317 19.1228 18.4816 19.3896 18.2148C19.6567 17.9478 19.8066 17.5856 19.8066 17.208V12.6523C19.8066 12.4258 19.8974 12.2081 20.0576 12.0479C20.2177 11.8879 20.4348 11.7979 20.6611 11.7979ZM13.2559 5C13.4824 5.00004 13.6992 5.09081 13.8594 5.25098C14.0195 5.41115 14.1103 5.62798 14.1104 5.85449V12.9395L15.5 11.5498C15.5788 11.47 15.6728 11.4063 15.7764 11.3633C15.88 11.3203 15.9914 11.2983 16.1035 11.2988C16.2156 11.2983 16.3271 11.3203 16.4307 11.3633C16.5343 11.4063 16.6282 11.47 16.707 11.5498C16.7913 11.6295 16.8584 11.7255 16.9043 11.832C16.9502 11.9386 16.9745 12.0539 16.9746 12.1699C16.9746 12.2861 16.9503 12.4021 16.9043 12.5088C16.8583 12.6153 16.7913 12.7113 16.707 12.791L13.8594 15.6387C13.7804 15.7159 13.6876 15.7781 13.5859 15.8213H13.4717C13.4002 15.8321 13.3274 15.8322 13.2559 15.8213C13.1424 15.8216 13.0298 15.7982 12.9258 15.7529C12.8242 15.7097 12.7313 15.6475 12.6523 15.5703L9.80469 12.7227C9.64472 12.5625 9.55469 12.3455 9.55469 12.1191C9.55469 11.8928 9.64472 11.6758 9.80469 11.5156C9.88322 11.435 9.97738 11.3709 10.0811 11.3271C10.1846 11.2835 10.2958 11.2607 10.4082 11.2607C10.5206 11.2607 10.6318 11.2835 10.7354 11.3271C10.839 11.3709 10.9332 11.435 11.0117 11.5156L12.4014 12.9053V5.85449C12.4014 5.62813 12.4914 5.41112 12.6514 5.25098C12.8116 5.09077 13.0293 5 13.2559 5Z" fill="currentColor"/></svg>',
                'copy' => '<svg width="22" height="22" viewBox="0 0 27 26" fill="none" aria-hidden="true" focusable="false"><path d="M19.4625 7.68154H16.9863V6.41531C16.9863 5.94515 16.7834 5.49425 16.4222 5.1618C16.061 4.82935 15.5711 4.64258 15.0604 4.64258H8.45718C7.94639 4.64258 7.45652 4.82935 7.09534 5.1618C6.73416 5.49425 6.53125 5.94515 6.53125 6.41531V16.5452C6.53125 17.0153 6.73416 17.4662 7.09534 17.7987C7.45652 18.1311 7.94639 18.3179 8.45718 18.3179H10.9334V19.5841C10.9334 20.0543 11.1363 20.5052 11.4975 20.8376C11.8586 21.1701 12.3485 21.3569 12.8593 21.3569H19.4625C19.9733 21.3569 20.4631 21.1701 20.8243 20.8376C21.1855 20.5052 21.3884 20.0543 21.3884 19.5841V9.45427C21.3884 8.98411 21.1855 8.53321 20.8243 8.20076C20.4631 7.86831 19.9733 7.68154 19.4625 7.68154ZM8.45718 16.7984C8.38421 16.7984 8.31423 16.7717 8.26263 16.7242C8.21103 16.6768 8.18204 16.6123 8.18204 16.5452V6.41531C8.18204 6.34814 8.21103 6.28373 8.26263 6.23623C8.31423 6.18874 8.38421 6.16206 8.45718 6.16206H15.0604C15.1333 6.16206 15.2033 6.18874 15.2549 6.23623C15.3065 6.28373 15.3355 6.34814 15.3355 6.41531V7.68154H12.8593C12.3485 7.68154 11.8586 7.86831 11.4975 8.20076C11.1363 8.53321 10.9334 8.98411 10.9334 9.45427V16.7984H8.45718ZM19.7376 19.5841C19.7376 19.6513 19.7086 19.7157 19.657 19.7632C19.6054 19.8107 19.5354 19.8374 19.4625 19.8374H12.8593C12.7863 19.8374 12.7163 19.8107 12.6647 19.7632C12.6131 19.7157 12.5842 19.6513 12.5842 19.5841V9.45427C12.5842 9.3871 12.6131 9.32269 12.6647 9.27519C12.7163 9.2277 12.7863 9.20102 12.8593 9.20102H19.4625C19.5354 9.20102 19.6054 9.2277 19.657 9.27519C19.7086 9.32269 19.7376 9.3871 19.7376 9.45427V19.5841Z" fill="currentColor"/></svg>',
                'check' => '<svg width="22" height="22" viewBox="0 0 26 26" fill="none" aria-hidden="true" focusable="false"><path d="M11.3472 16.9469C11.1625 16.9467 10.9855 16.8732 10.855 16.7426L7.66073 13.5484C7.59502 13.4844 7.54279 13.4078 7.50714 13.3233C7.47148 13.2387 7.45312 13.1479 7.45312 13.0562C7.45312 12.9645 7.47148 12.8737 7.50714 12.7891C7.54279 12.7046 7.59502 12.6281 7.66073 12.564C7.79131 12.4336 7.96834 12.3602 8.1529 12.3602C8.33745 12.3602 8.51443 12.4336 8.64501 12.564L11.3472 15.2661L17.355 9.25827C17.4856 9.12785 17.6626 9.05469 17.8472 9.05469C18.0317 9.05469 18.2087 9.12785 18.3393 9.25827C18.4697 9.38885 18.543 9.56588 18.543 9.75044C18.543 9.93499 18.4697 10.112 18.3393 10.2426L11.8393 16.7426C11.7088 16.8732 11.5318 16.9467 11.3472 16.9469Z" fill="currentColor"/></svg>',
                'upload' => '<svg width="22" height="22" viewBox="0 0 27 26" fill="none" aria-hidden="true" focusable="false"><path d="M21.6221 11.7972C21.8477 11.8002 22.0631 11.8916 22.2227 12.0511C22.3822 12.2107 22.4736 12.4261 22.4766 12.6517V17.2074C22.4766 18.038 22.1468 18.8348 21.5596 19.4222C20.9723 20.0095 20.1753 20.3401 19.3447 20.3402H9.09277C8.2622 20.3401 7.46524 20.0095 6.87793 19.4222C6.2907 18.8348 5.96094 18.038 5.96094 17.2074V12.6517C5.96094 12.4251 6.05073 12.2074 6.21094 12.0472C6.37114 11.887 6.58887 11.7972 6.81543 11.7972C7.04099 11.8002 7.2565 11.8916 7.41602 12.0511C7.57544 12.2107 7.66697 12.4262 7.66992 12.6517V17.2074C7.66992 17.585 7.81991 17.9472 8.08691 18.2142C8.3538 18.481 8.71542 18.6311 9.09277 18.6312H19.3447C19.7221 18.6311 20.0837 18.481 20.3506 18.2142C20.6176 17.9472 20.7676 17.585 20.7676 17.2074V12.6517C20.7676 12.4251 20.8584 12.2074 21.0186 12.0472C21.1787 11.8872 21.3957 11.7973 21.6221 11.7972ZM14.4326 5.00815H14.5469C14.6485 5.05137 14.7413 5.11357 14.8203 5.19077L17.668 8.03843C17.7522 8.11812 17.8193 8.21417 17.8652 8.32065C17.9112 8.42739 17.9355 8.5433 17.9355 8.65952C17.9355 8.77558 17.9111 8.89082 17.8652 8.99741C17.8193 9.1039 17.7522 9.19994 17.668 9.27964C17.5891 9.35944 17.4952 9.42313 17.3916 9.46616C17.288 9.50915 17.1766 9.5311 17.0645 9.53061C16.9523 9.53114 16.8409 9.50912 16.7373 9.46616C16.6337 9.42315 16.5398 9.35944 16.4609 9.27964L15.0713 7.88999V14.9749C15.0713 15.2015 14.9805 15.4183 14.8203 15.5785C14.6601 15.7386 14.4433 15.8294 14.2168 15.8294C13.9902 15.8294 13.7725 15.7387 13.6123 15.5785C13.4523 15.4183 13.3623 15.2013 13.3623 14.9749V7.92417L11.9727 9.31382C11.8941 9.39441 11.8 9.45856 11.6963 9.50229C11.5927 9.54594 11.4815 9.5687 11.3691 9.5687C11.2567 9.5687 11.1456 9.54593 11.042 9.50229C10.9383 9.45856 10.8442 9.39441 10.7656 9.31382C10.6057 9.15364 10.5156 8.93667 10.5156 8.7103C10.5156 8.48393 10.6057 8.26695 10.7656 8.10679L13.6133 5.25913C13.6922 5.18198 13.7851 5.11971 13.8867 5.07651C13.9908 5.03122 14.1033 5.0078 14.2168 5.00815C14.2883 4.99727 14.3611 4.9973 14.4326 5.00815Z" fill="currentColor"/></svg>',
            ];

            return isset($icons[$name]) ? '<span class="pac-gs-button-icon">'.$icons[$name].'</span>' : '';
        }

        public static function body_class(string $classes): string
        {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            if ('' !== self::$hook && $screen && self::$hook === $screen->id) {
                $classes .= ' pac-gs-page';
            }

            return $classes;
        }

        public static function render_page(): void
        {
            if (!current_user_can('manage_options')) {
                return;
            }
            $settings = self::get();
            $field = self::OPTION;
            $icon_url = self::icon_url($settings['menu_icon']);
            $preview = $icon_url ?: self::$default_icon;
            // Only picks which tab shows first; nothing is changed by it.
            $tab = isset($_GET['tab']) && 'export-import' === sanitize_key(wp_unslash($_GET['tab'])) ? 'export-import' : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            // Same icons as the Divi Assistant side menu (Overview, Export/Import Helper).
            $tabs = [
                'settings' => [
                    __('Global Settings', 'pac-global-settings'),
                    remove_query_arg('tab'),
                    '<svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true" focusable="false"><path d="M21.8248 11.9469L15.3406 6.84303C14.9568 6.54577 14.4849 6.385 13.9995 6.38619C13.5135 6.37612 13.0392 6.53595 12.6584 6.83812L6.17424 11.9469C6.02135 12.0686 5.92268 12.2458 5.89969 12.4399C5.87669 12.634 5.93122 12.8293 6.05143 12.9834C6.12128 13.0701 6.20952 13.1402 6.30976 13.1886C6.41001 13.237 6.51976 13.2626 6.63108 13.2634C6.79633 13.2616 6.95657 13.2065 7.08792 13.1062L7.99178 12.3939V19.836C7.99178 20.292 8.17292 20.7293 8.49535 21.0517C8.81778 21.3742 9.25509 21.5553 9.71108 21.5553H18.5532C18.779 21.5553 19.0025 21.5108 19.2111 21.4244C19.4197 21.338 19.6093 21.2114 19.7689 21.0517C19.9286 20.8921 20.0552 20.7026 20.1416 20.494C20.228 20.2854 20.2725 20.0618 20.2725 19.836V12.6051L20.9111 13.0964C21.0648 13.2175 21.2604 13.2727 21.4548 13.2496C21.551 13.2382 21.6441 13.208 21.7286 13.1606C21.8132 13.1132 21.8876 13.0497 21.9476 12.9736C22.0076 12.8974 22.052 12.8102 22.0783 12.717C22.1046 12.6237 22.1122 12.5261 22.1008 12.4299C22.0894 12.3336 22.0592 12.2406 22.0118 12.156C21.9644 12.0715 21.9009 11.9971 21.8248 11.9371V11.9469ZM18.7988 19.836C18.7975 19.9008 18.7713 19.9625 18.7255 20.0083C18.6797 20.0541 18.6179 20.0804 18.5532 20.0816H9.71108C9.64633 20.0804 9.58459 20.0541 9.5388 20.0083C9.493 19.9625 9.46672 19.9008 9.46547 19.836V11.2395L13.582 7.99251C13.7011 7.90044 13.849 7.85347 13.9995 7.85988C14.1529 7.85949 14.3025 7.90763 14.4269 7.99742L18.7988 11.436V19.836Z"/></svg>',
                ],
                'export-import' => [
                    __('Export / Import', 'pac-global-settings'),
                    add_query_arg('tab', 'export-import'),
                    '<svg width="28" height="28" viewBox="0 0 28 27" aria-hidden="true" focusable="false"><path d="M10.3936 8.12598C10.5953 8.04675 10.8198 8.04676 11.0215 8.12598C11.1166 8.16213 11.2022 8.21885 11.2725 8.29199L13.832 10.8203C13.9039 10.8944 13.9604 10.9823 13.998 11.0781C14.0356 11.1739 14.0532 11.2762 14.0508 11.3789C14.0483 11.4817 14.0255 11.5828 13.9834 11.6768C13.9413 11.7707 13.881 11.8561 13.8057 11.9268C13.6564 12.0725 13.4555 12.1547 13.2461 12.1553C13.0397 12.1543 12.8417 12.072 12.6963 11.9268L11.4824 10.7217V19.2266C11.4824 19.433 11.3991 19.6313 11.252 19.7773C11.1048 19.9232 10.9053 20.0048 10.6973 20.0049C10.4891 20.0049 10.2888 19.9234 10.1416 19.7773C9.99447 19.6313 9.91217 19.433 9.91211 19.2266V10.7217L8.69238 11.9268C8.54456 12.0711 8.34515 12.1523 8.1377 12.1523C7.93021 12.1523 7.7308 12.0712 7.58301 11.9268C7.43938 11.7779 7.35938 11.5791 7.35938 11.373C7.35947 11.1671 7.43947 10.969 7.58301 10.8203L10.1426 8.29199C10.2128 8.21884 10.2985 8.16214 10.3936 8.12598ZM18.457 7.93359C18.6652 7.93359 18.8655 8.01606 19.0127 8.16211C19.1596 8.30802 19.2421 8.50566 19.2422 8.71191V17.2168L20.4414 16.0127C20.5884 15.8662 20.7877 15.7828 20.9961 15.7822C21.2046 15.7817 21.4049 15.8639 21.5527 16.0098C21.7005 16.1556 21.7846 16.3538 21.7852 16.5605C21.7856 16.7675 21.7028 16.9666 21.5557 17.1133H21.5713L19.0127 19.6465C18.9434 19.7208 18.8566 19.7777 18.7607 19.8125C18.7293 19.8275 18.6956 19.8381 18.6611 19.8438C18.5952 19.8646 18.5262 19.8752 18.457 19.875C18.3551 19.8747 18.2542 19.8545 18.1602 19.8154C18.0658 19.7762 17.9801 19.7187 17.9082 19.6465L15.3545 17.1133C15.2816 17.0407 15.2239 16.9541 15.1846 16.8594C15.1453 16.7646 15.1248 16.663 15.125 16.5605C15.1256 16.3538 15.2088 16.1556 15.3564 16.0098C15.5042 15.8638 15.7046 15.7818 15.9131 15.7822C16.0163 15.7825 16.1186 15.8034 16.2139 15.8428C16.3092 15.8822 16.3959 15.9401 16.4688 16.0127L17.6729 17.2168V8.71191C17.673 8.50564 17.7554 8.30803 17.9023 8.16211C18.0495 8.01616 18.249 7.93371 18.457 7.93359Z"/></svg>',
                ],
            ];
            ?>
            <hr class="wp-header-end">
            <div class="pac-gs">
                <div class="pac-gs-frame">
                    <div class="pac-gs-header">
                        <div class="pac-gs-header-left">
                            <span class="pac-gs-header-logo">
                                <img src="<?php echo esc_url($icon_url ?: plugins_url('assets/pac-logo.png', PAC_GLOBAL_SETTINGS_DIR.'/pac-global-settings.php')); ?>" alt="">
                            </span>
                            <h1 class="pac-gs-title"><?php esc_html_e('Global Settings', 'pac-global-settings'); ?></h1>
                        </div>
                        <span class="pac-gs-badge-wrap">
                            <span class="pac-gs-badge" tabindex="0" aria-describedby="pac-gs-badge-tip"><?php esc_html_e('Shared By All Pee-Aye Creative Plugins', 'pac-global-settings'); ?></span>
                            <span class="pac-gs-tooltip" id="pac-gs-badge-tip" role="tooltip">
                                <?php esc_html_e('These settings are shared by all Pee-Aye Creative plugins on this site. Changing them here changes them for every installed Pee-Aye Creative plugin.', 'pac-global-settings'); ?>
                            </span>
                        </span>
                    </div>
                    <div class="pac-gs-inner">
                    <div class="pac-gs-sidebar">
                        <div class="pac-gs-tabs" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e('Global Settings sections', 'pac-global-settings'); ?>">
                            <?php foreach ($tabs as $key => [$label, $url, $icon]): ?>
                                <a href="<?php echo esc_url($url); ?>" id="pac-gs-tab-<?php echo esc_attr($key); ?>" class="pac-gs-tab<?php echo $key === $tab ? ' is-active' : ''; ?>"
                                    role="tab" data-tab="<?php echo esc_attr($key); ?>" aria-controls="pac-gs-panel-<?php echo esc_attr($key); ?>"
                                    aria-selected="<?php echo $key === $tab ? 'true' : 'false'; ?>" tabindex="<?php echo $key === $tab ? '0' : '-1'; ?>">
                                    <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file. ?>
                                    <span class="pac-gs-tab-title"><?php echo esc_html($label); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="pac-gs-main">
                    <form class="pac-gs-body pac-gs-panel" id="pac-gs-panel-settings" role="tabpanel" aria-labelledby="pac-gs-tab-settings" method="post" action="options.php"<?php echo 'settings' === $tab ? '' : ' hidden'; ?>>
                        <?php settings_fields(self::PAGE); ?>
                        <div class="pac-gs-actions">
                            <button type="submit" name="submit" id="submit" class="pac-gs-save">
                                <span class="pac-gs-save-icon"><svg width="22" height="22" viewBox="0 0 26 26" fill="none" aria-hidden="true" focusable="false"><g clip-path="url(#pac-gs-save-clip)"><path d="M19.2292 8.65872L16.3536 5.78314C16.2194 5.64895 16.0373 5.57227 15.8456 5.57227H8.17742C7.25244 5.57227 6.5 6.32471 6.5 7.24968V18.752C6.5 19.677 7.25244 20.4294 8.17742 20.4294H17.7627C18.6876 20.4294 19.4401 19.677 19.4401 18.752V9.16674C19.4401 8.97503 19.3634 8.79291 19.2292 8.65872ZM11.2926 7.01005H14.6475V9.40637H11.2926V7.01005ZM14.6475 18.9916H11.2926V14.6783H14.6475V18.9916ZM18.0023 18.752C18.0023 18.8814 17.8921 18.9916 17.7627 18.9916H16.0852V13.9594C16.0852 13.5616 15.7641 13.2405 15.3664 13.2405H10.5737C10.1759 13.2405 9.85484 13.5616 9.85484 13.9594V18.9916H8.17742C8.04802 18.9916 7.93779 18.8814 7.93779 18.752V7.24968C7.93779 7.12028 8.04802 7.01005 8.17742 7.01005H9.85484V10.1253C9.85484 10.523 10.1759 10.8442 10.5737 10.8442H15.3664C15.7641 10.8442 16.0852 10.523 16.0852 10.1253V7.54683L18.0023 9.46388V18.752Z" fill="currentColor"/></g><defs><clipPath id="pac-gs-save-clip"><rect width="12.9401" height="14.8571" fill="white" transform="translate(6.5 5.57227)"/></clipPath></defs></svg></span>
                                <span class="pac-gs-save-text"><?php esc_html_e('Save Changes', 'pac-global-settings'); ?></span>
                            </button>
                        </div>
                        <div class="pac-gs-card">
                            <h2 class="pac-gs-card-title"><?php esc_html_e('Admin Menu', 'pac-global-settings'); ?></h2>
                            <p class="pac-gs-card-description"><?php esc_html_e('Change the name and icon of the Pee-Aye Creative menu in the WordPress dashboard.', 'pac-global-settings'); ?></p>
                            <div class="pac-gs-setting">
                                <label class="pac-gs-setting-title" for="pac-global-settings-menu-name"><?php esc_html_e('Menu Name', 'pac-global-settings'); ?></label>
                                <p class="pac-gs-setting-description"><?php esc_html_e('Leave empty to use "Pee-Aye Creative".', 'pac-global-settings'); ?></p>
                                <input type="text" id="pac-global-settings-menu-name" maxlength="40"
                                    name="<?php echo esc_attr($field); ?>[menu_name]"
                                    value="<?php echo esc_attr($settings['menu_name']); ?>"
                                    placeholder="<?php esc_attr_e('Pee-Aye Creative', 'pac-global-settings'); ?>">
                            </div>
                            <div class="pac-gs-setting">
                                <span class="pac-gs-setting-title"><?php esc_html_e('Menu Icon', 'pac-global-settings'); ?></span>
                                <p class="pac-gs-setting-description"><?php esc_html_e('Pick an image from the Media Library. A square image works best; it is shown at 20 × 20 pixels.', 'pac-global-settings'); ?></p>
                                <div class="pac-gs-field pac-global-settings-icon" data-default="<?php echo esc_url(self::$default_icon); ?>">
                                    <span class="pac-gs-icon-preview">
                                        <img src="<?php echo esc_url($preview); ?>" alt=""<?php echo $preview ? '' : ' style="display:none;"'; ?>>
                                    </span>
                                    <input type="hidden" name="<?php echo esc_attr($field); ?>[menu_icon]" value="<?php echo esc_attr((string) $settings['menu_icon']); ?>">
                                    <button type="button" class="pac-gs-button pac-global-settings-icon-choose"><?php esc_html_e('Choose Icon', 'pac-global-settings'); ?></button>
                                    <button type="button" class="pac-gs-link pac-global-settings-icon-reset"><?php esc_html_e('Use Default Icon', 'pac-global-settings'); ?></button>
                                </div>
                            </div>
                        </div>
                        <div class="pac-gs-card">
                            <h2 class="pac-gs-card-title"><?php esc_html_e('Divi AI Agent Resources', 'pac-global-settings'); ?></h2>
                            <p class="pac-gs-card-description"><?php esc_html_e('Choose which user roles see the AI Agent Resources icon in the Divi 5 Visual Builder and can install Pee-Aye Creative Rules and Commands. Untick every role to hide it from everyone.', 'pac-global-settings'); ?></p>
                            <fieldset class="pac-gs-roles">
                                <legend class="screen-reader-text"><?php esc_html_e('Who Can Use AI Agent Resources', 'pac-global-settings'); ?></legend>
                                <?php foreach (self::builder_roles() as $role => $label): ?>
                                    <label class="pac-gs-role">
                                        <input type="checkbox"
                                            name="<?php echo esc_attr($field); ?>[ai_resources_roles][]"
                                            value="<?php echo esc_attr($role); ?>"
                                            <?php checked(in_array($role, $settings['ai_resources_roles'], true)); ?>>
                                        <span><?php echo esc_html(translate_user_role($label)); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        </div>
                    </form>
                    <?php self::render_transfer('export-import' === $tab); ?>
                    </div>
                    </div>
                </div>
            </div>
            <?php
        }

        /**
         * Export / Import tab. Outside the settings form, because it never posts to it.
         */
        private static function render_transfer(bool $active): void
        {
            $parts = PAC_Global_Settings_Transfer::parts();
            $nothing = array_filter($parts, function ($part) {
                return !$part['has_settings'];
            });
            ?>
            <div class="pac-gs-body pac-gs-panel pac-gs-transfer" id="pac-gs-panel-export-import" role="tabpanel" aria-labelledby="pac-gs-tab-export-import"<?php echo $active ? '' : ' hidden'; ?>>
                <div class="pac-gs-card pac-gs-export">
                    <h2 class="pac-gs-card-title"><?php esc_html_e('Export Settings', 'pac-global-settings'); ?></h2>
                    <p class="pac-gs-card-description"><?php esc_html_e('Save the settings of every Pee-Aye Creative plugin on this site in one file, or copy them, then import them on another site in Import Settings.', 'pac-global-settings'); ?></p>
                    <div class="pac-gs-setting">
                        <span class="pac-gs-setting-title"><?php esc_html_e('Plugins', 'pac-global-settings'); ?></span>
                        <fieldset class="pac-gs-roles pac-gs-export-parts">
                            <legend class="screen-reader-text"><?php esc_html_e('Plugins to export', 'pac-global-settings'); ?></legend>
                            <?php foreach ($parts as $id => $part): ?>
                                <?php if ($part['has_settings']): ?>
                                    <label class="pac-gs-role">
                                        <input type="checkbox" value="<?php echo esc_attr($id); ?>" checked>
                                        <span><?php echo esc_html($part['label']); ?></span>
                                    </label>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </fieldset>
                        <?php if ($nothing): ?>
                            <p class="pac-gs-setting-description pac-gs-nothing">
                                <?php
                                echo esc_html(sprintf(
                                    /* translators: %s: list of plugin names. */
                                    __('Nothing to export from %s. Settings for these plugins are saved in the modules and Divi presets.', 'pac-global-settings'),
                                    implode(', ', wp_list_pluck($nothing, 'label'))
                                ));
                                ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="pac-gs-setting">
                        <label class="pac-gs-setting-title" for="pac-gs-export-name"><?php esc_html_e('Export File Name', 'pac-global-settings'); ?></label>
                        <input type="text" id="pac-gs-export-name" class="pac-gs-export-name" maxlength="100"
                            value="<?php esc_attr_e('Pee-Aye Creative Settings', 'pac-global-settings'); ?>">
                    </div>
                    <div class="pac-gs-setting">
                        <label class="pac-gs-setting-title" for="pac-gs-export-password"><?php esc_html_e('File Password (Optional)', 'pac-global-settings'); ?></label>
                        <p class="pac-gs-setting-description"><?php esc_html_e('Passwords and secret keys (like an SMTP password) are only included when you set a file password; they are then locked inside the file and you need the same password to import them. Without a file password they are left out of the file and the copied settings, and you enter them again on the other site.', 'pac-global-settings'); ?></p>
                        <input type="password" id="pac-gs-export-password" class="pac-gs-password" autocomplete="new-password">
                    </div>
                    <div class="pac-gs-setting pac-gs-field">
                        <button type="button" class="pac-gs-button pac-gs-export-download"><?php echo self::icon('download'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from icon(). ?><span><?php esc_html_e('Download File', 'pac-global-settings'); ?></span></button>
                        <button type="button" class="pac-gs-button pac-gs-export-copy"><?php echo self::icon('copy'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from icon(). ?><span><?php esc_html_e('Copy Settings', 'pac-global-settings'); ?></span></button>
                        <span class="pac-gs-status pac-gs-export-status" role="status"></span>
                    </div>
                    <textarea class="pac-gs-textarea pac-gs-export-text" readonly hidden aria-label="<?php esc_attr_e('Exported settings', 'pac-global-settings'); ?>"></textarea>
                </div>

                <div class="pac-gs-card pac-gs-import">
                    <h2 class="pac-gs-card-title"><?php esc_html_e('Import Settings', 'pac-global-settings'); ?></h2>
                    <p class="pac-gs-card-description"><?php esc_html_e('Importing a settings file will overwrite the current settings of the plugins you choose below. This action cannot be undone, so make sure the file and selected plugins are correct before proceeding. Only plugins active on this site are imported.', 'pac-global-settings'); ?></p>
                    <div class="pac-gs-setting">
                        <label class="pac-gs-role">
                            <input type="checkbox" id="pac-gs-import-understand" class="pac-gs-import-understand">
                            <span><?php esc_html_e('I Understand', 'pac-global-settings'); ?></span>
                        </label>
                    </div>
                    <div class="pac-gs-import-steps" hidden>
                    <div class="pac-gs-setting">
                        <label class="pac-gs-setting-title" for="pac-gs-import-file"><?php esc_html_e('Settings File', 'pac-global-settings'); ?></label>
                        <input type="file" id="pac-gs-import-file" class="pac-gs-import-file" accept=".json,application/json">
                    </div>
                    <div class="pac-gs-setting">
                        <label class="pac-gs-setting-title" for="pac-gs-import-text"><?php esc_html_e('Or Paste Settings', 'pac-global-settings'); ?></label>
                        <textarea id="pac-gs-import-text" class="pac-gs-textarea pac-gs-import-text" rows="4"></textarea>
                    </div>
                    <div class="pac-gs-setting pac-gs-field">
                        <button type="button" class="pac-gs-button pac-gs-import-check"><?php echo self::icon('check'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from icon(). ?><span><?php esc_html_e('Check Settings', 'pac-global-settings'); ?></span></button>
                        <span class="pac-gs-status pac-gs-import-status" role="status"></span>
                    </div>
                    <div class="pac-gs-setting pac-gs-import-preview" hidden>
                        <span class="pac-gs-setting-title"><?php esc_html_e('What Will Be Imported', 'pac-global-settings'); ?></span>
                        <p class="pac-gs-setting-description pac-gs-import-source"></p>
                        <ul class="pac-gs-import-rows"></ul>
                        <div class="pac-gs-import-locked" hidden>
                            <label class="pac-gs-setting-title" for="pac-gs-import-password"><?php esc_html_e('File Password', 'pac-global-settings'); ?></label>
                            <p class="pac-gs-setting-description"><?php esc_html_e('This file has passwords and secret keys locked with a file password. Enter it to import them too, or leave it empty to skip them.', 'pac-global-settings'); ?></p>
                            <input type="password" id="pac-gs-import-password" class="pac-gs-password" autocomplete="off">
                        </div>
                        <div class="pac-gs-field pac-gs-import-actions">
                            <button type="button" class="pac-gs-save pac-gs-import-run"><span class="pac-gs-save-icon"><?php echo self::icon('upload'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from icon(). ?></span><span class="pac-gs-save-text"><?php esc_html_e('Import Settings', 'pac-global-settings'); ?></span></button>
                        </div>
                    </div>
                    <ul class="pac-gs-import-results" hidden></ul>
                    </div>
                </div>
            </div>
            <?php
        }
    }
endif;
