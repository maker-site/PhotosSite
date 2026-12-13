<?php
declare(strict_types=1);

function normalizedPhone(string $raw): string
{
    if (!preg_match('/^\+?[0-9 ()-]{10,30}$/D', $raw)) {
        throw new UserError('Введите российский номер телефона полностью.');
    }

    $digits = preg_replace('/\D/', '', $raw);
    if (strlen($digits) === 10) {
        return '+7' . $digits;
    }
    if (!preg_match('/^[78][0-9]{10}$/D', $digits)) {
        throw new UserError('Введите российский номер телефона полностью.');
    }

    return '+7' . substr($digits, 1);
}

function passwordPair(string $password, string $confirmation): string
{
    if (strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new UserError('Пароль должен содержать от 10 до 72 байт.');
    }
    if ($password !== $confirmation) {
        throw new UserError('Пароли не совпадают.');
    }

    return password_hash($password, PASSWORD_DEFAULT);
}

function createAccount(Db $db, string $phone, string $hash, string $role = 'client'): string
{
    $recovery = bin2hex(random_bytes(24));

    try {
        $db->execute('INSERT INTO accounts (phone, password_hash, recovery_hash, role)
            VALUES (:phone, :password, :recovery, :role)', [
            'phone' => $phone, 'password' => $hash,
            'recovery' => hash('sha256', $recovery), 'role' => $role,
        ]);
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new UserError('Аккаунт с таким телефоном уже зарегистрирован.', 409);
        }
        throw $error;
    }

    return $recovery;
}

function signIn(Db $db, string $phone, string $password): void
{
    $account = $db->query('SELECT id, password_hash, auth_version FROM accounts
        WHERE phone = :phone', ['phone' => $phone])[0] ?? null;

    // Fixed dummy bcrypt hash keeps the password check on both lookup paths.
    $dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    $valid = strlen($password) <= 72 && password_verify($password, $account['password_hash'] ?? $dummy);
    if (!$valid || !$account) {
        throw new UserError('Неверный телефон или пароль.', 401);
    }

    session_regenerate_id(true);
    $_SESSION['account'] = [
        'id' => (int) $account['id'],
        'version' => (int) $account['auth_version'],
        'active_at' => time(),
    ];
    unset($_SESSION['csrf']);
}

function currentAccount(Db $db): ?array
{
    $state = $_SESSION['account'] ?? null;
    if (!$state) {
        return null;
    }
    if (time() - $state['active_at'] >= 1800) {
        unset($_SESSION['account']);
        return null;
    }

    $account = $db->query('SELECT id, phone, role, auth_version FROM accounts
        WHERE id = :id', ['id' => $state['id']])[0] ?? null;
    if (!$account || (int) $account['auth_version'] !== $state['version']) {
        unset($_SESSION['account']);
        return null;
    }

    $_SESSION['account']['active_at'] = time();

    return $account;
}

function resetPassword(Db $db, string $phone, string $code, string $hash): string
{
    if (!preg_match('/^[a-f0-9]{48}$/D', $code)) {
        throw new UserError('Неверный телефон или код восстановления.');
    }

    $nextCode = bin2hex(random_bytes(24));
    $updated = $db->execute('UPDATE accounts
        SET password_hash = :password, recovery_hash = :next_code, auth_version = auth_version + 1
        WHERE phone = :phone AND recovery_hash = :used_code', [
        'password' => $hash, 'phone' => $phone,
        'next_code' => hash('sha256', $nextCode), 'used_code' => hash('sha256', $code),
    ]);
    if ($updated !== 1) {
        throw new UserError('Неверный телефон или код восстановления.');
    }

    return $nextCode;
}
