<?php

use Dompdf\Dompdf;
use Dompdf\Options;

// Controlador de documentos: lista, crear, editar, borrar y descargar PDF.
class DocumentoController {
    public function index() {
        $ajax = $_GET['ajax'] ?? '';
        if ($ajax === 'list') {
            $this->listAjax();
        } elseif ($ajax === 'get') {
            $this->getAjax();
        } elseif ($ajax === 'seen') {
            $this->markSeenAjax();
        } elseif ($ajax === 'create') {
            $this->createAjax();
        } elseif ($ajax === 'update') {
            $this->updateAjax();
        } elseif ($ajax === 'delete') {
            $this->deleteAjax();
        } else {
            json_error('Accion AJAX no valida', 400);
        }
    }

    public function listar() {
        $conn = get_db_connection();
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
        $empresa_id = (int)($_SESSION['empresa_id'] ?? 0);

        if ($usuario_rol === 'administrador') {
            $result = $conn->query('SELECT * FROM documentos ORDER BY id DESC');
        } else {
            $stmt = $conn->prepare('SELECT * FROM documentos WHERE visibilidad = ? OR (visibilidad = ? AND empresa_id = ?) ORDER BY id DESC');
            $visibilidadWorkgroup = 'workgroup';
            $visibilidadEmpresa = 'empresa';
            $stmt->bind_param('ssi', $visibilidadWorkgroup, $visibilidadEmpresa, $empresa_id);
            $stmt->execute();
            $result = $stmt->get_result();
        }

        $documentos = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        require_once __DIR__ . '/../views/documentos/listar.php';
    }

    public function crear() {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $error = 'Solicitud no válida.';
                require_once __DIR__ . '/../views/documentos/crear.php';
                return;
            }

            $nombre = trim($_POST['nombre'] ?? '');
            $area = trim($_POST['area'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            $contenido_html = $this->sanitizeRichText($_POST['contenido_html'] ?? '');
            $visibilidad = trim($_POST['visibilidad'] ?? 'empresa');

            if ($nombre !== '' && $area !== '' && $fecha !== '') {
                $conn = get_db_connection();
                $creador_id = (int)($_SESSION['usuario_id'] ?? 0);
                $creador_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
                $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
                $empresa_id = (int)($_SESSION['empresa_id'] ?? 1);

                if ($usuario_rol !== 'administrador') {
                    $visibilidad = 'empresa';
                }
                if (!in_array($visibilidad, ['workgroup', 'empresa'], true)) {
                    $visibilidad = 'empresa';
                }

                $stmt = $conn->prepare('INSERT INTO documentos (nombre, area, fecha, contenido_html, visibilidad, empresa_id, creado_por_id, creado_por_nombre) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                if ($stmt) {
                    $stmt->bind_param('sssssiis', $nombre, $area, $fecha, $contenido_html, $visibilidad, $empresa_id, $creador_id, $creador_nombre);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['mensaje'] = 'Documento creado correctamente.';
                    header('Location: ' . BASE_URL . '?page=documentos');
                    exit;
                }

                $error = 'No se pudo guardar el documento.';
            } else {
                $error = 'Completa el nombre, el area y la fecha para guardar el documento.';
            }
        }

        require_once __DIR__ . '/../views/documentos/crear.php';
    }

    public function editar() {
        $id = (int)($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $error = 'Solicitud no válida.';
                $stmt = $conn->prepare('SELECT * FROM documentos WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $res = $stmt->get_result();
                $documento = $res ? $res->fetch_assoc() : null;
                $stmt->close();
                require_once __DIR__ . '/../views/documentos/editar.php';
                return;
            }

            $nombre = trim($_POST['nombre'] ?? '');
            $area = trim($_POST['area'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            $contenido_html = $this->sanitizeRichText($_POST['contenido_html'] ?? '');
            $visibilidad = trim($_POST['visibilidad'] ?? 'empresa');

            if ($nombre !== '' && $area !== '' && $fecha !== '') {
                $stmt = $conn->prepare('UPDATE documentos SET nombre = ?, area = ?, fecha = ?, contenido_html = ?, visibilidad = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('sssssi', $nombre, $area, $fecha, $contenido_html, $visibilidad, $id);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['mensaje'] = 'Documento actualizado correctamente.';
                    header('Location: ' . BASE_URL . '?page=documentos');
                    exit;
                }

                $error = 'No se pudo actualizar el documento.';
            } else {
                $error = 'Revisa los campos antes de guardar los cambios.';
            }
        }

        $stmt = $conn->prepare('SELECT * FROM documentos WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $documento = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        require_once __DIR__ . '/../views/documentos/editar.php';
    }

    public function eliminar() {
        $id = (int)($_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['mensaje'] = 'Solicitud no válida.';
            header('Location: ' . BASE_URL . '?page=documentos');
            exit;
        }

        if ($id > 0) {
            $conn = get_db_connection();
            $stmt = $conn->prepare('DELETE FROM documentos WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
        }

        header('Location: ' . BASE_URL . '?page=documentos');
        exit;
    }

    public function descargar() {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . BASE_URL . '?page=documentos');
            exit;
        }

        $conn = get_db_connection();
        $doc = $this->findVisibleDocById($conn, $id);
        if (!$doc) {
            header('Location: ' . BASE_URL . '?page=documentos');
            exit;
        }

        $pdfBinary = $this->buildPdf($doc);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . preg_replace('/[^a-zA-Z0-9_\-\. ]/', '_', ($doc['nombre'] ?? 'documento')) . '.pdf"');
        echo $pdfBinary;
        exit;
    }

    private function listAjax() {
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
        $empresa_id = (int)($_SESSION['empresa_id'] ?? 0);

        if ($usuario_id <= 0) {
            json_error('No autenticado', 401);
        }

        if ($usuario_rol === 'administrador') {
            $result = $conn->query('SELECT * FROM documentos ORDER BY id DESC');
        } else {
            $stmt = $conn->prepare('SELECT * FROM documentos WHERE visibilidad = ? OR (visibilidad = ? AND empresa_id = ?) ORDER BY id DESC');
            $vw = 'workgroup';
            $ve = 'empresa';
            $stmt->bind_param('ssi', $vw, $ve, $empresa_id);
            $stmt->execute();
            $result = $stmt->get_result();
        }

        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        foreach ($rows as &$row) {
            $isAdmin = ($usuario_rol === 'administrador');
            $isEmpresa = ($usuario_rol === 'empresa');
            $isOwnCompanyDoc = ((string)($row['visibilidad'] ?? '') === 'empresa') && ((int)($row['empresa_id'] ?? 0) === $empresa_id);
            $canEdit = $isAdmin || ($isEmpresa && $isOwnCompanyDoc);
            $row['can_edit'] = $canEdit;
            $row['contenido_html'] = $this->sanitizeRichText((string) ($row['contenido_html'] ?? ''));
            $row['contenido_preview'] = $this->buildPreview($row['contenido_html'] ?? '');
        }

        json_success(['documentos' => $rows]);
    }

    private function markSeenAjax() {
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $usuario_id = (int) ($_SESSION['usuario_id'] ?? 0);
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
        $empresa_id = (int) ($_SESSION['empresa_id'] ?? 0);

        if ($usuario_id <= 0) {
            json_error('No autenticado', 401);
        }

        $conn = get_db_connection();
        if ($usuario_rol === 'administrador') {
            $row = $conn->query('SELECT COALESCE(MAX(id), 0) AS max_id FROM documentos');
        } else {
            $stmt = $conn->prepare('SELECT COALESCE(MAX(id), 0) AS max_id FROM documentos WHERE visibilidad = ? OR (visibilidad = ? AND empresa_id = ?)');
            $visibilidadWorkgroup = 'workgroup';
            $visibilidadEmpresa = 'empresa';
            $stmt->bind_param('ssi', $visibilidadWorkgroup, $visibilidadEmpresa, $empresa_id);
            $stmt->execute();
            $row = $stmt->get_result();
        }

        $maxId = 0;
        if ($row) {
            $maxId = (int) ($row->fetch_assoc()['max_id'] ?? 0);
        }

        set_section_last_seen_id($conn, $usuario_id, 'documentos', $maxId);
        json_success(['last_seen_item_id' => $maxId]);
    }

    private function getAjax() {
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
        $empresa_id = (int)($_SESSION['empresa_id'] ?? 0);
        $id = (int)($_GET['id'] ?? 0);

        if ($usuario_id <= 0 || $id <= 0) {
            json_error('Parametros invalidos', 400);
        }

        $doc = $this->findVisibleDocById($conn, $id);
        if (!$doc) {
            json_error('Documento no encontrado', 404);
        }

        $isAdmin = ($usuario_rol === 'administrador');
        $isEmpresa = ($usuario_rol === 'empresa');
        $isOwnCompanyDoc = ((string)($doc['visibilidad'] ?? '') === 'empresa') && ((int)($doc['empresa_id'] ?? 0) === $empresa_id);
        $doc['can_edit'] = $isAdmin || ($isEmpresa && $isOwnCompanyDoc);
        $doc['contenido_html'] = $this->sanitizeRichText((string) ($doc['contenido_html'] ?? ''));
        json_success(['documento' => $doc]);
    }

    private function createAjax() {
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
        $creador_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
        $empresa_id = (int)($_SESSION['empresa_id'] ?? 1);

        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $nombre = trim($_POST['nombre'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $fecha = trim($_POST['fecha'] ?? '');
        $visibilidad = trim($_POST['visibilidad'] ?? 'empresa');
        $contenido_html = $this->sanitizeRichText($_POST['contenido_html'] ?? '');

        if ($nombre === '' || $area === '' || $fecha === '') {
            json_error('Nombre, area y fecha son obligatorios', 422);
        }

        if ($usuario_rol !== 'administrador') {
            $visibilidad = 'empresa';
        }

        if ($usuario_rol === 'colaborador') {
            json_error('No tienes permisos para crear documentos', 403);
        }

        if (!in_array($visibilidad, ['workgroup', 'empresa'], true)) {
            $visibilidad = 'empresa';
        }

        $stmt = $conn->prepare('INSERT INTO documentos (nombre, area, fecha, contenido_html, visibilidad, empresa_id, creado_por_id, creado_por_nombre) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            json_error('Error en consulta: ' . $conn->error, 500);
        }

        $stmt->bind_param('sssssiis', $nombre, $area, $fecha, $contenido_html, $visibilidad, $empresa_id, $usuario_id, $creador_nombre);
        $ok = $stmt->execute();
        $newId = (int)$conn->insert_id;
        $stmt->close();

        if (!$ok) {
            json_error('No se pudo crear el documento', 500);
        }

        json_success(['id' => $newId]);
    }

    private function updateAjax() {
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
        $empresa_id = (int)($_SESSION['empresa_id'] ?? 0);
        $id = (int)($_GET['id'] ?? 0);

        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        if ($id <= 0) {
            json_error('Documento invalido', 400);
        }

        $doc = $this->findVisibleDocById($conn, $id);
        if (!$doc) {
            json_error('Documento no encontrado', 404);
        }

        $isAdmin = ($usuario_rol === 'administrador');
        $isEmpresa = ($usuario_rol === 'empresa');
        $isOwnCompanyDoc = ((string)($doc['visibilidad'] ?? '') === 'empresa') && ((int)($doc['empresa_id'] ?? 0) === $empresa_id);
        $canEdit = $isAdmin || ($isEmpresa && $isOwnCompanyDoc);
        if (!$canEdit) {
            json_error('No tienes permisos para editar este documento', 403);
        }

        $nombre = trim($_POST['nombre'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $fecha = trim($_POST['fecha'] ?? '');
        $visibilidad = trim($_POST['visibilidad'] ?? 'empresa');
        $contenido_html = $this->sanitizeRichText($_POST['contenido_html'] ?? '');

        if ($nombre === '' || $area === '' || $fecha === '') {
            json_error('Nombre, area y fecha son obligatorios', 422);
        }

        if ($usuario_rol !== 'administrador') {
            $visibilidad = 'empresa';
        }
        if (!in_array($visibilidad, ['workgroup', 'empresa'], true)) {
            $visibilidad = 'empresa';
        }

        $stmt = $conn->prepare('UPDATE documentos SET nombre = ?, area = ?, fecha = ?, contenido_html = ?, visibilidad = ? WHERE id = ?');
        if (!$stmt) {
            json_error('Error en consulta: ' . $conn->error, 500);
        }

        $stmt->bind_param('sssssi', $nombre, $area, $fecha, $contenido_html, $visibilidad, $id);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            json_error('No se pudo actualizar el documento', 500);
        }

        json_success();
    }

    private function deleteAjax() {
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
        $empresa_id = (int)($_SESSION['empresa_id'] ?? 0);
        $id = (int)($_GET['id'] ?? 0);

        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        if ($id <= 0) {
            json_error('Documento invalido', 400);
        }

        $doc = $this->findVisibleDocById($conn, $id);
        if (!$doc) {
            json_error('Documento no encontrado', 404);
        }

        $isAdmin = ($usuario_rol === 'administrador');
        $isEmpresa = ($usuario_rol === 'empresa');
        $isOwnCompanyDoc = ((string)($doc['visibilidad'] ?? '') === 'empresa') && ((int)($doc['empresa_id'] ?? 0) === $empresa_id);
        $canDelete = $isAdmin || ($isEmpresa && $isOwnCompanyDoc);
        if (!$canDelete) {
            json_error('No tienes permisos para eliminar este documento', 403);
        }

        $stmt = $conn->prepare('DELETE FROM documentos WHERE id = ?');
        if (!$stmt) {
            json_error('Error en consulta: ' . $conn->error, 500);
        }

        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            json_error('No se pudo eliminar el documento', 500);
        }

        json_success();
    }

    private function findVisibleDocById(mysqli $conn, int $id) {
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';
        $empresa_id = (int)($_SESSION['empresa_id'] ?? 0);

        if ($usuario_rol === 'administrador') {
            $stmt = $conn->prepare('SELECT * FROM documentos WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $id);
        } else {
            $vw = 'workgroup';
            $ve = 'empresa';
            $stmt = $conn->prepare('SELECT * FROM documentos WHERE id = ? AND (visibilidad = ? OR (visibilidad = ? AND empresa_id = ?)) LIMIT 1');
            $stmt->bind_param('issi', $id, $vw, $ve, $empresa_id);
        }

        if (!$stmt) {
            return null;
        }

        $stmt->execute();
        $doc = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $doc ?: null;
    }

    private function buildPreview(string $html): string {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))));
        if ($text === '') {
            return 'Sin contenido';
        }

        if (mb_strlen($text) > 140) {
            return mb_substr($text, 0, 140) . '...';
        }

        return $text;
    }

    private function sanitizeRichText(string $html): string {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $html);
        // Limpia atributos inline potencialmente peligrosos.
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/\s(href|src)\s*=\s*("|\')\s*javascript:[^"\']*("|\')/i', '', $html);

        $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><h1><h2><h3><h4><blockquote><span><div><font><a>';
        $html = strip_tags($html, $allowed);
        return $html;
    }

    private function buildPdf(array $documento): string {
        $html = $this->buildPdfHtml($documento);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    private function buildPdfHtml(array $documento): string {
        $nombre = htmlspecialchars((string)($documento['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
        $area = htmlspecialchars((string)($documento['area'] ?? ''), ENT_QUOTES, 'UTF-8');
        $fecha = htmlspecialchars((string)($documento['fecha'] ?? ''), ENT_QUOTES, 'UTF-8');
        $visibilidad = htmlspecialchars((string)($documento['visibilidad'] ?? ''), ENT_QUOTES, 'UTF-8');
        $autor = htmlspecialchars((string)($documento['creado_por_nombre'] ?? 'Desconocido'), ENT_QUOTES, 'UTF-8');
        $creado = htmlspecialchars((string)($documento['fecha_creacion'] ?? ''), ENT_QUOTES, 'UTF-8');
        $contenido = $this->sanitizeRichText((string)($documento['contenido_html'] ?? ''));

        if (trim(strip_tags($contenido)) === '') {
            $contenido = '<p>Sin contenido adicional.</p>';
        }

        return '<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Documento</title>
<style>
body{font-family:DejaVu Sans, sans-serif;color:#1a1a1a;font-size:12px;line-height:1.5;margin:0;padding:32px;}
.header{border-bottom:2px solid #1f4e79;padding-bottom:10px;margin-bottom:18px;}
.header h1{margin:0;font-size:22px;color:#1f4e79;}
.meta{width:100%;border-collapse:collapse;margin-bottom:16px;}
.meta td{padding:6px 8px;border:1px solid #d7dce2;vertical-align:top;}
.meta .label{width:160px;font-weight:bold;background:#f4f6f8;}
.content{border:1px solid #d7dce2;padding:14px;border-radius:4px;background:#fff;}
.content h1,.content h2,.content h3,.content h4{margin:0 0 8px 0;color:#1f4e79;}
.content p{margin:0 0 8px 0;}
.content ul,.content ol{margin:0 0 8px 18px;}
.footer{margin-top:16px;font-size:10px;color:#6a6f75;}
</style>
</head>
<body>
<div class="header"><h1>' . $nombre . '</h1></div>
<table class="meta">
<tr><td class="label">Area</td><td>' . $area . '</td></tr>
<tr><td class="label">Fecha</td><td>' . $fecha . '</td></tr>
<tr><td class="label">Visibilidad</td><td>' . $visibilidad . '</td></tr>
<tr><td class="label">Creado por</td><td>' . $autor . '</td></tr>
<tr><td class="label">Registro</td><td>' . $creado . '</td></tr>
</table>
<div class="content">' . $contenido . '</div>
<div class="footer">Generado por WorkGroups el ' . date('Y-m-d H:i:s') . '</div>
</body>
</html>';
    }
}

?>
