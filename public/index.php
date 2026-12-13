<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

startWeb();

$page = param('page') ?: 'home';
$titles = [
    'home' => 'Главная', 'catalog' => 'Залы фотостудии', 'hall' => 'Зал', 'booking' => 'Бронирование',
    'rules' => 'Правила и контакты', 'login' => 'Вход', 'register' => 'Регистрация',
    'reset' => 'Восстановление доступа', 'recovery' => 'Код восстановления',
    'receipt' => 'Заявка принята', 'admin' => 'Администрирование',
];
$account = null;
$errorMessage = '';
$isAdmin = false;
$failure = null;
$phoneMode = false;
$view = [];

try {
    if (!isset($titles[$page])) {
        throw new UserError('Страница не найдена.', 404);
    }
    $account = currentAccount(db());
    $isAdmin = ($account['role'] ?? '') === 'admin';
    if ($page === 'admin' && !$isAdmin) {
        throw new UserError('Войдите как администратор для доступа к этой странице.', 403);
    }
    $phoneMode = $isAdmin && param('mode') === 'phone';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $postLimit = ini_parse_quantity((string) ini_get('post_max_size'));
            if ($postLimit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postLimit) {
                throw new UserError('Размер запроса превышает лимит сервера. Выберите фотографию меньшего размера.', 413);
            }
            requireCsrf();
            $action = input('action');
            if ($action === 'logout') {
                $_SESSION = [];
                session_regenerate_id(true);
                redirect('index.php');
            }

            switch ($page) {
                case 'register':
                    $hash = passwordPair(input('password'), input('confirm_password'));
                    $_SESSION['new_recovery'] = createAccount(db(), normalizedPhone(input('phone')), $hash);
                    redirect('index.php?page=recovery');
                case 'login':
                    signIn(db(), normalizedPhone(input('phone')), input('password'));
                    redirect('index.php');
                case 'reset':
                    $hash = passwordPair(input('password'), input('confirm_password'));
                    $_SESSION['new_recovery'] = resetPassword(
                        db(), normalizedPhone(input('phone')), trim(input('recovery')), $hash
                    );
                    unset($_SESSION['account']);
                    session_regenerate_id(true);
                    redirect('index.php?page=recovery');
                case 'booking':
                    $data = [];
                    foreach (['name', 'phone', 'room', 'date', 'start', 'end'] as $field) {
                        $data[$field] = input($field);
                    }
                    $_SESSION['receipt'] = createBooking(db(), $data, $phoneMode ? 'phone' : 'website');
                    redirect('index.php?page=receipt');
                case 'admin':
                    if ($action === 'review') {
                        reviewBooking(db(), (int) input('booking_id'), input('status'), (int) $account['id']);
                        $_SESSION['notice'] = 'Статус заявки обновлён.';
                        redirect('index.php?page=admin');
                    }
                    if (in_array($action, ['publish', 'add_photo'], true)) {
                        $fields = [];
                        foreach (['name', 'slug', 'type', 'description', 'area', 'capacity', 'rate', 'alt'] as $field) {
                            $fields[$field] = input($field);
                        }
                        $existing = $action === 'add_photo' ? (int) input('room_id') : null;
                        $slug = publishPhoto(db(), $existing, $fields, $_FILES['photo'] ?? []);
                        redirect('index.php?page=hall&room=' . rawurlencode($slug));
                    }
                    throw new UserError('Неизвестное действие.', 400);
                default:
                    throw new UserError('Метод не поддерживается.', 405);
            }
        } catch (UserError $error) {
            http_response_code($error->status);
            $errorMessage = $error->getMessage();
        }
    }

    switch ($page) {
        case 'catalog':
            $view['types'] = db()->query('SELECT code, name FROM room_types ORDER BY id');
            $view['rooms'] = catalog(db(), param('type'), param('q'));
            if (param('date') !== '') {
                $day = studioDate(param('date'));
                $view['rooms'] = array_values(array_filter($view['rooms'], function ($room) use ($day) {
                    return in_array(true, array_column(getHours(db(), (int) $room['id'], $day), 'available'), true);
                }));
            }
            break;
        case 'hall':
            $view['room'] = lookupRoom(db(), param('room'));
            $view['photos'] = db()->query('SELECT relative_path, alt_text FROM room_photos
                WHERE room_id = :id ORDER BY sort_order', ['id' => $view['room']['id']]);
            break;
        case 'booking':
            $view['rooms'] = catalog(db(), '', '');
            $view['selected'] = input('room') ?: param('room');
            $view['date'] = input('date') ?: (param('date') ?: studioNow()->modify('+1 day')->format('Y-m-d'));
            break;
        case 'recovery':
            $view['code'] = $_SESSION['new_recovery'] ?? null;
            unset($_SESSION['new_recovery']);
            break;
        case 'receipt':
            $view['receipt'] = $_SESSION['receipt'] ?? null;
            break;
        case 'admin':
            $view['types'] = db()->query('SELECT id, name FROM room_types ORDER BY id');
            $view['rooms'] = catalog(db(), '', '');
            $view['notice'] = $_SESSION['notice'] ?? '';
            unset($_SESSION['notice']);
            $view['bookings'] = db()->query('SELECT v.id, v.room_name, v.client_name, v.channel, v.status_name,
                    v.status_code, v.starts_at, c.phone
                FROM v_booking_summary AS v JOIN bookings AS b ON b.id = v.id
                JOIN clients AS c ON c.id = b.client_id ORDER BY v.id DESC LIMIT 50');
            break;
    }
} catch (UserError $error) {
    http_response_code($error->status);
    $failure = $error->getMessage();
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    $failure = 'Не удалось обработать запрос. Попробуйте позже.';
}

require dirname(__DIR__) . '/src/views.php';

