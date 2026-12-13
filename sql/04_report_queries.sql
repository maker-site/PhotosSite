USE rakurs_studio;

-- Q1. Заявка и администратор, принявший решение.
SET @booking_id = 1042;
PREPARE booking_reviewer FROM '
    SELECT b.id, r.name AS room_name, b.status_code, a.id AS reviewer_id
    FROM bookings AS b JOIN rooms AS r ON r.id = b.room_id
    LEFT JOIN accounts AS a ON a.id = b.reviewed_by WHERE b.id = ?
';
EXECUTE booking_reviewer USING @booking_id;
DEALLOCATE PREPARE booking_reviewer;

-- Q2. Справочник типов залов.
SELECT code, name FROM room_types ORDER BY id;

-- Q3. Количество заявок и их сумма по дате съёмки и статусу.
SELECT DATE(starts_at) AS booking_date, status_name, COUNT(*) AS booking_count,
       SUM(total_rub) AS order_value_rub
FROM v_booking_summary
GROUP BY DATE(starts_at), status_code, status_name
ORDER BY booking_date, status_name;

-- Q4. Заявки длительностью от заданного числа часов.
SET @min_hours = 2;
PREPARE booking_duration FROM '
    SELECT id, room_name, starts_at, duration_hours, total_rub
    FROM v_booking_summary WHERE duration_hours >= ? ORDER BY starts_at
';
EXECUTE booking_duration USING @min_hours;
DEALLOCATE PREPARE booking_duration;

-- Q5. Опубликованные залы по минимальной площади и максимальному тарифу.
SET @min_area = 50;
SET @max_rate = 3000;
PREPARE room_filter FROM '
    SELECT name, area_m2, hourly_rate FROM v_room_catalog
    WHERE area_m2 >= ? AND hourly_rate <= ? ORDER BY hourly_rate
';
EXECUTE room_filter USING @min_area, @max_rate;
DEALLOCATE PREPARE room_filter;
