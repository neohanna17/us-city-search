<?php
/**
 * US Cities Database Search - WordPress Integration
 * Based on: https://github.com/kelvins/US-Cities-Database
 *
 * Usage: Add [us_city_search] shortcode to any page or post.
 *
 * Tables required (import us_cities.sql into your WordPress DB):
 *   US_STATES : ID, STATE_CODE, STATE_NAME
 *   US_CITIES : ID, ID_STATE, CITY, COUNTY, LATITUDE, LONGITUDE
 */

// --- AJAX handlers ---
add_action( 'wp_ajax_us_cities_search',        'us_cities_search_handler' );
add_action( 'wp_ajax_nopriv_us_cities_search', 'us_cities_search_handler' );

function us_cities_search_handler() {
    check_ajax_referer( 'us_cities_nonce', 'nonce' );
    global $wpdb;
    $search     = isset( $_GET['city'] )  ? sanitize_text_field( $_GET['city'] )  : '';
    $state_code = isset( $_GET['state'] ) ? sanitize_text_field( $_GET['state'] ) : '';
    $limit      = 20;
    if ( strlen( $search ) < 2 ) {
        wp_send_json_error( array( 'message' => 'Enter at least 2 characters.' ) );
    }
    $where  = array( 'c.CITY LIKE %s' );
    $params = array( '%' . $wpdb->esc_like( $search ) . '%' );
    if ( ! empty( $state_code ) ) {
        $where[]  = 's.STATE_CODE = %s';
        $params[] = strtoupper( $state_code );
    }
    $where_sql = implode( ' AND ', $where );
    $params[]  = $limit;
    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT c.ID, c.CITY, c.COUNTY, c.LATITUDE, c.LONGITUDE, s.STATE_CODE, s.STATE_NAME
             FROM US_CITIES c
             INNER JOIN US_STATES s ON s.ID = c.ID_STATE
             WHERE {$where_sql}
             ORDER BY c.CITY ASC
             LIMIT %d",
            $params
        ),
        ARRAY_A
    );
    if ( empty( $results ) ) {
        wp_send_json_error( array( 'message' => 'No cities found.' ) );
    }
    wp_send_json_success( $results );
}

// --- Shortcode ---
add_shortcode( 'us_city_search', 'us_city_search_shortcode' );

function us_city_search_shortcode() {
    global $wpdb;
    $states = $wpdb->get_results(
        "SELECT STATE_CODE, STATE_NAME FROM US_STATES ORDER BY STATE_NAME ASC",
        ARRAY_A
    );
    $state_options = '<option value="">All States</option>';
    foreach ( $states as $state ) {
        $state_options .= sprintf(
            '<option value="%s">%s</option>',
            esc_attr( $state['STATE_CODE'] ),
            esc_html( $state['STATE_NAME'] )
        );
    }
    us_city_search_enqueue();
    $html  = '<div id="us-city-search-wrap">';
    $html .= '<div class="us-city-search-controls">';
    $html .= '<input type="text" id="us-city-input" placeholder="Search city name..." autocomplete="off" minlength="2" />';
    $html .= '<select id="us-state-select">' . $state_options . '</select>';
    $html .= '<button id="us-city-btn">Search</button>';
    $html .= '</div>';
    $html .= '<div id="us-city-results"></div>';
    $html .= '</div>';
    return $html;
}

// --- Assets ---
function us_city_search_enqueue() {
    $handle = 'us-city-search';
    wp_enqueue_script( $handle, false, array( 'jquery' ), null, true );
    wp_add_inline_script( $handle, 'jQuery(function($){var ajaxurl="' . esc_js( admin_url( "admin-ajax.php" ) ) . '",nonce="' . esc_js( wp_create_nonce( "us_cities_nonce" ) ) . '";function doSearch(){var city=$("#us-city-input").val().trim(),state=$("#us-state-select").val(),$res=$("#us-city-results");if(city.length<2){$res.html("<p class="us-msg">Please enter at least 2 characters.</p>");return;}$res.html("<p class="us-msg">Searching...</p>");$.ajax({url:ajaxurl,method:"GET",data:{action:"us_cities_search",nonce:nonce,city:city,state:state},success:function(r){if(!r.success){$res.html("<p class="us-msg">"+r.data.message+"</p>");return;}var rows=r.data.map(function(c){return"<tr><td>"+c.CITY+"</td><td>"+c.COUNTY+"</td><td>"+c.STATE_NAME+" ("+c.STATE_CODE+")</td><td>"+c.LATITUDE+"</td><td>"+c.LONGITUDE+"</td></tr>";});$res.html("<table class="us-city-table"><thead><tr><th>City</th><th>County</th><th>State</th><th>Latitude</th><th>Longitude</th></tr></thead><tbody>"+rows.join("")+"</tbody></table>");},error:function(){$res.html("<p class="us-msg">An error occurred.</p>");}});}$("#us-city-btn").on("click",doSearch);$("#us-city-input").on("keydown",function(e){if(e.key==="Enter")doSearch();});});' );
    wp_register_style( $handle . "-style", false );
    wp_enqueue_style( $handle . "-style" );
    wp_add_inline_style( $handle . "-style", "#us-city-search-wrap{font-family:inherit;max-width:800px;margin:1.5rem 0}.us-city-search-controls{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:1rem}#us-city-input{flex:1 1 200px;padding:8px 12px;border:1px solid #ccc;border-radius:4px;font-size:1rem}#us-state-select{flex:0 1 160px;padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:1rem}#us-city-btn{padding:8px 18px;background:#0073aa;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:1rem}#us-city-btn:hover{background:#005f8d}.us-msg{color:#555;font-style:italic}.us-city-table{width:100%;border-collapse:collapse;font-size:.9rem}.us-city-table th,.us-city-table td{padding:7px 10px;border:1px solid #ddd;text-align:left}.us-city-table th{background:#f5f5f5;font-weight:600}.us-city-table tr:nth-child(even){background:#fafafa}" );
}
