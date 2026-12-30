<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$tests = [
    'raster-image.php',
    'persistent-json-cache.php',
    'reverse-geocoding.php',
    'geoapify.php',
    'compact-address.php',
    'reverse-geocoding-http.php',
    'configuration-form.php',
    'data-flow.php',
    'chunked-json-transfer.php',
    'debug-helper.php',
    'debug-flow.php',
    'variable-presentation.php',
    'variable-presentation-normalization.php',
    'geofence.php',
    'geofence-zones.php',
    'parent-connection.php',
    'visualization-asset.php',
    'openfreemap.php',
    'map-visualization.php',
    'svg-preview.php',
    'helper-translation.php',
    'json-style.php',
    'ipsview-html-page.php',
    'visualization-theme.php',
    'responsive-visualization.php',
    'visualization-theme-configuration.php',
    'ipsview-color-palette.php',
    'ipsview-font-catalog.php',
    'ipsview-style-profile.php',
    'ipsview-style-presets.php',
    'ipsview-control-theme.php',
    'ipsview-style-configuration.php',
    'ipsview-documentation.php',
    'ipsview-style-preset-source.php',
    'ipsview-style-profile-source.php',
    'ipsview-style.php',
    'ipsview-style-custom-copy.php',
    'ipsview-style-font-catalog.php',
    'ipsview-style-layout.php',
    'http-response.php',
    'symcon-oauth.php',
    'variable-helper.php',
    'date-helper.php'
];

foreach ($tests as $test) {
    require_once __DIR__ . '/' . $test;
}

// Isolated object-tree simulation defines its own Symcon API stubs.
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/ipsview-moved-output.php'), $exitCode);
if ($exitCode !== 0) {
    exit($exitCode);
}

// The provider simulation defines its own Symcon kernel and Visu Core functions.
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/visu-toolkit.php'), $exitCode);
if ($exitCode !== 0) {
    exit($exitCode);
}

// Isolated variable-search simulation defines its own Symcon API stubs.
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/variable-search.php'), $exitCode);
if ($exitCode !== 0) {
    exit($exitCode);
}

// Cross-library declarations are intentionally exercised in fresh PHP processes.
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/multiple-library-load.php'), $exitCode);
if ($exitCode !== 0) {
    exit($exitCode);
}

fwrite(STDOUT, "All helper tests passed.\n");
