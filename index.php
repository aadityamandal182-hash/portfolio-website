<?php
require __DIR__ . '/config.php';

$page = $_GET['page'] ?? (logged_in() ? 'dashboard' : 'login');

if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = db()->prepare('SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $user = $stmt->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        header('Location: index.php'); exit;
    }
    flash('Email or password is incorrect.', 'error');
    header('Location: index.php?page=login'); exit;
}
if ($page === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php?page=login'); exit;
}

if ($page !== 'login') require_login();

$modules = [
    'customers' => ['title'=>'Customers', 'table'=>'customers',
        'fields'=>['name'=>'Customer name','phone'=>'Phone','email'=>'Email','address'=>'Address']],
    'employees' => ['title'=>'Employees', 'table'=>'employees',
        'fields'=>['name'=>'Employee name','phone'=>'Phone','position'=>'Position','salary'=>'Monthly salary']],
    'products' => ['title'=>'Products & Inventory', 'table'=>'products',
        'fields'=>['name'=>'Product name','sku'=>'SKU / Code','quantity'=>'Quantity','price'=>'Selling price']],
    'sales' => ['title'=>'Sales', 'table'=>'sales',
        'fields'=>['description'=>'Description','customer_name'=>'Customer','amount'=>'Amount','sale_date'=>'Sale date']],
    'expenses' => ['title'=>'Expenses', 'table'=>'expenses',
        'fields'=>['description'=>'Description','category'=>'Category','amount'=>'Amount','expense_date'=>'Expense date']]
];

if (isset($modules[$page])) {
    $module = $modules[$page];
    $table = $module['table'];
    $allowed = array_keys($module['fields']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'delete') {
            $stmt = db()->prepare("DELETE FROM `$table` WHERE id = ?");
            $stmt->execute([(int)($_POST['id'] ?? 0)]);
            flash('Record deleted.');
        } elseif ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $values = [];
            foreach ($allowed as $field) {
                $value = trim((string)($_POST[$field] ?? ''));
                if (in_array($field, ['quantity','price','salary','amount'], true)) {
                    $value = $value === '' ? 0 : (float)$value;
                }
                $values[$field] = $value;
            }
            if ($id > 0) {
                $sets = implode(', ', array_map(fn($f) => "`$f` = ?", $allowed));
                $stmt = db()->prepare("UPDATE `$table` SET $sets WHERE id = ?");
                $stmt->execute([...array_values($values), $id]);
                flash('Record updated successfully.');
            } else {
                $cols = implode(',', array_map(fn($f) => "`$f`", $allowed));
                $marks = implode(',', array_fill(0, count($allowed), '?'));
                $stmt = db()->prepare("INSERT INTO `$table` ($cols) VALUES ($marks)");
                $stmt->execute(array_values($values));
                flash('Record added successfully.');
            }
        }
        header("Location: index.php?page=$page"); exit;
    }

    $edit = null;
    if (isset($_GET['edit'])) {
        $stmt = db()->prepare("SELECT * FROM `$table` WHERE id = ?");
        $stmt->execute([(int)$_GET['edit']]);
        $edit = $stmt->fetch();
    }
    $search = trim($_GET['q'] ?? '');
    if ($search !== '') {
        $conditions = implode(' OR ', array_map(fn($f) => "`$f` LIKE ?", $allowed));
        $stmt = db()->prepare("SELECT * FROM `$table` WHERE $conditions ORDER BY id DESC");
        $stmt->execute(array_fill(0, count($allowed), "%$search%"));
    } else {
        $stmt = db()->query("SELECT * FROM `$table` ORDER BY id DESC");
    }
    $rows = $stmt->fetchAll();
}

function active_link(string $key, string $page): string {
    return $key === $page ? 'active' : '';
}
function render_header(string $page): void {
    $title = ucfirst($page);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>'.e($title).' - '.e(APP_NAME).'</title><link rel="stylesheet" href="assets/style.css"></head><body>';
}
function render_sidebar(string $page): void {
    echo '<aside class="sidebar"><div class="brand"><span class="brand-mark">NM</span><div><b>Nepal Management</b><small>Business workspace</small></div></div><nav>';
    $links = ['dashboard'=>'Dashboard','customers'=>'Customers','employees'=>'Employees','products'=>'Products','sales'=>'Sales','expenses'=>'Expenses'];
    foreach ($links as $key=>$label) echo '<a class="'.active_link($key,$page).'" href="index.php?page='.$key.'"><span class="nav-dot"></span>'.e($label).'</a>';
    echo '</nav><div class="side-bottom"><a href="index.php?page=logout">↪ Sign out</a></div></aside>';
}
function render_top(string $page): void {
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    echo '<main class="main"><header class="topbar"><div><span class="eyebrow">WORKSPACE</span><h1>'.e(ucfirst($page)).'</h1></div><div class="profile"><span class="avatar">'.e(strtoupper(substr($_SESSION['user_name'] ?? 'A',0,1))).'</span><span>'.e($_SESSION['user_name'] ?? 'Admin').'</span></div></header>';
    if ($flash) echo '<div class="alert '.e($flash['type']).'">'.e($flash['message']).'</div>';
}
function render_footer(): void { echo '<footer>© '.date('Y').' Nepal Management System <span>Made for NPR accounting</span></footer></main><script src="assets/app.js"></script></body></html>'; }

if ($page === 'login') {
    render_header('login');
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    ?>
    <section class="login-wrap">
      <div class="login-art"><div class="brand-mark large">NM</div><p class="eyebrow">BUSINESS MANAGEMENT</p><h1>One workspace.<br>Better decisions.</h1><p>Manage your daily business operations in one simple place.</p><div class="login-stat"><b>All-in-one</b><span>Management platform</span></div></div>
      <div class="login-card"><h2>Welcome back</h2><p class="muted">Sign in to continue to your dashboard.</p>
      <?php if ($flash): ?><div class="alert <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif; ?>
      <form method="post" action="index.php?page=login">
        <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
        <label>Email address</label><input type="email" name="email" placeholder="admin@example.com" required>
        <label>Password</label><input type="password" name="password" placeholder="Enter your password" required>
        <button class="btn primary full">Sign in</button>
      </form><p class="hint">Demo login: admin@example.com / password</p></div>
    </section>
    <?php
    render_footer(); exit;
}

render_header($page);
render_sidebar($page);
render_top($page);

if ($page === 'dashboard') {
    $counts = [];
    foreach ($modules as $key=>$m) $counts[$key] = (int)db()->query("SELECT COUNT(*) FROM `{$m['table']}`")->fetchColumn();
    $income = (float)db()->query('SELECT COALESCE(SUM(amount),0) FROM sales')->fetchColumn();
    $expenses = (float)db()->query('SELECT COALESCE(SUM(amount),0) FROM expenses')->fetchColumn();
    $recent = db()->query('SELECT description, customer_name, amount, sale_date FROM sales ORDER BY id DESC LIMIT 5')->fetchAll();
    ?>
    <section class="welcome"><div><span class="eyebrow">OVERVIEW</span><h2>Good work starts with a clear view.</h2><p>Here is what is happening in your business today.</p></div><div class="date-chip"><?=date('d M Y')?></div></section>
    <section class="stats-grid">
      <article class="stat-card"><span class="stat-icon blue">↗</span><small>Total customers</small><strong><?=number_format($counts['customers'])?></strong><em>Customer records</em></article>
      <article class="stat-card"><span class="stat-icon purple">▣</span><small>Employees</small><strong><?=number_format($counts['employees'])?></strong><em>Team records</em></article>
      <article class="stat-card"><span class="stat-icon cyan">□</span><small>Products</small><strong><?=number_format($counts['products'])?></strong><em>Inventory items</em></article>
      <article class="stat-card"><span class="stat-icon green">रु</span><small>Total sales</small><strong><?=money($income)?></strong><em>Recorded sales</em></article>
    </section>
    <section class="content-grid"><article class="panel"><div class="panel-head"><div><h3>Recent sales</h3><p class="muted">Latest recorded transactions</p></div><a class="text-link" href="index.php?page=sales">View all →</a></div>
      <div class="table-wrap"><table><thead><tr><th>Description</th><th>Customer</th><th>Date</th><th>Amount</th></tr></thead><tbody>
      <?php if (!$recent): ?><tr><td colspan="4" class="empty">No sales recorded yet.</td></tr><?php endif; ?>
      <?php foreach ($recent as $r): ?><tr><td><?=e($r['description'])?></td><td><?=e($r['customer_name'])?></td><td><?=e($r['sale_date'])?></td><td class="amount"><?=money($r['amount'])?></td></tr><?php endforeach; ?>
      </tbody></table></div></article>
      <article class="panel balance"><h3>Business summary</h3><p class="muted">Based on recorded entries</p><div class="balance-row"><span>Total income</span><b class="positive"><?=money($income)?></b></div><div class="balance-row"><span>Total expenses</span><b><?=money($expenses)?></b></div><div class="balance-total"><span>Net balance</span><strong><?=money($income-$expenses)?></strong></div><a class="btn primary full" href="index.php?page=expenses">Manage expenses</a></article></section>
    <?php
} elseif (isset($modules[$page])) {
    ?>
    <section class="module-toolbar"><form class="search" method="get"><input type="hidden" name="page" value="<?=e($page)?>"><input name="q" value="<?=e($search)?>" placeholder="Search records..."><button class="btn secondary">Search</button></form><button class="btn primary" onclick="document.getElementById('record-form').scrollIntoView({behavior:'smooth'})">＋ Add new</button></section>
    <section class="panel form-panel" id="record-form"><div class="panel-head"><div><h3><?=$edit ? 'Edit record' : 'Add new record'?></h3><p class="muted">Enter the information below.</p></div></div>
    <form method="post" class="data-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($edit['id'] ?? 0)?>">
      <?php foreach ($module['fields'] as $field=>$label): $type = in_array($field,['amount','price','salary','quantity']) ? 'number' : (str_ends_with($field,'date') ? 'date' : 'text'); ?>
      <div class="field"><label><?=e($label)?></label><input type="<?=$type?>" name="<?=e($field)?>" value="<?=e($edit[$field] ?? '')?>" <?=in_array($field,['amount','price','salary','quantity'])?'step="0.01" min="0"':''?> required></div>
      <?php endforeach; ?>
      <div class="form-actions"><button class="btn primary"><?= $edit ? 'Update record' : 'Save record' ?></button><?php if ($edit): ?><a class="btn secondary" href="index.php?page=<?=$page?>">Cancel</a><?php endif; ?></div>
    </form></section>
    <section class="panel"><div class="panel-head"><div><h3><?=e($module['title'])?> records</h3><p class="muted"><?=count($rows)?> record(s) found</p></div></div><div class="table-wrap"><table><thead><tr><th>#</th><?php foreach ($module['fields'] as $label): ?><th><?=e($label)?></th><?php endforeach; ?><th>Actions</th></tr></thead><tbody>
      <?php if (!$rows): ?><tr><td colspan="<?=count($allowed)+2?>" class="empty">No records found. Add your first record above.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?><tr><td><?=e($r['id'])?></td><?php foreach ($allowed as $field): ?><td><?=e($r[$field])?></td><?php endforeach; ?><td class="actions"><a href="index.php?page=<?=$page?>&edit=<?=$r['id']?>">Edit</a><form method="post" onsubmit="return confirm('Delete this record?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="link danger">Delete</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></section>
    <?php
} else {
    echo '<section class="panel"><h2>Page not found</h2><a href="index.php">Return to dashboard</a></section>';
}
render_footer();
