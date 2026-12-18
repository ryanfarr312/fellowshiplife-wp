<?php
// This file will create admin menu page.
class PacDecCreateAdminPage {
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'dec_create_admin_menu' ],6);
        add_action('admin_menu', [$this, 'dec_remove_default_sub_menu'], 999);
    }
    
    public function dec_create_admin_menu() {
        global $menu;

        $parent_slug = 'pee-aye-creative';
        $slug = 'divi-events-calendar';
        $capability = 'manage_options';
        $found = false;

        foreach ($menu as $item) {
            if (isset($item[2]) && $item[2] === $parent_slug) {
                $found = true;
                break;
            }
        }

        if (!$found) {
            add_menu_page(
                __( 'Pee-Aye Creative', $parent_slug ), // phpcs:ignore
                __( 'Pee-Aye Creative', $parent_slug ), // phpcs:ignore
                $capability,
                $parent_slug,
                '__return_null',
                PAC_DEC_PLUGIN_URL . 'dashboard/include/img/peey-aye-creative-admin-menu-logo.png'
            );
        }

        add_submenu_page(
            'pee-aye-creative',
            'Divi Events Calendar',
            'Divi Events Calendar',
            $capability,
            $slug,
            [ $this, 'pac_dec_menu_page' ]
        );
    }

    public function dec_remove_default_sub_menu(): void
    {
        remove_submenu_page('pee-aye-creative', 'pee-aye-creative');
    }

    public function pac_dec_menu_page() {
        echo '<div id="pac-dec-admin-app"><div id="pac-dec-admin-app-inner"></div></div>';
    }
}
new PacDecCreateAdminPage();