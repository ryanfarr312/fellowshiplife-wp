<?php
if (!defined('ABSPATH')) {
    exit;
}
if (!class_exists('PAC_AI_Library_Assets')):
    /**
     * Loads the library window into the Divi 5 Visual Builder. The script runs in
     * the builder's app window; the modal renders in the top window, so the styles
     * are enqueued there.
     */
    class PAC_AI_Library_Assets
    {
        public static function init(): void
        {
            add_action('divi_visual_builder_assets_before_enqueue_scripts', [self::class, 'enqueue']);
        }

        public static function enqueue(): void
        {
            if (!function_exists('et_builder_d5_enabled') || !et_builder_d5_enabled()) {
                return;
            }
            if (!function_exists('et_core_is_fb_enabled') || !et_core_is_fb_enabled()) {
                return;
            }
            $manager = '\ET\Builder\VisualBuilder\Assets\PackageBuildManager';
            if (!class_exists($manager) || !PAC_AI_Library_Rest::can_use()) {
                return;
            }
            // Before the builder app loads, so the Agent already sees them.
            PAC_AI_Library_Installer::install_defaults();
            $loader = PAC_AI_LIBRARY_DIR.'/pac-ai-library.php';
            // Divi exposes this data to the script as window.PacAiLibraryData.
            $manager::register_package_build([
                'name' => 'pac-ai-library',
                'version' => PAC_AI_LIBRARY_VERSION,
                'script' => [
                    'src' => plugins_url('assets/library.js', $loader),
                    'deps' => [
                        'divi-module-library',
                        'divi-vendor-wp-hooks',
                        'divi-vendor-react',
                    ],
                    'enqueue_top_window' => false,
                    'enqueue_app_window' => true,
                    'data_app_window' => [
                        'restUrl' => esc_url_raw(rest_url(PAC_AI_Library_Rest::NAMESPACE)),
                        'nonce' => wp_create_nonce('wp_rest'),
                        'strings' => self::strings(),
                    ],
                    'args' => [
                        'in_footer' => false,
                    ],
                ],
                'style' => [
                    'src' => plugins_url('assets/library.css', $loader),
                    'deps' => [],
                    'enqueue_top_window' => true,
                    'enqueue_app_window' => false,
                ],
            ]);
        }

        private static function strings(): array
        {
            return [
                'title' => __('AI Agent Resources', 'pac-ai-library'),
                'search' => __('Search rules and commands…', 'pac-ai-library'),
                'all' => __('All', 'pac-ai-library'),
                'rules' => __('Rules', 'pac-ai-library'),
                'commands' => __('Commands', 'pac-ai-library'),
                'rule' => __('Rule', 'pac-ai-library'),
                'command' => __('Command', 'pac-ai-library'),
                'general' => __('General Divi', 'pac-ai-library'),
                'alwaysOn' => __('Always Use', 'pac-ai-library'),
                'installed' => __('Installed', 'pac-ai-library'),
                'updateAvailable' => __('Update available', 'pac-ai-library'),
                'install' => __('Install', 'pac-ai-library'),
                'update' => __('Update', 'pac-ai-library'),
                'remove' => __('Uninstall', 'pac-ai-library'),
                'working' => __('Working…', 'pac-ai-library'),
                'sendToAgent' => __('Send to Agent', 'pac-ai-library'),
                'sent' => __('Loaded into the AI Agent. Review it, then press Send.', 'pac-ai-library'),
                'refresh' => __('Update Library', 'pac-ai-library'),
                'tabLibrary' => __('Pee-Aye Creative', 'pac-ai-library'),
                'tabMine' => __('Mine', 'pac-ai-library'),
                'yours' => __('Your own', 'pac-ai-library'),
                'mineNone' => __('You have no Rules or Commands of your own yet. Add them in Divi Assistant, under AI Agent Helper.', 'pac-ai-library'),
                'loading' => __('Loading…', 'pac-ai-library'),
                'none' => __('No resources are available yet.', 'pac-ai-library'),
                'noMatch' => __('Nothing matches that search.', 'pac-ai-library'),
                'stale' => __('Showing the last saved copy, because the library could not be reached just now.', 'pac-ai-library'),
                'noAgent' => __('The Divi AI Agent was not found on this site, so resources cannot be installed.', 'pac-ai-library'),
                'loadFailed' => __('The library could not be loaded. Please try again.', 'pac-ai-library'),
                'requestFailed' => __('That did not work. Please try again.', 'pac-ai-library'),
                'builderLoading' => __('The builder is still loading. Please try again in a moment.', 'pac-ai-library'),
                'agentMissing' => __('The AI Agent did not open. Open it from the sidebar and try again.', 'pac-ai-library'),
            ];
        }
    }
endif;
