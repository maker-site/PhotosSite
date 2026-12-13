<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/db.php';

try {
    $db = new Db();
    $catalog = $db->query('SELECT COUNT(*) AS total FROM v_room_catalog');
    $bookings = $db->query(
        'SELECT id, room_name, duration_hours, total_rub, status_code
         FROM v_booking_summary WHERE id = :id',
        ['id' => 1042]
    );

    if ((int) $catalog[0]['total'] !== 3 || count($bookings) !== 1) {
        throw new RuntimeException('Не найден ожидаемый набор демонстрационных данных.');
    }

    $booking = $bookings[0];
    if ((int) $booking['duration_hours'] !== 2
        || (float) $booking['total_rub'] !== 4800.0
        || $booking['status_code'] !== 'pending') {
        throw new RuntimeException('Данные тестовой брони не совпали с ожидаемыми.');
    }

    echo "PDO: подключение успешно\n";
    echo "Каталог: 3 опубликованных зала\n";
    echo "Заявка #1042: Свет, 2 часа, 4 800 руб., на рассмотрении\n";
} catch (PDOException $error) {
    fwrite(STDERR, 'Ошибка SQL или подключения PDO. SQLSTATE: ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
