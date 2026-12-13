<?php
// Адмін-панель заявок. Пароль змініть нижче.
const ADMIN_PASSWORD = 'admin123';

session_start();
require __DIR__ . '/db.php';

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function lower(string $s): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
}

const STATUSES = ['new' => 'Нова', 'in_progress' => 'В роботі', 'done' => 'Виконана'];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// ---------- Вихід ----------
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// ---------- Вхід ----------
$loginError = '';
if (isset($_POST['password'])) {
    if (hash_equals(ADMIN_PASSWORD, (string)$_POST['password'])) {
        $_SESSION['admin'] = true;
        header('Location: admin.php');
        exit;
    }
    $loginError = 'Невірний пароль';
}

$isAdmin = !empty($_SESSION['admin']);

// ---------- Дії (зміна статусу, видалення) ----------
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $flash = ['type' => 'err', 'text' => 'Не вдалося виконати дію.'];

    if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $id = (int)($_POST['id'] ?? 0);

        if ($_POST['action'] === 'status' && isset(STATUSES[$_POST['status'] ?? ''])) {
            db()->prepare('UPDATE requests SET status = ? WHERE id = ?')->execute([$_POST['status'], $id]);
            $flash = ['type' => 'ok', 'text' => "Статус заявки №$id змінено на «" . STATUSES[$_POST['status']] . '»'];
        } elseif ($_POST['action'] === 'delete') {
            db()->prepare('DELETE FROM requests WHERE id = ?')->execute([$id]);
            $flash = ['type' => 'ok', 'text' => "Заявку №$id видалено"];
        }
    }

    $_SESSION['flash'] = $flash;
    header('Location: admin.php');
    exit;
}

// ---------- Експорт у CSV (відкривається в Excel) ----------
if ($isAdmin && isset($_GET['export'])) {
    $rows = db()->query('SELECT id, created_at, name, phone, message, status FROM requests ORDER BY id DESC')->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="zayavky-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM, щоб Excel правильно показав кирилицю
    fputcsv($out, ['№', 'Дата', 'Ім’я', 'Телефон', 'Повідомлення', 'Статус'], ';');
    foreach ($rows as $r) {
        fputcsv($out, [$r['id'], $r['created_at'], $r['name'], $r['phone'], $r['message'], STATUSES[$r['status']] ?? $r['status']], ';');
    }
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$rows = [];
$stats = ['all' => 0, 'new' => 0, 'in_progress' => 0, 'done' => 0, 'today' => 0];
$dbError = '';
if ($isAdmin) {
    try {
        $rows = db()->query('SELECT * FROM requests ORDER BY id DESC')->fetchAll();
        foreach ($rows as $r) {
            $stats['all']++;
            $stats[$r['status']]++;
            if (substr($r['created_at'], 0, 10) === date('Y-m-d')) {
                $stats['today']++;
            }
        }
    } catch (Throwable $ex) {
        $dbError = 'Не вдалося підключитися до бази. Перевірте, що MySQL запущено.';
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Заявки — ЕКО ТИС</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&family=Unbounded:wght@500;600&display=swap" rel="stylesheet">
  <style>
    :root {
      --forest: #1d3b2a; --forest-2: #28503a; --moss: #7f9a54; --bark: #8a5a35;
      --stone: #cfd2cb; --paper: #f3f5ef; --tint: #e6eadf; --ink: #1b2620; --muted: #55625a;
      --danger: #b3261e; --radius: 14px;
    }
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; font-family: "Onest", system-ui, sans-serif; background: var(--paper); color: var(--ink); line-height: 1.5; }
    h1, h2 { font-family: "Unbounded", "Onest", sans-serif; font-weight: 500; margin: 0; }
    a { color: inherit; }
    button, input, select { font: inherit; }
    :focus-visible { outline: 3px solid var(--moss); outline-offset: 2px; }

    /* Кнопки */
    .btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 999px; border: 2px solid transparent;
           font-weight: 600; text-decoration: none; cursor: pointer; background: var(--forest); color: #fff; transition: background .2s, color .2s; }
    .btn:hover { background: var(--forest-2); }
    .btn--ghost { background: transparent; border-color: var(--forest); color: var(--forest); }
    .btn--ghost:hover { background: var(--forest); color: #fff; }
    .btn--danger { background: var(--danger); }
    .btn--danger:hover { background: #8f1f19; }
    .btn--sm { padding: 6px 12px; font-size: .9rem; }

    /* Шапка */
    .top { background: var(--forest); color: #fff; }
    .top__in { max-width: 1200px; margin: 0 auto; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
    .brand { font-family: "Unbounded", sans-serif; font-weight: 600; font-size: 1.15rem; text-decoration: none; }
    .brand small { display: block; font-family: "Onest", sans-serif; font-weight: 400; font-size: .75rem; color: rgba(255,255,255,.75); }
    .top__actions { display: flex; gap: 10px; flex-wrap: wrap; }
    .top .btn--ghost { border-color: rgba(255,255,255,.7); color: #fff; }
    .top .btn--ghost:hover { background: #fff; color: var(--forest); }

    .wrap { max-width: 1200px; margin: 0 auto; padding: 28px 20px 60px; }
    .wrap > h1 { font-size: clamp(1.4rem, 3vw, 1.9rem); margin-bottom: 20px; }

    /* Статистика */
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 26px; }
    .stat { background: #fff; border: 1px solid var(--stone); border-top: 6px solid var(--moss); border-radius: var(--radius); padding: 16px 18px; }
    .stat--new { border-top-color: var(--bark); }
    .stat--prog { border-top-color: #c9a227; }
    .stat--done { border-top-color: var(--moss); }
    .stat--today { border-top-color: var(--forest); }
    .stat b { display: block; font-family: "Unbounded", sans-serif; font-weight: 500; font-size: 1.9rem; line-height: 1.1; color: var(--forest); }
    .stat span { color: var(--muted); font-size: .92rem; }

    /* Панель інструментів */
    .tools { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .tabs { display: flex; flex-wrap: wrap; gap: 8px; }
    .tab { padding: 8px 16px; border-radius: 999px; border: 1px solid var(--stone); background: #fff; cursor: pointer; font-weight: 500; color: var(--ink); }
    .tab:hover { border-color: var(--forest); }
    .tab.active { background: var(--forest); color: #fff; border-color: var(--forest); }
    .tab em { font-style: normal; opacity: .7; margin-left: 4px; }
    .search { flex: 1 1 240px; max-width: 360px; padding: 10px 16px; border: 1px solid #b8bdb3; border-radius: 999px; background: #fff; }

    /* Таблиця */
    .card { background: #fff; border: 1px solid var(--stone); border-radius: var(--radius); overflow: hidden; }
    table { width: 100%; border-collapse: collapse; }
    th { background: var(--tint); color: var(--forest); text-align: left; font-weight: 600; font-size: .9rem; padding: 12px 14px; white-space: nowrap; }
    td { padding: 14px; border-top: 1px solid var(--tint); vertical-align: top; }
    tbody tr:hover { background: #fafbf7; }
    .num { color: var(--muted); font-weight: 600; }
    .who b { display: block; }
    .who a { color: var(--forest); text-underline-offset: 3px; }
    .date small { display: block; color: var(--muted); }
    .msg { max-width: 340px; white-space: pre-wrap; word-break: break-word; color: var(--ink); }
    .msg.empty { color: var(--muted); }

    /* Статуси */
    .badge { display: inline-block; padding: 3px 12px; border-radius: 999px; font-size: .85rem; font-weight: 600; margin-bottom: 6px; }
    .badge--new { background: #f3e3d4; color: #6e4424; }
    .badge--in_progress { background: #f7ecc2; color: #6b5300; }
    .badge--done { background: #dfeacb; color: #3d5a1c; }
    .status select { display: block; padding: 6px 10px; border: 1px solid #b8bdb3; border-radius: 10px; background: var(--paper); cursor: pointer; }

    .empty-state { text-align: center; padding: 56px 20px; color: var(--muted); }
    .empty-state b { display: block; font-family: "Unbounded", sans-serif; font-weight: 500; color: var(--forest); font-size: 1.2rem; margin-bottom: 6px; }

    /* Сповіщення */
    .flash { position: fixed; top: 16px; left: 50%; transform: translateX(-50%); z-index: 200; padding: 12px 22px; border-radius: 999px; color: #fff; font-weight: 500;
             box-shadow: 0 8px 30px rgba(0,0,0,.25); animation: flash-in .3s ease; }
    .flash--ok { background: var(--forest-2); }
    .flash--err { background: var(--danger); }
    .alert { background: #fbe9e7; border: 1px solid #e8b4ae; color: #7c1d16; padding: 14px 18px; border-radius: var(--radius); margin-bottom: 20px; }
    @keyframes flash-in { from { opacity: 0; transform: translate(-50%, -12px); } to { opacity: 1; transform: translate(-50%, 0); } }

    /* Вікно підтвердження */
    .modal { position: fixed; inset: 0; z-index: 100; display: flex; align-items: center; justify-content: center; padding: 20px; background: rgba(8,22,14,.6); backdrop-filter: blur(3px); }
    .modal[hidden] { display: none; }
    .modal__box { width: min(420px, 100%); background: #fff; border-radius: var(--radius); padding: 30px; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,.3); animation: flash-in .25s ease; }
    .modal__box { animation: pop .25s ease; }
    @keyframes pop { from { opacity: 0; transform: scale(.95); } to { opacity: 1; transform: none; } }
    .modal__box h2 { font-size: 1.3rem; margin-bottom: 10px; color: var(--forest); }
    .modal__box p { color: var(--muted); margin: 0 0 22px; }
    .modal__btns { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }

    /* Вхід */
    .login { min-height: 100vh; display: grid; place-items: center; padding: 20px; background: linear-gradient(160deg, var(--forest), #14281d); }
    .login__box { width: min(380px, 100%); background: #fff; border-radius: var(--radius); padding: 34px 30px; }
    .login__box h1 { font-size: 1.4rem; color: var(--forest); margin-bottom: 4px; }
    .login__box p { color: var(--muted); margin: 0 0 20px; }
    .login__box input { width: 100%; padding: 12px 14px; border: 1px solid #b8bdb3; border-radius: 10px; background: var(--paper); margin-bottom: 14px; }
    .login__box .btn { width: 100%; justify-content: center; }
    .login__err { color: var(--danger); margin: 12px 0 0; min-height: 1.4em; }

    /* Мобільна версія: рядки стають картками */
    @media (max-width: 860px) {
      thead { display: none; }
      table, tbody, tr, td { display: block; width: 100%; }
      tr { border-top: 8px solid var(--tint); padding: 8px 0; }
      tr:first-child { border-top: 0; }
      td { border: 0; padding: 6px 16px; }
      td[data-label]::before { content: attr(data-label); display: block; font-size: .78rem; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
      .msg { max-width: none; }
    }
    @media (prefers-reduced-motion: reduce) { * { animation: none !important; transition: none !important; } }
  </style>
</head>
<body>

<?php if (!$isAdmin): ?>
  <main class="login">
    <form class="login__box" method="post">
      <h1>ЕКО ТИС</h1>
      <p>Вхід в адмін-панель</p>
      <input type="password" name="password" placeholder="Пароль" autofocus required>
      <button class="btn" type="submit">Увійти</button>
      <p class="login__err" role="alert"><?= e($loginError) ?></p>
    </form>
  </main>

<?php else: ?>
  <header class="top">
    <div class="top__in">
      <a class="brand" href="admin.php">ЕКО ТИС<small>Панель заявок</small></a>
      <div class="top__actions">
        <a class="btn btn--ghost btn--sm" href="index.html" target="_blank" rel="noopener">Відкрити сайт</a>
        <a class="btn btn--ghost btn--sm" href="admin.php?export=1">Експорт CSV</a>
        <a class="btn btn--ghost btn--sm" href="admin.php?logout=1">Вийти</a>
      </div>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="flash flash--<?= e($flash['type']) ?>" id="flash" role="status"><?= e($flash['text']) ?></div>
  <?php endif; ?>

  <div class="wrap">
    <h1>Заявки з сайту</h1>

    <?php if ($dbError): ?>
      <div class="alert"><?= e($dbError) ?></div>
    <?php endif; ?>

    <section class="stats" aria-label="Статистика">
      <div class="stat"><b><?= $stats['all'] ?></b><span>Усього заявок</span></div>
      <div class="stat stat--today"><b><?= $stats['today'] ?></b><span>Сьогодні</span></div>
      <div class="stat stat--new"><b><?= $stats['new'] ?></b><span>Нові</span></div>
      <div class="stat stat--prog"><b><?= $stats['in_progress'] ?></b><span>В роботі</span></div>
      <div class="stat stat--done"><b><?= $stats['done'] ?></b><span>Виконані</span></div>
    </section>

    <div class="tools">
      <div class="tabs" id="tabs">
        <button type="button" class="tab active" data-filter="all">Усі<em><?= $stats['all'] ?></em></button>
        <button type="button" class="tab" data-filter="new">Нові<em><?= $stats['new'] ?></em></button>
        <button type="button" class="tab" data-filter="in_progress">В роботі<em><?= $stats['in_progress'] ?></em></button>
        <button type="button" class="tab" data-filter="done">Виконані<em><?= $stats['done'] ?></em></button>
      </div>
      <input class="search" id="search" type="search" placeholder="Пошук за ім’ям, телефоном, текстом…" aria-label="Пошук">
    </div>

    <div class="card">
      <?php if (!$rows): ?>
        <div class="empty-state"><b>Заявок поки немає</b>Коли хтось заповнить форму на сайті, заявка з’явиться тут.</div>
      <?php else: ?>
        <table>
          <thead>
            <tr><th>№</th><th>Дата</th><th>Клієнт</th><th>Повідомлення</th><th>Статус</th><th></th></tr>
          </thead>
          <tbody id="rows">
          <?php foreach ($rows as $r):
              $ts = strtotime($r['created_at']);
              $search = lower($r['name'] . ' ' . $r['phone'] . ' ' . $r['message']);
          ?>
            <tr data-status="<?= e($r['status']) ?>" data-search="<?= e($search) ?>">
              <td class="num" data-label="№"><?= (int)$r['id'] ?></td>
              <td class="date" data-label="Дата"><?= date('d.m.Y', $ts) ?><small><?= date('H:i', $ts) ?></small></td>
              <td class="who" data-label="Клієнт">
                <b><?= e($r['name']) ?></b>
                <a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a>
              </td>
              <td class="msg <?= $r['message'] === '' ? 'empty' : '' ?>" data-label="Повідомлення"><?= $r['message'] === '' ? '—' : e($r['message']) ?></td>
              <td class="status" data-label="Статус">
                <span class="badge badge--<?= e($r['status']) ?>"><?= e(STATUSES[$r['status']] ?? $r['status']) ?></span>
                <form method="post">
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <select name="status" onchange="this.form.submit()" aria-label="Змінити статус заявки №<?= (int)$r['id'] ?>">
                    <?php foreach (STATUSES as $k => $v): ?>
                      <option value="<?= $k ?>" <?= $k === $r['status'] ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td data-label="">
                <button type="button" class="btn btn--danger btn--sm js-delete"
                        data-id="<?= (int)$r['id'] ?>" data-name="<?= e($r['name']) ?>">Видалити</button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <div class="empty-state" id="nothing" hidden><b>Нічого не знайдено</b>Змініть пошуковий запит або фільтр.</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Підтвердження видалення -->
  <div class="modal" id="confirm" role="dialog" aria-modal="true" aria-labelledby="confirm-title" hidden>
    <form class="modal__box" method="post">
      <h2 id="confirm-title">Видалити заявку?</h2>
      <p>Заявку №<span id="confirm-id"></span> від <strong id="confirm-name"></strong> буде видалено назавжди.</p>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="id" id="confirm-input">
      <div class="modal__btns">
        <button type="button" class="btn btn--ghost" id="confirm-cancel">Скасувати</button>
        <button type="submit" class="btn btn--danger">Так, видалити</button>
      </div>
    </form>
  </div>

  <script>
    // Фільтр за статусом + пошук
    const rows = [...document.querySelectorAll('#rows tr')];
    const tabs = [...document.querySelectorAll('.tab')];
    const search = document.getElementById('search');
    const nothing = document.getElementById('nothing');
    let filter = 'all';

    function applyFilter() {
      const q = search.value.trim().toLowerCase();
      let shown = 0;
      rows.forEach(tr => {
        const ok = (filter === 'all' || tr.dataset.status === filter) && (!q || tr.dataset.search.includes(q));
        tr.hidden = !ok;
        tr.style.display = ok ? '' : 'none';
        if (ok) shown++;
      });
      if (nothing) nothing.hidden = shown > 0;
    }
    tabs.forEach(t => t.addEventListener('click', () => {
      tabs.forEach(x => x.classList.toggle('active', x === t));
      filter = t.dataset.filter;
      applyFilter();
    }));
    search.addEventListener('input', applyFilter);

    // Вікно підтвердження видалення
    const confirmBox = document.getElementById('confirm');
    const closeConfirm = () => { confirmBox.hidden = true; };
    document.querySelectorAll('.js-delete').forEach(btn => btn.addEventListener('click', () => {
      document.getElementById('confirm-id').textContent = btn.dataset.id;
      document.getElementById('confirm-name').textContent = btn.dataset.name;
      document.getElementById('confirm-input').value = btn.dataset.id;
      confirmBox.hidden = false;
      document.getElementById('confirm-cancel').focus();
    }));
    document.getElementById('confirm-cancel').addEventListener('click', closeConfirm);
    confirmBox.addEventListener('click', e => { if (e.target === confirmBox) closeConfirm(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeConfirm(); });

    // Сповіщення зникає саме
    const flash = document.getElementById('flash');
    if (flash) setTimeout(() => { flash.style.transition = 'opacity .4s'; flash.style.opacity = 0; setTimeout(() => flash.remove(), 400); }, 3500);
  </script>
<?php endif; ?>

</body>
</html>