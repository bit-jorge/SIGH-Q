<?php
// ===============================================
// ARCHIVO: api/utils/validator.php
// Clase para validaciones comunes
// ===============================================

class Validator {
    
    /**
     * Valida DNI peruano
     */
    public static function validateDNI($dni) {
        return preg_match('/^\d{8}$/', $dni);
    }
    
    /**
     * Valida email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    /**
     * Valida teléfono peruano
     */
    public static function validatePhone($phone) {
        $cleaned = preg_replace('/\D/', '', $phone);
        return preg_match('/^(51)?[9]\d{8}$/', $cleaned);
    }
    
    /**
     * Valida fecha (formato YYYY-MM-DD)
     */
    public static function validateDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
    
    /**
     * Valida que una fecha no sea en el pasado
     */
    public static function validateFutureDate($date) {
        $inputDate = new DateTime($date);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        
        return $inputDate >= $today;
    }
    
    /**
     * Sanitiza string para base de datos
     */
    public static function sanitizeString($string) {
        return trim(htmlspecialchars($string, ENT_QUOTES, 'UTF-8'));
    }
}
?>
