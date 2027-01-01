<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../includes/functions.php';

function generate_sitemap() {
    $seo = read_json('seo_settings');
    $base_url = $seo['global']['canonical_url'] ?: (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $base_url = rtrim($base_url, '/');
    $today = date('Y-m-d');

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . PHP_EOL;
    $xml .= '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . PHP_EOL;

    // Home
    $xml .= '  <url>' . PHP_EOL;
    $xml .= '    <loc>' . htmlspecialchars($base_url, ENT_XML1) . '/</loc>' . PHP_EOL;
    $xml .= '    <lastmod>' . $today . '</lastmod>' . PHP_EOL;
    $xml .= '    <changefreq>daily</changefreq>' . PHP_EOL;
    $xml .= '    <priority>1.0</priority>' . PHP_EOL;
    $xml .= '  </url>' . PHP_EOL;

    // Subjects
    $subjects = read_json('subjects');
    foreach ($subjects as $sub) {
        if (empty($sub['id'])) continue;
        $xml .= '  <url>' . PHP_EOL;
        $xml .= '    <loc>' . htmlspecialchars($base_url . '/?subject=' . urlencode($sub['id']), ENT_XML1) . '</loc>' . PHP_EOL;
        $xml .= '    <lastmod>' . $today . '</lastmod>' . PHP_EOL;
        $xml .= '    <changefreq>weekly</changefreq>' . PHP_EOL;
        $xml .= '    <priority>0.8</priority>' . PHP_EOL;
        $xml .= '  </url>' . PHP_EOL;
    }

    // Exams (only published/active)
    $exams = read_json('exams');
    $now = time();
    foreach ($exams as $exam) {
        $status = $exam['status'] ?? 'published';
        if ($status === 'draft' || $status === 'expired') continue;
        $end = !empty($exam['end_date']) ? strtotime($exam['end_date']) : 0;
        if ($end > 0 && $now > $end) continue;
        if (empty($exam['id'])) continue;

        $xml .= '  <url>' . PHP_EOL;
        $xml .= '    <loc>' . htmlspecialchars($base_url . '/?exam_id=' . urlencode($exam['id']), ENT_XML1) . '</loc>' . PHP_EOL;
        $xml .= '    <lastmod>' . $today . '</lastmod>' . PHP_EOL;
        $xml .= '    <changefreq>weekly</changefreq>' . PHP_EOL;
        $xml .= '    <priority>0.7</priority>' . PHP_EOL;
        $xml .= '  </url>' . PHP_EOL;
    }

    $xml .= '</urlset>';

    return file_put_contents(__DIR__ . '/../sitemap.xml', $xml);
}

if (isset($_GET['run'])) {
    require_admin();
    if (generate_sitemap()) {
        echo "Sitemap generated successfully!";
    } else {
        echo "Failed to generate sitemap.";
    }
}
