<?php
declare(strict_types=1);

function studioNow(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
}

function studioDate(string $raw): DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, studioNow()->getTimezone());
    if (!$date || $date->format('Y-m-d') !== $raw) {
        throw new UserError('Укажите корректную дату съёмки.');
    }

    return $date;
}

function lookupRoom(Db $db, string $slug): array
{
    $room = $db->query('SELECT * FROM v_room_catalog WHERE slug = :slug', ['slug' => $slug])[0] ?? null;
    if (!$room) {
        throw new UserError('Зал не найден.', 404);
    }

    return $room;
}

function catalog(Db $db, string $type, string $search): array
{
    $search = mb_substr(trim($search), 0, 100);

    return $db->query('SELECT * FROM v_room_catalog
        WHERE (:has_type = 0 OR type_code = :type_code)
          AND (:has_search = 0 OR LOCATE(:term, name) > 0)
        ORDER BY id', [
        'has_type' => $type === '' ? 0 : 1, 'type_code' => $type,
        'has_search' => $search === '' ? 0 : 1, 'term' => $search,
    ]);
}

function getHours(Db $db, int $roomId, DateTimeImmutable $day): array
{
    if ($day < studioNow()->setTime(0, 0)) {
        return [];
    }

    $reserved = $db->query('SELECT HOUR(slot_start) AS hour_start FROM booking_slots
        WHERE room_id = :room AND slot_start >= :start_at AND slot_start < :end_at', [
        'room' => $roomId, 'start_at' => $day->format('Y-m-d H:i:s'),
        'end_at' => $day->modify('+1 day')->format('Y-m-d H:i:s'),
    ]);
    $taken = array_map('intval', array_column($reserved, 'hour_start'));
    $result = [];
    $now = studioNow();
    for ($hour = 9; $hour < 21; $hour++) {
        $result[] = ['hour' => $hour, 'available' =>
            $day->setTime($hour, 0) > $now && !in_array($hour, $taken, true)];
    }

    return $result;
}

function createBooking(Db $db, array $data, string $channel = 'website'): array
{
    $name = trim($data['name']);
    if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 100) {
        throw new UserError('Укажите имя длиной до 100 символов.');
    }
    $phone = normalizedPhone($data['phone']);
    $date = studioDate($data['date']);
    $start = filter_var($data['start'], FILTER_VALIDATE_INT);
    $end = filter_var($data['end'], FILTER_VALIDATE_INT);
    if ($start === false || $end === false || $start < 9 || $end > 21 || $end <= $start) {
        throw new UserError('Выберите последовательные часы с 09:00 до 21:00.');
    }
    if ($date->setTime($start, 0) <= studioNow()) {
        throw new UserError('Время начала должно быть в будущем.');
    }

    try {
        return $db->transaction(function () use ($db, $data, $name, $phone, $date, $start, $end, $channel) {
            $room = $db->query('SELECT id, name, hourly_rate FROM rooms
                WHERE slug = :slug AND is_published = 1 FOR UPDATE', ['slug' => $data['room']])[0] ?? null;
            if (!$room) {
                throw new UserError('Зал не найден или снят с публикации.', 404);
            }
            if ($date->setTime($start, 0) <= studioNow()) {
                throw new UserError('Время начала должно быть в будущем.');
            }

            $db->execute('INSERT INTO clients (name, phone) VALUES (:name, :phone)
                ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)', ['name' => $name, 'phone' => $phone]);
            $clientId = $db->insertId();
            $db->execute('INSERT INTO bookings
                (room_id, client_id, channel, starts_at, ends_at, hourly_rate_snapshot)
                VALUES (:room, :client, :channel, :starts_at, :ends_at, :rate)', [
                'room' => $room['id'], 'client' => $clientId, 'channel' => $channel,
                'starts_at' => $date->setTime($start, 0)->format('Y-m-d H:i:s'),
                'ends_at' => $date->setTime($end, 0)->format('Y-m-d H:i:s'),
                'rate' => $room['hourly_rate'],
            ]);
            $id = $db->insertId();
            for ($hour = $start; $hour < $end; $hour++) {
                $db->execute('INSERT INTO booking_slots (room_id, slot_start, booking_id)
                    VALUES (:room, :hour, :booking)', [
                    'room' => $room['id'], 'hour' => $date->setTime($hour, 0)->format('Y-m-d H:i:s'),
                    'booking' => $id,
                ]);
            }

            return $db->query('SELECT id, room_name, starts_at, ends_at, total_rub
                FROM v_booking_summary WHERE id = :id', ['id' => $id])[0];
        });
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new UserError('Часть выбранного времени уже занята. Выберите другой интервал.', 409);
        }
        throw $error;
    }
}

function reviewBooking(Db $db, int $bookingId, string $status, int $adminId): void
{
    $transitions = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['cancelled', 'completed'],
    ];

    $db->transaction(function () use ($db, $bookingId, $status, $adminId, $transitions) {
        $booking = $db->query('SELECT status_code, ends_at FROM bookings WHERE id = :id FOR UPDATE',
            ['id' => $bookingId])[0] ?? null;
        if (!$booking) {
            throw new UserError('Заявка не найдена.', 404);
        }
        if (!in_array($status, $transitions[$booking['status_code']] ?? [], true)) {
            throw new UserError('Этот переход статуса недопустим.');
        }
        if ($status === 'completed' && $booking['ends_at'] > studioNow()->format('Y-m-d H:i:s')) {
            throw new UserError('Съёмка ещё не завершена.');
        }

        $db->execute('UPDATE bookings SET status_code = :status, reviewed_by = :admin WHERE id = :id',
            ['status' => $status, 'admin' => $adminId, 'id' => $bookingId]);
        if (in_array($status, ['rejected', 'cancelled', 'completed'], true)) {
            $db->execute('DELETE FROM booking_slots WHERE booking_id = :id', ['id' => $bookingId]);
        }
    });
}

