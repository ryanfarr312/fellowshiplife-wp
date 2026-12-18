<?php
/*
Plugin Name: WP Multi Sort Subsites
Description: Sorts the WP Multi sites alphabetically
Author: HSS Web Development
*/

add_filter('get_blogs_of_user', function( $blogs ) {
    uasort( $blogs, function( $a, $b ) { 
        return strcasecmp( $a->blogname, $b->blogname );
    });
    return $blogs;
});