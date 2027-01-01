<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

/**
 * PDF Branding Helpers
 * Generates consistent branding CSS and HTML for all PDF/print pages
 */

if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/config.php';
}
if (!function_exists('read_json')) {
    require_once __DIR__ . '/functions.php';
}

function get_pdf_branding_css() {
    return '
        @import url("//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@400;700&display=swap");
        .pdf-header { font-family: "Hind Siliguri", sans-serif; padding: 16px 24px; border-bottom: 3px solid #4f46e5; margin-bottom: 20px; }
        .pdf-header h1 { font-size: 20px; font-weight: 900; color: #1e1b4b; margin: 0; }
        .pdf-header p  { font-size: 11px; color: #6b7280; margin: 4px 0 0; }
        .pdf-footer    { font-family: "Hind Siliguri", sans-serif; font-size: 10px; color: #9ca3af; text-align: center; padding: 12px; border-top: 1px solid #e5e7eb; margin-top: 20px; }
        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { margin: 4mm; size: A4; }
        }
    ';
}

function get_pdf_branding_html($doc_title = '') {
    $settings = read_json('settings') ?: [];
    $institute = htmlspecialchars($settings['institute_name'] ?? 'MCQ EMS', ENT_QUOTES, 'UTF-8');
    $prepared  = htmlspecialchars($settings['prepared_by'] ?? '', ENT_QUOTES, 'UTF-8');
    $designation = htmlspecialchars($settings['designation'] ?? '', ENT_QUOTES, 'UTF-8');
    $date = date('d M Y');
    $logo = htmlspecialchars($settings['institute_logo'] ?? '', ENT_QUOTES, 'UTF-8');

    $logo_html = '';
    if (!empty($logo)) {
        $logo_html = '<img src="' . $logo . '" alt="Logo" style="height:50px;object-fit:contain;">';
    }

    return '
    <div class="pdf-header" style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h1>' . $institute . '</h1>
            <p>' . ($doc_title ? htmlspecialchars($doc_title, ENT_QUOTES, 'UTF-8') . ' &bull; ' : '') . $date . '</p>
            ' . ($prepared ? '<p>' . $prepared . ($designation ? ', ' . $designation : '') . '</p>' : '') . '
        </div>
        <div>' . $logo_html . '</div>
    </div>';
}

function get_pdf_footer_html() {
    $settings = read_json('settings') ?: [];
    $footer = htmlspecialchars($settings['footer_text'] ?? '', ENT_QUOTES, 'UTF-8');
    $institute = htmlspecialchars($settings['institute_name'] ?? 'MCQ EMS', ENT_QUOTES, 'UTF-8');
    $text = $footer ?: $institute . ' &mdash; ' . date('Y');
    return '<div class="pdf-footer">' . $text . '</div>';
}
