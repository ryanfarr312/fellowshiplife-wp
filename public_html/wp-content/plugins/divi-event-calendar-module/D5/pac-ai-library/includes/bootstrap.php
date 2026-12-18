<?php
if (!defined('ABSPATH')) {
    exit;
}

// Where the resource files are published. Override in wp-config.php to test against another site.
if (!defined('PAC_AI_LIBRARY_API_BASE_URL')) {
    define('PAC_AI_LIBRARY_API_BASE_URL', 'https://www.peeayecreative.com/wp-content/uploads/pac-api');
}

require_once __DIR__.'/class-pac-ai-library-resources.php';
require_once __DIR__.'/class-pac-ai-library-installer.php';
require_once __DIR__.'/class-pac-ai-library-rest.php';
require_once __DIR__.'/class-pac-ai-library-assets.php';

PAC_AI_Library_Rest::init();
PAC_AI_Library_Assets::init();
