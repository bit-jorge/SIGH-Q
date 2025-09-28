<?php
// ===============================================
// ARCHIVO: api/utils/cors.php
// Utilidades para CORS y headers
// ===============================================

class CorsHandler {
    public static function handleCors() {
        // Permitir CORS desde localhost para desarrollo
        if (isset($_SERVER['HTTP_ORIGIN'])) {
            $allowed_origins = [
                'http://localhost',
                'http://127.0.0.1',
                'http://localhost:3000',
                'http://localhost:8080'
            ];
            
            if (in_array($_SERVER['HTTP_ORIGIN'], $allowed_origins)) {
                header("Access-Control-Allow-Origin: " . $_SERVER['HTTP_ORIGIN']);
            }
        }
        
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Max-Age: 86400");
        
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'])) {
                header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
            }
            
            if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'])) {
                header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");
            }
            
            exit(0);
        }
    }
}
?>
