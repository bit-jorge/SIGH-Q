<?php
/**
 * API CORREGIDA para Pacientes - SIGH-Q
 * Archivo: api/patients/index.php
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Manejar preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

function sendResponse($success, $message, $data = null, $http_code = 200) {
    http_response_code($http_code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

function logError($message, $data = null) {
    error_log("[SIGHQ-PATIENTS] " . $message . ($data ? " - Data: " . json_encode($data) : ""));
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        logError("Error: No se pudo establecer conexión a la base de datos");
        sendResponse(false, "Error de conexión a la base de datos", null, 500);
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Obtener ID del paciente desde la URL
    $patient_id = null;
    $request_uri = $_SERVER['REQUEST_URI'];
    
    // Parsear la URL para obtener el ID
    if (preg_match('/\/patients\/(\d+)/', $request_uri, $matches)) {
        $patient_id = (int)$matches[1];
    }
    
    logError("Método: $method, ID: " . ($patient_id ?? 'null'), ['uri' => $request_uri]);
    
    switch ($method) {
        case 'GET':
            handleGet($conn, $patient_id);
            break;
        case 'POST':
            handlePost($conn);
            break;
        case 'PUT':
            handlePut($conn, $patient_id);
            break;
        case 'DELETE':
            handleDelete($conn, $patient_id);
            break;
        default:
            sendResponse(false, "Método HTTP no permitido: $method", null, 405);
    }
    
} catch (Exception $e) {
    logError("Error general en API", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
    sendResponse(false, "Error interno del servidor: " . $e->getMessage(), null, 500);
}

/**
 * Maneja peticiones GET
 */
function handleGet($conn, $patient_id) {
    try {
        if ($patient_id) {
            getPatient($conn, $patient_id);
        } else {
            getAllPatients($conn);
        }
    } catch (Exception $e) {
        logError("Error en GET", ['id' => $patient_id, 'error' => $e->getMessage()]);
        sendResponse(false, "Error al obtener pacientes: " . $e->getMessage(), null, 500);
    }
}

/**
 * Obtiene todos los pacientes
 */
function getAllPatients($conn) {
    $query = "SELECT 
                id,
                nombre_completo,
                dni,
                fecha_nacimiento,
                genero,
                telefono,
                email,
                direccion,
                estado,
                fecha_registro,
                TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) AS edad
              FROM pacientes 
              WHERE estado = 'activo' 
              ORDER BY nombre_completo";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $patients = $stmt->fetchAll();
    
    logError("Pacientes obtenidos", ['count' => count($patients)]);
    sendResponse(true, "Pacientes obtenidos correctamente", $patients);
}

/**
 * Obtiene un paciente específico
 */
function getPatient($conn, $patient_id) {
    $query = "SELECT * FROM pacientes WHERE id = :id AND estado = 'activo'";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $patient_id, PDO::PARAM_INT);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $patient = $stmt->fetch();
        sendResponse(true, "Paciente encontrado", $patient);
    } else {
        sendResponse(false, "Paciente no encontrado", null, 404);
    }
}

/**
 * Maneja peticiones POST (crear paciente)
 */
function handlePost($conn) {
    try {
        $input = file_get_contents('php://input');
        logError("Input POST recibido", ['input' => $input]);
        
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            sendResponse(false, "JSON inválido: " . json_last_error_msg(), null, 400);
        }
        
        // Validar datos requeridos
        if (!validatePatientData($data)) {
            return; // validatePatientData ya envía la respuesta de error
        }
        
        // Verificar si el DNI ya existe
        if (dniExists($conn, $data['dni'])) {
            sendResponse(false, "El DNI ya está registrado", null, 400);
        }
        
        createPatient($conn, $data);
        
    } catch (Exception $e) {
        logError("Error en POST", ['error' => $e->getMessage(), 'data' => $data ?? null]);
        sendResponse(false, "Error al crear paciente: " . $e->getMessage(), null, 500);
    }
}

/**
 * Crea un nuevo paciente
 */
function createPatient($conn, $data) {
    $query = "INSERT INTO pacientes 
              (nombre_completo, dni, fecha_nacimiento, genero, telefono, email, direccion, estado) 
              VALUES 
              (:nombre_completo, :dni, :fecha_nacimiento, :genero, :telefono, :email, :direccion, 'activo')";
    
    $stmt = $conn->prepare($query);
    
    $params = [
        ':nombre_completo' => $data['nombre_completo'],
        ':dni' => $data['dni'],
        ':fecha_nacimiento' => $data['fecha_nacimiento'],
        ':genero' => $data['genero'],
        ':telefono' => $data['telefono'] ?? null,
        ':email' => $data['email'] ?? null,
        ':direccion' => $data['direccion'] ?? null
    ];
    
    logError("Creando paciente", ['params' => $params]);
    
    if ($stmt->execute($params)) {
        $patient_id = $conn->lastInsertId();
        sendResponse(true, "Paciente creado correctamente", ['id' => $patient_id]);
    } else {
        $error = $stmt->errorInfo();
        logError("Error SQL al crear paciente", ['error' => $error]);
        sendResponse(false, "Error al guardar el paciente en la base de datos", null, 500);
    }
}

/**
 * Maneja peticiones PUT (actualizar paciente)
 */
function handlePut($conn, $patient_id) {
    if (!$patient_id) {
        sendResponse(false, "ID de paciente requerido para actualización", null, 400);
    }
    
    try {
        $input = file_get_contents('php://input');
        logError("Input PUT recibido", ['input' => $input, 'id' => $patient_id]);
        
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            sendResponse(false, "JSON inválido: " . json_last_error_msg(), null, 400);
        }
        
        // Validar datos
        if (!validatePatientData($data)) {
            return;
        }
        
        // Verificar si el DNI ya existe (excluyendo el paciente actual)
        if (dniExists($conn, $data['dni'], $patient_id)) {
            sendResponse(false, "El DNI ya está registrado por otro paciente", null, 400);
        }
        
        updatePatient($conn, $patient_id, $data);
        
    } catch (Exception $e) {
        logError("Error en PUT", ['id' => $patient_id, 'error' => $e->getMessage()]);
        sendResponse(false, "Error al actualizar paciente: " . $e->getMessage(), null, 500);
    }
}

/**
 * Actualiza un paciente
 */
function updatePatient($conn, $patient_id, $data) {
    $query = "UPDATE pacientes SET 
              nombre_completo = :nombre_completo,
              dni = :dni,
              fecha_nacimiento = :fecha_nacimiento,
              genero = :genero,
              telefono = :telefono,
              email = :email,
              direccion = :direccion
              WHERE id = :id";
    
    $stmt = $conn->prepare($query);
    
    $params = [
        ':nombre_completo' => $data['nombre_completo'],
        ':dni' => $data['dni'],
        ':fecha_nacimiento' => $data['fecha_nacimiento'],
        ':genero' => $data['genero'],
        ':telefono' => $data['telefono'] ?? null,
        ':email' => $data['email'] ?? null,
        ':direccion' => $data['direccion'] ?? null,
        ':id' => $patient_id
    ];
    
    logError("Actualizando paciente", ['params' => $params]);
    
    if ($stmt->execute($params)) {
        sendResponse(true, "Paciente actualizado correctamente");
    } else {
        $error = $stmt->errorInfo();
        logError("Error SQL al actualizar paciente", ['error' => $error]);
        sendResponse(false, "Error al actualizar el paciente en la base de datos", null, 500);
    }
}

/**
 * Maneja peticiones DELETE (eliminar paciente)
 */
function handleDelete($conn, $patient_id) {
    if (!$patient_id) {
        sendResponse(false, "ID de paciente requerido para eliminación", null, 400);
    }
    
    try {
        // Verificar si el paciente tiene citas futuras
        $query = "SELECT COUNT(*) as count FROM citas 
                  WHERE paciente_id = :id 
                  AND fecha_cita >= CURDATE() 
                  AND estado IN ('Programada', 'En_Curso')";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $patient_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            sendResponse(false, "No se puede eliminar el paciente porque tiene {$result['count']} citas programadas", null, 400);
        }
        
        // Eliminación lógica
        $query = "UPDATE pacientes SET estado = 'inactivo' WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $patient_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            logError("Paciente eliminado", ['id' => $patient_id]);
            sendResponse(true, "Paciente eliminado correctamente");
        } else {
            sendResponse(false, "Error al eliminar el paciente", null, 500);
        }
        
    } catch (Exception $e) {
        logError("Error en DELETE", ['id' => $patient_id, 'error' => $e->getMessage()]);
        sendResponse(false, "Error al eliminar paciente: " . $e->getMessage(), null, 500);
    }
}

/**
 * Valida los datos del paciente
 */
function validatePatientData($data) {
    if (empty($data['nombre_completo']) || empty($data['dni']) || 
        empty($data['fecha_nacimiento']) || empty($data['genero'])) {
        sendResponse(false, "Campos obligatorios faltantes: nombre_completo, dni, fecha_nacimiento, genero", null, 400);
        return false;
    }
    
    // Validar DNI (8 dígitos)
    if (!preg_match('/^\d{8}$/', $data['dni'])) {
        sendResponse(false, "DNI debe tener exactamente 8 dígitos", null, 400);
        return false;
    }
    
    // Validar email si se proporciona
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, "Formato de email inválido", null, 400);
        return false;
    }
    
    // Validar fecha de nacimiento
    if (!validateDate($data['fecha_nacimiento'])) {
        sendResponse(false, "Formato de fecha inválido", null, 400);
        return false;
    }
    
    return true;
}

/**
 * Verifica si un DNI ya existe
 */
function dniExists($conn, $dni, $exclude_id = null) {
    $query = "SELECT id FROM pacientes WHERE dni = :dni AND estado = 'activo'";
    $params = [':dni' => $dni];
    
    if ($exclude_id) {
        $query .= " AND id != :exclude_id";
        $params[':exclude_id'] = $exclude_id;
    }
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    
    return $stmt->rowCount() > 0;
}

/**
 * Valida formato de fecha
 */
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

?>