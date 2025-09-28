<?php
/**
 * API CORREGIDA para Citas Médicas - SIGH-Q
 * Archivo: api/appointments/index.php
 */

// Headers CORS mejorados
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Manejar preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluir configuración de base de datos
require_once '../config/database.php';

// Función para enviar respuesta JSON
function sendResponse($success, $message, $data = null, $http_code = 200) {
    http_response_code($http_code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

// Función para logs de debugging
function logError($message, $data = null) {
    error_log("[SIGHQ-APPOINTMENTS] " . $message . ($data ? " - Data: " . json_encode($data) : ""));
}

try {
    // Crear conexión a la base de datos
    $database = new Database();
    $conn = $database->getConnection();
    
    // Verificar conexión
    if (!$conn) {
        logError("Error: No se pudo establecer conexión a la base de datos");
        sendResponse(false, "Error de conexión a la base de datos", null, 500);
    }
    
    // Obtener método HTTP
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Obtener ID de cita si existe en la URL
    $request_uri = $_SERVER['REQUEST_URI'];
    $path_parts = explode('/', trim($request_uri, '/'));
    $appointment_id = null;
    
    // Buscar ID numérico en la URL
    foreach (array_reverse($path_parts) as $part) {
        if (is_numeric($part)) {
            $appointment_id = (int)$part;
            break;
        }
    }
    
    logError("Método: $method, ID: " . ($appointment_id ?? 'null'));
    
    // Manejar diferentes métodos HTTP
    switch ($method) {
        case 'GET':
            handleGet($conn, $appointment_id);
            break;
            
        case 'POST':
            handlePost($conn);
            break;
            
        case 'PUT':
            handlePut($conn, $appointment_id);
            break;
            
        case 'DELETE':
            handleDelete($conn, $appointment_id);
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
function handleGet($conn, $appointment_id) {
    try {
        if ($appointment_id) {
            // Obtener cita específica
            getAppointment($conn, $appointment_id);
        } else {
            // Obtener todas las citas
            getAllAppointments($conn);
        }
    } catch (Exception $e) {
        logError("Error en GET", ['id' => $appointment_id, 'error' => $e->getMessage()]);
        sendResponse(false, "Error al obtener citas: " . $e->getMessage(), null, 500);
    }
}

/**
 * Obtiene todas las citas
 */
function getAllAppointments($conn) {
    $query = "SELECT 
                c.id,
                c.fecha_cita,
                c.hora_cita,
                c.estado,
                c.motivo_consulta,
                c.observaciones,
                p.nombre_completo AS paciente,
                p.dni AS paciente_dni,
                u.nombre_completo AS doctor,
                e.nombre AS especialidad,
                c.fecha_creacion
              FROM citas c
              INNER JOIN pacientes p ON c.paciente_id = p.id
              INNER JOIN doctores d ON c.doctor_id = d.id
              INNER JOIN usuarios u ON d.usuario_id = u.id
              INNER JOIN especialidades e ON c.especialidad_id = e.id
              WHERE p.estado = 'activo'
              ORDER BY c.fecha_cita DESC, c.hora_cita DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $appointments = $stmt->fetchAll();
    
    logError("Citas obtenidas", ['count' => count($appointments)]);
    sendResponse(true, "Citas obtenidas correctamente", $appointments);
}

/**
 * Obtiene una cita específica
 */
function getAppointment($conn, $appointment_id) {
    $query = "SELECT 
                c.*,
                p.nombre_completo AS paciente_nombre,
                p.dni AS paciente_dni,
                u.nombre_completo AS doctor_nombre,
                e.nombre AS especialidad_nombre
              FROM citas c
              INNER JOIN pacientes p ON c.paciente_id = p.id
              INNER JOIN doctores d ON c.doctor_id = d.id
              INNER JOIN usuarios u ON d.usuario_id = u.id
              INNER JOIN especialidades e ON c.especialidad_id = e.id
              WHERE c.id = :id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $appointment_id, PDO::PARAM_INT);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $appointment = $stmt->fetch();
        sendResponse(true, "Cita encontrada", $appointment);
    } else {
        sendResponse(false, "Cita no encontrada", null, 404);
    }
}

/**
 * Maneja peticiones POST (crear cita)
 */
function handlePost($conn) {
    try {
        // Obtener datos JSON
        $input = file_get_contents('php://input');
        logError("Input POST recibido", ['input' => $input]);
        
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            sendResponse(false, "JSON inválido: " . json_last_error_msg(), null, 400);
        }
        
        // Validar datos requeridos
        $required_fields = ['paciente_id', 'doctor', 'fecha_cita', 'hora_cita', 'especialidad'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                sendResponse(false, "Campo requerido faltante: $field", null, 400);
            }
        }
        
        // Obtener ID del doctor
        $doctor_id = getDoctorId($conn, $data['doctor']);
        if (!$doctor_id) {
            sendResponse(false, "Doctor no encontrado: " . $data['doctor'], null, 400);
        }
        
        // Obtener ID de especialidad
        $especialidad_id = getEspecialidadId($conn, $data['especialidad']);
        if (!$especialidad_id) {
            sendResponse(false, "Especialidad no encontrada: " . $data['especialidad'], null, 400);
        }
        
        // Verificar disponibilidad
        if (!checkDisponibilidad($conn, $doctor_id, $data['fecha_cita'], $data['hora_cita'])) {
            sendResponse(false, "El doctor ya tiene una cita programada en ese horario", null, 400);
        }
        
        // Crear la cita
        createAppointment($conn, $data, $doctor_id, $especialidad_id);
        
    } catch (Exception $e) {
        logError("Error en POST", ['error' => $e->getMessage(), 'data' => $data ?? null]);
        sendResponse(false, "Error al crear cita: " . $e->getMessage(), null, 500);
    }
}

/**
 * Crea una nueva cita
 */
function createAppointment($conn, $data, $doctor_id, $especialidad_id) {
    $query = "INSERT INTO citas 
              (paciente_id, doctor_id, especialidad_id, fecha_cita, hora_cita, 
               motivo_consulta, observaciones, estado, usuario_creacion)
              VALUES 
              (:paciente_id, :doctor_id, :especialidad_id, :fecha_cita, :hora_cita,
               :motivo_consulta, :observaciones, :estado, 1)";
    
    $stmt = $conn->prepare($query);
    
    // Preparar parámetros
    $params = [
        ':paciente_id' => (int)$data['paciente_id'],
        ':doctor_id' => $doctor_id,
        ':especialidad_id' => $especialidad_id,
        ':fecha_cita' => $data['fecha_cita'],
        ':hora_cita' => $data['hora_cita'],
        ':motivo_consulta' => $data['observaciones'] ?? '',
        ':observaciones' => $data['observaciones'] ?? '',
        ':estado' => $data['estado'] ?? 'Programada'
    ];
    
    logError("Creando cita", ['params' => $params]);
    
    if ($stmt->execute($params)) {
        $appointment_id = $conn->lastInsertId();
        sendResponse(true, "Cita creada correctamente", ['id' => $appointment_id]);
    } else {
        $error = $stmt->errorInfo();
        logError("Error SQL al crear cita", ['error' => $error]);
        sendResponse(false, "Error al guardar la cita en la base de datos", null, 500);
    }
}

/**
 * Maneja peticiones PUT (actualizar cita)
 */
function handlePut($conn, $appointment_id) {
    if (!$appointment_id) {
        sendResponse(false, "ID de cita requerido para actualización", null, 400);
    }
    
    try {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            sendResponse(false, "JSON inválido", null, 400);
        }
        
        // Si solo se actualiza el estado
        if (isset($data['estado']) && count($data) === 1) {
            updateAppointmentStatus($conn, $appointment_id, $data['estado']);
            return;
        }
        
        // Actualización completa
        updateAppointment($conn, $appointment_id, $data);
        
    } catch (Exception $e) {
        logError("Error en PUT", ['id' => $appointment_id, 'error' => $e->getMessage()]);
        sendResponse(false, "Error al actualizar cita: " . $e->getMessage(), null, 500);
    }
}

/**
 * Actualiza solo el estado de una cita
 */
function updateAppointmentStatus($conn, $appointment_id, $estado) {
    $query = "UPDATE citas SET estado = :estado WHERE id = :id";
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute([':estado' => $estado, ':id' => $appointment_id])) {
        sendResponse(true, "Estado actualizado correctamente");
    } else {
        sendResponse(false, "Error al actualizar estado", null, 500);
    }
}

/**
 * Actualiza una cita completa
 */
function updateAppointment($conn, $appointment_id, $data) {
    // Implementar actualización completa
    $query = "UPDATE citas SET 
              estado = :estado,
              observaciones = :observaciones
              WHERE id = :id";
    
    $stmt = $conn->prepare($query);
    $params = [
        ':estado' => $data['estado'] ?? 'Programada',
        ':observaciones' => $data['observaciones'] ?? '',
        ':id' => $appointment_id
    ];
    
    if ($stmt->execute($params)) {
        sendResponse(true, "Cita actualizada correctamente");
    } else {
        sendResponse(false, "Error al actualizar cita", null, 500);
    }
}

/**
 * Maneja peticiones DELETE
 */
function handleDelete($conn, $appointment_id) {
    if (!$appointment_id) {
        sendResponse(false, "ID de cita requerido para eliminación", null, 400);
    }
    
    try {
        $query = "DELETE FROM citas WHERE id = :id";
        $stmt = $conn->prepare($query);
        
        if ($stmt->execute([':id' => $appointment_id])) {
            sendResponse(true, "Cita eliminada correctamente");
        } else {
            sendResponse(false, "Error al eliminar cita", null, 500);
        }
        
    } catch (Exception $e) {
        logError("Error en DELETE", ['id' => $appointment_id, 'error' => $e->getMessage()]);
        sendResponse(false, "Error al eliminar cita: " . $e->getMessage(), null, 500);
    }
}

/**
 * Obtiene ID del doctor por nombre
 */
function getDoctorId($conn, $doctor_name) {
    $query = "SELECT d.id 
              FROM doctores d 
              INNER JOIN usuarios u ON d.usuario_id = u.id 
              WHERE u.nombre_completo = :doctor_name 
              AND d.estado = 'activo'";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([':doctor_name' => $doctor_name]);
    
    if ($stmt->rowCount() > 0) {
        $result = $stmt->fetch();
        return $result['id'];
    }
    
    return null;
}

/**
 * Obtiene ID de especialidad por nombre
 */
function getEspecialidadId($conn, $especialidad_name) {
    $query = "SELECT id FROM especialidades 
              WHERE nombre = :especialidad_name 
              AND estado = 'activa'";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([':especialidad_name' => $especialidad_name]);
    
    if ($stmt->rowCount() > 0) {
        $result = $stmt->fetch();
        return $result['id'];
    }
    
    return null;
}

/**
 * Verifica disponibilidad de horario
 */
function checkDisponibilidad($conn, $doctor_id, $fecha, $hora, $exclude_id = null) {
    $query = "SELECT COUNT(*) as count 
              FROM citas 
              WHERE doctor_id = :doctor_id 
              AND fecha_cita = :fecha 
              AND hora_cita = :hora 
              AND estado != 'Cancelada'";
    
    $params = [
        ':doctor_id' => $doctor_id,
        ':fecha' => $fecha,
        ':hora' => $hora
    ];
    
    if ($exclude_id) {
        $query .= " AND id != :exclude_id";
        $params[':exclude_id'] = $exclude_id;
    }
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $result = $stmt->fetch();
    
    return $result['count'] == 0;
}

?>