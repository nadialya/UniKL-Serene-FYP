<?php
require 'vendor/autoload.php'; // Include Cloudinary's autoloader

use Cloudinary\Configuration\Configuration;

// Configure Cloudinary
Configuration::instance([
    'cloud' => [
        'cloud_name' => '',        // Replace with your actual Cloudinary cloud name
        'api_key'    => '', // Replace with your actual API key
        'api_secret' => '', // Replace with your actual API secret
    ],
    'url' => [
        'secure' => true // Force HTTPS
    ]
]);
