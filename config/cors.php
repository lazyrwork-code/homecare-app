<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    
    // Allow specific HTTP methods
    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS', 'PATCH'],
    
    // Allow specific origins (update for production)
    'allowed_origins' => array_filter([
        env('APP_URL'),
        env('APP_FRONTEND_URL'), // Frontend URL dari environment
        env('APP_MOBILE_URL'),   // Mobile URL dari environment
        // Local development
        'http://localhost',
        'http://localhost:3000',
        'http://localhost:8000',
        'http://127.0.0.1:3000',
        'http://127.0.0.1:8000',
    ]),
    
    'allowed_origins_patterns' => [],
    
    // Allow specific headers
    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'Authorization', 'Accept', 'Origin'],
    
    // Expose specific response headers
    'exposed_headers' => ['Authorization', 'X-Total-Count'],
    
    // Cache preflight requests for 1 hour (3600 seconds)
    'max_age' => 3600,
    
    // Allow credentials (cookies, authorization headers)
    'supports_credentials' => true,
];

