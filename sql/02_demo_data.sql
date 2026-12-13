USE rakurs_studio;
START TRANSACTION;

INSERT INTO room_types (id, code, name) VALUES
    (1, 'daylight', 'Естественный свет'),
    (2, 'interior', 'Интерьерный зал'),
    (3, 'cyclorama', 'Циклорама');

INSERT INTO rooms
    (id, room_type_id, slug, name, description, area_m2, capacity, hourly_rate, is_published)
VALUES
    (1, 1, 'light', 'Свет', 'Панорамное окно, льняные шторы и импульсный свет.', 48, 8, 2400, 1),
    (2, 2, 'loft', 'Лофт', 'Тёмные фактуры, кожаная кушетка и направленный свет.', 56, 10, 2800, 1),
    (3, 3, 'cyclo', 'Циклорама', 'Белая циклорама и нейтральный пол.', 64, 10, 3200, 1);

INSERT INTO room_photos (room_id, relative_path, alt_text, sort_order) VALUES
    (1, 'images/light.webp', 'Интерьер зала «Свет»', 1),
    (2, 'images/loft.webp', 'Интерьер зала «Лофт»', 1),
    (3, 'images/cyclo.webp', 'Интерьер зала «Циклорама»', 1);

-- Demonstration contacts only.
INSERT INTO clients (id, name, phone) VALUES
    (1, 'Анна', '+70000000001'),
    (2, 'Илья', '+70000000002'),
    (3, 'Ольга', '+70000000003');

INSERT INTO booking_statuses (code, name) VALUES
    ('pending', 'На рассмотрении'),
    ('confirmed', 'Подтверждена'),
    ('rejected', 'Отклонена'),
    ('cancelled', 'Отменена'),
    ('completed', 'Завершена');

INSERT INTO bookings
    (id, room_id, client_id, status_code, channel, starts_at, ends_at, hourly_rate_snapshot)
VALUES
    (1040, 1, 3, 'confirmed', 'website', '2026-12-20 13:00:00', '2026-12-20 14:00:00', 2400),
    (1041, 2, 2, 'confirmed', 'phone', '2026-12-20 12:00:00', '2026-12-20 13:00:00', 2800),
    (1042, 1, 1, 'pending', 'website', '2026-12-20 14:00:00', '2026-12-20 16:00:00', 2400),
    (1043, 3, 2, 'cancelled', 'phone', '2026-12-19 10:00:00', '2026-12-19 11:00:00', 3200);

INSERT INTO booking_slots (room_id, slot_start, booking_id) VALUES
    (1, '2026-12-20 13:00:00', 1040),
    (2, '2026-12-20 12:00:00', 1041),
    (1, '2026-12-20 14:00:00', 1042),
    (1, '2026-12-20 15:00:00', 1042);

COMMIT;
