<?php
if (!defined('ABSPATH')) {
    exit;
}
if (!class_exists('PAC_AI_Library_Installer')):
    /**
     * Writes library resources into Divi 5's own AI Agent storage for the current
     * user: Rules are et_pb_ai_rules posts and Commands are et_ai_command posts.
     * Divi lists them per author, so everything here is scoped to the current user.
     */
    class PAC_AI_Library_Installer
    {
        // Shared by every PAC plugin, so a resource is never installed twice and a
        // Rule the user wrote by hand is never touched.
        public const META_RESOURCE_ID = '_pac_ai_resource_id';

        public const META_VERSION = '_pac_ai_resource_version';

        private const POST_TYPES = [
            'rule' => 'et_pb_ai_rules',
            'command' => 'et_ai_command',
        ];

        private const META_WHEN_TO_USE = '_et_pb_ai_rule_when_to_use';

        private const META_ALWAYS_USE = '_et_pb_ai_rule_always_use';

        // Per user: Default resources already installed for them (or already theirs), so a
        // Default they later remove is never added back, whichever screen they removed it from.
        private const META_DEFAULTS_HANDLED = 'pac_ai_library_defaults_handled';

        public static function agent_available(): bool
        {
            return post_type_exists(self::POST_TYPES['rule']) && post_type_exists(self::POST_TYPES['command']);
        }

        /**
         * @return array<int, array{installed: bool, installedVersion: int, updateAvailable: bool}>
         */
        public static function status(array $resources): array
        {
            $installed = self::installed();
            $status = [];
            foreach ($resources as $resource) {
                $post = $installed[$resource['id']] ?? null;
                $status[$resource['id']] = [
                    'installed' => null !== $post,
                    'installedVersion' => $post ? $post['version'] : 0,
                    'updateAvailable' => null !== $post && $resource['version'] > $post['version'],
                ];
            }

            return $status;
        }

        /**
         * Installs, for the current user, every Default resource they have not had before.
         * Runs when the Divi builder loads.
         *
         * @return int How many were installed.
         */
        public static function install_defaults(): int
        {
            $user_id = get_current_user_id();
            if (0 === $user_id || !self::agent_available()) {
                return 0;
            }
            $defaults = array_filter(PAC_AI_Library_Resources::library()['resources'], static function (array $resource): bool {
                // Copies cached before this field existed have no 'default' key.
                return !empty($resource['default']);
            });
            if (empty($defaults)) {
                return 0;
            }
            $handled = get_user_meta($user_id, self::META_DEFAULTS_HANDLED, true);
            $handled = is_array($handled) ? array_map('absint', $handled) : [];
            $installed = self::installed();
            $count = 0;
            $changed = false;
            foreach ($defaults as $resource) {
                if (in_array($resource['id'], $handled, true)) {
                    continue;
                }
                if (!isset($installed[$resource['id']])) {
                    if (is_wp_error(self::insert($resource))) {
                        // Not marked as handled, so it is tried again on the next builder load.
                        continue;
                    }
                    ++$count;
                }
                $handled[] = $resource['id'];
                $changed = true;
            }
            if ($changed) {
                update_user_meta($user_id, self::META_DEFAULTS_HANDLED, array_values(array_unique($handled)));
            }

            return $count;
        }

        /**
         * The current user's own Rules and Commands: everything in their AI Agent that did
         * not come from this library. Read-only here; they are managed in Divi Assistant.
         *
         * @return array<int, array<string, mixed>>
         */
        public static function own_resources(): array
        {
            if (0 === get_current_user_id() || !self::agent_available()) {
                return [];
            }
            $posts = get_posts([
                'post_type' => array_values(self::POST_TYPES),
                'post_status' => ['publish'],
                'author' => get_current_user_id(),
                'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
                'numberposts' => -1,
                'no_found_rows' => true,
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one user's handful of AI posts.
                'meta_query' => [['key' => self::META_RESOURCE_ID, 'compare' => 'NOT EXISTS']],
                'suppress_filters' => true,
            ]);
            $resources = [];
            foreach ($posts as $post) {
                $is_rule = self::POST_TYPES['rule'] === $post->post_type;
                $resources[] = [
                    'id' => (int) $post->ID,
                    'type' => $is_rule ? 'rule' : 'command',
                    'title' => (string) $post->post_title,
                    'body' => (string) $post->post_content,
                    'whenToUse' => $is_rule ? (string) get_post_meta($post->ID, self::META_WHEN_TO_USE, true) : '',
                    'alwaysUse' => $is_rule && '1' === (string) get_post_meta($post->ID, self::META_ALWAYS_USE, true),
                ];
            }

            return $resources;
        }

        public static function install(int $id): array
        {
            $resource = PAC_AI_Library_Resources::find($id);
            if (null === $resource) {
                return self::result(false, __('This resource is no longer in the library.', 'pac-ai-library'));
            }
            if (!self::agent_available()) {
                return self::result(false, __('The Divi AI Agent is not available on this site.', 'pac-ai-library'));
            }
            if (isset(self::installed()[$id])) {
                return self::result(false, __('This resource is already installed.', 'pac-ai-library'));
            }
            $post_id = self::insert($resource);
            if (is_wp_error($post_id)) {
                return self::result(false, $post_id->get_error_message());
            }

            return self::result(true, __('Installed. It is now in your AI Agent.', 'pac-ai-library'));
        }

        public static function update(int $id): array
        {
            $resource = PAC_AI_Library_Resources::find($id);
            $installed = self::installed()[$id] ?? null;
            if (null === $resource || null === $installed) {
                return self::result(false, __('There is nothing to update for this resource.', 'pac-ai-library'));
            }
            if (!self::can_change($installed['post_id'], 'edit_post')) {
                return self::result(false, __('You are not allowed to update this resource.', 'pac-ai-library'));
            }
            if (get_post_type($installed['post_id']) !== self::POST_TYPES[$resource['type']]) {
                // It changed between Rule and Command on the website, so replace it.
                wp_delete_post($installed['post_id'], true);
                $post_id = self::insert($resource);
            } else {
                $post_id = wp_update_post(wp_slash([
                    'ID' => $installed['post_id'],
                    'post_title' => $resource['title'],
                    'post_content' => $resource['body'],
                ]), true);
                if (!is_wp_error($post_id)) {
                    self::apply_meta((int) $post_id, $resource);
                }
            }
            if (is_wp_error($post_id)) {
                return self::result(false, $post_id->get_error_message());
            }

            return self::result(true, __('Updated to the latest version.', 'pac-ai-library'));
        }

        public static function remove(int $id): array
        {
            $installed = self::installed()[$id] ?? null;
            if (null === $installed) {
                return self::result(true, __('Not installed.', 'pac-ai-library'));
            }
            if (!self::can_change($installed['post_id'], 'delete_post')) {
                return self::result(false, __('You are not allowed to remove this resource.', 'pac-ai-library'));
            }
            wp_delete_post($installed['post_id'], true);

            return self::result(true, __('Removed from your AI Agent.', 'pac-ai-library'));
        }

        /**
         * Resources the current user installed, keyed by library resource id.
         *
         * @return array<int, array{post_id: int, version: int}>
         */
        private static function installed(): array
        {
            $user_id = get_current_user_id();
            if (0 === $user_id) {
                return [];
            }
            $post_ids = get_posts([
                'post_type' => array_values(self::POST_TYPES),
                'post_status' => 'publish',
                'author' => $user_id,
                'numberposts' => -1,
                'fields' => 'ids',
                'no_found_rows' => true,
                'meta_key' => self::META_RESOURCE_ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one user's handful of AI posts.
            ]);
            update_meta_cache('post', $post_ids);
            $installed = [];
            foreach ($post_ids as $post_id) {
                $resource_id = absint(get_post_meta($post_id, self::META_RESOURCE_ID, true));
                if ($resource_id > 0 && !isset($installed[$resource_id])) {
                    $installed[$resource_id] = [
                        'post_id' => (int) $post_id,
                        'version' => absint(get_post_meta($post_id, self::META_VERSION, true)),
                    ];
                }
            }

            return $installed;
        }

        private static function insert(array $resource)
        {
            $post_id = wp_insert_post(wp_slash([
                'post_type' => self::POST_TYPES[$resource['type']],
                'post_status' => 'publish',
                'post_author' => get_current_user_id(),
                'post_title' => $resource['title'],
                'post_content' => $resource['body'],
            ]), true);
            if (!is_wp_error($post_id)) {
                self::apply_meta((int) $post_id, $resource);
            }

            return $post_id;
        }

        private static function apply_meta(int $post_id, array $resource): void
        {
            update_post_meta($post_id, self::META_RESOURCE_ID, $resource['id']);
            update_post_meta($post_id, self::META_VERSION, $resource['version']);
            if ('rule' !== $resource['type']) {
                return;
            }
            // update_post_meta() unslashes internally too (same convention as wp_insert_post()),
            // so a literal backslash in the source text - e.g. a Windows path or a regex in a
            // rule - must be pre-slashed here or it is silently stripped on the way in.
            update_post_meta($post_id, self::META_WHEN_TO_USE, wp_slash($resource['whenToUse']));
            // Divi only lets administrators create always-on rules, because they become site-wide policy.
            update_post_meta($post_id, self::META_ALWAYS_USE, $resource['alwaysUse'] && current_user_can('manage_options') ? '1' : '0');
        }

        private static function can_change(int $post_id, string $capability): bool
        {
            if (!current_user_can($capability, $post_id)) {
                return false;
            }

            // Divi only lets administrators change always-on rules.
            return '1' !== (string) get_post_meta($post_id, self::META_ALWAYS_USE, true) || current_user_can('manage_options');
        }

        private static function result(bool $success, string $message): array
        {
            return [
                'success' => $success,
                'message' => $message,
            ];
        }
    }
endif;
