<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        throw new UserError('Метод не поддерживается.', 405);
    }
    switch (param('resource')) {
        case 'rooms':
            json(['rooms' => catalog(db(), param('type'), param('q'))]);
        case 'hours':
            $room = lookupRoom(db(), param('room'));
            $date = studioDate(param('date'));
            json(['hourly_rate' => $room['hourly_rate'], 'hours' => getHours(db(), (int) $room['id'], $date)]);
        default:
            throw new UserError('Ресурс не найден.', 404);
    }
} catch (UserError $error) {
    json(['error' => $error->getMessage()], $error->status);
} catch (Throwable $error) {
    error_log((string) $error);
    json(['error' => 'Не удалось обработать запрос.'], 500);
}

