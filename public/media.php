<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

try {
    $file = param('file');
    if (!preg_match('/^[a-f0-9]{32}\.webp$/D', $file)) {
        throw new UserError('Файл не найден.', 404);
    }
    $photo = db()->query('SELECT 1 FROM room_photos AS p JOIN rooms AS r ON r.id = p.room_id
        WHERE p.relative_path = :path AND r.is_published = 1 LIMIT 1', ['path' => 'uploads/' . $file]);
    $path = galleryDirectory() . '/' . $file;
    $stream = $photo ? @fopen($path, 'rb') : false;
    if (!$stream) {
        throw new UserError('Файл не найден.', 404);
    }

    header('Content-Type: image/webp');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    fpassthru($stream);
    fclose($stream);
} catch (UserError $error) {
    http_response_code($error->status);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
}

