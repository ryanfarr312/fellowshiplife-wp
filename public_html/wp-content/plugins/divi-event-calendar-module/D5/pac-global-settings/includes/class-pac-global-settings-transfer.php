<?php
if (!defined('ABSPATH')) {
    exit;
}
if (!class_exists('PAC_Global_Settings_Transfer')):
    /**
     * Export / Import of the settings of every Pee-Aye Creative plugin on the site in one file
     * (or as text to copy and paste). Each plugin adds its own part through the
     * "pac_global_settings_transfer_parts" filter, so this file never needs to know a plugin:
     *
     *     add_filter('pac_global_settings_transfer_parts', function ($parts) {
     *         $parts['my-plugin-slug'] = [
     *             'label'   => 'My Plugin',
     *             'version' => MY_PLUGIN_VERSION,
     *             'export'  => fn() => [...],                 // array of settings
     *             'import'  => fn(array $data) => [...],      // see normalize_result()
     *             'secrets' => ['option.key' => 'SMTP password'], // left out, or locked with the file password
     *         ];
     *         return $parts;
     *     });
     *
     * A plugin with nothing to export registers 'has_settings' => false only.
     * On import, only parts whose plugin is active here are applied; the rest are skipped.
     */
    class PAC_Global_Settings_Transfer
    {
        public const FILE_TYPE = 'pee-aye-creative-settings';
        public const SCHEMA = 1;
        public const NONCE = 'pac_gs_transfer';
        public const GLOBAL_PART = 'pac-global-settings';
        public const MAX_BYTES = 2097152; // 2 MB

        /** Attachment meta remembering where a copied image came from, so a second import reuses it. */
        public const SOURCE_META = '_pac_gs_source_url';

        /** Largest image copy_image() downloads. */
        public const MAX_IMAGE_BYTES = 2097152; // 2 MB

        public static function init(): void
        {
            add_action('wp_ajax_pac_gs_transfer_export', [self::class, 'ajax_export']);
            add_action('wp_ajax_pac_gs_transfer_preview', [self::class, 'ajax_preview']);
            add_action('wp_ajax_pac_gs_transfer_import', [self::class, 'ajax_import']);
        }

        /**
         * Every registered part, Global Settings first, cleaned up.
         *
         * @return array<string, array{label: string, version: string, export: ?callable, import: ?callable, secrets: array<string, string>, has_settings: bool}>
         */
        public static function parts(): array
        {
            $parts = [self::GLOBAL_PART => [
                'label' => __('Global Settings', 'pac-global-settings'),
                'version' => defined('PAC_GLOBAL_SETTINGS_VERSION') ? PAC_GLOBAL_SETTINGS_VERSION : '',
                'export' => [self::class, 'export_global'],
                'import' => [self::class, 'import_global'],
            ]];
            $registered = apply_filters('pac_global_settings_transfer_parts', []);
            if (is_array($registered)) {
                unset($registered[self::GLOBAL_PART]);
                $parts += $registered;
            }

            $clean = [];
            foreach ($parts as $id => $part) {
                $id = sanitize_key((string) $id);
                if ('' === $id || !is_array($part)) {
                    continue;
                }
                $export = isset($part['export']) && is_callable($part['export']) ? $part['export'] : null;
                $import = isset($part['import']) && is_callable($part['import']) ? $part['import'] : null;
                $clean[$id] = [
                    'label' => isset($part['label']) ? (string) $part['label'] : $id,
                    'version' => isset($part['version']) ? (string) $part['version'] : '',
                    'export' => $export,
                    'import' => $import,
                    'secrets' => isset($part['secrets']) && is_array($part['secrets']) ? array_map('strval', $part['secrets']) : [],
                    'has_settings' => (!isset($part['has_settings']) || $part['has_settings']) && $export && $import,
                ];
            }

            return $clean;
        }

        // ── Global Settings' own part ────────────────────────────────────────────

        public static function export_global(): array
        {
            $settings = PAC_Global_Settings::get();
            $icon = $settings['menu_icon'] ? wp_get_attachment_url($settings['menu_icon']) : '';

            return [
                'menu_name' => $settings['menu_name'],
                'ai_resources_roles' => $settings['ai_resources_roles'],
                // The full-size image address; the import downloads it into the new site's Media Library.
                'menu_icon_url' => $icon ? (string) $icon : '',
            ];
        }

        public static function import_global(array $data): array
        {
            $current = PAC_Global_Settings::get();
            $notes = [];

            $icon = $current['menu_icon'];
            $icon_url = isset($data['menu_icon_url']) && is_string($data['menu_icon_url']) ? $data['menu_icon_url'] : '';
            if (array_key_exists('menu_icon_url', $data) && '' === $icon_url) {
                // The other site uses the default icon, so this one does too (like the name and roles).
                $icon = 0;
            } elseif ('' !== $icon_url) {
                $copied = self::copy_image($icon_url);
                if (is_wp_error($copied)) {
                    $notes[] = __('The menu icon could not be copied from the other site (it may be private or offline). Choose it again on this page.', 'pac-global-settings');
                } else {
                    $icon = $copied;
                }
            }

            $new = PAC_Global_Settings::sanitize([
                'menu_name' => isset($data['menu_name']) && is_scalar($data['menu_name']) ? (string) $data['menu_name'] : $current['menu_name'],
                'menu_icon' => $icon,
                'ai_resources_roles' => isset($data['ai_resources_roles']) && is_array($data['ai_resources_roles'])
                    ? $data['ai_resources_roles']
                    : $current['ai_resources_roles'],
            ]);
            update_option(PAC_Global_Settings::OPTION, $new);

            return ['notes' => $notes];
        }

        /**
         * An image from another site, as an attachment on this one. An image already in this site's
         * Media Library (same site, or copied by an earlier import) is reused, not downloaded again.
         * Any Pee-Aye Creative plugin can use this for its own images (e.g. a mobile logo).
         *
         * @return int|WP_Error Attachment ID.
         */
        public static function copy_image(string $url)
        {
            $url = esc_url_raw($url, ['http', 'https']);
            if ('' === $url) {
                return new WP_Error('bad_url', 'Not an image address.');
            }

            $local = attachment_url_to_postid($url);
            if ($local && 0 === strpos((string) get_post_mime_type($local), 'image/')) {
                return $local;
            }
            $previous = get_posts([
                'post_type' => 'attachment',
                'post_status' => 'inherit',
                'posts_per_page' => 1,
                'fields' => 'ids',
                'meta_key' => self::SOURCE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- one lookup, only during an import.
                'meta_value' => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value
            ]);
            if ($previous) {
                return (int) $previous[0];
            }

            require_once ABSPATH.'wp-admin/includes/file.php';
            require_once ABSPATH.'wp-admin/includes/media.php';
            require_once ABSPATH.'wp-admin/includes/image.php';

            $name = sanitize_file_name(wp_basename((string) wp_parse_url($url, PHP_URL_PATH)));
            $name = $name ?: 'pac-menu-icon.png';
            // SVG can carry script and would skip Divi Assistant's SVG cleaner here, so it is never copied.
            if ('svg' === strtolower((string) pathinfo($name, PATHINFO_EXTENSION))) {
                return new WP_Error('svg', 'SVG images are not copied.');
            }

            // wp_safe_remote_get() refuses private and local addresses (also after redirects); the
            // download stops just past the size limit so a huge file is never fully fetched.
            $tmp = wp_tempnam($name);
            $response = wp_safe_remote_get($url, [
                'timeout' => 20,
                'stream' => true,
                'filename' => $tmp,
                'limit_response_size' => self::MAX_IMAGE_BYTES + 1,
            ]);
            if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
                wp_delete_file($tmp);

                return is_wp_error($response) ? $response : new WP_Error('http', 'Download failed.');
            }
            clearstatcache(true, $tmp);
            if ((int) filesize($tmp) > self::MAX_IMAGE_BYTES) {
                wp_delete_file($tmp);

                return new WP_Error('too_big', 'Image is bigger than 2 MB.');
            }
            $file = ['name' => $name, 'tmp_name' => $tmp];
            // Only real raster images: the file's content must match an image type, never SVG.
            $check = wp_check_filetype_and_ext($tmp, $file['name']);
            $type = $check['type'] ?: '';
            if (0 !== strpos($type, 'image/') || 'image/svg+xml' === $type) {
                wp_delete_file($tmp);

                return new WP_Error('not_image', 'Not an image.');
            }
            $id = media_handle_sideload($file, 0);
            if (is_wp_error($id)) {
                wp_delete_file($tmp);

                return $id;
            }
            update_post_meta($id, self::SOURCE_META, $url);

            return (int) $id;
        }

        // ── Requests from the Global Settings page ───────────────────────────────

        private static function check_request(): void
        {
            if (!current_user_can('manage_options') || !check_ajax_referer(self::NONCE, 'nonce', false)) {
                wp_send_json_error(['message' => __('You are not allowed to do this. Reload the page and try again.', 'pac-global-settings')], 403);
            }
        }

        public static function ajax_export(): void
        {
            self::check_request();
            // phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check_request().
            $ids = isset($_POST['parts']) ? array_map('sanitize_key', (array) wp_unslash($_POST['parts'])) : [];
            // A password is used as typed, never changed.
            // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the file password must stay exactly as typed; sanitizing would change it. It is only used to encrypt the export, never stored or printed.
            $password = isset($_POST['file_password']) ? (string) wp_unslash($_POST['file_password']) : '';
            // phpcs:enable

            $result = self::build_export($ids, $password);
            if (empty($result['file']['plugins'])) {
                wp_send_json_error(['message' => __('Tick at least one plugin to export.', 'pac-global-settings')]);
            }

            $host = sanitize_title((string) wp_parse_url(home_url(), PHP_URL_HOST));
            wp_send_json_success([
                'text' => wp_json_encode($result['file'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'filename' => 'pee-aye-creative-settings-'.($host ?: 'site').'-'.gmdate('Y-m-d').'.json',
                'warnings' => $result['warnings'],
            ]);
        }

        public static function ajax_preview(): void
        {
            self::check_request();
            $file = self::read_posted_file();
            $parts = self::parts();

            $rows = [];
            foreach ($file['plugins'] as $id => $entry) {
                $part = $parts[$id] ?? null;
                if (!$part) {
                    $status = 'not_installed';
                } elseif (!$part['has_settings'] || !$part['import'] || empty($entry['data'])) {
                    $status = 'nothing';
                } else {
                    $status = 'ready';
                }
                $rows[] = [
                    'id' => $id,
                    'label' => $part ? $part['label'] : $entry['label'],
                    'status' => $status,
                    'file_version' => $entry['version'],
                    'site_version' => $part ? $part['version'] : '',
                ];
            }
            foreach ($parts as $id => $part) {
                if ($part['has_settings'] && !isset($file['plugins'][$id])) {
                    $rows[] = ['id' => $id, 'label' => $part['label'], 'status' => 'not_in_file', 'file_version' => '', 'site_version' => $part['version']];
                }
            }

            wp_send_json_success([
                'rows' => $rows,
                'locked' => !empty($file['locked']),
                'source' => $file['source'],
                'created' => $file['created'],
            ]);
        }

        public static function ajax_import(): void
        {
            self::check_request();
            $file = self::read_posted_file();
            // phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check_request().
            $ids = isset($_POST['parts']) ? array_map('sanitize_key', (array) wp_unslash($_POST['parts'])) : [];
            // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the file password must stay exactly as typed; sanitizing would change it. It is only used to decrypt the import, never stored or printed.
            $password = isset($_POST['file_password']) ? (string) wp_unslash($_POST['file_password']) : '';
            // phpcs:enable

            wp_send_json_success(self::run_import($file, $ids, $password));
        }

        /**
         * The text of the chosen file or the pasted settings, checked and tidied.
         *
         * @return array{plugins: array<string, array{label: string, version: string, data: array}>, left_out: array<string, string[]>, locked_labels: array<string, string[]>, locked: ?array, source: string, created: string}
         */
        private static function read_posted_file(): array
        {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing, ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked in check_request(); the settings JSON must stay as sent (sanitizing would break it), it is validated by parse() below and each plugin cleans its own part.
            $text = isset($_POST['settings']) ? trim((string) wp_unslash($_POST['settings'])) : '';
            $file = self::parse($text);
            if (is_wp_error($file)) {
                wp_send_json_error(['message' => $file->get_error_message()]);
            }

            return $file;
        }

        /**
         * @return array|WP_Error
         */
        public static function parse(string $text)
        {
            if ('' === $text) {
                return new WP_Error('empty', __('Choose a file or paste the settings first.', 'pac-global-settings'));
            }
            if (strlen($text) > self::MAX_BYTES) {
                return new WP_Error('too_big', __('This file is too big to be a Pee-Aye Creative settings file.', 'pac-global-settings'));
            }
            $file = json_decode($text, true, 64);
            if (!is_array($file) || self::FILE_TYPE !== ($file['type'] ?? '') || !isset($file['plugins']) || !is_array($file['plugins'])) {
                return new WP_Error('wrong_file', __('This is not a Pee-Aye Creative settings file. Nothing was changed.', 'pac-global-settings'));
            }
            if ((int) ($file['schema'] ?? 0) > self::SCHEMA) {
                return new WP_Error('newer', __('This file was made by a newer version of the Pee-Aye Creative plugins. Update the plugins on this site, then try again.', 'pac-global-settings'));
            }

            $plugins = [];
            foreach ($file['plugins'] as $id => $entry) {
                $id = sanitize_key((string) $id);
                if ('' === $id || !is_array($entry)) {
                    continue;
                }
                $plugins[$id] = [
                    'label' => sanitize_text_field(self::text($entry['label'] ?? $id)),
                    'version' => sanitize_text_field(self::text($entry['version'] ?? '')),
                    'data' => isset($entry['data']) && is_array($entry['data']) ? $entry['data'] : [],
                ];
            }

            return [
                'plugins' => $plugins,
                'left_out' => self::parse_labels($file['left_out'] ?? []),
                'locked_labels' => self::parse_labels($file['locked_labels'] ?? []),
                'locked' => isset($file['locked']) && is_array($file['locked']) ? $file['locked'] : null,
                'source' => esc_url_raw(self::text($file['source'] ?? '')),
                'created' => sanitize_text_field(self::text($file['created'] ?? '')),
            ];
        }

        /**
         * A value from the file as text; anything that isn't plain text (an array, for example) is empty.
         *
         * @param mixed $value
         */
        private static function text($value): string
        {
            return is_scalar($value) ? (string) $value : '';
        }

        /**
         * @param mixed $value
         *
         * @return array<string, string[]>
         */
        private static function parse_labels($value): array
        {
            $labels = [];
            foreach (is_array($value) ? $value : [] as $id => $list) {
                $labels[sanitize_key((string) $id)] = array_map('sanitize_text_field', array_map('strval', array_filter((array) $list, 'is_scalar')));
            }

            return $labels;
        }

        // ── Building and applying a file ─────────────────────────────────────────

        /**
         * Passwords and secret keys a plugin names in 'secrets' are locked with the file password, or
         * left out of the file when there is none (the import then says which ones to enter again).
         *
         * @param string[] $ids
         *
         * @return array{file: array, warnings: string[]}
         */
        public static function build_export(array $ids, string $password = ''): array
        {
            $plugins = [];
            $left_out = [];
            $to_lock = [];
            $secret_labels = [];
            $warnings = [];
            $can_lock = '' !== $password && self::can_lock();
            if ('' !== $password && !$can_lock) {
                $warnings[] = __('This server cannot lock passwords, so passwords and secret keys were left out of the file.', 'pac-global-settings');
            }

            foreach (self::parts() as $id => $part) {
                if (!$part['has_settings'] || !in_array($id, $ids, true)) {
                    continue;
                }
                try {
                    $data = call_user_func($part['export']);
                } catch (\Throwable $e) {
                    /* translators: %s: plugin name. */
                    $warnings[] = sprintf(__('%s could not be exported.', 'pac-global-settings'), $part['label']);
                    continue;
                }
                if (!is_array($data)) {
                    continue;
                }
                $secret_labels[$id] = $part['secrets'];
                foreach ($part['secrets'] as $path => $label) {
                    $value = self::get_path($data, $path);
                    if (null === $value || '' === $value) {
                        continue;
                    }
                    self::unset_path($data, $path);
                    if ($can_lock) {
                        $to_lock[$id][$path] = $value;
                    } else {
                        $left_out[$id][] = $label;
                    }
                }
                $plugins[$id] = ['label' => $part['label'], 'version' => $part['version'], 'data' => $data];
            }

            $file = [
                'type' => self::FILE_TYPE,
                'schema' => self::SCHEMA,
                'created' => gmdate('Y-m-d H:i:s').' UTC',
                'source' => home_url(),
                'plugins' => $plugins,
            ];
            if ($to_lock) {
                // Names only (never values), so the import can say what to re-enter without the password.
                $labels = [];
                foreach ($to_lock as $id => $values) {
                    foreach (array_keys($values) as $path) {
                        $labels[$id][] = $secret_labels[$id][$path];
                    }
                }
                $locked = self::lock($to_lock, $password);
                if ($locked) {
                    $file['locked'] = $locked;
                    $file['locked_labels'] = $labels;
                } else {
                    $warnings[] = __('Passwords and secret keys could not be locked, so they were left out of the file.', 'pac-global-settings');
                    $left_out = array_merge_recursive($left_out, $labels);
                }
            }
            if ($left_out) {
                $file['left_out'] = $left_out;
            }

            return ['file' => $file, 'warnings' => $warnings];
        }

        /**
         * @param string[] $ids
         *
         * @return array{results: array<int, array{label: string, ok: bool, message: string, notes: string[]}>}
         */
        public static function run_import(array $file, array $ids, string $password = ''): array
        {
            $parts = self::parts();
            $unlocked = [];
            $results = [];

            // Only when a ticked plugin in the file has passwords to put back.
            $needs_unlock = false;
            foreach ($file['plugins'] as $id => $entry) {
                if (in_array($id, $ids, true) && !empty($parts[$id]['secrets'])) {
                    $needs_unlock = true;
                }
            }
            if ($needs_unlock && !empty($file['locked']) && '' !== $password) {
                $unlocked = self::unlock($file['locked'], $password);
                if (null === $unlocked) {
                    $results[] = [
                        'label' => __('File password', 'pac-global-settings'),
                        'ok' => false,
                        'message' => __('Wrong file password. Passwords and secret keys were not imported; everything else was.', 'pac-global-settings'),
                        'notes' => [],
                    ];
                    $unlocked = [];
                }
            }

            foreach ($file['plugins'] as $id => $entry) {
                $part = $parts[$id] ?? null;
                if (!in_array($id, $ids, true) || !$part || !$part['has_settings'] || empty($entry['data'])) {
                    continue;
                }

                $data = $entry['data'];
                $notes = [];
                if (isset($unlocked[$id]) && is_array($unlocked[$id])) {
                    foreach ($unlocked[$id] as $path => $value) {
                        if (isset($part['secrets'][$path])) {
                            self::set_path($data, (string) $path, $value);
                        }
                    }
                } else {
                    // Locked in the file, but no (or a wrong) file password was given.
                    foreach ($file['locked_labels'][$id] ?? [] as $label) {
                        $notes[] = self::reenter_note($label);
                    }
                }
                foreach ($file['left_out'][$id] ?? [] as $label) {
                    $notes[] = self::reenter_note($label);
                }

                try {
                    $result = self::normalize_result(call_user_func($part['import'], $data, $entry['version']));
                } catch (\Throwable $e) {
                    $result = ['ok' => false, 'message' => __('Something went wrong. Nothing more was changed for this plugin.', 'pac-global-settings'), 'notes' => []];
                }
                $results[] = [
                    'label' => $part['label'],
                    'ok' => $result['ok'],
                    'message' => $result['message'],
                    'notes' => array_values(array_unique(array_merge($notes, $result['notes']))),
                ];
            }

            if (empty($results)) {
                $results[] = ['label' => '', 'ok' => false, 'message' => __('Nothing was imported. Tick at least one plugin.', 'pac-global-settings'), 'notes' => []];
            }

            return ['results' => $results];
        }

        private static function reenter_note(string $label): string
        {
            /* translators: %s: name of a password or key, e.g. "SMTP password". */
            return sprintf(__('Enter the %s again on this site.', 'pac-global-settings'), $label);
        }

        /**
         * A plugin's import may return true/false, a WP_Error, or
         * ['ok' => bool, 'message' => string, 'notes' => string[]] (every key optional).
         *
         * @param mixed $result
         *
         * @return array{ok: bool, message: string, notes: string[]}
         */
        private static function normalize_result($result): array
        {
            if (is_wp_error($result)) {
                return ['ok' => false, 'message' => $result->get_error_message(), 'notes' => []];
            }
            if (!is_array($result)) {
                $result = ['ok' => false !== $result];
            }
            $ok = !isset($result['ok']) || (bool) $result['ok'];

            return [
                'ok' => $ok,
                'message' => isset($result['message']) ? (string) $result['message']
                    : ($ok ? __('Imported.', 'pac-global-settings') : __('Not imported.', 'pac-global-settings')),
                'notes' => isset($result['notes']) ? array_map('strval', (array) $result['notes']) : [],
            ];
        }

        // ── File password ────────────────────────────────────────────────────────

        public static function can_lock(): bool
        {
            return function_exists('sodium_crypto_pwhash') && defined('SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13');
        }

        private static function key(string $password, string $salt, int $ops, int $mem): string
        {
            return sodium_crypto_pwhash(SODIUM_CRYPTO_SECRETBOX_KEYBYTES, $password, $salt, $ops, $mem, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
        }

        private static function lock(array $values, string $password): ?array
        {
            try {
                $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
                $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
                $ops = SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE;
                $mem = SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE;
                $box = sodium_crypto_secretbox((string) wp_json_encode($values), $nonce, self::key($password, $salt, $ops, $mem));

                return [
                    'method' => 'argon2id-secretbox',
                    'ops' => $ops,
                    'mem' => $mem,
                    'salt' => base64_encode($salt), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- stores binary salt as text.
                    'nonce' => base64_encode($nonce), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
                    'data' => base64_encode($box), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
                ];
            } catch (\Throwable $e) {
                return null;
            }
        }

        /**
         * @return array<string, array<string, mixed>>|null Null when the password is wrong or the data is damaged.
         */
        private static function unlock(array $locked, string $password): ?array
        {
            if (!self::can_lock() || 'argon2id-secretbox' !== self::text($locked['method'] ?? '')) {
                return null;
            }
            // phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- reads the binary values stored by lock().
            $salt = base64_decode(self::text($locked['salt'] ?? ''), true);
            $nonce = base64_decode(self::text($locked['nonce'] ?? ''), true);
            $box = base64_decode(self::text($locked['data'] ?? ''), true);
            // phpcs:enable
            // Never more work than the "moderate" level, so a crafted file cannot tie up the server.
            $ops = min(max((int) self::text($locked['ops'] ?? 0), SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE), SODIUM_CRYPTO_PWHASH_OPSLIMIT_MODERATE);
            $mem = min(max((int) self::text($locked['mem'] ?? 0), SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE), SODIUM_CRYPTO_PWHASH_MEMLIMIT_MODERATE);
            if (!$salt || !$box || SODIUM_CRYPTO_PWHASH_SALTBYTES !== strlen($salt) || SODIUM_CRYPTO_SECRETBOX_NONCEBYTES !== strlen((string) $nonce)) {
                return null;
            }
            try {
                $plain = sodium_crypto_secretbox_open($box, $nonce, self::key($password, $salt, $ops, $mem));
            } catch (\Throwable $e) {
                return null;
            }
            if (false === $plain) {
                return null;
            }
            $values = json_decode($plain, true);

            return is_array($values) ? $values : null;
        }

        // ── "a.b.c" paths into a part's data ─────────────────────────────────────

        /**
         * @return mixed
         */
        private static function get_path(array $data, string $path)
        {
            foreach (explode('.', $path) as $key) {
                if (!is_array($data) || !array_key_exists($key, $data)) {
                    return null;
                }
                $data = $data[$key];
            }

            return $data;
        }

        private static function unset_path(array &$data, string $path): void
        {
            $keys = explode('.', $path);
            $last = array_pop($keys);
            $ref = &$data;
            foreach ($keys as $key) {
                if (!isset($ref[$key]) || !is_array($ref[$key])) {
                    return;
                }
                $ref = &$ref[$key];
            }
            unset($ref[$last]);
        }

        /**
         * @param mixed $value
         */
        private static function set_path(array &$data, string $path, $value): void
        {
            $keys = explode('.', $path);
            $last = array_pop($keys);
            $ref = &$data;
            foreach ($keys as $key) {
                if (!isset($ref[$key]) || !is_array($ref[$key])) {
                    return; // The part itself is missing; nothing to put the value back into.
                }
                $ref = &$ref[$key];
            }
            $ref[$last] = $value;
        }
    }
endif;
