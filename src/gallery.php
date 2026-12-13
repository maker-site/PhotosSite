<?php
declare(strict_types=1);

function galleryDirectory(): string
{
    return dirname(__DIR__) . '/storage/uploads';
}

function storePhoto(array $upload): string
{
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file($upload['tmp_name'])) {
        throw new UserError('Не удалось получить фотографию. Проверьте размер файла.');
    }
    if ($upload['size'] < 1 || $upload['size'] > 5 * 1024 * 1024) {
        throw new UserError('Размер фотографии должен быть не более 5 МБ.');
    }
    $temporary = $upload['tmp_name'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporary);
    $dimensions = @getimagesize($temporary);
    if (!$dimensions || $dimensions['mime'] !== $mime
        || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
        || $dimensions[0] * $dimensions[1] > 12000000) {
        throw new UserError('Выберите корректное изображение JPEG, PNG или WebP до 12 мегапикселей.');
    }
    if (!function_exists('imagewebp')) {
        throw new RuntimeException('Обработка изображений требует расширения GD с WebP.');
    }
    $data = file_get_contents($temporary);
    $image = $data === false ? false : @imagecreatefromstring($data);
    if (!$image) {
        throw new UserError('Изображение не удалось прочитать.');
    }
    if (!imageistruecolor($image)) {
        imagepalettetotruecolor($image);
    }
    imagealphablending($image, false);
    imagesavealpha($image, true);
    $directory = galleryDirectory();
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Не удалось создать каталог изображений.');
    }
    $name = bin2hex(random_bytes(16)) . '.webp';
    $path = $directory . '/' . $name;
    if (!imagewebp($image, $path, 86) || !is_file($path) || filesize($path) <= 0) {
        if (is_file($path)) {
            unlink($path);
        }
        throw new RuntimeException('Не удалось сохранить изображение.');
    }

    return $name;
}

function publishPhoto(Db $db, ?int $existingRoom, array $fields, array $upload): string
{
    $alt = trim($fields['alt']);
    if ($alt === '' || mb_strlen($alt) > 200) {
        throw new UserError('Укажите описание фотографии длиной до 200 символов.');
    }

    if ($existingRoom === null) {
        $name = trim($fields['name']);
        $slug = $fields['slug'];
        $description = trim($fields['description']);
        $type = filter_var($fields['type'], FILTER_VALIDATE_INT);
        $capacity = filter_var($fields['capacity'], FILTER_VALIDATE_INT);
        if ($name === '' || mb_strlen($name) > 100 || !preg_match('/^[a-z0-9-]{2,64}$/D', $slug)
            || $description === '' || mb_strlen($description) > 2000 || !$type
            || !$capacity || $capacity > 250 || $capacity < 1
            || !preg_match('/^[0-9]{1,4}(\.[0-9]{1,2})?$/D', $fields['area'])
            || !preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/D', $fields['rate'])
            || (float) $fields['area'] <= 0 || (float) $fields['rate'] <= 0) {
            throw new UserError('Проверьте название, адрес, тип, площадь, вместимость, описание и тариф.');
        }
    }

    $file = storePhoto($upload);
    try {
        return $db->transaction(function () use ($db, $existingRoom, $fields, $alt, $file) {
            if ($existingRoom === null) {
                $db->execute('INSERT INTO rooms
                    (room_type_id, slug, name, description, area_m2, capacity, hourly_rate, is_published)
                    VALUES (:type, :slug, :name, :description, :area, :capacity, :rate, 1)', [
                    'type' => $fields['type'], 'slug' => $fields['slug'], 'name' => trim($fields['name']),
                    'description' => trim($fields['description']), 'area' => $fields['area'],
                    'capacity' => $fields['capacity'], 'rate' => $fields['rate'],
                ]);
                $roomId = $db->insertId();
                $slug = $fields['slug'];
            } else {
                $room = $db->query('SELECT id, slug FROM rooms WHERE id = :id FOR UPDATE',
                    ['id' => $existingRoom])[0] ?? null;
                if (!$room) {
                    throw new UserError('Зал не найден.', 404);
                }
                $roomId = (int) $room['id'];
                $slug = $room['slug'];
            }
            $order = $db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_sort
                FROM room_photos WHERE room_id = :room', ['room' => $roomId])[0]['next_sort'];
            $db->execute('INSERT INTO room_photos (room_id, relative_path, alt_text, sort_order)
                VALUES (:room, :path, :alt, :sort)', [
                'room' => $roomId, 'path' => 'uploads/' . $file, 'alt' => $alt, 'sort' => $order,
            ]);

            return $slug;
        });
    } catch (Throwable $error) {
        unlink(galleryDirectory() . '/' . $file);
        if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new UserError('Такой адрес зала уже существует.', 409);
        }
        if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1452) {
            throw new UserError('Указан неизвестный тип зала.');
        }
        throw $error;
    }
}

function photoUrl(?string $path): ?string
{
    if (!$path) {
        return null;
    }

    if (str_starts_with($path, 'uploads/')) {
        return 'media.php?file=' . rawurlencode(substr($path, 8));
    }

    return $path;
}
