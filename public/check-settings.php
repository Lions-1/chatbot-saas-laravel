<?php
require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Site;
use App\Models\Setting;

// Get the first site for testing
$site = Site::first();

if (!$site) {
    die("No sites found in the database.\n");
}

echo "=== Site Settings ===\n";
echo "Site ID: " . $site->id . "\n";
echo "Domain: " . $site->domain . "\n";
echo "Settings JSON: " . json_encode($site->settings_json, JSON_PRETTY_PRINT) . "\n\n";

// Get all settings for this site
$settings = Setting::where('site_id', $site->id)->get();

echo "=== Database Settings ===\n";
foreach ($settings as $setting) {
    echo "{$setting->key}: " . json_encode($setting->value_json) . "\n";
}

// Test the widget config endpoint
echo "\n=== Widget Config Test ===\n";
$config = app()->make('App\Http\Controllers\Api\WidgetController')
    ->config(new Illuminate\Http\Request(['site_id' => $site->id]))
    ->getData();

echo "Widget Config: " . json_encode($config, JSON_PRETTY_PRINT) . "\n";
