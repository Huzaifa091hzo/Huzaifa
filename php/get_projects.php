<?php
// ============================================================
// get_projects.php  –  AJAX endpoint: returns projects JSON
// ============================================================
require_once __DIR__ . '/config.php';

$category = $_GET['category'] ?? 'all';
$db       = getDB();

if ($category === 'all') {
    $stmt = $db->query('SELECT * FROM projects ORDER BY featured DESC, created_at DESC');
} else {
    $stmt = $db->prepare('SELECT * FROM projects WHERE category = ? ORDER BY featured DESC, created_at DESC');
    $stmt->execute([$category]);
}

$projects = $stmt->fetchAll();
jsonResponse(['projects' => $projects]);
?>
