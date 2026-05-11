<?php
// ============================================================
// admin/dashboard.php  –  Admin dashboard (session-protected)
// ============================================================
require_once __DIR__ . '/../php/config.php';

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$db       = getDB();
$projects = $db->query('SELECT * FROM projects ORDER BY created_at DESC')->fetchAll();
$contacts = $db->query('SELECT * FROM contacts ORDER BY sent_at DESC LIMIT 20')->fetchAll();
$unread   = $db->query('SELECT COUNT(*) as cnt FROM contacts WHERE is_read = 0')->fetch()['cnt'];

// ---- Handle form actions -----------------------------------
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add project
    if ($action === 'add_project') {
        $stmt = $db->prepare('INSERT INTO projects (title, description, tech_stack, github_url, live_url, category, featured) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([
            trim($_POST['title']),
            trim($_POST['description']),
            trim($_POST['tech_stack']),
            trim($_POST['github_url']),
            trim($_POST['live_url']),
            trim($_POST['category']),
            isset($_POST['featured']) ? 1 : 0,
        ]);
        $msg = 'Project added successfully.';
        header('Location: dashboard.php?msg=' . urlencode($msg));
        exit;
    }

    // Delete project
    if ($action === 'delete_project' && !empty($_POST['id'])) {
        $stmt = $db->prepare('DELETE FROM projects WHERE id = ?');
        $stmt->execute([(int)$_POST['id']]);
        $msg = 'Project deleted.';
        header('Location: dashboard.php?msg=' . urlencode($msg));
        exit;
    }

    // Mark contact as read
    if ($action === 'mark_read' && !empty($_POST['id'])) {
        $stmt = $db->prepare('UPDATE contacts SET is_read = 1 WHERE id = ?');
        $stmt->execute([(int)$_POST['id']]);
        header('Location: dashboard.php');
        exit;
    }
}
if (isset($_GET['msg'])) $msg = $_GET['msg'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #0a0a0a; --surface: #111; --border: #222;
            --accent: #7fff7f; --text: #ccc; --muted: #555;
        }
        body { background: var(--bg); color: var(--text); font-family: 'Syne', sans-serif; min-height: 100vh; }
        header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1rem 2rem; background: var(--surface);
            border-bottom: 1px solid var(--border);
        }
        header h1 { font-size: 1.1rem; color: var(--accent); }
        header a  { color: var(--muted); font-size: .85rem; text-decoration: none; }
        header a:hover { color: #fff; }
        .container { max-width: 1100px; margin: 0 auto; padding: 2rem; }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 2rem; }
        .stat { background: var(--surface); border: 1px solid var(--border); padding: 1.2rem 1.5rem; border-radius: 4px; }
        .stat .num { font-size: 2rem; font-weight: 700; color: var(--accent); font-family: 'Space Mono', monospace; }
        .stat .lbl { font-size: .75rem; color: var(--muted); margin-top: .2rem; text-transform: uppercase; letter-spacing: .05em; }
        h2 { font-size: 1rem; color: var(--accent); margin-bottom: 1rem; text-transform: uppercase; letter-spacing: .08em; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 4px; padding: 1.5rem; margin-bottom: 2rem; }
        table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        th { text-align: left; color: var(--muted); font-size: .7rem; text-transform: uppercase; letter-spacing: .07em; padding: .5rem .75rem; border-bottom: 1px solid var(--border); }
        td { padding: .65rem .75rem; border-bottom: 1px solid #1a1a1a; vertical-align: top; }
        tr:last-child td { border-bottom: none; }
        .badge { display: inline-block; padding: .15rem .5rem; border-radius: 2px; font-size: .7rem; font-family: 'Space Mono', monospace; }
        .badge.featured { background: #1a3a1a; color: var(--accent); }
        .badge.unread   { background: #3a1a00; color: #fa0; }
        .btn-sm { padding: .3rem .7rem; border: 1px solid var(--border); background: transparent; color: var(--muted); cursor: pointer; font-size: .75rem; border-radius: 2px; font-family: 'Syne', sans-serif; transition: all .2s; }
        .btn-sm:hover { border-color: #c00; color: #f66; }
        .btn-sm.read:hover { border-color: var(--accent); color: var(--accent); }
        /* Add-project form */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-grid .full { grid-column: 1/-1; }
        label { display: block; font-size: .72rem; color: var(--muted); margin-bottom: .3rem; text-transform: uppercase; letter-spacing: .05em; }
        input[type=text], input[type=url], select, textarea {
            width: 100%; padding: .6rem .8rem;
            background: #0d0d0d; border: 1px solid var(--border);
            color: var(--text); font-family: 'Space Mono', monospace;
            font-size: .85rem; border-radius: 3px; transition: border-color .2s;
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--accent); }
        textarea { resize: vertical; min-height: 80px; }
        .check-wrap { display: flex; align-items: center; gap: .5rem; font-size: .85rem; color: var(--muted); margin-top: .4rem; }
        .check-wrap input { width: auto; }
        .btn-submit { padding: .7rem 1.6rem; background: var(--accent); color: #0a0a0a; border: none; font-family: 'Syne', sans-serif; font-weight: 700; cursor: pointer; border-radius: 3px; transition: background .2s; }
        .btn-submit:hover { background: #5fdf5f; }
        .flash { background: #0d1f0d; border: 1px solid #1d4d1d; color: var(--accent); padding: .8rem 1rem; border-radius: 3px; margin-bottom: 1.5rem; font-size: .9rem; }
        .msg-preview { max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--muted); font-size: .82rem; }
    </style>
</head>
<body>
<header>
    <h1>// Admin Dashboard</h1>
    <div>
        <span style="color:var(--muted);font-size:.85rem;margin-right:1.5rem;">
            Hello, <?= h($_SESSION['admin_username']) ?>
        </span>
        <a href="logout.php">Logout →</a>
    </div>
</header>

<div class="container">
    <?php if ($msg): ?><div class="flash"><?= h($msg) ?></div><?php endif; ?>

    <!-- Stats -->
    <div class="stats">
        <div class="stat"><div class="num"><?= count($projects) ?></div><div class="lbl">Projects</div></div>
        <div class="stat"><div class="num"><?= count($contacts) ?></div><div class="lbl">Messages (recent)</div></div>
        <div class="stat"><div class="num"><?= $unread ?></div><div class="lbl">Unread Messages</div></div>
    </div>

    <!-- Projects table -->
    <div class="card">
        <h2>Projects</h2>
        <table>
            <thead>
                <tr><th>Title</th><th>Category</th><th>Tech Stack</th><th>Featured</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $p): ?>
                <tr>
                    <td><?= h($p['title']) ?></td>
                    <td><?= h($p['category']) ?></td>
                    <td style="color:var(--muted);font-size:.8rem;"><?= h($p['tech_stack']) ?></td>
                    <td><?php if ($p['featured']): ?><span class="badge featured">Yes</span><?php endif; ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this project?')">
                            <input type="hidden" name="action" value="delete_project">
                            <input type="hidden" name="id"     value="<?= $p['id'] ?>">
                            <button type="submit" class="btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Add project form -->
    <div class="card">
        <h2>Add New Project</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_project">
            <div class="form-grid">
                <div>
                    <label>Title</label>
                    <input type="text" name="title" required>
                </div>
                <div>
                    <label>Category</label>
                    <select name="category">
                        <option>Web</option><option>Networking</option>
                        <option>Database</option><option>Mobile</option><option>Other</option>
                    </select>
                </div>
                <div class="full">
                    <label>Description</label>
                    <textarea name="description" required></textarea>
                </div>
                <div>
                    <label>Tech Stack</label>
                    <input type="text" name="tech_stack" placeholder="HTML, CSS, JS">
                </div>
                <div>
                    <label>GitHub URL</label>
                    <input type="url" name="github_url">
                </div>
                <div>
                    <label>Live URL</label>
                    <input type="url" name="live_url">
                </div>
                <div class="full">
                    <label class="check-wrap">
                        <input type="checkbox" name="featured"> Mark as Featured
                    </label>
                </div>
                <div class="full">
                    <button type="submit" class="btn-submit">Add Project</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Contact messages -->
    <div class="card">
        <h2>Contact Messages</h2>
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>Date</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($contacts as $c): ?>
                <tr>
                    <td><?= h($c['name']) ?></td>
                    <td style="font-size:.8rem;color:var(--muted);"><?= h($c['email']) ?></td>
                    <td><?= h($c['subject']) ?></td>
                    <td class="msg-preview"><?= h($c['message']) ?></td>
                    <td style="font-size:.78rem;color:var(--muted);white-space:nowrap;"><?= $c['sent_at'] ?></td>
                    <td>
                        <?php if (!$c['is_read']): ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <span class="badge unread">Unread</span>
                            <button type="submit" class="btn-sm read" style="margin-top:.3rem;display:block;">Mark Read</button>
                        </form>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:.78rem;">Read</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
