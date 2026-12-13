<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/src/bootstrap.php';

try {
    $password = getenv('RAKURS_ADMIN_PASSWORD');
    if ($password === false) {
        throw new UserError('Укажите пароль во временной переменной RAKURS_ADMIN_PASSWORD.');
    }
    $phone = normalizedPhone($argv[1] ?? '');
    $recovery = createAccount(db(), $phone, passwordPair($password, $password), 'admin');
    echo "Администратор создан. Одноразовый код восстановления: ", $recovery, PHP_EOL;
} catch (UserError $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (Throwable $error) {
    fwrite(STDERR, 'Не удалось создать администратора. Проверьте конфигурацию базы.' . PHP_EOL);
    exit(1);
}
