<?php
if (!defined('ABSPATH')) {
    exit;
}
if (!class_exists('PAC_AI_Library_Rest')):
    class PAC_AI_Library_Rest
    {
        public const NAMESPACE = 'pac-ai-library/v1';

        public static function init(): void
        {
            add_action('rest_api_init', [self::class, 'register_routes']);
        }

        public static function register_routes(): void
        {
            register_rest_route(self::NAMESPACE, '/mine', [
                'methods' => 'GET',
                'callback' => [self::class, 'get_own'],
                'permission_callback' => [self::class, 'can_use'],
            ]);

            register_rest_route(self::NAMESPACE, '/library', [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'get_library'],
                'permission_callback' => [self::class, 'can_use'],
                'args' => [
                    'refresh' => [
                        'type' => 'boolean',
                        'default' => false,
                        'sanitize_callback' => 'rest_sanitize_boolean',
                    ],
                ],
            ]);
            $id_arg = [
                'id' => [
                    'required' => true,
                    'type' => 'integer',
                    'minimum' => 1,
                    'sanitize_callback' => 'absint',
                ],
            ];
            foreach (['install', 'update', 'remove'] as $action) {
                register_rest_route(self::NAMESPACE, '/'.$action, [
                    'methods' => WP_REST_Server::CREATABLE,
                    'callback' => [self::class, $action],
                    'permission_callback' => [self::class, 'can_use'],
                    'args' => $id_arg,
                ]);
            }
        }

        // Resources are written into the current user's own AI Agent, so anyone who can
        // use the Divi builder and whose role is allowed may manage theirs. The REST cookie
        // nonce is checked by core.
        public static function can_use(): bool
        {
            if (!current_user_can('edit_posts') || !self::role_allowed()) {
                return false;
            }
            $user_role = '\ET\Builder\Framework\UserRole\UserRole';

            return !class_exists($user_role) || $user_role::can_current_user_use_visual_builder();
        }

        // The roles are chosen on the shared PAC Global Settings page; administrators only
        // when no PAC plugin on the site ships that page yet.
        public static function role_allowed(): bool
        {
            if (class_exists('PAC_Global_Settings')) {
                return PAC_Global_Settings::user_can_see_ai_resources();
            }

            return current_user_can('manage_options');
        }

        public static function get_library(WP_REST_Request $request): WP_REST_Response
        {
            // Forcing a fresh download is limited to administrators so the website is not hammered.
            $force = (bool) $request->get_param('refresh') && current_user_can('manage_options');

            return new WP_REST_Response(self::payload($force), 200);
        }

        public static function get_own(): WP_REST_Response
        {
            return new WP_REST_Response(['resources' => PAC_AI_Library_Installer::own_resources()], 200);
        }

        public static function install(WP_REST_Request $request): WP_REST_Response
        {
            return self::respond(PAC_AI_Library_Installer::install((int) $request->get_param('id')));
        }

        public static function update(WP_REST_Request $request): WP_REST_Response
        {
            return self::respond(PAC_AI_Library_Installer::update((int) $request->get_param('id')));
        }

        public static function remove(WP_REST_Request $request): WP_REST_Response
        {
            return self::respond(PAC_AI_Library_Installer::remove((int) $request->get_param('id')));
        }

        private static function respond(array $result): WP_REST_Response
        {
            $result['status'] = (object) PAC_AI_Library_Installer::status(PAC_AI_Library_Resources::library()['resources']);

            return new WP_REST_Response($result, $result['success'] ? 200 : 400);
        }

        private static function payload(bool $force): array
        {
            $library = PAC_AI_Library_Resources::library($force);

            return [
                'agentAvailable' => PAC_AI_Library_Installer::agent_available(),
                // A PAC plugin that hides Divi's AI Agent for this user (e.g. a DBEH workspace)
                // returns true here, so the window drops "Send to Agent" instead of opening it.
                'agentHidden' => (bool) apply_filters('pac_ai_library_agent_hidden', false),
                'canSetAlwaysUse' => current_user_can('manage_options'),
                'canRefresh' => current_user_can('manage_options'),
                'stale' => $library['stale'],
                'plugins' => (object) PAC_AI_Library_Resources::plugins(),
                'resources' => $library['resources'],
                'status' => (object) PAC_AI_Library_Installer::status($library['resources']),
            ];
        }
    }
endif;
