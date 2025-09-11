@php
use App\Helpers\WidgetAssetHelper;
@endphp
<!DOCTYPE html>
<html lang="{{ $config['locale'] ?? 'en' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Widget - {{ $site->domain }}</title>
    
    <!-- Prevent indexing -->
    <meta name="robots" content="noindex, nofollow">
    
    <!-- Security headers -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="ALLOWALL">
    <meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
    
    <!-- Load widget CSS files -->
    @foreach(WidgetAssetHelper::getCssFiles() as $cssFile)
        <link rel="stylesheet" href="{{ $cssFile }}">
    @endforeach
    
    <!-- Load iframe-specific styles -->
    <link rel="stylesheet" href="{{ WidgetAssetHelper::iframeStylesAsset() }}">
</head>
<body>
    <!-- GDPR Consent Modal -->
    @if($config['privacy']['enableGDPRConsent'] ?? false)
    <div id="gdpr-consent-overlay" class="gdpr-consent-overlay">
        <div class="gdpr-consent-modal">
            <div class="gdpr-consent-title">Privacy & Consent</div>
            <div class="gdpr-consent-text">
                {{ $config['privacy']['consentMessage'] ?? 'We use cookies and collect data to improve your experience. Do you consent to data processing?' }}
                @if($config['privacy']['privacyPolicyUrl'] ?? false)
                <br><br>
                <a href="{{ $config['privacy']['privacyPolicyUrl'] }}" target="_blank" class="privacy-link">Privacy Policy</a>
                @endif
            </div>
            <div class="gdpr-consent-actions">
                <button class="gdpr-consent-btn gdpr-consent-accept">
                    Accept
                </button>
                <button class="gdpr-consent-btn gdpr-consent-decline">
                    Decline
                </button>
            </div>
        </div>
    </div>
    @endif
    
    <div id="widget-container"></div>
    
    <!-- Widget configuration and initialization -->
    <script nonce="{{ $nonce }}">
        // Set global configuration
        window.ChatWidgetConfig = @json($config);
        window.ChatWidgetConfig.apiEndpoint = @json($apiEndpoint);
        window.ChatWidgetConfig._iframeChildAssetUrl = @json(WidgetAssetHelper::iframeChildAsset());
        window.ChatWidgetIframe = true;
    </script>
    
    <!-- Load widget initialization script -->
    <script src="{{ WidgetAssetHelper::iframeInitAsset() }}" defer></script>
    
</body>
</html>