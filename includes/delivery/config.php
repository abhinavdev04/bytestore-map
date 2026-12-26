<?php
/** Delivery settings. */
const SHOP_LOCATION = ['lat' => 27.688694103346183, 'lng' => 85.2897853661842];

// Rectangle around the Kathmandu Valley (an approximation of its real boundary)
const VALLEY_BOUNDS = ['south' => 27.57, 'north' => 27.82, 'west' => 85.19, 'east' => 85.55];

date_default_timezone_set('Asia/Kathmandu'); // "today" means today in Nepal

const MAX_STOPS = 25; // keeps requests to the public OSRM server small

if (!defined('OSRM_URL')) {
    define('OSRM_URL', getenv('OSRM_URL') ?: 'https://router.project-osrm.org');
}
