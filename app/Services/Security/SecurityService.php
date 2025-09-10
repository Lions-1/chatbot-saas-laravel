<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class SecurityService
{
    /**
     * Rate limit configuration
     */
    private const RATE_LIMITS = [
        'chat_message' => ['attempts' => 60, 'decay_minutes' => 1],
        'api_request' => ['attempts' => 100, 'decay_minutes' => 1],
        'search_query' => ['attempts' => 30, 'decay_minutes' => 1],
    ];

    /**
     * Check if request is rate limited
     */
    public function checkRateLimit(string $key, string $type = 'api_request'): bool
    {
        $config = self::RATE_LIMITS[$type] ?? self::RATE_LIMITS['api_request'];
        
        return RateLimiter::tooManyAttempts($key, $config['attempts']);
    }

    /**
     * Hit rate limiter for a key
     */
    public function hitRateLimit(string $key, string $type = 'api_request'): void
    {
        $config = self::RATE_LIMITS[$type] ?? self::RATE_LIMITS['api_request'];
        
        RateLimiter::hit($key, $config['decay_minutes'] * 60);
    }

    /**
     * Get remaining attempts for rate limit
     */
    public function remainingAttempts(string $key, string $type = 'api_request'): int
    {
        $config = self::RATE_LIMITS[$type] ?? self::RATE_LIMITS['api_request'];
        
        return RateLimiter::remaining($key, $config['attempts']);
    }

    /**
     * Sanitize user input to prevent XSS and injection attacks
     */
    public function sanitizeInput(string $input): string
    {
        // Remove HTML tags and encode special characters
        $sanitized = strip_tags($input);
        $sanitized = htmlspecialchars($sanitized, ENT_QUOTES, 'UTF-8');
        
        // Remove potentially dangerous characters
        $sanitized = preg_replace('/[<>"\']/', '', $sanitized);
        
        return trim($sanitized);
    }

    /**
     * Validate user message content
     */
    public function validateMessage(string $message): array
    {
        $errors = [];
        
        // Check message length
        if (strlen($message) > 4000) {
            $errors[] = 'Message too long (max 4000 characters)';
        }
        
        if (strlen($message) < 1) {
            $errors[] = 'Message cannot be empty';
        }
        
        // Check for suspicious patterns
        if ($this->containsSuspiciousContent($message)) {
            $errors[] = 'Message contains potentially harmful content';
        }
        
        return $errors;
    }

    /**
     * Check for suspicious content patterns
     */
    private function containsSuspiciousContent(string $content): bool
    {
        $suspiciousPatterns = [
            '/<script[^>]*>.*?<\/script>/i',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload\s*=/i',
            '/onerror\s*=/i',
            '/onclick\s*=/i',
            '/eval\s*\(/i',
            '/document\.write/i',
            '/window\.location/i',
            '/\.innerHTML/i',
        ];
        
        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Generate secure session token
     */
    public function generateSecureToken(int $length = 32): string
    {
        return Str::random($length);
    }

    /**
     * Hash sensitive data
     */
    public function hashSensitiveData(string $data): string
    {
        return hash('sha256', $data . config('app.key'));
    }

    /**
     * Validate domain for CORS
     */
    public function isValidOrigin(string $origin, array $allowedDomains): bool
    {
        $parsedUrl = parse_url($origin);
        
        if (!$parsedUrl || !isset($parsedUrl['host'])) {
            return false;
        }
        
        $host = $parsedUrl['host'];
        
        foreach ($allowedDomains as $allowedDomain) {
            if ($this->domainMatches($host, $allowedDomain)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if domain matches pattern (supports wildcards)
     */
    private function domainMatches(string $host, string $pattern): bool
    {
        // Convert wildcard pattern to regex
        $regexPattern = str_replace(['*', '.'], ['.*', '\.'], $pattern);
        $regexPattern = '/^' . $regexPattern . '$/i';
        
        return preg_match($regexPattern, $host) === 1;
    }

    /**
     * Check for potential SQL injection patterns
     */
    public function containsSqlInjection(string $input): bool
    {
        $sqlPatterns = [
            '/\b(SELECT|INSERT|UPDATE|DELETE|DROP|UNION|EXEC|EXECUTE)\b/i',
            '/[\'";]/',
            '/--/',
            '/\/\*.*\*\//',
            '/\b(OR|AND)\s+\d+\s*=\s*\d+/i',
            '/\b(OR|AND)\s+[\'"].*[\'"].*=/i',
        ];
        
        foreach ($sqlPatterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Log security event
     */
    public function logSecurityEvent(string $event, array $data = []): void
    {
        $logData = [
            'event' => $event,
            'timestamp' => now()->toISOString(),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'data' => $data,
        ];
        
        // In production, this would log to security monitoring system
        logger()->channel('security')->warning($event, $logData);
    }

    /**
     * Check if IP is in allowlist
     */
    public function isIpAllowed(string $ip, array $allowedIps = []): bool
    {
        if (empty($allowedIps)) {
            return true; // No restrictions
        }
        
        foreach ($allowedIps as $allowedIp) {
            if ($this->ipMatches($ip, $allowedIp)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if IP matches pattern (supports CIDR notation)
     */
    private function ipMatches(string $ip, string $pattern): bool
    {
        if ($ip === $pattern) {
            return true;
        }
        
        // Support CIDR notation (e.g., 192.168.1.0/24)
        if (str_contains($pattern, '/')) {
            return $this->ipInCidr($ip, $pattern);
        }
        
        return false;
    }

    /**
     * Check if IP is in CIDR range
     */
    private function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr, 2);
        
        $ip = ip2long($ip);
        $subnet = ip2long($subnet);
        
        if ($ip === false || $subnet === false) {
            return false;
        }
        
        $mask = -1 << (32 - (int)$bits);
        $subnet &= $mask;
        
        return ($ip & $mask) === $subnet;
    }

    /**
     * Create security headers for response
     */
    public function getSecurityHeaders(): array
    {
        return [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-XSS-Protection' => '1; mode=block',
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'",
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
        ];
    }

    /**
     * Validate file upload security
     */
    public function validateUpload(array $file): array
    {
        $errors = [];
        
        // Check file size (5MB limit)
        if ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'File too large (max 5MB)';
        }
        
        // Check allowed MIME types
        $allowedTypes = [
            'text/plain',
            'text/markdown',
            'application/pdf',
            'text/html',
            'text/csv',
        ];
        
        if (!in_array($file['type'], $allowedTypes)) {
            $errors[] = 'File type not allowed';
        }
        
        // Check file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['txt', 'md', 'pdf', 'html', 'csv'];
        
        if (!in_array($extension, $allowedExtensions)) {
            $errors[] = 'File extension not allowed';
        }
        
        return $errors;
    }
}