<?php
/**
 * Archivo de prueba para verificar la conexión a la base de datos
 * Archivo: test_connection.php (colocar en la raíz del proyecto)
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test de Conexión - SIGH-Q</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px; 
            background: #f5f5f5; 
        }
        .container { 
            max-width: 800px; 
            margin: 0 auto; 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success { 
            color: #28a745; 
            background: #d4edda; 
            padding: 10px; 
            border-radius: 4px; 
            border-left: 4px solid #28a745;
            margin: 10px 0;
        }
        .error { 
            color: #dc3545; 
            background: #f8d7da; 
            padding: 10px; 
            border-radius: 4px; 
            border-left: 4px solid #dc3545;
            margin: 10px 0;
        }
        .info { 
            color: #17a2b8; 
            background: #d1ecf1; 
            padding: 10px; 
            border-radius: 4px; 
            border-left: 4px solid #17a2b8;
            margin: 10px 0;
        }
        .test-section {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        h2 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 5px;
        }
        pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            display: inline-block;
            margin: 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏥 SIGH-Q - Test de Conexión</h1>
        
        <?php
        echo '<div class="info">📍 <strong>Ubicación:</strong> ' . __FILE__ . '</div>';
        echo '<div class="info">⏰ <strong>Fecha:</strong> ' . date('Y-m-d H:i:s') . '</div>';
        ?>

        <!-- Test 1: Verificar PHP -->
        <div class="test-section">
            <h2>1. Verificación de PHP</h2>
            <?php
            echo '<div class="success">✅ PHP está funcionando correctamente</div>';
            echo '<div class="info">📊 <strong>Versión PHP:</strong> ' . phpversion() . '</div>';
            
            // Verificar extensiones necesarias
            $extensions = ['pdo', 'pdo_mysql', 'json', 'mbstring'];
            echo '<h3>Extensiones necesarias:</h3>';

            foreach ($extensions as $ext) {
                if (extension_loaded($ext)) {
                    echo '<div class="success">✅ ' . $ext . ' está instalada</div>';
                } else {
                    echo '<div class="error">❌ ' . $ext . ' no está instalada</div>';
                }
            }
            ?>
        </div>  
        <!-- Test 2: Verificar Conexión a la Base de Datos -->
        <div class="test-section">  
            <h2>2. Verificación de Conexión a la Base de Datos</h2>
            <?php
            require_once 'api/config/database.php';

            try {
                $database = new Database();
                $db = $database->getConnection();

                if ($db) {
                    echo '<div class="success">✅ Conexión a la base de datos exitosa</div>';

                    // Realizar una consulta simple
                    $stmt = $db->query("SELECT COUNT(*) as total FROM pacientes");
                    $result = $stmt->fetch();

                    echo '<div class="info">📊 <strong>Total de pacientes en la base de datos:</strong> ' . $result['total'] . '</div>';
                } else {
                    echo '<div class="error">❌ No se pudo conectar a la base de datos</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ Error de conexión: ' . $e->getMessage() . '</div>';
            }
            ?></div>
        <!-- Test 3: Verificar Escritura en Logs -->
        <div class="test-section">
            <h2>3. Verificación de Escritura en Logs</h2>
            <?php
            require_once 'api/utils/logger.php';

            try {
                Logger::info("Test de log - Información");
                Logger::warning("Test de log - Advertencia");
                Logger::error("Test de log - Error");
                Logger::debug("Test de log - Debug");

                echo '<div class="success">✅ Logs escritos correctamente en <code>api/logs/system.log</code></div>';
                echo '<pre>' . htmlspecialchars(file_get_contents('api/logs/system.log')) . '</pre>';
            } catch (Exception $e) {
                echo '<div class="error">❌ Error al escribir en logs: ' . $e->getMessage() . '</div>';
            }
            ?></div>
        <!-- Test 4: Verificar API de Dashboard -->
        <div class="test-section">  
            <h2>4. Verificación de API de Dashboard</h2>
            <?php
            $dashboardUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/sighq/api/dashboard/stats.php';

            echo '<a class="btn" href="' . $dashboardUrl . '" target="_blank">🔗 Probar API de Dashboard</a>';
            echo '<div class="info">➡️ Haga clic en el botón para abrir la API en una nueva pestaña.</div>';
            ?>
        </div>
        <!-- Test 5: Verificar API de Autenticación -->
        <div class="test-section">  
            <h2>5. Verificación de API de Autenticación</h2>
            <?php
            $authUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/sighq/api/auth/login.php';

            echo '<a class="btn" href="' . $authUrl . '" target="_blank">🔗 Probar API de Autenticación</a>';
            echo '<div class="info">➡️ Haga clic en el botón para abrir la API en una nueva pestaña.</div>';
            ?>
        </div>
        <div style="text-align: center; margin-top: 20px;">
            <small>© 2024 Hospital Quillabamba - SIGH-Q</small>
        </div>
    </div>
</body>
</html>

