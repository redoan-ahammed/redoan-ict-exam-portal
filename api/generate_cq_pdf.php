<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

// ── Safe Error Handling ──
error_reporting(0);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    @error_log("CQ PDF Error [$errno]: $errstr in $errfile:$errline");
    return true;
});
@ini_set('default_charset', 'UTF-8');
while (ob_get_level() > 0) { ob_end_clean(); }
ob_start();

set_time_limit(120);
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) { while(ob_get_level()>0)ob_end_clean(); http_response_code(403); echo '<!DOCTYPE html><html><body><p>Unauthorized</p></body></html>'; exit; }
require_once __DIR__ . '/../includes/pdf_branding.php';
$settings = read_json('settings') ?: [];

while (ob_get_level() > 1) { ob_end_clean(); }

$ids = isset($_GET['ids']) && is_array($_GET['ids']) ? $_GET['ids'] : [];
if (!empty($_GET['id'])) $ids[] = trim($_GET['id']);
if (empty($ids)) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><title>Error</title></head><body><p style="font-family:sans-serif;padding:20px;color:red;">কোনো প্রশ্ন নির্বাচন করা হয়নি।</p></body></html>';
    ob_end_flush(); exit;
}

$all_cqs = read_json('cq_questions') ?: [];
$selected_cqs = array_filter($all_cqs, function($c) use ($ids) { return in_array($c['id'] ?? '', $ids); });
if (empty($selected_cqs)) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><title>Error</title></head><body><p style="font-family:sans-serif;padding:20px;color:red;">প্রশ্ন খুঁজে পাওয়া যায়নি।</p></body></html>';
    ob_end_flush(); exit;
}
$selected_cqs = array_values($selected_cqs);

/**
 * Build CQ parts with per-part marks and return total.
 */
function build_cq_parts_with_marks($cq) {
    $parts = [
        ['label' => 'ক', 'text' => (string)($cq['q_ka'] ?? ''),  'mark' => 1],
        ['label' => 'খ', 'text' => (string)($cq['q_kha'] ?? ''), 'mark' => 2],
        ['label' => 'গ', 'text' => (string)($cq['q_ga'] ?? ''),  'mark' => 3],
        ['label' => 'ঘ', 'text' => (string)($cq['q_gha'] ?? ''), 'mark' => 4],
    ];
    $total = 0;
    foreach ($parts as $p) {
        if (trim($p['text']) !== '') {
            $total += (int)$p['mark'];
        }
    }
    return [$parts, $total];
}

$question_count = count($selected_cqs);
$answer_count_requested = isset($_GET['answer_count']) ? (int)$_GET['answer_count'] : $question_count;
$answer_count = max(1, min($question_count, $answer_count_requested));
$question_mark_totals = [];
foreach ($selected_cqs as $cq_calc) {
    [, $cq_total_marks] = build_cq_parts_with_marks($cq_calc);
    $question_mark_totals[] = $cq_total_marks;
}
$total_marks_full = array_sum($question_mark_totals);
$total_marks_required = array_sum(array_slice($question_mark_totals, 0, $answer_count));
$answer_instruction = 'মোট ' . $question_count . 'টি প্রশ্নের মধ্যে ' . $answer_count . 'টি প্রশ্নের উত্তর দাও';
$marks_instruction = 'পূর্ণমান: ' . $total_marks_required;

$subjects = read_json('subjects') ?: [];
function _esc_cq($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$esc = '_esc_cq';
$institute_name = $esc($settings['institute_name'] ?? 'MCQ EMS');
$prepared_by    = $esc($settings['prepared_by'] ?? 'শিক্ষক');
$designation    = $esc($settings['designation'] ?? '');
$mobile         = $esc($settings['institute_mobile'] ?? '');
$website        = $esc($settings['institute_website'] ?? '');
$watermark      = $esc($settings['watermark_text'] ?? ($settings['institute_name'] ?? 'MCQ EMS'));
$footer_text    = $esc($settings['footer_text'] ?? 'Powered by BD MCQ EMS');

$template = isset($_GET['template']) ? $_GET['template'] : ($settings['cq_pdf_template'] ?? 'classic');
if (isset($_GET['template']) && $_GET['template'] !== ($settings['cq_pdf_template'] ?? '')) {
    $settings['cq_pdf_template'] = $_GET['template'];
    write_json('settings', $settings);
}
$font = isset($_GET['font']) ? $_GET['font'] : ($settings['pdf_font'] ?? 'Hind Siliguri');
if (isset($_GET['font']) && $_GET['font'] !== ($settings['pdf_font'] ?? '')) {
    $settings['pdf_font'] = $_GET['font'];
    write_json('settings', $settings);
}

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>সৃজনশীল প্রশ্নপত্র</title>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@400;700&family=Noto+Sans+Bengali:wght@400;700&family=Mina:wght@400;700&family=Anek+Bangla:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body, .print-container, .pdf-header, .pdf-footer, .q-text, .q-num, .option-item, .stimulus-box, .q-content, th, td, h1, h2, h3, h4, span, div, p {
            font-family: '<?php echo htmlspecialchars($font, ENT_QUOTES, "UTF-8"); ?>', 'Hind Siliguri', 'Noto Serif Bengali', sans-serif !important;
        }
        :root {
            --accent: #1e3a5f;
            --accent-light: #2563eb;
            --gray-dark: #1e293b;
            --gray-mid: #475569;
            --gray-light: #94a3b8;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Hind Siliguri', 'Noto Serif Bengali', sans-serif;
            background: #eef2f7;
            color: var(--gray-dark);
            margin: 0; padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        /* Controls */
        .controls {
            max-width: 900px;
            margin: 20px auto;
            background: white;
            padding: 16px 24px;
            border-radius: 14px;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
        }
        .controls-title { font-weight: 900; font-size: 15px; }
        .controls-sub { font-size: 10px; color: var(--gray-light); font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .controls-marks-box {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 2px solid #0ea5e9;
            padding: 12px 18px;
            border-radius: 12px;
            margin-top: 8px;
        }
        .marks-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }
        .marks-row:last-child { margin-bottom: 0; }
        .marks-label {
            font-size: 11px;
            font-weight: 800;
            color: #0c4a6e;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .marks-value {
            font-size: 14px;
            font-weight: 900;
            color: #0369a1;
        }
        .answer-input {
            width: 70px;
            padding: 4px 10px;
            border: 2px solid #38bdf8;
            border-radius: 8px;
            font-weight: 900;
            font-size: 14px;
            text-align: center;
            color: #0c4a6e;
            background: white;
        }
        .answer-input:focus {
            outline: none;
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }
        .update-btn {
            background: #0ea5e9;
            color: white;
            padding: 6px 16px;
            border-radius: 8px;
            font-weight: 900;
            font-size: 11px;
            border: none;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.2s;
        }
        .update-btn:hover {
            background: #0284c7;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
        }
        .btn-print { background: var(--accent); color: white; padding: 10px 24px; border-radius: 10px; font-weight: 900; font-size: 13px; border: none; cursor: pointer; }
        .btn-print:hover { background: var(--accent-light); }
        
        /* Paper */
        .print-container {
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto 30px;
            background: white;
            padding: 18mm 20mm;
            border: 1px solid var(--border);
            box-shadow: 0 8px 30px rgba(0,0,0,.1);
            border-radius: 16px;
            position: relative;
            overflow: hidden;
        }
        
        
        /* Header */
        .pdf-header {
            border-bottom: 3px solid var(--accent);
            padding-bottom: 14px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .header-left h1 { font-size: 22px; font-weight: 900; color: var(--accent); margin: 0 0 3px; text-transform: uppercase; letter-spacing: 1px; }
        .header-left p { font-size: 11px; color: var(--gray-mid); margin: 0; font-weight: 600; }
        .header-badge { background: var(--accent); color: white; font-size: 9px; font-weight: 900; letter-spacing: 1.5px; text-transform: uppercase; padding: 5px 12px; border-radius: 6px; }
        
        /* CQ Item */
        .cq-item {
            margin-bottom: 50px;
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }
        .cq-header {
            background: linear-gradient(135deg, var(--accent) 0%, #1e40af 100%);
            color: white;
            padding: 12px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .cq-header-num { font-size: 14px; font-weight: 900; letter-spacing: .5px; }
        .cq-header-sub { font-size: 10px; font-weight: 700; opacity: .8; text-transform: uppercase; letter-spacing: 1px; }
        .cq-marks-total { font-size: 13px; font-weight: 900; background: rgba(255,255,255,.15); padding: 4px 12px; border-radius: 20px; }
        
        /* Stimulus */
        .stimulus-box {
            background: #f0f7ff;
            border-left: 5px solid var(--accent-light);
            padding: 18px 20px;
            margin: 0;
            font-size: 14px;
            color: #0f172a;
            line-height: 1.8;
        }
        .stimulus-label {
            font-size: 8px; font-weight: 900;
            color: var(--accent-light); text-transform: uppercase;
            letter-spacing: 1.5px; margin-bottom: 10px; display: block;
        }
        .stimulus-img {
            text-align: center; margin-bottom: 14px;
        }
        .stimulus-img img {
            max-width: 100%; max-height: 350px;
            border-radius: 10px; border: 1px solid var(--border);
        }
        
        /* Questions Section */
        .questions-section { padding: 16px 20px; }
        .questions-title {
            font-size: 8px; font-weight: 900;
            color: var(--gray-light); text-transform: uppercase;
            letter-spacing: 1.5px; margin-bottom: 14px; display: block;
            border-bottom: 1px solid var(--border); padding-bottom: 8px;
        }
        .q-part {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 16px;
            padding-bottom: 14px;
            border-bottom: 1px dashed #f1f5f9;
        }
        .q-part:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .q-label {
            min-width: 28px; height: 28px;
            background: var(--accent); color: white;
            border-radius: 8px; display: flex;
            align-items: center; justify-content: center;
            font-size: 14px; font-weight: 900; flex-shrink: 0;
        }
        .q-text { font-size: 15px; font-weight: 700; color: var(--gray-dark); line-height: 1.6; flex: 1; }
        .q-mark {
            font-weight: 900; font-size: 13px;
            color: white; background: var(--accent-light);
            padding: 2px 10px; border-radius: 20px;
            white-space: nowrap; align-self: flex-start;
            margin-top: 3px;
        }
        
        /* Separator */
        .page-break { page-break-after: always; }
        
        /* Signature */
        .signature-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-top: 2px dashed var(--border);
            margin-top: 30px;
            padding-top: 16px;
        }
        .prepared-info .label { font-size: 8px; font-weight: 900; color: var(--gray-light); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; }
        .prepared-info .name { font-size: 15px; font-weight: 900; }
        .prepared-info .desg { font-size: 11px; font-weight: 700; color: var(--gray-mid); }
        .prepared-info .contact { font-size: 10px; color: var(--gray-mid); margin-top: 4px; }
        .sign-box { text-align: right; }
        .sign-line { width: 160px; border-bottom: 1.5px solid var(--gray-mid); margin-left: auto; margin-bottom: 5px; }
        .sign-label { font-size: 9px; font-weight: 900; color: var(--gray-light); text-transform: uppercase; }
        
        .pdf-footer {
            margin-top: 16px; padding-top: 10px;
            border-top: 1px solid var(--border);
            display: flex; justify-content: space-between;
            font-size: 9px; color: var(--gray-light); font-weight: 700;
        }
        
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .print-container {
                width: 100%; max-width: 100% !important;
                margin: 0 !important; padding: 2mm 4mm 4mm !important;
                box-shadow: none !important; border: none !important; border-radius: 0 !important;
            }
            .pdf-header {
                padding-bottom: 4px !important;
                margin-bottom: 6px !important;
            }
            .pdf-header h1 {
                font-size: 16px !important;
            }
            .pdf-header p {
                font-size: 10px !important;
            }
            .header-badge {
                font-size: 8px !important;
                padding: 3px 8px !important;
            }
            .page-break { page-break-after: always; break-after: page; }
            .cq-item {
                margin-bottom: 6px !important;
                border: 1px solid #ccc !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .cq-header {
                padding: 4px 10px !important;
            }
            .cq-header-num {
                font-size: 11px !important;
            }
            .cq-header-sub {
                font-size: 9px !important;
            }
            .cq-marks-total {
                font-size: 11px !important;
                padding: 2px 8px !important;
            }
            .stimulus-box {
                padding: 5px 8px !important;
                line-height: 1.35 !important;
                font-size: 11.5px !important;
            }
            .stimulus-label {
                margin-bottom: 2px !important;
                font-size: 7.5px !important;
            }
            .questions-section {
                padding: 5px 8px !important;
            }
            .questions-title {
                margin-bottom: 4px !important;
                padding-bottom: 2px !important;
                font-size: 7.5px !important;
            }
            .q-part {
                margin-bottom: 4px !important;
                padding-bottom: 4px !important;
                gap: 6px !important;
            }
            .q-label {
                min-width: 18px !important;
                height: 18px !important;
                font-size: 10.5px !important;
                border-radius: 3px !important;
            }
            .q-text {
                font-size: 11.5px !important;
                line-height: 1.35 !important;
            }
            .q-mark {
                font-size: 10px !important;
                padding: 0 4px !important;
            }
            @page { margin: 4mm 6mm; size: A4; }
        }
        
        @media (max-width: 768px) {
            .controls { flex-direction: column; text-align: center; margin: 10px; }
            .controls-marks-box { width: 100%; }
            .marks-row { flex-wrap: wrap; justify-content: center; text-align: center; }
            .answer-input { width: 60px; }
            .update-btn { margin-top: 4px; }
            .print-container { padding: 8mm; margin: 8px; border-radius: 10px; }
            .cq-header { flex-direction: column; gap: 6px; }
            .signature-row { flex-direction: column; gap: 20px; }
        }

        /* ── Template: Bangladeshi School ── */
        .template-bd_school .print-container {
            border: none; box-shadow: none; font-family: 'Noto Serif Bengali', serif;
        }
        .template-bd_school .pdf-header {
            flex-direction: column; align-items: center; text-align: center; border-bottom: 0; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1.5px solid #000;
        }
        .template-bd_school .header-left { text-align: center; width: 100%; }
        .template-bd_school .header-left h1 { color: #000; font-size: 24px; font-weight: bold; }
        .template-bd_school .header-left p { color: #000; font-size: 14px; font-weight: normal; }
        .template-bd_school .header-badge { display: none; }

        .template-bd_school .cq-header { display: flex; justify-content: space-between; border: none; padding: 0; background: transparent; color: #000; border-bottom: 1px dashed #ccc; border-radius: 0; margin-bottom: 10px; align-items: center; }
        .template-bd_school .cq-header-num { font-size: 14px; font-weight: bold; color: #000; }
        .template-bd_school .cq-header-sub { font-size: 14px; font-weight: normal; color: #000; }
        .template-bd_school .cq-marks-total { display: none; }

        .template-bd_school .stimulus-box { background: transparent; border-left: none; padding: 0; border: none; color: #000; font-size: 14px; }
        .template-bd_school .stimulus-label { display: none; }

        .template-bd_school .questions-section { border: none; padding: 0; background: transparent; }
        .template-bd_school .questions-title { display: none; }

        .template-bd_school .q-part { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 4px; border: none; padding: 0; background: transparent; }
        .template-bd_school .q-label { font-size: 14px; color: #000; font-weight: normal; background: transparent; min-width: auto; height: auto; }
        .template-bd_school .q-label::after { content: "."; }
        .template-bd_school .q-text { font-size: 14px; color: #000; font-weight: normal; flex: 1; }
        .template-bd_school .q-mark { font-size: 14px; color: #000; background: transparent; padding: 0; font-weight: normal; margin-left: 10px; }
        .template-bd_school .signature-row { border-top: 1px solid #000; margin-top: 40px; }
        .template-bd_school .pdf-footer { border-top: 1px solid #000; }
        /* ── Template: Modern Minimal ── */
        .template-modern_minimal .print-container { border: 1px solid #eaeaea; box-shadow: none; font-family: 'Hind Siliguri', sans-serif; }
        .template-modern_minimal .pdf-header { border-bottom: 1px solid #eaeaea; padding-bottom: 20px; margin-bottom: 20px; align-items: center; justify-content: center; text-align: center; flex-direction: column; gap: 8px; }
        .template-modern_minimal .header-left { text-align: center; }
        .template-modern_minimal .header-left h1 { color: #222; font-weight: 400; letter-spacing: 2px; }
        .template-modern_minimal .header-badge { display: none; }
        .template-modern_minimal .cq-header { display: flex; justify-content: space-between; border-bottom: 1px solid #eaeaea; padding-bottom: 8px; margin-bottom: 15px; }
        .template-modern_minimal .cq-header-num { font-weight: 600; color: #333; }
        .template-modern_minimal .stimulus-box { background: transparent; border-left: 2px solid #eaeaea; border-radius: 0; }
        .template-modern_minimal .questions-section { background: #fafafa; border: 1px solid #eaeaea; border-radius: 4px; padding: 15px; }
        .template-modern_minimal .q-label { color: #555; font-weight: 600; }
        
        /* ── Template: Coaching Center ── */
        .template-coaching_center .print-container { border: 2px solid #222; border-radius: 0; box-shadow: 6px 6px 0px rgba(0,0,0,0.1); padding: 15mm; }
        .template-coaching_center .pdf-header { background: #1e293b; color: #fff; padding: 20px; border-radius: 8px 8px 0 0; margin: -15mm -15mm 15px -15mm; flex-direction: column; align-items: center; text-align: center; border-bottom: 4px solid #f59e0b; }
        .template-coaching_center .header-left h1 { color: #fff; }
        .template-coaching_center .header-left p { color: #cbd5e1; }
        .template-coaching_center .header-badge { background: #f59e0b; color: #fff; border-radius: 4px; margin-top: 10px; }
        .template-coaching_center .cq-header { border-bottom: 2px dashed #cbd5e1; background: transparent; color: #1e293b; }
        .template-coaching_center .cq-header-num { color: #1e293b; font-weight: 900; }
        .template-coaching_center .stimulus-box { background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #1e293b; border-radius: 4px; }
        .template-coaching_center .questions-section { border: 1px solid #e2e8f0; border-radius: 4px; }
        .template-coaching_center .q-label { background: #1e293b; color: #fff; border-radius: 3px; }

        /* ── Template: Elegant Serif ── */
        .template-elegant_serif .print-container { font-family: 'Noto Serif Bengali', serif; border: 1px solid #e5e7eb; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .template-elegant_serif .pdf-header { border-bottom: 2px solid #374151; padding-bottom: 12px; margin-bottom: 15px; }
        .template-elegant_serif .header-left h1 { color: #111827; font-weight: 700; letter-spacing: normal; }
        .template-elegant_serif .header-left p { color: #4b5563; font-size: 12px; }
        .template-elegant_serif .header-badge { background: #374151; }
        .template-elegant_serif .cq-header { border-bottom: 1px solid #e5e7eb; background: transparent; padding-bottom: 5px; margin-bottom: 15px; }
        .template-elegant_serif .cq-header-num { font-weight: 700; color: #111827; }
        .template-elegant_serif .stimulus-box { background: transparent; border: none; padding: 0; color: #374151; font-style: italic; }
        .template-elegant_serif .questions-section { background: transparent; border: none; padding: 0; }
        .template-elegant_serif .q-part { border-bottom: 1px dashed #e5e7eb; padding-bottom: 5px; margin-bottom: 5px; }
        .template-elegant_serif .q-label { font-weight: bold; color: #111827; background: transparent; min-width: auto; height: auto; }
        .template-elegant_serif .q-label::after { content: "."; }

        /* ── Template: Dark Mode (For Digital Export) ── */
        .template-dark_mode body { background: #111827; }
        .template-dark_mode .print-container { background: #1f2937; border: 1px solid #374151; color: #e5e7eb; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .template-dark_mode .controls { background: #1f2937; border-color: #374151; box-shadow: 0 4px 15px rgba(0,0,0,0.4); }
        .template-dark_mode .controls-title { color: #f9fafb; }
        .template-dark_mode .controls-sub { color: #9ca3af; }
        .template-dark_mode .marks-label { color: #d1d5db; }
        .template-dark_mode .answer-input, .template-dark_mode .time-input { background: #111827; border-color: #374151; color: #f9fafb; }
        .template-dark_mode .pdf-header { border-bottom-color: #374151; }
        .template-dark_mode .header-left h1 { color: #f9fafb; }
        .template-dark_mode .header-left p { color: #9ca3af; }
        .template-dark_mode .cq-header { background: #374151; border-color: #4b5563; }
        .template-dark_mode .cq-header-num { color: #f9fafb; }
        .template-dark_mode .cq-marks-total { background: #4b5563; color: #e5e7eb; }
        .template-dark_mode .stimulus-box { background: #111827; border-color: #374151; color: #d1d5db; border-left-color: #4f46e5; }
        .template-dark_mode .stimulus-label { background: #374151; color: #9ca3af; }
        .template-dark_mode .questions-section { background: #1f2937; border-color: #374151; }
        .template-dark_mode .questions-title { color: #9ca3af; border-bottom-color: #374151; }
        .template-dark_mode .q-part { border-bottom-color: #374151; }
        .template-dark_mode .q-part:hover { background: #111827; }
        .template-dark_mode .q-label { background: #374151; color: #f9fafb; }
        .template-dark_mode .q-text { color: #d1d5db; }
        .template-dark_mode .q-mark { background: #111827; color: #9ca3af; }
        .template-dark_mode .signature-row { border-top-color: #374151; }
        .template-dark_mode .signature-box span { color: #9ca3af; border-top-color: #4b5563; }
        .template-dark_mode .pdf-footer { border-top-color: #374151; color: #9ca3af; }
        /* ── Rich content: table, list, code inside CQ ── */
        .q-content table { border-collapse: collapse; width: 100%; margin: 0.4rem 0; font-size: 0.85rem; }
        .q-content th, .q-content td { border: 1px solid #94a3b8; padding: 0.35rem 0.6rem; text-align: left; }
        .q-content th { background: #e0e7ff; font-weight: 700; color: #3730a3; }
        .q-content tr:nth-child(even) td { background: #f8fafc; }
        .q-content ul { list-style: disc; padding-left: 1.3rem; margin: 0.2rem 0; }
        .q-content ol { list-style: decimal; padding-left: 1.3rem; margin: 0.2rem 0; }
        .q-content li { margin-bottom: 0.1rem; }
        .q-content pre, .q-content code { font-family: monospace; background: #f1f5f9; border-radius: 3px; padding: 0.1rem 0.3rem; font-size: 0.8rem; white-space: pre-wrap; word-break: break-all; }
        .q-content pre { display: block; padding: 0.4rem 0.6rem; margin: 0.3rem 0; }
        .q-content blockquote { border-left: 3px solid #6366f1; padding-left: 0.65rem; color: #475569; margin: 0.3rem 0; font-style: italic; }
        .q-content p { margin-bottom: 0.3rem; }
        .q-content h1,.q-content h2,.q-content h3,.q-content h4 { font-weight: 700; margin: 0.35rem 0 0.15rem; }
        .q-content figure { margin: 0.4rem 0; }
        .q-content figcaption { font-size: 0.78rem; color: #64748b; text-align: center; }
        .template-dark_mode .q-content th { background: #1e1b4b; color: #a5b4fc; border-color: #4338ca; }
        .template-dark_mode .q-content td { border-color: #374151; }
        .template-dark_mode .q-content tr:nth-child(even) td { background: #111827; }
        .template-dark_mode .q-content pre, .template-dark_mode .q-content code { background: #111827; color: #a5f3fc; }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script>
        function handlePrint() { setTimeout(()=>window.print(), 500); }
        function exportImage() {
            const el = document.querySelector('.print-container');
            const btn = document.getElementById('btn-export-img');
            const oldText = btn.innerHTML;
            btn.innerHTML = '⏳ Exporting...';
            btn.disabled = true;
            
            html2canvas(el, { scale: 2, useCORS: true }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'cq_question_paper.jpg';
                link.href = canvas.toDataURL('image/jpeg', 0.9);
                link.click();
                btn.innerHTML = oldText;
                btn.disabled = false;
            }).catch(err => {
                alert("Export failed: " + err);
                btn.innerHTML = oldText;
                btn.disabled = false;
            });
        }
    </script>
</head>
<body class="template-<?php echo esc($template); ?>">
    <form method="GET" action="" class="controls no-print">
        <?php foreach ($ids as $id_val): ?>
            <input type="hidden" name="ids[]" value="<?php echo htmlspecialchars($id_val, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endforeach; ?>
        
        <div style="flex: 1;">
            <div class="controls-title">সৃজনশীল প্রশ্নপত্র প্রিভিউ</div>
            <div class="controls-sub"><?php echo $question_count; ?>টি প্রশ্ন নির্বাচিত</div>
            
            <div class="controls-marks-box">
                <div class="marks-row">
                    <span class="marks-label">টেমপ্লেট:</span>
                    <select name="template" onchange="this.form.submit()" style="padding:6px 10px; border:1px solid var(--border); border-radius:8px; font-size:12px; font-weight:700; color:var(--gray-dark); outline:none; cursor:pointer;">
                        <option value="classic" <?php echo $template==='classic'?'selected':''; ?>>Classic টেমপ্লেট</option>
                        <option value="bd_school" <?php echo $template==='bd_school'?'selected':''; ?>>বাংলাদেশি স্কুল টেমপ্লেট</option>
                        <option value="modern_minimal" <?php echo $template==='modern_minimal'?'selected':''; ?>>Modern Minimal টেমপ্লেট</option>
                        <option value="coaching_center" <?php echo $template==='coaching_center'?'selected':''; ?>>কোচিং সেন্টার টেমপ্লেট</option>
                        <option value="elegant_serif" <?php echo $template==='elegant_serif'?'selected':''; ?>>Elegant Serif টেমপ্লেট</option>
                        <option value="dark_mode" <?php echo $template==='dark_mode'?'selected':''; ?>>Dark Mode (ডিজিটাল)</option>
                    </select>
                    
                    <span class="marks-label" style="margin-left: 12px;">ফন্ট:</span>
                    <select name="font" onchange="this.form.submit()" style="padding:6px 10px; border:1px solid var(--border); border-radius:8px; font-size:12px; font-weight:700; color:var(--gray-dark); outline:none; cursor:pointer;">
                        <option value="Hind Siliguri" <?php echo $font==='Hind Siliguri'?'selected':''; ?>>Hind Siliguri (ডিফল্ট)</option>
                        <option value="Noto Serif Bengali" <?php echo $font==='Noto Serif Bengali'?'selected':''; ?>>Noto Serif Bengali</option>
                        <option value="Noto Sans Bengali" <?php echo $font==='Noto Sans Bengali'?'selected':''; ?>>Noto Sans Bengali</option>
                        <option value="Mina" <?php echo $font==='Mina'?'selected':''; ?>>Mina</option>
                        <option value="Anek Bangla" <?php echo $font==='Anek Bangla'?'selected':''; ?>>Anek Bangla</option>
                    </select>
                </div>
                <div class="marks-row">
                    <span class="marks-label">লিখতে হবে:</span>
                    <input type="number" name="answer_count" id="answerCountInput" class="answer-input" 
                           min="1" max="<?php echo $question_count; ?>" 
                           value="<?php echo $answer_count; ?>">
                    <span class="marks-label">টি প্রশ্নের উত্তর</span>
                    <button type="submit" class="update-btn">আপডেট করুন</button>
                </div>
                <div class="marks-row">
                    <span class="marks-label">পূর্ণমান:</span>
                    <span class="marks-value" id="totalMarksDisplay"><?php echo $total_marks_required; ?> নম্বর</span>
                </div>
            </div>
        </div>
        <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <button id="btn-export-img" type="button" onclick="exportImage()" class="btn-print" style="background:#059669;">🖼 এক্সপোর্ট ইমেজ</button>
            <button type="button" onclick="handlePrint()" class="btn-print">🖨 প্রিন্ট / PDF</button>
        </div>
    </form>
    
    <script>
        const questionMarkTotals = <?php echo json_encode($question_mark_totals); ?>;
        
        function updateMarks() {
            const input = document.getElementById('answerCountInput');
            const display = document.getElementById('totalMarksDisplay');
            let answerCount = parseInt(input.value) || 1;
            
            // Validate
            if (answerCount < 1) answerCount = 1;
            if (answerCount > <?php echo $question_count; ?>) answerCount = <?php echo $question_count; ?>;
            input.value = answerCount;
            
            // Calculate total marks for selected questions
            let totalMarks = 0;
            for (let i = 0; i < answerCount && i < questionMarkTotals.length; i++) {
                totalMarks += questionMarkTotals[i];
            }
            
            // Update display
            display.textContent = totalMarks + ' নম্বর';
            
            // Update URL and reload
            const url = new URL(window.location.href);
            url.searchParams.set('answer_count', answerCount);
            window.location.href = url.toString();
        }
        
        // Allow Enter key to update
        document.getElementById('answerCountInput')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') updateMarks();
        });
    </script>
    
    <div class="print-container">
        <!-- Header -->
        <div class="pdf-header">
            <div class="header-left">
                <h1><?php echo $institute_name; ?></h1>
                <p><?php echo htmlspecialchars($settings['institute_address'] ?? ''); ?><?php if($mobile) echo ' | ☎ '.$mobile; ?><?php if($website) echo ' | 🌐 '.$website; ?></p>
                <p><?php echo htmlspecialchars($answer_instruction, ENT_QUOTES, 'UTF-8'); ?> | <?php echo htmlspecialchars($marks_instruction, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div class="header-badge">সৃজনশীল প্রশ্নপত্র</div>
        </div>
        
        <?php
        $idx = 0;
        foreach($selected_cqs as $cq):
            $idx++;
            $sub = array_filter($subjects, function($s) use ($cq) { return $s['id'] === $cq['subject_id']; });
            $sub_name_cq = !empty($sub) ? reset($sub)['name'] : 'N/A';
            $is_last = ($idx == count($selected_cqs));
        ?>
        <?php
        $is_page_break = ($idx % 3 === 0 && !$is_last);
        ?>
        <div class="cq-item <?php echo $is_page_break ? 'page-break' : ''; ?>">
            <div class="cq-header">
                <div>
                    <div class="cq-header-num">প্রশ্ন নং — <?php echo $idx; ?></div>
                    <div class="cq-header-sub"><?php echo htmlspecialchars($sub_name_cq); ?></div>
                </div>
                <div class="cq-marks-total">
                    মোট: <?php echo (int)($question_mark_totals[$idx - 1] ?? 0); ?> নম্বর
                </div>
            </div>
            
            <div class="stimulus-box">
                <span class="stimulus-label">উদ্দীপক / Stimulus</span>
                <?php if(!empty($cq['image'])): ?>
                <div class="stimulus-img">
                    <img src="<?php echo esc(url_for('/storage/uploads/cq-images/' . ($cq['image'] ?? ''))); ?>" alt="Stimulus Image">
                </div>
                <?php endif; ?>
                <div class="q-content"><?php echo format_question_content($cq['stimulus'] ?? ''); ?></div>
            </div>
            
            <div class="questions-section">
                <span class="questions-title">নিচের প্রশ্নগুলোর উত্তর দাও</span>
                <?php
                [$parts, $part_total] = build_cq_parts_with_marks($cq);
                foreach($parts as $p):
                    if(empty($p['text'])) continue;
                ?>
                <div class="q-part">
                    <span class="q-label"><?php echo $p['label']; ?></span>
                    <span class="q-text q-content"><?php echo format_question_content($p['text']); ?></span>
                    <span class="q-mark"><?php echo (int)$p['mark']; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <!-- Signature -->
        <div class="signature-row">
            <div class="prepared-info">
                <div class="label">Prepared By</div>
                <div class="name"><?php echo $prepared_by; ?></div>
                <?php if($designation): ?><div class="desg"><?php echo $designation; ?></div><?php endif; ?>
                <div class="contact"><?php if($mobile) echo '☎ '.$mobile; if($mobile && $website) echo '  '; if($website) echo '🌐 '.$website; ?></div>
            </div>
            <div class="sign-box">
                <div class="sign-line"></div>
                <div class="sign-label">পরীক্ষকের স্বাক্ষর</div>
            </div>
        </div>
        
        <div class="pdf-footer">
            <span><?php echo $footer_text; ?></span>
            <span>Generated: <?php echo date('d M Y, h:i A'); ?> | মোট নম্বর: <?php echo (int)$total_marks_full; ?></span>
        </div>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();
if ($html === false) $html = '';
echo $html;
?>