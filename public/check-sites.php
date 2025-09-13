<?php
require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Site;

// List all sites
echo "=== All Sites ===\n";
$sites = Site::with('settings')->get();

foreach ($sites as $site) {
    echo "\nSite ID: " . $site->id . "\n";
    echo "Domain: " . $site->domain . "\n";
    echo "Settings JSON: " . json_encode($site->settings_json, JSON_PRETTY_PRINT) . "\n";
    
    // Get widget config for this site
    $config = app()->make('App\Http\Controllers\Api\WidgetController')
        ->config(new Illuminate\Http\Request(['site_id' => $site->id]))
        ->getData();
        
    echo "Widget Config: " . json_encode($config, JSON_PRETTY_PRINT) . "\n";
    echo str_repeat("-", 50) . "\n";
}

echo "\nTo check a specific site, visit: check-site.php?site_id=YOUR_SITE_ID";
