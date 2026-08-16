<?php

// Controlador de mensajería interna.
// Aquí se cargan mensajes y se publica un nuevo mensaje en el canal.
class MensajeController {
    public function index() {
        // Chequear si se solicita respuesta JSON para AJAX
        if (isset($_GET['ajax'])) {
            if ($_GET['ajax'] === 'messages') {
                $this->getMessagesAjax();
                return;
            } elseif ($_GET['ajax'] === 'group') {
                $this->getGroupMessagesAjax();
                return;
            } elseif ($_GET['ajax'] === 'private') {
                $this->getPrivateMessagesAjax();
                return;
            } elseif ($_GET['ajax'] === 'toggleNotifications') {
                $this->toggleChatNotificationsAjax();
                return;
            } elseif ($_GET['ajax'] === 'chatNotifications') {
                $this->getChatNotificationsAjax();
                return;
            } elseif ($_GET['ajax'] === 'send') {
                $this->enviarAjax();
                return;
            } elseif ($_GET['ajax'] === 'users') {
                $this->searchUsersAjax();
                return;
            } elseif ($_GET['ajax'] === 'createGroup') {
                $this->createGroupAjax();
                return;
            } elseif ($_GET['ajax'] === 'editGroup') {
                $this->editGroupAjax();
                return;
            } elseif ($_GET['ajax'] === 'deleteGroup') {
                $this->deleteGroupAjax();
                return;
            } elseif ($_GET['ajax'] === 'startPrivateChat') {
                $this->startPrivateChatAjax();
                return;
            }
        }

        $conn = get_db_connection();
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
        $accion = $_GET['action'] ?? 'general';
        $chatKey = trim($_GET['chat_key'] ?? '');
        $grupoId = (int) ($_GET['id'] ?? 0);
        $query = trim($_GET['q'] ?? '');
        $createGroupError = '';
        $selectedPrivatePartnerId = 0;
        $selectedPrivatePartnerName = '';
        $usuarios = [];

        // Carga grupos reales desde la base de datos incluyendo conteo de miembros.
        $grupos = [];
        if ($usuario_id) {
            $sql = 'SELECT g.*, (SELECT COUNT(*) FROM grupo_miembros gm2 WHERE gm2.grupo_id = g.id) as miembros FROM grupos g INNER JOIN grupo_miembros gm ON g.id = gm.grupo_id WHERE gm.usuario_id = ? GROUP BY g.id ORDER BY g.fecha_creacion DESC';
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $usuario_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $grupos = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
        }

        // Soporte para búsqueda AJAX de usuarios (devuelve JSON)
        if (isset($_GET['ajax']) && $_GET['ajax'] === 'users') {
            $q = trim($_GET['q'] ?? '');
            $results = [];
            if ($usuario_id) {
                if ($q !== '') {
                    $searchTerm = '%' . $q . '%';
                    $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? AND (nombre_completo LIKE ? OR correo LIKE ?) ORDER BY nombre_completo ASC LIMIT 40');
                    $stmt->bind_param('iss', $usuario_id, $searchTerm, $searchTerm);
                } else {
                    $empresa_id = $_SESSION['empresa_id'] ?? null;
                    if ($empresa_id) {
                        $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? AND empresa_id = ? ORDER BY nombre_completo ASC LIMIT 40');
                        $stmt->bind_param('ii', $usuario_id, $empresa_id);
                    } else {
                        $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? ORDER BY nombre_completo ASC LIMIT 40');
                        $stmt->bind_param('i', $usuario_id);
                    }
                }
                if ($stmt) {
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $results = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
                    $stmt->close();
                }
            }
            header('Content-Type: application/json');
            echo json_encode($results);
            exit;
        }

        if ($accion === 'crear_grupo' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $createGroupError = 'Solicitud no válida.';
            } else {
            $nombre = trim($_POST['group_nombre'] ?? '');
            $descripcion = trim($_POST['group_descripcion'] ?? '');
            $miembros = array_filter(array_map('intval', $_POST['group_miembros'] ?? []));
            if ($nombre === '') {
                $createGroupError = 'El nombre del grupo es obligatorio.';
            } elseif (empty($miembros)) {
                $createGroupError = 'Selecciona al menos un miembro para el grupo.';
            } else {
                $conn = get_db_connection();
                $stmt = $conn->prepare('INSERT INTO grupos (nombre, descripcion, creado_por_id, creado_por_nombre) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssis', $nombre, $descripcion, $usuario_id, $usuario_nombre);
                $stmt->execute();
                $nuevoId = $conn->insert_id;
                $stmt->close();
                $miembros[] = $usuario_id;
                $miembros = array_unique($miembros);
                $stmtMembers = $conn->prepare('INSERT INTO grupo_miembros (grupo_id, usuario_id) VALUES (?, ?)');
                foreach ($miembros as $miembro_id) {
                    $stmtMembers->bind_param('ii', $nuevoId, $miembro_id);
                    $stmtMembers->execute();
                }
                $stmtMembers->close();
                header('Location: ' . BASE_URL . '?page=mensajes&action=grupo&id=' . $nuevoId);
                exit;
            }
            }
        }

        // Carga chats privados previos.
        $privados = [];
        if ($usuario_id) {
            $stmt = $conn->prepare('SELECT DISTINCT chat_key, destinatario_id, usuario_id, canal FROM mensajes WHERE chat_type = ? AND (usuario_id = ? OR destinatario_id = ?) ORDER BY fecha_creacion DESC');
            $chatType = 'private';
            $stmt->bind_param('sii', $chatType, $usuario_id, $usuario_id);
            $stmt->execute();
            $seen = [];
            $res = $stmt->get_result();
            while ($res && ($row = $res->fetch_assoc())) {
                if (empty($row['chat_key']) || isset($seen[$row['chat_key']])) {
                    continue;
                }
                $seen[$row['chat_key']] = true;
                $otherId = ($row['usuario_id'] === $usuario_id) ? $row['destinatario_id'] : $row['usuario_id'];
                $otherName = $this->getUserName($otherId);
                if ($query === '' || stripos($otherName, $query) !== false) {
                    $privados[] = [
                        'chat_key' => $row['chat_key'],
                        'nombre' => $otherName,
                        'canal' => $row['canal'],
                        'destinatario_id' => $otherId
                    ];
                }
            }
            $stmt->close();
        }

        if ($usuario_id) {
            if ($query !== '') {
                $searchTerm = '%' . $query . '%';
                $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? AND (nombre_completo LIKE ? OR correo LIKE ?) ORDER BY nombre_completo ASC LIMIT 30');
                $stmt->bind_param('iss', $usuario_id, $searchTerm, $searchTerm);
            } else {
                $empresa_id = $_SESSION['empresa_id'] ?? null;
                if ($empresa_id) {
                    $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? AND empresa_id = ? ORDER BY nombre_completo ASC LIMIT 30');
                    $stmt->bind_param('ii', $usuario_id, $empresa_id);
                } else {
                    $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? ORDER BY nombre_completo ASC LIMIT 30');
                    $stmt->bind_param('i', $usuario_id);
                }
            }
            if ($stmt) {
                $stmt->execute();
                $res = $stmt->get_result();
                $usuarios = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
                $stmt->close();
            }
        }

        // Conversación seleccionada.
        $mensajes = [];
        $grupo = null;
        $members = [];
        $chatLabel = 'General';
        if ($accion === 'grupo' && $grupoId > 0) {
            $stmt = $conn->prepare('SELECT * FROM grupos WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $grupoId);
            $stmt->execute();
            $res = $stmt->get_result();
            $grupo = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            $chatLabel = $grupo['nombre'] ?? 'Grupo';
            $stmt = $conn->prepare('SELECT * FROM mensajes WHERE chat_type = ? AND chat_id = ? ORDER BY fecha_creacion ASC');
            $chatType = 'group';
            $stmt->bind_param('si', $chatType, $grupoId);
            $stmt->execute();
            $res = $stmt->get_result();
            $mensajes = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();

            if ($grupo) {
                $stmt = $conn->prepare('SELECT u.id, u.nombre_completo FROM usuarios u INNER JOIN grupo_miembros gm ON u.id = gm.usuario_id WHERE gm.grupo_id = ?');
                $stmt->bind_param('i', $grupoId);
                $stmt->execute();
                $res = $stmt->get_result();
                $members = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
                $stmt->close();
            }
        } elseif ($accion === 'chat' && $chatKey !== '') {
            $chatLabel = $this->getChatPartnerName($chatKey, $usuario_id) ?: 'Chat privado';
            $stmt = $conn->prepare('SELECT * FROM mensajes WHERE chat_type = ? AND chat_key = ? ORDER BY fecha_creacion ASC');
            $chatType = 'private';
            $stmt->bind_param('ss', $chatType, $chatKey);
            $stmt->execute();
            $res = $stmt->get_result();
            $mensajes = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
            $ids = array_filter(array_map('intval', explode('-', $chatKey)));
            if (count($ids) === 2) {
                $selectedPrivatePartnerId = ($ids[0] === $usuario_id) ? $ids[1] : $ids[0];
                $selectedPrivatePartnerName = $this->getUserName($selectedPrivatePartnerId);
            }
        } else {
            $stmt = $conn->prepare('SELECT * FROM mensajes WHERE chat_type = ? ORDER BY fecha_creacion ASC');
            $chatType = 'general';
            $stmt->bind_param('s', $chatType);
            $stmt->execute();
            $res = $stmt->get_result();
            $mensajes = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
        }

        require_once __DIR__ . '/../views/mensajes/index.php';
    }

    public function enviar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_post_csrf_or_json($_POST['csrf_token'] ?? '');

            $contenido = trim($_POST['contenido'] ?? '');
            $canal = trim($_POST['canal'] ?? 'General');
            $chatType = trim($_POST['chat_type'] ?? 'general');
            $chatId = (int) ($_POST['chat_id'] ?? 0);
            $destinoId = (int) ($_POST['destino_id'] ?? 0);
            $chatKey = trim($_POST['chat_key'] ?? '');
            $usuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
            $usuario_id = $_SESSION['usuario_id'] ?? null;
            $response = ['success' => false];

            if ($contenido !== '') {
                $conn = get_db_connection();
                if ($chatType === 'private') {
                    $ids = array_filter(array_map('intval', explode('-', $chatKey)));
                    if ($destinoId <= 0 && count($ids) === 2) {
                        $otherId = ($ids[0] === $usuario_id) ? $ids[1] : $ids[0];
                        $destinoId = $otherId;
                    }
                    if ($usuario_id && $destinoId > 0) {
                        $ids = [$usuario_id, $destinoId];
                        sort($ids);
                        $chatKey = implode('-', $ids);
                        $chatId = null;
                    }
                }
                $stmt = $conn->prepare('INSERT INTO mensajes (usuario, usuario_id, contenido, canal, chat_type, chat_id, destinatario_id, chat_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('sisssiis', $usuario, $usuario_id, $contenido, $canal, $chatType, $chatId, $destinoId, $chatKey);
                $stmt->execute();
                $stmt->close();
                $response = [
                    'success' => true,
                    'usuario' => $usuario,
                    'contenido' => nl2br(htmlspecialchars($contenido, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')),
                    'fecha' => date('Y-m-d H:i:s')
                ];
            }

            json_response($response);
        }
    }

    private function getUserName($id) {
        $id = (int) $id;
        if ($id <= 0) return 'Desconocido';
        $conn = get_db_connection();
        $stmt = $conn->prepare('SELECT nombre_completo FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['nombre_completo'] ?? 'Usuario';
    }

    private function getChatPartnerName($chatKey, $currentUserId) {
        $ids = array_filter(array_map('intval', explode('-', $chatKey)));
        if (count($ids) !== 2) {
            return 'Chat privado';
        }
        $otherId = ($ids[0] === $currentUserId) ? $ids[1] : $ids[0];
        return $this->getUserName($otherId);
    }

    private function getLastReadMessageId($conn, $usuarioId, $chatType, $chatKey = null, $chatId = null) {
        if ($chatType === 'group') {
            $groupKey = 'group-' . (int) $chatId;
            $stmt = $conn->prepare('SELECT last_message_id FROM chat_lecturas WHERE usuario_id = ? AND chat_type = ? AND chat_key = ? LIMIT 1');
            $stmt->bind_param('iss', $usuarioId, $chatType, $groupKey);
        } else {
            $normalizedKey = ($chatType === 'general') ? 'general' : (string) $chatKey;
            $stmt = $conn->prepare('SELECT last_message_id FROM chat_lecturas WHERE usuario_id = ? AND chat_type = ? AND chat_key = ? LIMIT 1');
            $stmt->bind_param('iss', $usuarioId, $chatType, $normalizedKey);
        }

        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $baseline = $this->getChatLastMessageId($conn, $chatType, $chatKey, $chatId);

        if (!$row || (int) ($row['last_message_id'] ?? 0) <= 0) {
            $this->markChatAsRead($conn, $usuarioId, $chatType, $chatKey, $chatId, $baseline);
            return $baseline;
        }

        return (int) ($row['last_message_id'] ?? 0);
    }

    private function getChatLastMessageId($conn, $chatType, $chatKey = null, $chatId = null) {
        if ($chatType === 'group') {
            $stmt = $conn->prepare('SELECT MAX(id) as last_id FROM mensajes WHERE chat_type = ? AND chat_id = ?');
            $stmt->bind_param('si', $chatType, $chatId);
        } elseif ($chatType === 'general') {
            $stmt = $conn->prepare('SELECT MAX(id) as last_id FROM mensajes WHERE chat_type = ?');
            $stmt->bind_param('s', $chatType);
        } else {
            $normalizedKey = (string) $chatKey;
            $stmt = $conn->prepare('SELECT MAX(id) as last_id FROM mensajes WHERE chat_type = ? AND chat_key = ?');
            $stmt->bind_param('ss', $chatType, $normalizedKey);
        }

        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) ($row['last_id'] ?? 0);
    }

    private function markChatAsRead($conn, $usuarioId, $chatType, $chatKey = null, $chatId = null, $lastMessageId = 0) {
        if ($chatType === 'group') {
            $groupKey = 'group-' . (int) $chatId;
            $stmt = $conn->prepare('INSERT INTO chat_lecturas (usuario_id, chat_type, chat_key, chat_id, last_message_id) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE last_message_id = VALUES(last_message_id), last_read_at = CURRENT_TIMESTAMP');
            $stmt->bind_param('issii', $usuarioId, $chatType, $groupKey, $chatId, $lastMessageId);
        } else {
            $normalizedKey = ($chatType === 'general') ? 'general' : (string) $chatKey;
            $stmt = $conn->prepare('INSERT INTO chat_lecturas (usuario_id, chat_type, chat_key, chat_id, last_message_id) VALUES (?, ?, ?, NULL, ?) ON DUPLICATE KEY UPDATE last_message_id = VALUES(last_message_id), last_read_at = CURRENT_TIMESTAMP');
            $stmt->bind_param('issi', $usuarioId, $chatType, $normalizedKey, $lastMessageId);
        }

        $stmt->execute();
        $stmt->close();
    }

    private function getUnreadCountForChat($conn, $usuarioId, $chatType, $chatKey = null, $chatId = null) {
        if ($chatType === 'group') {
            $lastRead = $this->getLastReadMessageId($conn, $usuarioId, $chatType, null, $chatId);
            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM mensajes WHERE chat_type = ? AND chat_id = ? AND usuario_id != ? AND id > ?');
            $stmt->bind_param('siii', $chatType, $chatId, $usuarioId, $lastRead);
        } elseif ($chatType === 'general') {
            $lastRead = $this->getLastReadMessageId($conn, $usuarioId, $chatType, 'general', null);
            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM mensajes WHERE chat_type = ? AND usuario_id != ? AND id > ?');
            $stmt->bind_param('sii', $chatType, $usuarioId, $lastRead);
        } else {
            $normalizedKey = ($chatType === 'general') ? 'general' : (string) $chatKey;
            $lastRead = $this->getLastReadMessageId($conn, $usuarioId, $chatType, $normalizedKey, null);
            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM mensajes WHERE chat_type = ? AND chat_key = ? AND usuario_id != ? AND id > ?');
            $stmt->bind_param('ssii', $chatType, $normalizedKey, $usuarioId, $lastRead);
        }

        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) ($row['total'] ?? 0);
    }

    private function getChatNotificationEnabled($conn, $usuarioId, $chatType, $chatKey = null, $chatId = null) {
        if ($chatType === 'group') {
            $lookupKey = 'group-' . (int) $chatId;
        } elseif ($chatType === 'general') {
            $lookupKey = 'general';
        } else {
            $lookupKey = (string) $chatKey;
        }

        $stmt = $conn->prepare('SELECT enabled FROM chat_notificaciones WHERE usuario_id = ? AND chat_type = ? AND chat_key = ? LIMIT 1');
        $stmt->bind_param('iss', $usuarioId, $chatType, $lookupKey);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return true;
        }

        return (int) ($row['enabled'] ?? 1) === 1;
    }

    private function getLastMessagePreview($conn, $chatType, $chatKey = null, $chatId = null) {
        if ($chatType === 'group') {
            $stmt = $conn->prepare('SELECT m.contenido, u.nombre_completo as usuario FROM mensajes m LEFT JOIN usuarios u ON m.usuario_id = u.id WHERE m.chat_type = ? AND m.chat_id = ? ORDER BY m.id DESC LIMIT 1');
            $stmt->bind_param('si', $chatType, $chatId);
        } elseif ($chatType === 'general') {
            $stmt = $conn->prepare('SELECT m.contenido, u.nombre_completo as usuario FROM mensajes m LEFT JOIN usuarios u ON m.usuario_id = u.id WHERE m.chat_type = ? ORDER BY m.id DESC LIMIT 1');
            $stmt->bind_param('s', $chatType);
        } else {
            $normalizedKey = (string) $chatKey;
            $stmt = $conn->prepare('SELECT m.contenido, u.nombre_completo as usuario FROM mensajes m LEFT JOIN usuarios u ON m.usuario_id = u.id WHERE m.chat_type = ? AND m.chat_key = ? ORDER BY m.id DESC LIMIT 1');
            $stmt->bind_param('ss', $chatType, $normalizedKey);
        }

        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return ['preview' => '', 'author' => ''];
        }

        $preview = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($row['contenido'] ?? ''))));
        if (function_exists('mb_substr')) {
            $preview = mb_substr($preview, 0, 72);
        } else {
            $preview = substr($preview, 0, 72);
        }
        if ($preview !== '' && strlen($preview) >= 72) {
            $preview .= '...';
        }

        return [
            'preview' => $preview,
            'author' => (string) ($row['usuario'] ?? '')
        ];
    }

    private function normalizeChatNotificationKey($chatType, $chatKey = null, $chatId = null) {
        if ($chatType === 'group') {
            return 'group-' . (int) $chatId;
        }

        if ($chatType === 'general') {
            return 'general';
        }

        return (string) $chatKey;
    }

    private function upsertChatNotificationPreference($conn, $usuarioId, $chatType, $chatKey, $enabled) {
        $stmt = $conn->prepare('INSERT INTO chat_notificaciones (usuario_id, chat_type, chat_key, enabled) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), last_toggle_at = CURRENT_TIMESTAMP');
        $enabledValue = $enabled ? 1 : 0;
        $stmt->bind_param('issi', $usuarioId, $chatType, $chatKey, $enabledValue);
        $stmt->execute();
        $stmt->close();
    }

    public function getMessagesAjax() {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        if (!$usuario_id) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'No autorizado']);
            exit;
        }

        $conn = get_db_connection();
        
        // Cargar grupos
        $grupos = [];
        $sql = 'SELECT g.*, (SELECT COUNT(*) FROM grupo_miembros gm2 WHERE gm2.grupo_id = g.id) as miembros FROM grupos g INNER JOIN grupo_miembros gm ON g.id = gm.grupo_id WHERE gm.usuario_id = ? GROUP BY g.id ORDER BY g.fecha_creacion DESC';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $usuario_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $grupos = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        foreach ($grupos as &$grupoRow) {
            $grupoRow['unread_count'] = $this->getUnreadCountForChat($conn, $usuario_id, 'group', null, (int) ($grupoRow['id'] ?? 0));
            $grupoRow['notification_enabled'] = $this->getChatNotificationEnabled($conn, $usuario_id, 'group', null, (int) ($grupoRow['id'] ?? 0));
            $grupoRow['last_message'] = $this->getLastMessagePreview($conn, 'group', null, (int) ($grupoRow['id'] ?? 0));
        }
        unset($grupoRow);

        // Cargar chats privados
        $privados = [];
        $stmt = $conn->prepare('SELECT DISTINCT chat_key, destinatario_id, usuario_id FROM mensajes WHERE chat_type = ? AND (usuario_id = ? OR destinatario_id = ?) ORDER BY fecha_creacion DESC LIMIT 20');
        $chatType = 'private';
        $stmt->bind_param('sii', $chatType, $usuario_id, $usuario_id);
        $stmt->execute();
        $seen = [];
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            if (empty($row['chat_key']) || isset($seen[$row['chat_key']])) {
                continue;
            }
            $seen[$row['chat_key']] = true;
            $otherId = ($row['usuario_id'] === $usuario_id) ? $row['destinatario_id'] : $row['usuario_id'];
            $privados[] = [
                'chat_key' => $row['chat_key'],
                'nombre' => $this->getUserName($otherId),
                'destinatario_id' => $otherId
            ];
        }
        $stmt->close();

        foreach ($privados as &$privadoRow) {
            $privadoRow['unread_count'] = $this->getUnreadCountForChat($conn, $usuario_id, 'private', $privadoRow['chat_key'] ?? '', null);
            $privadoRow['notification_enabled'] = $this->getChatNotificationEnabled($conn, $usuario_id, 'private', $privadoRow['chat_key'] ?? '', null);
            $privadoRow['last_message'] = $this->getLastMessagePreview($conn, 'private', $privadoRow['chat_key'] ?? '', null);
        }
        unset($privadoRow);

        $generalUnread = $this->getUnreadCountForChat($conn, $usuario_id, 'general', 'general', null);
        $unreadTotal = $generalUnread;
        foreach ($grupos as $grupoRow) {
            $unreadTotal += (int) ($grupoRow['unread_count'] ?? 0);
        }
        foreach ($privados as $privadoRow) {
            $unreadTotal += (int) ($privadoRow['unread_count'] ?? 0);
        }

        // Cargar mensajes generales recientes
        $mensajes = [];
        $stmt = $conn->prepare('SELECT m.*, u.nombre_completo as usuario FROM mensajes m LEFT JOIN usuarios u ON m.usuario_id = u.id WHERE m.chat_type = ? ORDER BY m.fecha_creacion DESC LIMIT 50');
        $chatType = 'general';
        $stmt->bind_param('s', $chatType);
        $stmt->execute();
        $res = $stmt->get_result();
        $mensajes = $res ? array_reverse($res->fetch_all(MYSQLI_ASSOC)) : [];
        $stmt->close();

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'grupos' => $grupos,
            'privados' => $privados,
            'mensajes' => $mensajes,
            'usuario_id' => $usuario_id,
            'chat_type' => 'general',
            'general_unread' => $generalUnread,
            'unread_total' => $unreadTotal
        ]);
        exit;
    }

    public function getGroupMessagesAjax() {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $grupo_id = (int)($_GET['id'] ?? 0);
        
        if (!$usuario_id || $grupo_id <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Parámetros inválidos']);
            exit;
        }

        $conn = get_db_connection();
        
        // Verificar que el usuario es miembro del grupo
        $stmt = $conn->prepare('SELECT COUNT(*) as count FROM grupo_miembros WHERE grupo_id = ? AND usuario_id = ?');
        $stmt->bind_param('ii', $grupo_id, $usuario_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        
        if ($row['count'] == 0) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'No autorizado']);
            exit;
        }

        // Cargar información del grupo
        $stmt = $conn->prepare('SELECT * FROM grupos WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $grupo_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $grupo = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        // Cargar mensajes del grupo
        $mensajes = [];
        $stmt = $conn->prepare('SELECT m.*, u.nombre_completo as usuario FROM mensajes m LEFT JOIN usuarios u ON m.usuario_id = u.id WHERE m.chat_type = ? AND m.chat_id = ? ORDER BY m.fecha_creacion ASC');
        $chatType = 'group';
        $stmt->bind_param('si', $chatType, $grupo_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $mensajes = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        $lastMessageId = 0;
        foreach ($mensajes as $mensajeRow) {
            $lastMessageId = max($lastMessageId, (int) ($mensajeRow['id'] ?? 0));
        }
        $this->markChatAsRead($conn, $usuario_id, 'group', null, $grupo_id, $lastMessageId);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'grupo' => $grupo,
            'mensajes' => $mensajes,
            'usuario_id' => $usuario_id,
            'chat_type' => 'group',
            'chat_id' => $grupo_id,
            'notification_enabled' => $this->getChatNotificationEnabled($conn, $usuario_id, 'group', null, $grupo_id)
        ]);
        exit;
    }

    public function getPrivateMessagesAjax() {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $chat_key = trim($_GET['chat_key'] ?? '');
        
        if (!$usuario_id || empty($chat_key)) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Parámetros inválidos']);
            exit;
        }

        $conn = get_db_connection();
        
        // Cargar mensajes del chat privado
        $mensajes = [];
        $stmt = $conn->prepare('SELECT m.*, u.nombre_completo as usuario FROM mensajes m LEFT JOIN usuarios u ON m.usuario_id = u.id WHERE m.chat_type = ? AND m.chat_key = ? ORDER BY m.fecha_creacion ASC');
        $chatType = 'private';
        $stmt->bind_param('ss', $chatType, $chat_key);
        $stmt->execute();
        $res = $stmt->get_result();
        $mensajes = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        $lastMessageId = 0;
        foreach ($mensajes as $mensajeRow) {
            $lastMessageId = max($lastMessageId, (int) ($mensajeRow['id'] ?? 0));
        }
        $this->markChatAsRead($conn, $usuario_id, 'private', $chat_key, null, $lastMessageId);

        // Obtener el nombre del compañero de chat
        $ids = array_filter(array_map('intval', explode('-', $chat_key)));
        $partner_name = 'Chat privado';
        if (count($ids) === 2) {
            $otherId = ($ids[0] === $usuario_id) ? $ids[1] : $ids[0];
            $partner_name = $this->getUserName($otherId);
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'partner_name' => $partner_name,
            'mensajes' => $mensajes,
            'usuario_id' => $usuario_id,
            'chat_type' => 'private',
            'chat_key' => $chat_key,
            'notification_enabled' => $this->getChatNotificationEnabled($conn, $usuario_id, 'private', $chat_key, null)
        ]);
        exit;
    }

    public function toggleChatNotificationsAjax() {
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $usuario_id = $_SESSION['usuario_id'] ?? null;
        if (!$usuario_id) {
            json_error('No autorizado', 401);
        }

        $chat_type = trim($_POST['chat_type'] ?? '');
        $chat_key = trim($_POST['chat_key'] ?? '');
        $chat_id = (int) ($_POST['chat_id'] ?? 0);

        if ($chat_type !== 'group' && $chat_type !== 'private') {
            json_error('Parámetros inválidos', 422);
        }

        if ($chat_type === 'group') {
            if ($chat_id <= 0) {
                json_error('Parámetros inválidos', 422);
            }
            $lookupKey = 'group-' . $chat_id;
        } else {
            if ($chat_key === '') {
                json_error('Parámetros inválidos', 422);
            }
            $lookupKey = $chat_key;
        }

        $conn = get_db_connection();
        $currentEnabled = $this->getChatNotificationEnabled($conn, $usuario_id, $chat_type, $chat_key, $chat_id);
        $nextEnabled = !$currentEnabled;
        $this->upsertChatNotificationPreference($conn, $usuario_id, $chat_type, $lookupKey, $nextEnabled);

        json_success([
            'success' => true,
            'enabled' => $nextEnabled,
            'chat_type' => $chat_type,
            'chat_key' => $lookupKey,
            'chat_id' => $chat_id
        ]);
    }

    public function getChatNotificationsAjax() {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        if (!$usuario_id) {
            json_error('No autorizado', 401);
        }

        $chat_type = trim($_GET['chat_type'] ?? '');
        $chat_key = trim($_GET['chat_key'] ?? '');
        $chat_id = (int) ($_GET['chat_id'] ?? 0);

        if ($chat_type !== 'group' && $chat_type !== 'private') {
            json_error('Parámetros inválidos', 422);
        }

        $conn = get_db_connection();
        $enabled = $this->getChatNotificationEnabled($conn, $usuario_id, $chat_type, $chat_key, $chat_id);

        json_success([
            'success' => true,
            'enabled' => $enabled,
            'chat_type' => $chat_type,
            'chat_key' => $chat_key,
            'chat_id' => $chat_id
        ]);
    }

    public function enviarAjax() {
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
        if (!$usuario_id) {
            json_error('No autorizado', 401);
        }

        $contenido = trim($_POST['contenido'] ?? '');
        $chat_type = trim($_POST['chat_type'] ?? 'general');
        $chat_id = (int)($_POST['chat_id'] ?? 0);
        $chat_key = trim($_POST['chat_key'] ?? '');

        if (empty($contenido)) {
            json_error('El mensaje está vacío', 422);
        }

        $conn = get_db_connection();

        // Validar acceso según el tipo de chat
        if ($chat_type === 'group' && $chat_id > 0) {
            $stmt = $conn->prepare('SELECT COUNT(*) as count FROM grupo_miembros WHERE grupo_id = ? AND usuario_id = ?');
            $stmt->bind_param('ii', $chat_id, $usuario_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $stmt->close();
            if ($row['count'] == 0) {
                json_error('No tienes permiso para enviar mensajes aquí', 403);
            }
            $destinatario_id = null;
        } elseif ($chat_type === 'private' && !empty($chat_key)) {
            $destinatario_id = 0;
            $ids = array_filter(array_map('intval', explode('-', $chat_key)));
            if (count($ids) === 2) {
                $destinatario_id = ($ids[0] === $usuario_id) ? $ids[1] : $ids[0];
            }
            $chat_id = null;
        } else {
            $destinatario_id = null;
            $chat_id = null;
            $chat_type = 'general';
        }

        $stmt = $conn->prepare('INSERT INTO mensajes (usuario, usuario_id, contenido, canal, chat_type, chat_id, destinatario_id, chat_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $canal = 'General';
        $stmt->bind_param('sisssiis', $usuario_nombre, $usuario_id, $contenido, $canal, $chat_type, $chat_id, $destinatario_id, $chat_key);
        if (!$stmt->execute()) {
            json_error('Error al guardar el mensaje', 500);
        }
        $stmt->close();

        json_success([
            'success' => true,
            'mensaje' => [
                'usuario' => $usuario_nombre,
                'usuario_id' => $usuario_id,
                'contenido' => $contenido,
                'fecha_creacion' => date('Y-m-d H:i:s')
            ]
        ]);
    }

    public function searchUsersAjax() {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        if (!$usuario_id) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'No autorizado']);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $results = [];
        $conn = get_db_connection();

        if ($q !== '') {
            $searchTerm = '%' . $q . '%';
            $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? AND (nombre_completo LIKE ? OR correo LIKE ?) ORDER BY nombre_completo ASC LIMIT 40');
            $stmt->bind_param('iss', $usuario_id, $searchTerm, $searchTerm);
        } else {
            $empresa_id = $_SESSION['empresa_id'] ?? null;
            if ($empresa_id) {
                $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? AND empresa_id = ? ORDER BY nombre_completo ASC LIMIT 40');
                $stmt->bind_param('ii', $usuario_id, $empresa_id);
            } else {
                $stmt = $conn->prepare('SELECT id, nombre_completo, correo FROM usuarios WHERE id != ? ORDER BY nombre_completo ASC LIMIT 40');
                $stmt->bind_param('i', $usuario_id);
            }
        }
        
        if ($stmt) {
            $stmt->execute();
            $res = $stmt->get_result();
            $results = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
        }

        header('Content-Type: application/json');
        echo json_encode($results);
        exit;
    }

    public function createGroupAjax() {
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
        if (!$usuario_id) {
            json_error('No autorizado', 401);
        }

        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $miembros = array_filter(array_map('intval', $_POST['miembros'] ?? []));

        if (empty($nombre)) {
            json_error('El nombre del grupo es obligatorio', 422);
        }

        $conn = get_db_connection();
        $stmt = $conn->prepare('INSERT INTO grupos (nombre, descripcion, creado_por_id, creado_por_nombre) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssis', $nombre, $descripcion, $usuario_id, $usuario_nombre);
        if (!$stmt->execute()) {
            json_error('Error al crear el grupo', 500);
        }
        
        $grupo_id = $conn->insert_id;
        $stmt->close();

        // Agregar miembros
        $miembros[] = $usuario_id;
        $miembros = array_unique($miembros);
        $stmtMembers = $conn->prepare('INSERT INTO grupo_miembros (grupo_id, usuario_id) VALUES (?, ?)');
        foreach ($miembros as $miembro_id) {
            $stmtMembers->bind_param('ii', $grupo_id, $miembro_id);
            $stmtMembers->execute();
        }
        $stmtMembers->close();

        // Obtener el grupo creado con miembros
        $stmt = $conn->prepare('SELECT g.*, (SELECT COUNT(*) FROM grupo_miembros gm2 WHERE gm2.grupo_id = g.id) as miembros FROM grupos g WHERE g.id = ?');
        $stmt->bind_param('i', $grupo_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $grupo = $res->fetch_assoc();
        $stmt->close();

        json_success([
            'success' => true,
            'grupo' => $grupo
        ]);
    }

    public function editGroupAjax() {
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $grupo_id = (int)($_POST['id'] ?? 0);
        if (!$usuario_id || $grupo_id <= 0) {
            json_error('Parámetros inválidos', 400);
        }

        $conn = get_db_connection();
        
        // Verificar que el usuario es el creador del grupo
        $stmt = $conn->prepare('SELECT creado_por_id FROM grupos WHERE id = ?');
        $stmt->bind_param('i', $grupo_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $grupo = $res->fetch_assoc();
        $stmt->close();

        if (!$grupo || $grupo['creado_por_id'] != $usuario_id) {
            json_error('No tienes permiso para editar este grupo', 403);
        }

        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $miembros = array_filter(array_map('intval', $_POST['miembros'] ?? []));

        if (empty($nombre)) {
            json_error('El nombre del grupo es obligatorio', 422);
        }

        $stmt = $conn->prepare('UPDATE grupos SET nombre = ?, descripcion = ? WHERE id = ?');
        $stmt->bind_param('ssi', $nombre, $descripcion, $grupo_id);
        if (!$stmt->execute()) {
            json_error('Error al actualizar el grupo', 500);
        }
        $stmt->close();

        // Actualizar miembros
        $miembros[] = $usuario_id;
        $miembros = array_unique($miembros);
        
        $stmtDelete = $conn->prepare('DELETE FROM grupo_miembros WHERE grupo_id = ? AND usuario_id != ?');
        $stmtDelete->bind_param('ii', $grupo_id, $usuario_id);
        $stmtDelete->execute();
        $stmtDelete->close();

        $stmtAdd = $conn->prepare('INSERT IGNORE INTO grupo_miembros (grupo_id, usuario_id) VALUES (?, ?)');
        foreach ($miembros as $miembro_id) {
            $stmtAdd->bind_param('ii', $grupo_id, $miembro_id);
            $stmtAdd->execute();
        }
        $stmtAdd->close();

        json_success();
    }

    public function deleteGroupAjax() {
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $grupo_id = (int)($_GET['id'] ?? 0);
        if (!$usuario_id || $grupo_id <= 0) {
            json_error('Parámetros inválidos', 400);
        }

        $conn = get_db_connection();
        
        // Verificar que el usuario es el creador del grupo
        $stmt = $conn->prepare('SELECT creado_por_id FROM grupos WHERE id = ?');
        $stmt->bind_param('i', $grupo_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $grupo = $res->fetch_assoc();
        $stmt->close();

        if (!$grupo || $grupo['creado_por_id'] != $usuario_id) {
            json_error('No tienes permiso para eliminar este grupo', 403);
        }

        // Eliminar grupo
        $stmt = $conn->prepare('DELETE FROM grupos WHERE id = ?');
        $stmt->bind_param('i', $grupo_id);
        if (!$stmt->execute()) {
            json_error('Error al eliminar el grupo', 500);
        }
        $stmt->close();

        // Eliminar miembros
        $stmtMembers = $conn->prepare('DELETE FROM grupo_miembros WHERE grupo_id = ?');
        $stmtMembers->bind_param('i', $grupo_id);
        $stmtMembers->execute();
        $stmtMembers->close();

        json_success();
    }

    public function startPrivateChatAjax() {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $destino_id = (int)($_GET['usuario_id'] ?? 0);
        if (!$usuario_id || $destino_id <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Parámetros inválidos']);
            exit;
        }

        $conn = get_db_connection();
        
        // Obtener nombre del destinatario
        $stmt = $conn->prepare('SELECT nombre_completo FROM usuarios WHERE id = ?');
        $stmt->bind_param('i', $destino_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $dest_user = $res->fetch_assoc();
        $stmt->close();

        if (!$dest_user) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Usuario no encontrado']);
            exit;
        }

        // Crear chat_key ordenado
        $ids = [$usuario_id, $destino_id];
        sort($ids);
        $chat_key = implode('-', $ids);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'chat_key' => $chat_key,
            'partner_name' => $dest_user['nombre_completo'],
            'usuario_id' => $destino_id
        ]);
        exit;
    }
}
