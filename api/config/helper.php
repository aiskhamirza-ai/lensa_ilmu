<?php

// CORS & Header
function setCorsHeaders(): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? 'http://localhost';
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// Response Helper 
function ok(mixed $data = null, string $message = 'Berhasil', int $code = 200): void {
    http_response_code($code);
    $resp = ['status' => 'ok', 'message' => $message];
    if ($data !== null) $resp['data'] = $data;
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

function err(string $message = 'Terjadi kesalahan', int $code = 400): void {
    http_response_code($code);
    echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// Slug Generator 
function makeSlug(string $text): string {
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

function uniqueSlug(string $baseSlug, string $table, PDO $db, ?int $excludeId = null): string {
    $slug = $baseSlug;
    $i = 1;
    while (true) {
        $sql = "SELECT id FROM $table WHERE slug = ?";
        $params = [$slug];
        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) break;
        $slug = $baseSlug . '-' . $i++;
    }
    return $slug;
}

// Input Helper
function getBody(): array {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    return is_array($data) ? $data : [];
}

function requireMethod(string ...$methods): void {
    if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) {
        err('Method tidak diizinkan.', 405);
    }
}

function required(array $data, array $fields): void {
    foreach ($fields as $f) {
        if (!isset($data[$f]) || trim((string)$data[$f]) === '') {
            err("Field '$f' wajib diisi.", 422);
        }
    }
}

// Upload Helper 
function uploadGambar(string $inputName = 'gambar', string $dest = '../../uploads/'): string {
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
        err('File gambar tidak valid atau tidak diunggah.', 422);
    }
    $file = $_FILES[$inputName];
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $allowedExt  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMime, true)) {
        err('Tipe file tidak diizinkan. Gunakan JPG, PNG, GIF, atau WebP.', 422);
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        err('Ekstensi file tidak diizinkan.', 422);
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        err('Ukuran file maksimal 5 MB.', 422);
    }

    $filename = uniqid('img_', true) . '.' . $ext;
    $destPath = rtrim($dest, '/') . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        err('Gagal menyimpan file.', 500);
    }
    return $filename;
}

// Pagination Helper
function paginate(PDO $db, string $sql, array $params, int $page, int $perPage): array {
    $countSql = "SELECT COUNT(*) FROM ($sql) AS sub";
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $stmt   = $db->prepare("$sql LIMIT ? OFFSET ?");
    foreach ($params as $i => $val) {
        $stmt->bindValue($i + 1, $val);
    }
    $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $items = $stmt->fetchAll();

    return [
        'items'       => $items,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => (int) ceil($total / $perPage),
    ];
}