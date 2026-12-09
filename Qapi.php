<?php
/**
 * API JSON para alumnos
 * Acciones: list, add, delete, update_photo, reset_selections, get_meta, set_meta
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$config = require __DIR__ . '/config.php';

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function db_connect(array $config): PDO {
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $config['db_host'],
        $config['db_name'],
        $config['db_charset']
    );
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function ensure_schema(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS students (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            photo MEDIUMTEXT NULL,
            selected TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(64) PRIMARY KEY,
            setting_value VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    // Límite por defecto
    $pdo->exec("
        INSERT IGNORE INTO settings (setting_key, setting_value)
        VALUES ('selection_limit', '5')
    ");
}

try {
    $pdo = db_connect($config);
    ensure_schema($pdo);
} catch (Throwable $e) {
    json_out([
        'ok' => false,
        'error' => 'No se pudo conectar a la base de datos. Revisa config.php y crea la base "selector_alumnos".',
        'detail' => $e->getMessage(),
    ], 500);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Leer JSON body si aplica
$raw = file_get_contents('php://input');
$body = [];
if ($raw) {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $body = $decoded;
        if (!$action && isset($body['action'])) {
            $action = $body['action'];
        }
    }
}

try {
    switch ($action) {
        case 'list': {
            $stmt = $pdo->query('SELECT id, name, photo, selected FROM students ORDER BY id ASC');
            $students = $stmt->fetchAll();
            foreach ($students as &$s) {
                $s['id'] = (int)$s['id'];
                $s['selected'] = (int)$s['selected'] === 1;
                $s['photo'] = $s['photo'] ?? '';
            }
            $limit = (int)$pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'selection_limit'")->fetchColumn();
            if ($limit < 1) $limit = 5;
            json_out(['ok' => true, 'students' => $students, 'limit' => $limit]);
        }

        case 'add': {
            $name = trim((string)($body['name'] ?? ''));
            $photo = (string)($body['photo'] ?? '');
            if ($name === '') {
                json_out(['ok' => false, 'error' => 'Escribe el nombre del alumno.'], 400);
            }
            if (mb_strlen($name) > 120) {
                json_out(['ok' => false, 'error' => 'El nombre es demasiado largo.'], 400);
            }
            // Validar data URL de imagen opcional
            if ($photo !== '' && !preg_match('#^data:image/(jpeg|jpg|png|gif|webp);base64,#i', $photo)) {
                json_out(['ok' => false, 'error' => 'Formato de imagen no válido.'], 400);
            }
            try {
                $stmt = $pdo->prepare('INSERT INTO students (name, photo) VALUES (?, ?)');
                $stmt->execute([$name, $photo !== '' ? $photo : null]);
                $id = (int)$pdo->lastInsertId();
                json_out([
                    'ok' => true,
                    'student' => [
                        'id' => $id,
                        'name' => $name,
                        'photo' => $photo,
                        'selected' => false,
                    ],
                ]);
            } catch (PDOException $e) {
                if ((int)$e->getCode() === 23000) {
                    json_out(['ok' => false, 'error' => 'Ese alumno ya está en la lista.'], 409);
                }
                throw $e;
            }
        }

        case 'delete': {
            $id = (int)($body['id'] ?? 0);
            if ($id < 1) {
                json_out(['ok' => false, 'error' => 'ID inválido.'], 400);
            }
            $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
            $stmt->execute([$id]);
            json_out(['ok' => true]);
        }

        case 'update_photo': {
            $id = (int)($body['id'] ?? 0);
            $photo = (string)($body['photo'] ?? '');
            if ($id < 1) {
                json_out(['ok' => false, 'error' => 'ID inválido.'], 400);
            }
            if ($photo !== '' && !preg_match('#^data:image/(jpeg|jpg|png|gif|webp);base64,#i', $photo)) {
                json_out(['ok' => false, 'error' => 'Formato de imagen no válido.'], 400);
            }
            $stmt = $pdo->prepare('UPDATE students SET photo = ? WHERE id = ?');
            $stmt->execute([$photo !== '' ? $photo : null, $id]);
            json_out(['ok' => true]);
        }

        case 'set_selected': {
            // Marca o desmarca un alumno como seleccionado
            $id = (int)($body['id'] ?? 0);
            $selected = !empty($body['selected']) ? 1 : 0;
            if ($id < 1) {
                json_out(['ok' => false, 'error' => 'ID inválido.'], 400);
            }
            $stmt = $pdo->prepare('UPDATE students SET selected = ? WHERE id = ?');
            $stmt->execute([$selected, $id]);
            json_out(['ok' => true]);
        }

        case 'reset_selections': {
            $pdo->exec('UPDATE students SET selected = 0');
            json_out(['ok' => true]);
        }

        case 'set_limit': {
            $limit = (int)($body['limit'] ?? 5);
            $limit = max(1, min(500, $limit));
            $stmt = $pdo->prepare("
                INSERT INTO settings (setting_key, setting_value) VALUES ('selection_limit', ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->execute([(string)$limit]);
            json_out(['ok' => true, 'limit' => $limit]);
        }

        default:
            json_out(['ok' => false, 'error' => 'Acción no válida.'], 400);
    }
} catch (Throwable $e) {
    json_out([
        'ok' => false,
        'error' => 'Error en el servidor.',
        'detail' => $e->getMessage(),
    ], 500);
}
