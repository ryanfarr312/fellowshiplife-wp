<?php
if (!defined('ABSPATH')) {
    exit;
}
if (!class_exists('PAC_AI_Library_Resources')):
    /**
     * Downloads the Rules and Commands published by peeayecreative.com as static
     * JSON (pac-api/ai-resources/). The files are untrusted remote input, so every
     * item is rebuilt from a whitelist before it is stored or shown.
     */
    class PAC_AI_Library_Resources
    {
        private const MAX_BYTES = 524288;

        private const MAX_ITEMS = 200;

        private const CACHE_SECONDS = 43200;

        private const RETRY_SECONDS = 1800;

        /**
         * @return array<string, string> Slug => name of every PAC plugin using the library.
         */
        /**
         * PAC plugins whose resources this site should get: the ones that registered
         * themselves, plus any other active Pee-Aye Creative plugin found on the site.
         * Detection matters because an older PAC plugin does not bundle this library and
         * so never registers, which would silently hide all of its resources.
         *
         * @return array<string, string> folder slug => plugin name
         */
        public static function plugins(): array
        {
            $registered = $GLOBALS['pac_ai_library_plugins'] ?? [];
            $registered = is_array($registered) ? $registered : [];

            // Registered names win, since they are the plugin's own.
            return array_merge(self::detected_plugins(), $registered);
        }

        /**
         * @return array<string, string>
         */
        private static function detected_plugins(): array
        {
            $active = array_values(array_unique(array_map('strval', self::active_plugin_files())));
            sort($active);
            $cache_key = 'pac_ai_library_pac_plugins_'.md5(implode('|', $active));
            $cached = get_transient($cache_key);
            if (is_array($cached)) {
                return $cached;
            }
            if (!function_exists('get_plugin_data')) {
                require_once ABSPATH.'wp-admin/includes/plugin.php';
            }
            $found = [];
            foreach ($active as $plugin_file) {
                $slug = sanitize_key(dirname($plugin_file));
                if ('' === $slug || '.' === $slug || isset($found[$slug])) {
                    continue;
                }
                $path = WP_PLUGIN_DIR.'/'.$plugin_file;
                if (!is_readable($path)) {
                    continue;
                }
                $data = get_plugin_data($path, false, false);
                if (!self::is_pac_plugin($data)) {
                    continue;
                }
                $name = trim(wp_strip_all_tags((string) ($data['Name'] ?? '')));
                $found[$slug] = '' !== $name ? $name : $slug;
            }
            set_transient($cache_key, $found, DAY_IN_SECONDS);

            return $found;
        }

        /**
         * @return array<int, string>
         */
        private static function active_plugin_files(): array
        {
            $active = (array) get_option('active_plugins', []);
            if (is_multisite()) {
                $active = array_merge($active, array_keys((array) get_site_option('active_sitewide_plugins', [])));
            }

            return array_filter($active, 'is_string');
        }

        private static function is_pac_plugin(array $data): bool
        {
            $haystack = strtolower(
                ($data['Author'] ?? '').' '.($data['AuthorURI'] ?? '').' '
                .($data['PluginURI'] ?? '').' '.($data['UpdateURI'] ?? '')
            );

            return false !== strpos($haystack, 'pee-aye creative') || false !== strpos($haystack, 'peeayecreative.com');
        }

        /**
         * Resources for every registered plugin plus the general ones.
         *
         * @return array{resources: array, stale: bool}
         */
        public static function library(bool $force = false): array
        {
            // One file for everything, then filtered to this site. Downloading a file per
            // plugin instead took ~2.5s each, which a site with many PAC plugins would pay
            // on a builder load.
            $file = self::file('all', $force);
            $stale = $file['stale'];
            $slugs = array_keys(self::plugins());
            $resources = [];
            foreach ($file['resources'] as $resource) {
                // No plugin means a general Divi resource, which everyone gets.
                if (empty($resource['plugins']) || array_intersect($resource['plugins'], $slugs)) {
                    $resources[$resource['id']] = $resource;
                }
            }
            $resources = array_values($resources);
            usort($resources, static function (array $a, array $b): int {
                return strcasecmp($a['title'], $b['title']);
            });

            return ['resources' => $resources, 'stale' => $stale];
        }

        public static function find(int $id): ?array
        {
            foreach (self::library()['resources'] as $resource) {
                if ($id === $resource['id']) {
                    return $resource;
                }
            }

            return null;
        }

        /**
         * One file, served from cache while fresh. A failed download serves the last
         * good copy and pauses retries; a failure is never cached as an empty list.
         *
         * @return array{resources: array, stale: bool}
         */
        private static function file(string $name, bool $force): array
        {
            $cache_key = 'pac_ai_library_'.$name;
            $retry_key = 'pac_ai_library_retry_'.$name;
            if (!$force) {
                $cached = get_transient($cache_key);
                if (is_array($cached)) {
                    return ['resources' => $cached, 'stale' => false];
                }
                if (false !== get_transient($retry_key)) {
                    return self::last_good($name);
                }
            }
            $resources = self::download($name);
            if (null === $resources) {
                set_transient($retry_key, 1, self::RETRY_SECONDS);

                return self::last_good($name);
            }
            set_transient($cache_key, $resources, self::CACHE_SECONDS);
            update_option('pac_ai_library_last_good_'.$name, $resources, false);
            delete_transient($retry_key);

            return ['resources' => $resources, 'stale' => false];
        }

        private static function last_good(string $name): array
        {
            $resources = get_option('pac_ai_library_last_good_'.$name, []);

            return ['resources' => is_array($resources) ? $resources : [], 'stale' => true];
        }

        private static function download(string $name): ?array
        {
            // Plain wp_remote_get on purpose: the safe variant rejects local test hosts.
            // The size cap, schema check and per-item whitelist are what keep this safe.
            $response = wp_remote_get(
                trailingslashit(PAC_AI_LIBRARY_API_BASE_URL).'ai-resources/'.rawurlencode($name).'.json?v='.time(),
                [
                    'timeout' => 15,
                    'redirection' => 2,
                    'limit_response_size' => self::MAX_BYTES,
                ]
            );
            if (is_wp_error($response)) {
                return null;
            }
            $code = (int) wp_remote_retrieve_response_code($response);
            if (404 === $code) {
                // The exporter always writes every file, even an empty one, so a missing
                // file means nothing has ever been exported yet, not a broken site.
                return [];
            }
            if (200 !== $code) {
                return null;
            }
            $body = wp_remote_retrieve_body($response);
            if ('' === $body || strlen($body) >= self::MAX_BYTES) {
                return null;
            }
            $json = json_decode($body, true, 16);
            if (!is_array($json) || 1 !== ($json['schema'] ?? null) || !isset($json['resources']) || !is_array($json['resources'])) {
                return null;
            }
            $resources = [];
            foreach (array_slice($json['resources'], 0, self::MAX_ITEMS) as $item) {
                $resource = self::sanitize($item, $name);
                if (null !== $resource) {
                    $resources[] = $resource;
                }
            }

            return $resources;
        }

        private static function sanitize($item, string $file): ?array
        {
            if (!is_array($item)) {
                return null;
            }
            $text = static function (string $key) use ($item): string {
                $value = $item[$key] ?? '';

                return is_scalar($value) ? (string) $value : '';
            };
            $slugs = static function (string $key) use ($item): array {
                $values = is_array($item[$key] ?? null) ? $item[$key] : [];

                return array_values(array_filter(array_map('sanitize_key', array_filter($values, 'is_string'))));
            };
            $id = absint($item['id'] ?? 0);
            $type = sanitize_key($text('type'));
            $title = mb_substr(sanitize_text_field($text('title')), 0, 200);
            $body = mb_substr(sanitize_textarea_field($text('body')), 0, 20000);
            $plugins = $slugs('plugins');
            if (0 === $id || !in_array($type, ['rule', 'command'], true) || '' === $title || '' === $body) {
                return null;
            }
            // Each per-plugin file may only carry what belongs in it. The combined file
            // carries everything, so it is filtered by plugin in library() instead.
            if ('all' !== $file && ('general' === $file ? !empty($plugins) : !in_array($file, $plugins, true))) {
                return null;
            }
            $is_rule = 'rule' === $type;
            $always_use = $item['alwaysUse'] ?? false;
            $default = $item['default'] ?? false;

            return [
                'id' => $id,
                'slug' => sanitize_title($text('slug')),
                'type' => $type,
                'title' => $title,
                'excerpt' => mb_substr(sanitize_textarea_field($text('excerpt')), 0, 1000),
                'body' => $body,
                'whenToUse' => $is_rule ? mb_substr(sanitize_textarea_field($text('whenToUse')), 0, 2000) : '',
                'alwaysUse' => $is_rule && is_scalar($always_use) && rest_sanitize_boolean($always_use),
                'plugins' => $plugins,
                'categories' => $slugs('categories'),
                'default' => is_scalar($default) && rest_sanitize_boolean($default),
                'version' => absint($item['version'] ?? 0),
                'url' => esc_url_raw($text('url'), ['https', 'http']),
            ];
        }
    }
endif;
