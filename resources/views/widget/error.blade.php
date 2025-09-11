<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Widget Error</title>
    <meta name="robots" content="noindex, nofollow">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .error-container {
            background: white;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 400px;
            width: 100%;
        }
        
        .error-icon {
            font-size: 48px;
            margin-bottom: 16px;
            color: #dc3545;
        }
        
        .error-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 12px;
        }
        
        .error-message {
            font-size: 14px;
            color: #666;
            line-height: 1.5;
            margin-bottom: 20px;
        }
        
        .error-retry {
            background: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .error-retry:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">⚠️</div>
        <div class="error-title">Widget Unavailable</div>
        <div class="error-message">
            {{ $error ?? 'The chat widget is temporarily unavailable. Please try again later.' }}
        </div>
        <button class="error-retry" onclick="window.location.reload();">
            Retry
        </button>
    </div>
    
    <script>
        // Notify parent of error state
        if (window.parent && window.parent !== window) {
            window.parent.postMessage({
                type: 'widget:error',
                payload: {
                    message: @json($error ?? 'Widget unavailable')
                }
            }, '*');
        }
    </script>
</body>
</html>