<?php
/**
 * Configuración de Base de Datos Corregida - SIGH-Q
 * Archivo: api/config/database.php
 */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

class Database {
    // Configuración de conexión
    private $host = "localhost";
    private $db_name = "sighq_hospital";
    private $username = "root";
    private $password = "";
    private $charset = "utf8mb4";
    private $port = "3306";
    public $conn;

    /**
     * Obtiene la conexión a la base de datos con manejo de errores mejorado
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            // DSN con configuración completa
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset={$this->charset}";
            
            // Opciones de PDO optimizadas
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT        => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset} COLLATE {$this->charset}_spanish_ci"
            ];
            
            // Crear conexión PDO
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
            // Configurar zona horaria
            $this->conn->exec("SET time_zone = '-05:00'"); // Zona horaria de Perú
            
            // Log de conexión exitosa
            error_log("[SIGHQ-DB] Conexión exitosa a la base de datos");
            
        } catch(PDOException $e) {
            // Log detallado del error
            error_log("[SIGHQ-DB] Error de conexión: " . $e->getMessage());
            error_log("[SIGHQ-DB] DSN: " . $dsn);
            error_log("[SIGHQ-DB] Usuario: " . $this->username);
            
            // Lanzar excepción personalizada
            throw new Exception("Error de conexión a la base de datos: " . $e->getMessage());
        }

        return $this->conn;
    }
    
    /**
     * Verifica si la conexión está activa
     */
    public function isConnected() {
        try {
            if ($this->conn === null) {
                return false;
            }
            
            $stmt = $this->conn->query("SELECT 1");
            return $stmt !== false;
            
        } catch(PDOException $e) {
            error_log("[SIGHQ-DB] Conexión perdida: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Reconecta a la base de datos si es necesario
     */
    public function reconnect() {
        $this->conn = null;
        return $this->getConnection();
    }
    
    /**
     * Cierra la conexión
     */
    public function close() {
        $this->conn = null;
    }
    
    /**
     * Ejecuta una consulta simple para testing
     */
    public function testConnection() {
        try {
            if (!$this->conn) {
                $this->getConnection();
            }
            
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM pacientes");
            $result = $stmt->fetch();
            
            return [
                'success' => true,
                'message' => 'Conexión exitosa',
                'total_pacientes' => $result['total']
            ];
            
        } catch(Exception $e) {
            return [
                'success' => false,
                'message' => 'Error de conexión: ' . $e->getMessage()
            ];
        }
    }
}

// Función global para testing rápido
function testDatabaseConnection() {
    try {
        $db = new Database();
        $result = $db->testConnection();
        
        header('Content-Type: application/json');
        echo json_encode($result);
        
    } catch(Exception $e) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
}

// Si se accede directamente a este archivo, hacer test
if (basename($_SERVER['PHP_SELF']) === 'database.php') {
    testDatabaseConnection();
}
?>
