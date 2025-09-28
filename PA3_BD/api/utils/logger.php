<?php
// ===============================================
// ARCHIVO: api/utils/logger.php
// Sistema de logging para debugging
// ===============================================

// Definir el modo debug si no está definido
if (!defined('DEBUG_MODE')) {
    define('DEBUG_MODE', false);
}

class Logger {
    private static $logFile = '../logs/system.log';
    
    /**
     * Registra una entrada en el log
     */
    public static function log($level, $message, $context = []) {
        if (!file_exists(dirname(self::$logFile))) {
            mkdir(dirname(self::$logFile), 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? json_encode($context) : '';
        $logEntry = "[$timestamp] [$level] $message $contextStr" . PHP_EOL;
        
        file_put_contents(self::$logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Log de información
     */
    public static function info($message, $context = []) {
        self::log('INFO', $message, $context);
    }
    
    /**
     * Log de error
     */
    public static function error($message, $context = []) {
        self::log('ERROR', $message, $context);
    }
    
    /**
     * Log de warning
     */
    public static function warning($message, $context = []) {
        self::log('WARNING', $message, $context);
    }
    
    /**
     * Log de debug
     */
    public static function debug($message, $context = []) {
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            self::log('DEBUG', $message, $context);
        }
    }
}

?>
