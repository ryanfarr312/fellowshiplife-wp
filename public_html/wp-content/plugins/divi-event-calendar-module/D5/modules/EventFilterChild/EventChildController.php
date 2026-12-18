<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

add_action('rest_api_init', 'register_custom_filter_api_endpoint');

function register_custom_filter_api_endpoint()
{
    register_rest_route('custom/v1', '/filter', array(
        'methods' => 'GET',
        'callback' => 'get_filter_data',
        'permission_callback' => 'decm_rest_permission_builder_data',
    ));
}

function get_filter_data(WP_REST_Request $request){

    $decm_tag_array = array();
    $decm_event_category = array();
    $decm_venue = array();
    $decm_venueCity = array();
    $decm_venueCountry = array();
    $decm_venueState = array();
    $decm_venueAddress = array();
    $decm_organizerData = array();
    $maximum_cost = tribe_get_maximum_cost();

    // Get tags with ID and name
    $tags = get_categories(array(
        'taxonomy' => 'post_tag',
    ));

    foreach ((array) $tags as $tag) {
        $decm_tag_array[] = array(
            'id' => $tag->term_id,
            'name' => $tag->name,
        );
    }

    // Get event categories with ID and name
    $categories = get_categories(array(
        'taxonomy' => 'tribe_events_cat',
    ));

    foreach ((array) $categories as $category) {
        $decm_event_category[] = array(
            'id' => $category->term_id,
            'name' => $category->name,
        );
    }

    // Get venues with ID and name
    $args = array(
        'post_type' => 'tribe_venue',
    );
    $loop = new WP_Query($args);
    while ($loop->have_posts()) : $loop->the_post();
        $post = get_post();
        $decm_venue[] = array(
            'id' => get_the_ID(),
            'name' => $post ? $post->post_title : 'Unknown Venue',
        );
        $decm_venueCity[] = tribe_get_city(get_the_ID());
        $decm_venueCountry[] = tribe_get_country(get_the_ID());
        $decm_venueState[] = tribe_get_province(get_the_ID());
        $decm_venueAddress[] = tribe_get_address(get_the_ID());
    endwhile;

    // Get organizers with ID and name
    $organizers = tribe_get_organizers();

    foreach ((array) $organizers as $organizer) {
        $decm_organizerData[] = array(
            'id' => $organizer->ID,
            'name' => $organizer->post_title,
        );
    }

    $decm_filterData = array(
        'tag' => $decm_tag_array,
        'category' => $decm_event_category,
        'venue' => $decm_venue,
        'city' => $decm_venueCity,
        'country' => $decm_venueCountry,
        'state' => $decm_venueState,
        'address' => $decm_venueAddress,
        'organizer' => $decm_organizerData,
        'maxCost' => $maximum_cost,
    );

    return new WP_REST_Response($decm_filterData, 200);
}