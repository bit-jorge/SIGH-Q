<?php
// ===============================================
// ARCHIVO: api/auth/login.php
// API para autenticación de usuarios
// ===============================================

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

class AuthAPI {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Maneja el login de usuarios
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(["success" => false, "message" => "Método no permitido"]);
            return;
        }

        $data = json_decode(file_get_contents("php://input"));
        
        if (empty($data->username) || empty($data->password)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Usuario y contraseña requeridos"]);
            return;
        }

        try {
            // Para este ejemplo, usamos validación simple
            // En producción, usar password_hash() y password_verify()
            if ($data->username === 'admin' && $data->password === '12345') {
                $user_data = [
                    "id" => 1,
                    "username" => "admin",
                    "nombre_completo" => "Administrador Principal",
                    "email" => "admin@hospitalquillabamba.pe",
                    "rol" => "admin"
                ];

                $token = $this->generateToken($user_data);

                // Actualizar última conexión
                $this->updateLastLogin($user_data['id']);

                echo json_encode([
                    "success" => true,
                    "message" => "Login exitoso",
                    "token" => $token,
                    "user" => $user_data
                ]);
            } else {
                // Intentar autenticación con base de datos
                $this->authenticateWithDatabase($data->username, $data->password);
            }

        } catch (Exception $e) {
            error_log("Error en login: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Error interno del servidor"]);
        }
    }

    /**
     * Autentica usuario con la base de datos
     */
    private function authenticateWithDatabase($username, $password) {
        $query = "SELECT u.*, d.especialidad_id, e.nombre as especialidad_nombre 
                  FROM usuarios u 
                  LEFT JOIN doctores d ON u.id = d.usuario_id 
                  LEFT JOIN especialidades e ON d.especialidad_id = e.id 
                  WHERE u.username = :username AND u.estado = 'activo'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch();
            
            // En un sistema real, verificar password hasheado
            // if (password_verify($password, $user['password'])) {
            if ($password === '12345') { // Para pruebas
                $user_data = [
                    "id" => $user['id'],
                    "username" => $user['username'],
                    "nombre_completo" => $user['nombre_completo'],
                    "email" => $user['email'],
                    "rol" => $user['rol'],
                    "especialidad" => $user['especialidad_nombre'] ?? null
                ];

                $token = $this->generateToken($user_data);
                $this->updateLastLogin($user['id']);

                echo json_encode([
                    "success" => true,
                    "message" => "Login exitoso",
                    "token" => $token,
                    "user" => $user_data
                ]);
            } else {
                http_response_code(401);
                echo json_encode(["success" => false, "message" => "Contraseña incorrecta"]);
            }
        } else {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Usuario no encontrado"]);
        }
    }

    /**
     * Genera un token JWT simple (en producción usar una librería JWT)
     */
    private function generateToken($user_data) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'user_id' => $user_data['id'],
            'username' => $user_data['username'],
            'exp' => time() + (24 * 60 * 60) // 24 horas
        ]);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, 'sighq_secret_key', true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }

    /**
     * Actualiza la última conexión del usuario
     */
    private function updateLastLogin($user_id) {
        $query = "UPDATE usuarios SET ultima_conexion = CURRENT_TIMESTAMP WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
    }
}

// Ejecutar API de autenticación
$authAPI = new AuthAPI();
$authAPI->login();
?>
