// GDPR Consent Management for Widget Iframe
const GDPR_CONSENT_KEY = 'chat_widget_gdpr_consent';
const GDPR_CONSENT_EXPIRY = 'chat_widget_gdpr_expiry';

// Get consent duration from config (passed from PHP)
function getConsentDuration() {
    return window.ChatWidgetConfig?.privacy?.dataRetentionDays || 30;
}

function checkGdprConsent() {
    if (!window.ChatWidgetConfig?.privacy?.enableGDPRConsent) {
        return true;
    }
    
    const consent = localStorage.getItem(GDPR_CONSENT_KEY);
    const expiry = localStorage.getItem(GDPR_CONSENT_EXPIRY);
    
    if (!consent || !expiry) {
        return false;
    }
    
    // Check if consent has expired
    if (new Date().getTime() > parseInt(expiry)) {
        localStorage.removeItem(GDPR_CONSENT_KEY);
        localStorage.removeItem(GDPR_CONSENT_EXPIRY);
        return false;
    }
    
    return consent === 'true';
}

function handleGdprConsent(accepted) {
    const overlay = document.getElementById('gdpr-consent-overlay');
    
    if (accepted) {
        const consentDurationDays = getConsentDuration();
        const expiryTime = new Date().getTime() + (consentDurationDays * 24 * 60 * 60 * 1000);
        localStorage.setItem(GDPR_CONSENT_KEY, 'true');
        localStorage.setItem(GDPR_CONSENT_EXPIRY, expiryTime.toString());
        
        // Hide overlay and initialize widget
        if (overlay) overlay.classList.add('hidden');
        initializeWidget();
    } else {
        localStorage.setItem(GDPR_CONSENT_KEY, 'false');
        
        // Notify parent of consent decline
        if (window.parent && window.parent !== window) {
            // Get parent origin from referrer or document.referrer
            const parentOrigin = document.referrer ? new URL(document.referrer).origin : window.location.origin;
            window.parent.postMessage({
                type: 'widget:consent-declined',
                payload: { message: 'User declined GDPR consent' },
                widgetId: window.ChatWidgetConfig?.widgetId
            }, parentOrigin);
        }
        
        // Show decline message or close widget
        if (overlay) {
            overlay.innerHTML = '<div class="gdpr-consent-modal"><div class="gdpr-consent-title">Chat Disabled</div><div class="gdpr-consent-text">Chat functionality is disabled until you provide consent.</div></div>';
        }
    }
}

function initializeWidget() {
    // Only initialize if we have consent or GDPR is disabled
    if (!checkGdprConsent()) {
        return;
    }
    
    // Load the widget script
    loadWidgetScript();
}

function loadWidgetScript() {
    const script = document.createElement('script');
    // This will be replaced with actual asset URL from PHP
    script.src = window.ChatWidgetConfig._iframeChildAssetUrl;
    script.async = true;
    script.onload = function() {
        console.log('Widget iframe child loaded successfully');
    };
    script.onerror = function() {
        console.error('Failed to load widget iframe child script');
    };
    document.head.appendChild(script);
}

// Setup event handlers
function setupEventHandlers() {
    // Setup GDPR consent button handlers
    const acceptBtn = document.querySelector('.gdpr-consent-accept');
    const declineBtn = document.querySelector('.gdpr-consent-decline');
    
    if (acceptBtn) {
        acceptBtn.addEventListener('click', () => handleGdprConsent(true));
    }
    
    if (declineBtn) {
        declineBtn.addEventListener('click', () => handleGdprConsent(false));
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        setupEventHandlers();
        
        // Initialize based on GDPR settings
        if (window.ChatWidgetConfig?.privacy?.enableGDPRConsent) {
            if (checkGdprConsent()) {
                // Hide consent overlay and initialize
                const overlay = document.getElementById('gdpr-consent-overlay');
                if (overlay) overlay.classList.add('hidden');
                initializeWidget();
            }
        } else {
            // No GDPR required, initialize immediately
            initializeWidget();
        }
    });
} else {
    setupEventHandlers();
    
    // Initialize based on GDPR settings
    if (window.ChatWidgetConfig?.privacy?.enableGDPRConsent) {
        if (checkGdprConsent()) {
            // Hide consent overlay and initialize
            const overlay = document.getElementById('gdpr-consent-overlay');
            if (overlay) overlay.classList.add('hidden');
            initializeWidget();
        }
    } else {
        // No GDPR required, initialize immediately
        initializeWidget();
    }
}

// Expose functions globally for potential external use
window.handleGdprConsent = handleGdprConsent;
window.checkGdprConsent = checkGdprConsent;