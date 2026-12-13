<?php
declare(strict_types=1);

function csrfField(): void
{
    echo '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
}

function rub(mixed $value): string
{
    $amount = (float) $value;
    return number_format($amount, $amount === floor($amount) ? 0 : 2, ',', ' ') . ' ₽';
}

function roomQuery(string $slug, string $date = ''): string
{
    return http_build_query(['room' => $slug] + ($date !== '' ? ['date' => $date] : []));
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($titles[$page] ?? 'Страница') ?> — Ракурс</title>
  <link rel="stylesheet" href="assets/style.css">
  <script src="assets/app.js" defer></script>
</head>
<body>
<header class="site-header"><div class="shell header-layout">
  <a class="brand" href="index.php">Ракурс</a>
  <button class="menu-button" aria-controls="navigation" aria-expanded="false" type="button">Меню</button>
  <nav id="navigation" aria-label="Основная навигация">
    <a href="index.php?page=catalog">Залы</a>
    <a href="index.php?page=rules">Правила</a>
    <a href="index.php?page=booking">Забронировать</a>
    <?php if ($isAdmin): ?><a href="index.php?page=admin">Администрирование</a><?php endif; ?>
    <?php if ($account): ?>
      <form method="post" action="index.php?page=login"><?php csrfField(); ?><button name="action" value="logout">Выйти</button></form>
    <?php else: ?><a href="index.php?page=login">Войти</a><?php endif; ?>
  </nav>
</div></header>
<main class="shell">
<?php if ($failure): ?>
  <h1>Не удалось открыть страницу</h1><p role="alert"><?= h($failure) ?></p>
<?php elseif ($page === 'home'): ?>
  <section class="hero">
    <div class="hero-copy"><p class="eyebrow">Фотостудия в Москве</p>
      <h1>Залы для фото<br>и видеосъёмки</h1>
      <p>Выберите интерьер, забронируйте время и дождитесь подтверждения администратора.</p>
      <a class="button" href="index.php?page=catalog">Посмотреть залы</a>
    </div>
    <img src="assets/hero.webp" alt="Панорамное окно и светлая мебель в зале «Свет»" width="726" height="670">
  </section>
<?php else: ?>
  <h1><?= h($page === 'hall' ? $view['room']['name'] : $titles[$page]) ?></h1>
  <?php if ($errorMessage): ?><p class="notice error" role="alert"><?= h($errorMessage) ?></p><?php endif; ?>

  <?php if ($page === 'catalog'): ?>
  <form method="get" class="filters catalog-filters">
    <input type="hidden" name="page" value="catalog">
    <label>Тип зала<select name="type"><option value="">Все типы</option>
      <?php foreach ($view['types'] as $type): ?>
        <option value="<?= h($type['code']) ?>" <?= $type['code'] === param('type') ? 'selected' : '' ?>><?= h($type['name']) ?></option>
      <?php endforeach; ?>
    </select></label>
    <label>Название<input name="q" value="<?= h(param('q')) ?>" maxlength="100"></label>
    <label>Дата съёмки<input name="date" type="date" min="<?= h(studioNow()->format('Y-m-d')) ?>" value="<?= h(param('date')) ?>"></label>
    <button class="button" type="submit">Показать залы</button>
  </form>
  <p class="status">Доступно залов: <?= count($view['rooms']) ?></p>
  <div class="cards">
    <?php foreach ($view['rooms'] as $room): ?>
      <?php $link = 'index.php?page=hall&' . roomQuery($room['slug'], param('date')); ?>
      <article class="card">
        <?php if ($room['cover_path']): ?><a href="<?= h($link) ?>">
          <img src="<?= h(photoUrl($room['cover_path'])) ?>" alt="<?= h($room['cover_alt']) ?>" width="510" height="420">
        </a><?php endif; ?>
        <div class="card-content"><h2><?= h($room['name']) ?></h2>
          <p><?= h((float) $room['area_m2']) ?> м² · <?= h($room['type_name']) ?></p>
          <div class="card-bottom"><strong><?= h(rub($room['hourly_rate'])) ?>/ч</strong><a href="<?= h($link) ?>">О зале →</a></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php elseif ($page === 'hall'): $room = $view['room']; ?>
  <div class="hall-layout">
    <section class="gallery" aria-label="Фотографии зала">
      <?php foreach ($view['photos'] as $photo): ?><img src="<?= h(photoUrl($photo['relative_path'])) ?>" alt="<?= h($photo['alt_text']) ?>"><?php endforeach; ?>
    </section>
    <div class="hall-copy">
      <p class="price"><?= h(rub($room['hourly_rate'])) ?>/ч</p>
      <p><?= h((float) $room['area_m2']) ?> м² · до <?= h($room['capacity']) ?> человек</p>
      <p><?= h($room['description']) ?></p>
      <a class="button" href="<?= h('index.php?page=booking&' . roomQuery($room['slug'], param('date'))) ?>">Выбрать дату и время</a>
    </div>
  </div>
  <?php elseif ($page === 'booking'): ?>
  <?php if ($phoneMode): ?><p>Заявка по телефону</p><?php endif; ?>
  <form class="booking-layout" id="booking" method="post">
    <?php csrfField(); ?>
    <div class="panel booking-controls">
      <label>Зал<select id="booking-room" name="room" required>
        <?php foreach ($view['rooms'] as $room): ?>
          <option value="<?= h($room['slug']) ?>" <?= $room['slug'] === $view['selected'] ? 'selected' : '' ?>><?= h($room['name'] . ' — ' . rub($room['hourly_rate'])) ?>/ч</option>
        <?php endforeach; ?>
      </select></label>
      <label>Дата съёмки<input id="booking-date" name="date" type="date" required min="<?= h(studioNow()->format('Y-m-d')) ?>" value="<?= h($view['date']) ?>"></label>
      <label>Начало, час<input id="booking-start" name="start" type="number" min="9" max="20" required value="<?= h(input('start')) ?>"></label>
      <label>Окончание, час<input id="booking-end" name="end" type="number" min="10" max="21" required value="<?= h(input('end')) ?>"></label>
      <p id="booking-hours" role="status"></p><p id="booking-total" role="status"></p>
    </div>
    <div class="panel">
      <h2>Данные для бронирования</h2>
      <label>Имя<input name="name" autocomplete="name" maxlength="100" required value="<?= h(input('name')) ?>"></label>
      <label>Телефон<input name="phone" type="tel" autocomplete="tel" maxlength="30" required value="<?= h(input('phone') ?: ($phoneMode ? '' : ($account['phone'] ?? ''))) ?>"></label>
      <p>Заявку рассмотрит администратор.</p><button class="button" type="submit">Отправить заявку</button>
    </div>
  </form>
  <?php elseif ($page === 'receipt'): ?>
    <?php if ($view['receipt']): $receipt = $view['receipt']; ?>
      <div class="panel"><h2>Заявка № <?= h($receipt['id']) ?></h2>
        <p>Ожидает подтверждения.</p>
        <p><?= h($receipt['room_name']) ?> · <?= h($receipt['starts_at']) ?> — <?= h(substr($receipt['ends_at'], 11, 5)) ?></p>
        <p>Итого: <?= h(rub($receipt['total_rub'])) ?></p>
      </div>
    <?php else: ?><p>Подтверждение заявки появится после отправки формы.</p><?php endif; ?>
  <?php elseif (in_array($page, ['login', 'register', 'reset'], true)): ?>
  <form class="panel auth-form" method="post">
    <?php csrfField(); ?>
    <label>Телефон<input name="phone" type="tel" maxlength="30" autocomplete="username" required value="<?= h(input('phone')) ?>"></label>
    <?php if ($page === 'reset'): ?><label>Код восстановления<input name="recovery" maxlength="48" required></label><?php endif; ?>
    <label><?= $page === 'reset' ? 'Новый пароль' : 'Пароль' ?><input name="password" type="password" required autocomplete="<?= $page === 'login' ? 'current-password' : 'new-password' ?>"></label>
    <?php if ($page !== 'login'): ?><label>Повтор пароля<input name="confirm_password" type="password" required autocomplete="new-password"></label><?php endif; ?>
    <button class="button" type="submit"><?= ['login'=>'Войти', 'register'=>'Создать аккаунт', 'reset'=>'Сменить пароль'][$page] ?></button>
  </form>
  <p><a href="index.php?page=login">Вход</a> · <a href="index.php?page=register">Регистрация</a> · <a href="index.php?page=reset">Восстановление доступа</a></p>
  <?php elseif ($page === 'recovery'): ?>
    <?php if ($view['code']): ?><p>Сохраните этот код. Он нужен для восстановления доступа и показывается один раз.</p>
      <p><code id="recovery-code"><?= h($view['code']) ?></code></p>
    <?php else: ?><p>Код восстановления уже показан или ещё не выдан.</p><?php endif; ?>
    <a class="button" href="index.php?page=login">Перейти ко входу</a>
  <?php elseif ($page === 'rules'): ?>
    <div class="rules-layout"><section>
      <details open><summary>Когда бронь считается подтверждённой?</summary><p>После подтверждения администратором.</p></details>
      <details><summary>Какая минимальная длительность?</summary><p>Один час.</p></details>
      <details><summary>Как перенести или отменить бронь?</summary><p>Сообщите администратору номер заявки.</p></details>
    </section><section class="panel"><h2>Фотостудия «Ракурс»</h2><p>Москва. Ежедневно, 09:00–21:00.</p></section></div>
  <?php elseif ($page === 'admin'): ?>
    <?php if ($view['notice']): ?><p class="notice" role="status"><?= h($view['notice']) ?></p><?php endif; ?>
    <p><a class="button" href="index.php?page=booking&amp;mode=phone">Добавить по телефону</a></p>
    <h2>Заявки</h2>
    <div class="table-wrap">
      <table class="admin-table"><thead><tr><th>Заявка</th><th>Контакт</th><th>Статус</th><th>Действие</th></tr></thead><tbody>
      <?php foreach ($view['bookings'] as $booking): ?>
        <tr><td>№ <?= h($booking['id']) ?> · <?= h($booking['room_name']) ?><br><?= h($booking['starts_at']) ?> · <?= $booking['channel'] === 'phone' ? 'телефон' : 'сайт' ?></td>
        <td><?= h($booking['client_name']) ?><br><?= h($booking['phone']) ?></td><td><?= h($booking['status_name']) ?></td>
        <td><?php if (in_array($booking['status_code'], ['pending','confirmed'], true)): ?>
          <form method="post"><?php csrfField(); ?><input type="hidden" name="booking_id" value="<?= h($booking['id']) ?>">
          <select name="status" aria-label="Новый статус заявки <?= h($booking['id']) ?>">
            <?php if ($booking['status_code'] === 'pending'): ?><option value="confirmed">Подтвердить</option><option value="rejected">Отклонить</option>
            <?php else: ?><option value="completed">Завершить</option><?php endif; ?>
            <option value="cancelled">Отменить</option>
          </select><button name="action" value="review">Сохранить</button></form>
        <?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="rules-layout admin-panels">
      <form class="panel auth-form" method="post" enctype="multipart/form-data">
        <h2>Опубликовать зал</h2><?php csrfField(); ?>
        <label>Название<input name="name" maxlength="100" required></label>
        <label>Адрес в каталоге<input name="slug" pattern="[a-z0-9\-]{2,64}" required></label>
        <label>Тип<select name="type"><?php foreach ($view['types'] as $type): ?>
          <option value="<?= h($type['id']) ?>"><?= h($type['name']) ?></option><?php endforeach; ?>
        </select></label>
        <label>Описание<input name="description" maxlength="2000" required></label>
        <label>Площадь, м²<input name="area" type="number" min="0.01" step="0.01" required></label>
        <label>Вместимость<input name="capacity" type="number" min="1" max="250" required></label>
        <label>Тариф, ₽/ч<input name="rate" type="number" min="0.01" step="0.01" required></label>
        <label>Фото<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
        <label>Описание фото<input name="alt" maxlength="200" required></label>
        <button class="button" name="action" value="publish">Опубликовать</button>
      </form>
      <form class="panel auth-form" method="post" enctype="multipart/form-data">
        <h2>Добавить фото</h2><?php csrfField(); ?>
        <label>Зал<select name="room_id"><?php foreach ($view['rooms'] as $room): ?>
          <option value="<?= h($room['id']) ?>"><?= h($room['name']) ?></option><?php endforeach; ?>
        </select></label>
        <label>Фото<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
        <label>Описание фото<input name="alt" maxlength="200" required></label>
        <button class="button" name="action" value="add_photo">Добавить</button>
      </form>
    </div>
  <?php endif; ?>
<?php endif; ?>
</main>
<footer class="site-footer"><div class="shell footer-layout"><a class="brand" href="index.php">Ракурс</a><a href="index.php?page=rules">Правила и контакты</a></div></footer>
</body>
</html>
