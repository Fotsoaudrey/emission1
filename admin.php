<?php
// admin.php — Dashboard avec identifiants admin codés en dur, thème clair/sombre, traduction FR/EN
session_start();
require_once 'db.php';

$pdo = getDB();
$error = '';
$success = '';

// ── IDENTIFIANTS ADMIN (modifiez ici) ─────────────────────────────
define('ADMIN_EMAIL', 'admin@example.com');   // L'email de connexion
define('ADMIN_PASSWORD', 'admin123');         // Le mot de passe en clair

// ── Authentification sans base de données ─────────────────────────
if (!isset($_SESSION['admin_logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === ADMIN_EMAIL && $password === ADMIN_PASSWORD) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = $email;
            header('Location: admin.php');
            exit;
        } else {
            $error = 'Email ou mot de passe incorrect.';
        }
    }
    // Page de connexion (simple, sans thème ni traduction)
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin — Connexion</title>
        <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
        <style>
            *{box-sizing:border-box;margin:0;padding:0;}
            body{font-family:'DM Sans',sans-serif;background:#0a0a0f;min-height:100vh;display:flex;align-items:center;justify-content:center;background-image:radial-gradient(ellipse at 20% 50%,#1a0a2e 0%,transparent 50%),radial-gradient(ellipse at 80% 20%,#0a1a2e 0%,transparent 50%);}
            .login-box{background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:20px;padding:48px 40px;width:100%;max-width:400px;backdrop-filter:blur(20px);}
            .login-logo{font-family:'Syne',sans-serif;font-size:13px;font-weight:700;color:#e63946;letter-spacing:3px;text-transform:uppercase;margin-bottom:32px;}
            h1{font-family:'Syne',sans-serif;font-size:28px;color:#fff;margin-bottom:8px;}
            p{color:rgba(255,255,255,0.4);font-size:14px;margin-bottom:32px;}
            label{display:block;font-size:12px;font-weight:500;color:rgba(255,255,255,0.5);letter-spacing:1px;text-transform:uppercase;margin-bottom:8px;}
            input{width:100%;padding:14px 16px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;font-family:'DM Sans',sans-serif;font-size:15px;margin-bottom:20px;outline:none;}
            input:focus{border-color:#e63946;}
            .btn{width:100%;padding:15px;background:#e63946;border:none;border-radius:10px;color:#fff;font-family:'Syne',sans-serif;font-size:15px;font-weight:700;cursor:pointer;}
            .btn:hover{opacity:.85;}
            .error{background:rgba(230,57,70,.15);border:1px solid rgba(230,57,70,.3);color:#e63946;padding:12px 16px;border-radius:10px;font-size:14px;margin-bottom:20px;}
        </style>
    </head>
    <body>
    <div class="login-box">
        <div class="login-logo">⬡ Admin Panel</div>
        <h1>Connexion</h1>
        <p>Accès réservé à la gestion des émissions.</p>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <label>Adresse email</label>
            <input type="email" name="email" required autofocus>
            <label>Mot de passe</label>
            <input type="password" name="password" required>
            <button type="submit" name="login" class="btn">SE CONNECTER</button>
        </form>
    </div>
    </body>
    </html>
    <?php
    exit;
}

// ── Déconnexion ─────────────────────────────────────────────────
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// ── Actions POST (ajout / suppression d'émissions) ──────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ajouter_emission'])) {
        $stmt = $pdo->prepare("
            INSERT INTO emissions (titre, chaine, description, date_emission, heure_debut, heure_fin, lien_stream, lien_replay, thumbnail_url, couleur_badge, est_en_direct, type_emission)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            trim($_POST['titre']),
            trim($_POST['chaine']),
            trim($_POST['description']),
            $_POST['date_emission'],
            $_POST['heure_debut'],
            $_POST['heure_fin'] ?: null,
            trim($_POST['lien_stream']) ?: null,
            trim($_POST['lien_replay']) ?: null,
            trim($_POST['thumbnail_url']) ?: null,
            $_POST['couleur_badge'] ?? '#e63946',
            isset($_POST['est_en_direct']) ? 1 : 0,
            $_POST['type_emission']
        ]);
        $success = 'Émission ajoutée avec succès !';
    }

    if (isset($_POST['supprimer_emission'])) {
        $stmt = $pdo->prepare("DELETE FROM emissions WHERE id = ?");
        $stmt->execute([(int)$_POST['emission_id']]);
        $success = 'Émission supprimée.';
    }
}

// ── Pagination et recherche ──────────────────────────────────────
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$where = "1=1";
$params = [];
if (!empty($search)) {
    $where .= " AND (titre LIKE ? OR chaine LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($dateFilter) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
    $where .= " AND date_emission = ?";
    $params[] = $dateFilter;
}

$countSql = "SELECT COUNT(*) FROM emissions WHERE $where";
$stmtCount = $pdo->prepare($countSql);
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();
$totalPages = ceil($total / $limit);

$sql = "SELECT * FROM emissions WHERE $where ORDER BY date_emission DESC, heure_debut ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$emissions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Gestion des Émissions</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* Thème clair/sombre */
        :root, [data-theme="dark"] { --red: #e63946; --bg: #07070e; --card: rgba(255,255,255,0.03); --border: rgba(255,255,255,0.08); --text: rgba(255,255,255,0.85); --muted: rgba(255,255,255,0.4); --input-bg: rgba(255,255,255,0.05); }
        [data-theme="light"] { --red: #c0392b; --bg: #f5f5f7; --card: #ffffff; --border: rgba(0,0,0,0.1); --text: #1a1a1e; --muted: rgba(0,0,0,0.55); --input-bg: #ffffff; }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); transition: background .3s; }
        .layout { display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: var(--card); border-right: 1px solid var(--border); padding: 32px 20px; display: flex; flex-direction: column; justify-content: space-between; position: sticky; top: 0; height: 100vh; }
        .sidebar-logo { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 800; margin-bottom: 28px; }
        .sidebar-logo span { color: var(--red); }
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 11px 12px; border-radius: 10px; font-size: 14px; font-weight: 500; color: var(--muted); cursor: pointer; text-decoration: none; transition: all .2s; background: none; width: 100%; border: none; }
        .nav-item:hover, .nav-item.active { background: rgba(255,255,255,0.05); color: var(--text); }
        .sidebar-footer { display: flex; flex-direction: column; gap: 8px; margin-top: auto; }
        .logout-btn, .theme-toggle, .lang-toggle { display: flex; align-items: center; gap: 10px; padding: 11px 12px; border-radius: 10px; font-size: 14px; color: var(--muted); text-decoration: none; background: none; border: none; cursor: pointer; width: 100%; font-family: inherit; }
        .logout-btn:hover, .theme-toggle:hover, .lang-toggle:hover { color: var(--red); background: rgba(230,57,70,.1); }
        .main { flex: 1; padding: 40px; overflow-x: auto; }
        .page-header { margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .page-header h1 { font-family: 'Syne', sans-serif; font-size: 30px; font-weight: 800; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; padding: 28px; margin-bottom: 24px; }
        .card h2 { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 700; margin-bottom: 20px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group.full { grid-column: 1 / -1; }
        label { font-size: 12px; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; }
        input, textarea, select { padding: 12px 14px; background: var(--input-bg); border: 1px solid var(--border); border-radius: 10px; color: var(--text); font-family: inherit; font-size: 14px; width: 100%; outline: none; }
        input:focus, select:focus, textarea:focus { border-color: var(--red); }
        .btn-primary { padding: 13px 28px; background: var(--red); border: none; border-radius: 10px; color: #fff; font-weight: 700; cursor: pointer; transition: opacity .2s; }
        .btn-primary:hover { opacity: .85; }
        .btn-danger { background: rgba(230,57,70,.15); border: 1px solid rgba(230,57,70,.3); color: var(--red); padding: 7px 14px; border-radius: 8px; cursor: pointer; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; padding: 10px 14px; border-bottom: 1px solid var(--border); }
        td { padding: 14px 14px; border-bottom: 1px solid rgba(255,255,255,0.04); vertical-align: middle; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .type-badge-tele { background: #2196f3; color: white; }
        .type-badge-radio { background: #4caf50; color: white; }
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 8px 14px; border-radius: 8px; background: var(--card); border: 1px solid var(--border); color: var(--text); text-decoration: none; }
        .pagination a:hover { border-color: var(--red); color: var(--red); }
        .pagination .current { background: var(--red); border-color: var(--red); color: #fff; }
        .filters { display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 4px; }
        .section { display: none; }
        .section.active { display: block; }
        .alert-success { background: rgba(76,175,80,.1); border: 1px solid rgba(76,175,80,.3); color: #81c784; padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; }
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-logo">TV<span>.</span>Admin</div>
        <div class="nav-links">
            <a class="nav-item active" onclick="showSection('emissions')" href="#" data-i18n="nav.shows">📺 Émissions</a>
            <a class="nav-item" onclick="showSection('ajouter')" href="#" data-i18n="nav.add">➕ Ajouter</a>
        </div>
        <div class="sidebar-footer">
            <button class="lang-toggle" onclick="toggleLang()">🌐 <span id="lang-label" data-i18n="lang.fr">FR</span></button>
            <button class="theme-toggle" onclick="toggleTheme()"><span id="theme-icon">🌙</span> <span id="theme-label" data-i18n="theme.dark">Sombre</span></button>
            <a href="admin.php?logout=1" class="logout-btn" data-i18n="nav.logout">🚪 Déconnexion</a>
        </div>
    </aside>

    <main class="main">
        <div class="page-header">
            <div>
                <h1 data-i18n="dashboard.title">Dashboard Admin</h1>
                <p data-i18n="dashboard.welcome">Connecté en tant que <strong><?= htmlspecialchars($_SESSION['admin_user']) ?></strong></p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert-success" data-i18n="success.message">✓ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Section Liste des émissions -->
        <div class="section active" id="sec-emissions">
            <div class="card">
                <h2 data-i18n="shows.title">📺 Toutes les Émissions</h2>
                <form method="GET" class="filters">
                    <div class="filter-group">
                        <label data-i18n="shows.search">Rechercher</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Titre ou chaîne" data-i18n-placeholder="shows.search_placeholder">
                    </div>
                    <div class="filter-group">
                        <label data-i18n="shows.date">Date précise</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($dateFilter) ?>">
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn-primary" style="padding:8px 20px;" data-i18n="shows.filter">Filtrer</button>
                        <a href="admin.php" class="btn-outline" style="display:inline-block; text-align:center; padding:8px 20px; background:transparent; border:1px solid var(--border); border-radius:10px; text-decoration:none; color:var(--muted);" data-i18n="shows.reset">Réinitialiser</a>
                    </div>
                </form>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th data-i18n="table.title">Titre</th>
                                <th data-i18n="table.channel">Chaîne</th>
                                <th data-i18n="table.type">Type</th>
                                <th data-i18n="table.date">Date</th>
                                <th data-i18n="table.time">Horaire</th>
                                <th data-i18n="table.links">Liens</th>
                                <th data-i18n="table.action">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($emissions as $em): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($em['titre']) ?></strong> <?= $em['est_en_direct'] ? '<span class="badge" style="background:rgba(230,57,70,.2);color:#e63946;" data-i18n="badge.live">🔴 Live</span>' : '' ?></td>
                                <td><?= htmlspecialchars($em['chaine']) ?></td>
                                <td><span class="badge type-badge-<?= $em['type_emission'] ?>"><?= $em['type_emission'] === 'tele' ? '📺 Télé' : '📻 Radio' ?></span></td>
                                <td><?= date('d/m/Y', strtotime($em['date_emission'])) ?></td>
                                <td><?= substr($em['heure_debut'],0,5) ?><?= $em['heure_fin'] ? ' → '.substr($em['heure_fin'],0,5) : '' ?></td>
                                <td><?php if ($em['lien_stream']): ?><a href="<?= htmlspecialchars($em['lien_stream']) ?>" target="_blank" data-i18n="table.stream">▶ Stream</a><?php endif; ?> <?php if ($em['lien_replay']): ?> <a href="<?= htmlspecialchars($em['lien_replay']) ?>" target="_blank" data-i18n="table.replay">⏪ Replay</a><?php endif; ?></td>
                                <td><form method="POST" onsubmit="return confirm('Supprimer cette émission ?')"><input type="hidden" name="emission_id" value="<?= $em['id'] ?>"><button type="submit" name="supprimer_emission" class="btn-danger" data-i18n="table.delete">Supprimer</button></form></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&date=<?= urlencode($dateFilter) ?>" data-i18n="pagination.prev">« Précédent</a><?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?><?php if ($p == $page): ?><span class="current"><?= $p ?></span><?php else: ?><a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&date=<?= urlencode($dateFilter) ?>"><?= $p ?></a><?php endif; ?><?php endfor; ?>
                    <?php if ($page < $totalPages): ?><a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&date=<?= urlencode($dateFilter) ?>" data-i18n="pagination.next">Suivant »</a><?php endif; ?>
                </div>
                <?php endif; ?>
                <div style="margin-top:16px; text-align:right; font-size:12px; color:var(--muted);"><span data-i18n="shows.total">Total :</span> <?= $total ?> <span data-i18n="shows.emissions">émission(s)</span></div>
            </div>
        </div>

        <!-- Section Ajouter une émission -->
        <div class="section" id="sec-ajouter">
            <div class="card">
                <h2 data-i18n="add.title">➕ Ajouter une Émission</h2>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group full"><label data-i18n="add.titre">Titre *</label><input type="text" name="titre" required></div>
                        <div class="form-group"><label data-i18n="add.chaine">Chaîne *</label><input type="text" name="chaine" required></div>
                        <div class="form-group"><label data-i18n="add.type">Type *</label><select name="type_emission" required><option value="radio" data-i18n="add.radio">📻 Radio</option><option value="tele" data-i18n="add.tv">📺 Télévision</option></select></div>
                        <div class="form-group"><label data-i18n="add.color">Couleur badge</label><input type="color" name="couleur_badge" value="#e63946"></div>
                        <div class="form-group"><label data-i18n="add.date">Date *</label><input type="date" name="date_emission" required></div>
                        <div class="form-group"><label data-i18n="add.start">Heure début *</label><input type="time" name="heure_debut" required></div>
                        <div class="form-group"><label data-i18n="add.end">Heure fin</label><input type="time" name="heure_fin"></div>
                        <div class="form-group full"><label data-i18n="add.desc">Description</label><textarea name="description" rows="3"></textarea></div>
                        <div class="form-group"><label data-i18n="add.stream">🔴 Stream URL</label><input type="url" name="lien_stream"></div>
                        <div class="form-group"><label data-i18n="add.replay">⏪ Replay URL</label><input type="url" name="lien_replay"></div>
                        <div class="form-group"><label data-i18n="add.thumbnail">🖼 Thumbnail URL</label><input type="url" name="thumbnail_url"></div>
                        <div class="form-group"><label> </label><label><input type="checkbox" name="est_en_direct"> <span data-i18n="add.live">🔴 EN DIRECT</span></label></div>
                        <div class="form-group full"><button type="submit" name="ajouter_emission" class="btn-primary" data-i18n="add.submit">AJOUTER</button></div>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
    // ========== TRADUCTIONS FR/EN ==========
    const translations = {
        fr: {
            "nav.shows": "📺 Émissions",
            "nav.add": "➕ Ajouter",
            "nav.logout": "🚪 Déconnexion",
            "lang.fr": "EN",
            "lang.en": "FR",
            "theme.dark": "Sombre",
            "theme.light": "Clair",
            "dashboard.title": "Dashboard Admin",
            "dashboard.welcome": "Connecté en tant que",
            "success.message": "✓ Succès",
            "shows.title": "📺 Toutes les Émissions",
            "shows.search": "Rechercher",
            "shows.search_placeholder": "Titre ou chaîne",
            "shows.date": "Date précise",
            "shows.filter": "Filtrer",
            "shows.reset": "Réinitialiser",
            "shows.total": "Total :",
            "shows.emissions": "émission(s)",
            "table.title": "Titre",
            "table.channel": "Chaîne",
            "table.type": "Type",
            "table.date": "Date",
            "table.time": "Horaire",
            "table.links": "Liens",
            "table.action": "Action",
            "table.stream": "▶ Stream",
            "table.replay": "⏪ Replay",
            "table.delete": "Supprimer",
            "badge.live": "🔴 Live",
            "pagination.prev": "« Précédent",
            "pagination.next": "Suivant »",
            "add.title": "➕ Ajouter une Émission",
            "add.titre": "Titre *",
            "add.chaine": "Chaîne *",
            "add.type": "Type *",
            "add.radio": "📻 Radio",
            "add.tv": "📺 Télévision",
            "add.color": "Couleur badge",
            "add.date": "Date *",
            "add.start": "Heure début *",
            "add.end": "Heure fin",
            "add.desc": "Description",
            "add.stream": "🔴 Stream URL",
            "add.replay": "⏪ Replay URL",
            "add.thumbnail": "🖼 Thumbnail URL",
            "add.live": "🔴 EN DIRECT",
            "add.submit": "AJOUTER"
        },
        en: {
            "nav.shows": "📺 Shows",
            "nav.add": "➕ Add",
            "nav.logout": "🚪 Logout",
            "lang.fr": "EN",
            "lang.en": "FR",
            "theme.dark": "Dark",
            "theme.light": "Light",
            "dashboard.title": "Admin Dashboard",
            "dashboard.welcome": "Logged in as",
            "success.message": "✓ Success",
            "shows.title": "📺 All Shows",
            "shows.search": "Search",
            "shows.search_placeholder": "Title or channel",
            "shows.date": "Exact date",
            "shows.filter": "Filter",
            "shows.reset": "Reset",
            "shows.total": "Total:",
            "shows.emissions": "show(s)",
            "table.title": "Title",
            "table.channel": "Channel",
            "table.type": "Type",
            "table.date": "Date",
            "table.time": "Time",
            "table.links": "Links",
            "table.action": "Action",
            "table.stream": "▶ Stream",
            "table.replay": "⏪ Replay",
            "table.delete": "Delete",
            "badge.live": "🔴 Live",
            "pagination.prev": "« Previous",
            "pagination.next": "Next »",
            "add.title": "➕ Add a Show",
            "add.titre": "Title *",
            "add.chaine": "Channel *",
            "add.type": "Type *",
            "add.radio": "📻 Radio",
            "add.tv": "📺 TV",
            "add.color": "Badge color",
            "add.date": "Date *",
            "add.start": "Start time *",
            "add.end": "End time",
            "add.desc": "Description",
            "add.stream": "🔴 Stream URL",
            "add.replay": "⏪ Replay URL",
            "add.thumbnail": "🖼 Thumbnail URL",
            "add.live": "🔴 LIVE",
            "add.submit": "ADD SHOW"
        }
    };

    let adminLang = localStorage.getItem('adminLang') || 'fr';
    let adminTheme = localStorage.getItem('adminTheme') || 'dark';

    function applyTranslations() {
        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (translations[adminLang][key]) {
                if (el.tagName === 'INPUT' && el.placeholder !== undefined && el.hasAttribute('data-i18n-placeholder')) {
                    el.placeholder = translations[adminLang][key];
                } else {
                    el.innerHTML = translations[adminLang][key];
                }
            }
        });
        // Gestion spéciale des placeholders
        document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
            const key = el.getAttribute('data-i18n-placeholder');
            if (translations[adminLang][key]) {
                el.placeholder = translations[adminLang][key];
            }
        });
        document.getElementById('lang-label').innerText = adminLang === 'fr' ? 'EN' : 'FR';
        document.getElementById('theme-label').innerText = translations[adminLang][adminTheme === 'dark' ? 'theme.dark' : 'theme.light'];
    }

    function toggleLang() {
        adminLang = adminLang === 'fr' ? 'en' : 'fr';
        localStorage.setItem('adminLang', adminLang);
        applyTranslations();
    }

    function applyTheme() {
        document.documentElement.setAttribute('data-theme', adminTheme);
        const themeIcon = document.getElementById('theme-icon');
        const themeLabel = document.getElementById('theme-label');
        if (adminTheme === 'dark') {
            themeIcon.innerText = '🌙';
            themeLabel.innerText = translations[adminLang]['theme.dark'];
        } else {
            themeIcon.innerText = '☀️';
            themeLabel.innerText = translations[adminLang]['theme.light'];
        }
    }

    function toggleTheme() {
        adminTheme = adminTheme === 'dark' ? 'light' : 'dark';
        localStorage.setItem('adminTheme', adminTheme);
        applyTheme();
        applyTranslations(); // pour rafraîchir le texte du bouton thème
    }

    function showSection(name) {
        document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
        document.getElementById('sec-' + name).classList.add('active');
        document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
        // active l'élément cliqué
        const activeLink = Array.from(document.querySelectorAll('.nav-item')).find(a => a.getAttribute('onclick')?.includes(name));
        if (activeLink) activeLink.classList.add('active');
    }

    // Initialisation
    applyTheme();
    applyTranslations();
</script>
</body>
</html>