<?php
// ===============================================
// ARCHIVO: api/dashboard/stats.php
// API para estadísticas del dashboard
// ===============================================

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

include_once '../config/database.php';

class DashboardAPI {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtiene estadísticas del dashboard
     */
    public function getStats() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode(["success" => false, "message" => "Método no permitido"]);
            return;
        }

        try {
            $stats = $this->getDashboardStats();
            $recent_appointments = $this->getRecentAppointments();
            $notifications = $this->getNotifications();

            echo json_encode([
                "success" => true,
                "data" => [
                    "stats" => $stats,
                    "recent_appointments" => $recent_appointments,
                    "notifications" => $notifications
                ]
            ]);

        } catch (Exception $e) {
            error_log("Error obteniendo estadísticas: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Error interno del servidor"]);
        }
    }

    /**
     * Obtiene estadísticas principales
     */
    private function getDashboardStats() {
        $query = "SELECT * FROM vista_estadisticas_dashboard";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Obtiene citas recientes
     */
    private function getRecentAppointments() {
        $query = "SELECT * FROM vista_citas_completa 
                  WHERE fecha_cita >= CURDATE() 
                  ORDER BY fecha_cita ASC, hora_cita ASC 
                  LIMIT 10";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Obtiene notificaciones del sistema
     */
    private function getNotifications() {
        $notifications = [];
        
        // Verificar citas de hoy
        $query = "SELECT COUNT(*) as count FROM citas WHERE DATE(fecha_cita) = CURDATE() AND estado = 'Programada'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $today_appointments = $stmt->fetch();
        
        if ($today_appointments['count'] > 0) {
            $notifications[] = [
                "type" => "info",
                "icon" => "fa-calendar",
                "title" => "Citas de Hoy",
                "message" => "Tienes {$today_appointments['count']} citas programadas para hoy"
            ];
        }

        // Verificar citas vencidas
        $query = "SELECT COUNT(*) as count FROM citas 
                  WHERE fecha_cita < CURDATE() AND estado = 'Programada'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $overdue_appointments = $stmt->fetch();
        
        if ($overdue_appointments['count'] > 0) {
            $notifications[] = [
                "type" => "warning",
                "icon" => "fa-exclamation-triangle",
                "title" => "Citas Vencidas",
                "message" => "Hay {$overdue_appointments['count']} citas que requieren atención"
            ];
        }

        return $notifications;
    }
}

// Ejecutar API de dashboard
$dashboardAPI = new DashboardAPI();
$dashboardAPI->getStats();
?>


