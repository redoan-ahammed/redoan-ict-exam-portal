<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

// ── Safe Error Handling: suppress raw PHP errors from browser output ──
error_reporting(0);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
if (!function_exists('set_error_handler')) { /* noop */ } else {
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        // silently log errors, never echo to output
        @error_log("PDF Error [$errno]: $errstr in $errfile:$errline");
        return true;
    });
}

// ── UTF-8 + Output Buffer Safety ──
@ini_set('default_charset', 'UTF-8');
while (ob_get_level() > 0) { ob_end_clean(); }
ob_start();

set_time_limit(120);
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) { while(ob_get_level()>0)ob_end_clean(); http_response_code(403); echo '<!DOCTYPE html><html><body><p>Unauthorized</p></body></html>'; exit; }
require_once __DIR__ . '/../includes/pdf_branding.php';
$settings = read_json('settings') ?: [];

$id = isset($_GET['id']) ? trim($_GET['id']) : null;
$exams = read_json('exams') ?: [];
$exam = array_filter($exams, function($e) use ($id) { return ($e['id'] ?? '') === $id; });
$exam = !empty($exam) ? reset($exam) : null;

if (!$exam) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><title>Error</title></head><body><p style="font-family:sans-serif;padding:20px;color:red;">পরীক্ষা খুঁজে পাওয়া যায়নি। (Exam not found)</p></body></html>';
    ob_end_flush();
    exit;
}

$subjects = read_json('subjects') ?: [];
$sub_id = $exam['subject_id'] ?? null;
$sub = array_filter($subjects, function($s) use ($sub_id) { return ($s['id'] ?? '') === $sub_id; });
$sub_name = !empty($sub) ? htmlspecialchars(reset($sub)['name'] ?? 'N/A', ENT_QUOTES, 'UTF-8') : 'N/A';

$exam_questions_list = $exam['questions'] ?? [];
$exam_questions = [];

if ($sub_id) {
    $exam_questions = read_questions($sub_id);
} else {
    // If no subject ID in exam, we have to look through all subjects (rare)
    $all_possible_qs = [];
    foreach($subjects as $s) {
        $all_possible_qs = array_merge($all_possible_qs, read_questions($s['id']));
    }
    $exam_questions = $all_possible_qs;
}

$ordered_questions = [];
$exam_q_ids_set = array_flip($exam_questions_list);
foreach($exam_questions as $q) {
    if(isset($exam_q_ids_set[$q['id']])) {
        // We'll re-order them in the next step to match the exam's specific order
        $id_to_q[$q['id']] = $q;
    }
}

$ordered_questions = [];
foreach($exam_questions_list as $qid) {
    if (isset($id_to_q[$qid])) {
        $ordered_questions[] = $id_to_q[$qid];
    }
}

// ── Build stimulus → serial map (auto-link stimulus serials to current exam positions) ──
$stimulus_serials_map = [];
foreach ($ordered_questions as $pi => $pq) {
    $stim_key = trim((string)($pq['stimulus'] ?? ''));
    $stim_key = strip_stimulus_header_text($stim_key);
    if ($stim_key !== '') {
        $stimulus_serials_map[$stim_key][] = $pi + 1;
    }
}
// Bengali numeral helper for print paper
$pdf_bn_map = ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'];
if (!function_exists('pdf_to_bn_num')) {
    function pdf_to_bn_num($n) {
        $m = ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'];
        return strtr((string)$n, $m);
    }
}
function pdf_build_stimulus_header($serials) {
    if (empty($serials)) return '';
    if (count($serials) === 1) {
        return 'নিচের উদ্দীপকটি পড়ো এবং ' . pdf_to_bn_num($serials[0]) . ' নং প্রশ্নের উত্তর দাও:';
    }
    sort($serials);
    $is_seq = true;
    for ($i = 1; $i < count($serials); $i++) {
        if ($serials[$i] !== $serials[$i-1] + 1) { $is_seq = false; break; }
    }
    if ($is_seq) {
        $range = pdf_to_bn_num($serials[0]) . '-' . pdf_to_bn_num(end($serials));
        return 'নিচের উদ্দীপকটি পড়ো এবং ' . $range . ' নং প্রশ্নের উত্তর দাও:';
    }
    $bn = array_map('pdf_to_bn_num', $serials);
    $last = array_pop($bn);
    return 'নিচের উদ্দীপকটি পড়ো এবং ' . implode(', ', $bn) . ' ও ' . $last . ' নং প্রশ্নের উত্তর দাও:';
}
// Track which stimulus groups have been rendered (so PDF shows passage only once per group)
$stim_rendered = [];

$columns = intval($_GET['cols'] ?? 1);
$columns = ($columns === 2) ? 2 : 1; // only allow 1 or 2
$show_answers = isset($_GET['show_answers']) && $_GET['show_answers'] === '1';
$template = isset($_GET['template']) ? $_GET['template'] : ($settings['exam_paper_pdf_template'] ?? 'classic');
if (isset($_GET['template']) && $_GET['template'] !== ($settings['exam_paper_pdf_template'] ?? '')) {
    $settings['exam_paper_pdf_template'] = $_GET['template'];
    write_json('settings', $settings);
}
$font = isset($_GET['font']) ? $_GET['font'] : ($settings['pdf_font'] ?? 'Hind Siliguri');
if (isset($_GET['font']) && $_GET['font'] !== ($settings['pdf_font'] ?? '')) {
    $settings['pdf_font'] = $_GET['font'];
    write_json('settings', $settings);
}
$answer_label_map = ['A' => 'ক', 'B' => 'খ', 'C' => 'গ', 'D' => 'ঘ'];

// ── Safe Settings Read with UTF-8 encoding ──
function _esc_ep($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$esc = '_esc_ep';
$institute_name = $esc($settings['institute_name'] ?? 'MCQ EMS');
$prepared_by    = $esc($settings['prepared_by'] ?? 'শিক্ষক');
$designation    = $esc($settings['designation'] ?? '');
$mobile         = $esc($settings['institute_mobile'] ?? '');
$website        = $esc($settings['institute_website'] ?? '');
$watermark      = $esc($settings['watermark_text'] ?? ($settings['institute_name'] ?? 'MCQ EMS'));
$footer_text    = $esc($settings['footer_text'] ?? 'Powered by BD MCQ EMS');

// ── Send UTF-8 Content-Type header before any output ──
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($exam['title']); ?> - প্রশ্নপত্র</title>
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
            --bg-light: #f8fafc;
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
        
        /* ── Controls Bar ── */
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
            gap: 12px;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
        }
        .controls-title { font-weight: 900; font-size: 15px; color: var(--gray-dark); }
        .controls-sub { font-size: 10px; color: var(--gray-light); font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .btn-group { display: flex; background: #f1f5f9; padding: 4px; border-radius: 10px; gap: 4px; }
        .btn-sm { padding: 6px 16px; border-radius: 7px; font-size: 11px; text-decoration: none; color: var(--gray-mid); font-weight: 900; transition: all .2s; }
        .btn-sm.active { background: white; color: var(--accent-light); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
        .btn-print { background: var(--accent); color: white; padding: 10px 24px; border-radius: 10px; font-weight: 900; font-size: 13px; border: none; cursor: pointer; letter-spacing: .5px; }
        .btn-print:hover { background: var(--accent-light); }

        /* ── Paper Container ── */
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
        
        
        /* ── Header ── */
        .pdf-header {
            border-bottom: 3px solid var(--accent);
            padding-bottom: 14px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .header-left h1 {
            font-size: 22px;
            font-weight: 900;
            color: var(--accent);
            margin: 0 0 3px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header-left p { font-size: 11px; color: var(--gray-mid); margin: 0; font-weight: 600; }
        .header-badge {
            background: var(--accent);
            color: white;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 5px 12px;
            border-radius: 6px;
        }
        
        /* ── Exam Title Band ── */
        .exam-title-band {
            background: linear-gradient(135deg, var(--accent) 0%, #1e40af 100%);
            color: white;
            text-align: center;
            padding: 14px 20px;
            border-radius: 10px;
            margin-bottom: 16px;
        }
        .exam-title-band h2 { font-size: 18px; font-weight: 900; margin: 0 0 4px; letter-spacing: .5px; }
        .exam-title-band p { font-size: 11px; margin: 0; opacity: .8; font-weight: 600; }
        
        /* ── Stats Row ── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0;
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 18px;
        }
        .stat-cell {
            text-align: center;
            padding: 10px 8px;
            border-right: 1px solid var(--border);
        }
        .stat-cell:last-child { border-right: none; }
        .stat-label { font-size: 8px; font-weight: 900; color: var(--gray-light); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; }
        .stat-val { font-size: 17px; font-weight: 900; color: var(--accent); }
        
        /* ── Notice ── */
        .notice {
            background: #fefce8;
            border: 1px solid #fde68a;
            border-radius: 8px;
            padding: 9px 14px;
            font-size: 11px;
            font-weight: 700;
            color: #92400e;
            margin-bottom: 22px;
        }
        
        /* ── Question Item ── */
        .question-item { margin-bottom: 22px; break-inside: avoid; page-break-inside: avoid; }
        .q-row { display: flex; align-items: flex-start; gap: 10px; }
        .q-num {
            background: var(--accent);
            color: white;
            min-width: 26px;
            height: 26px;
            border-radius: 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 900;
            flex-shrink: 0;
        }
        .q-body { flex: 1; }
        .q-text { font-size: 14px; font-weight: 700; color: var(--gray-dark); line-height: 1.6; }
        
        /* ── Stimulus ── */
        .stimulus-box {
            background: #f0f7ff;
            border-left: 4px solid var(--accent-light);
            padding: 10px 14px;
            margin-bottom: 12px;
            border-radius: 0 8px 8px 0;
            font-size: 12px;
            font-style: italic;
            color: #334155;
            line-height: 1.7;
        }
        
        /* ── Roman Items ── */
        .roman-container {
            margin: 8px 0 8px 8px;
            padding-left: 14px;
            border-left: 2px solid var(--border);
        }
        .roman-item { display: block; font-size: 12.5px; color: var(--gray-mid); margin-bottom: 4px; font-weight: 600; line-height: 1.5; }
        .roman-footer { font-size: 13px; font-weight: 700; color: var(--gray-dark); margin: 8px 0 6px; }
        
        /* ── Options Grid ── */
        .options-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 7px;
            margin-top: 12px;
        }
        .option-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 10px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-size: 12.5px;
            color: #334155;
            font-weight: 600;
            background: #fafafa;
        }
        .option-lbl {
            min-width: 22px;
            height: 22px;
            border: 2px solid var(--accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 900;
            color: var(--accent);
            flex-shrink: 0;
        }
        .answer-badge {
            margin-top: 10px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            border-radius: 9999px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 800;
        }
        
        /* ── 2-Column ── */
        .question-col-2 {
            column-count: 2;
            column-gap: 30px;
        }
        .question-col-2 > .question-item {
            break-inside: avoid;
            page-break-inside: avoid;
            -webkit-column-break-inside: avoid;
        }
        .question-col-2 .options-grid { grid-template-columns: 1fr; }
        
        /* ── Separator ── */
        .q-separator { height: 1px; background: #f1f5f9; margin: 4px 0 18px; }
        
        /* ── Signature Row ── */
        .signature-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-top: 2px dashed var(--border);
            margin-top: 30px;
            padding-top: 16px;
        }
        .prepared-info .label { font-size: 8px; font-weight: 900; color: var(--gray-light); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; }
        .prepared-info .name { font-size: 15px; font-weight: 900; color: var(--gray-dark); }
        .prepared-info .desg { font-size: 11px; font-weight: 700; color: var(--gray-mid); }
        .prepared-info .contact { font-size: 10px; color: var(--gray-mid); margin-top: 4px; }
        .sign-box { text-align: right; }
        .sign-line { width: 160px; border-bottom: 1.5px solid var(--gray-mid); margin-left: auto; margin-bottom: 5px; }
        .sign-label { font-size: 9px; font-weight: 900; color: var(--gray-light); text-transform: uppercase; letter-spacing: 1px; }
        
        /* ── Footer ── */
        .pdf-footer {
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: var(--gray-light);
            font-weight: 700;
        }
        
        /* ── Print Overrides ── */
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .print-container {
                width: 100%; max-width: 100% !important;
                margin: 0 !important; padding: 4mm 8mm 8mm !important;
                box-shadow: none !important;
                border: none !important; border-radius: 0 !important;
            }
            .page-break { page-break-after: always; }
            @page { margin: 4mm; size: A4; }
        }
        
        @media (max-width: 768px) {
            .controls { flex-direction: column; gap: 10px; text-align: center; margin: 8px; padding: 12px 16px; }
            .controls .btn-group { justify-content: center; }
            .btn-print { width: 100%; justify-content: center; }
            .print-container { padding: 6mm 5mm; margin: 6px; border-radius: 10px; min-height: auto; }
            .question-col-2 { grid-template-columns: 1fr !important; }
            .stats-row { grid-template-columns: 1fr 1fr; }
            .stats-row .stat-cell:nth-child(2) { border-right: none; }
            .stats-row .stat-cell:nth-child(3) { border-right: 1px solid var(--border); border-top: 1px solid var(--border); }
            .stats-row .stat-cell:nth-child(4) { border-top: 1px solid var(--border); }
            .options-grid { grid-template-columns: 1fr !important; }
            .signature-row { flex-direction: column; gap: 20px; }
            .pdf-header { flex-direction: column; gap: 8px; }
            .exam-title-band h2 { font-size: 14px; }
            .q-text { font-size: 13px; }
            .option-item { font-size: 12px; }
        }
        @media (max-width: 480px) {
            .print-container { padding: 4mm 4mm; margin: 4px; }
            .stats-row { grid-template-columns: 1fr 1fr; font-size: 11px; }
            .stat-val { font-size: 14px; }
        }

        /* ── Template: Bangladeshi School ── */
        .template-bd_school .print-container {
            border: none; box-shadow: none; font-family: 'Noto Serif Bengali', serif; padding: 10mm;
        }
        .template-bd_school .pdf-header {
            flex-direction: column; align-items: center; text-align: center; border-bottom: 0; margin-bottom: 3px; padding-bottom: 3px;
        }
        .template-bd_school .header-left { text-align: center; width: 100%; }
        .template-bd_school .header-left h1 { color: #000; font-size: 20px; font-weight: bold; margin-bottom: 2px; }
        .template-bd_school .header-left p { color: #000; font-size: 12px; font-weight: normal; margin-bottom: 2px; }
        .template-bd_school .header-badge { display: none; }
        .template-bd_school .exam-title-band {
            background: transparent; color: #000; border-bottom: 1px dashed #000; padding: 3px 0; margin-bottom: 8px; border-radius: 0;
        }
        .template-bd_school .exam-title-band h2 { font-size: 15px; font-weight: bold; margin-bottom: 2px; }
        .template-bd_school .exam-title-band p { font-size: 11px; margin-bottom: 0; }
        .template-bd_school .stats-row {
            border: none; grid-template-columns: 1fr 1fr 1fr; border-bottom: 1px solid #000; padding-bottom: 4px; border-radius: 0; margin-bottom: 10px;
        }
        .template-bd_school .stat-cell { border: none; text-align: left; padding: 0 4px; display: flex; gap: 4px; align-items: center; justify-content: center; }
        .template-bd_school .stat-label { color: #000; margin: 0; font-size: 11px; font-weight: normal; text-transform: none; }
        .template-bd_school .stat-label::after { content: ":"; }
        .template-bd_school .stat-val { color: #000; font-size: 11px; font-weight: bold; }
        .template-bd_school .stat-cell:nth-child(4) { display: none; }
        .template-bd_school .notice { display: none; }
        .template-bd_school .q-num { background: transparent; color: #000; min-width: auto; height: auto; font-size: 13px; }
        .template-bd_school .q-num::after { content: "."; }
        .template-bd_school .q-row { gap: 4px; }
        .template-bd_school .q-text { color: #000; font-weight: normal; font-size: 13px; line-height: 1.3; }
        .template-bd_school .option-item { border: none; background: transparent; padding: 0; gap: 4px; font-weight: normal; font-size: 13px; }
        .template-bd_school .option-lbl { border: none; background: transparent; color: #000; width: auto; height: auto; font-size: 13px; font-weight: normal; min-width: auto; }
        .template-bd_school .option-lbl::after { content: ")"; }
        .template-bd_school .options-grid { gap: 2px 10px; margin-top: 4px; }
        .template-bd_school .stimulus-box { background: transparent; border-left: none; padding: 0; margin-bottom: 6px; font-style: normal; color: #000; font-size: 13px; line-height: 1.3; }
        .template-bd_school .q-separator { display: none; }
        .template-bd_school .question-item { margin-bottom: 8px; }
        .template-bd_school .roman-item { font-size: 13px; margin-bottom: 1px; color: #000; }
        .template-bd_school .roman-container { margin: 2px 0 2px 4px; padding-left: 6px; border-left: 1px solid #ccc; }
        .template-bd_school .roman-footer { font-size: 13px; margin: 2px 0; color: #000; }
        .template-bd_school .signature-row { border-top: 1px dashed #000; margin-top: 25px; padding-top: 8px; }
        .template-bd_school .pdf-footer { border-top: 1px dashed #000; margin-top: 8px; padding-top: 4px; font-size: 9px; }
        /* ── Template: Modern Minimal ── */
        .template-modern_minimal .print-container { border: 1px solid #eaeaea; box-shadow: none; font-family: 'Hind Siliguri', sans-serif; }
        .template-modern_minimal .pdf-header { border-bottom: 1px solid #eaeaea; padding-bottom: 20px; margin-bottom: 20px; align-items: center; justify-content: center; text-align: center; flex-direction: column; gap: 8px; }
        .template-modern_minimal .header-left { text-align: center; }
        .template-modern_minimal .header-left h1 { color: #222; font-weight: 400; letter-spacing: 2px; }
        .template-modern_minimal .header-badge { display: none; }
        .template-modern_minimal .exam-title-band { background: #fafafa; border: 1px solid #eaeaea; color: #333; border-radius: 4px; box-shadow: none; }
        .template-modern_minimal .exam-title-band h2 { font-weight: 600; }
        .template-modern_minimal .stats-row { border: 1px solid #eaeaea; border-radius: 4px; }
        .template-modern_minimal .stat-cell { border-right: 1px solid #eaeaea; }
        .template-modern_minimal .stat-val { color: #222; font-weight: 600; }
        .template-modern_minimal .q-num { background: transparent; border: 1px solid #ccc; color: #555; border-radius: 50%; min-width: 24px; height: 24px; font-weight: 600; }
        .template-modern_minimal .option-lbl { border-color: #ddd; color: #666; }
        .template-modern_minimal .option-item { border-color: #fafafa; background: #fff; }
        .template-modern_minimal .q-separator { background: #eaeaea; width: 40px; margin: 15px auto; height: 1px; }

        /* ── Template: Coaching Center ── */
        .template-coaching_center .print-container { border: 2px solid #222; border-radius: 0; box-shadow: 6px 6px 0px rgba(0,0,0,0.1); padding: 15mm; }
        .template-coaching_center .pdf-header { background: #1e293b; color: #fff; padding: 20px; border-radius: 8px 8px 0 0; margin: -15mm -15mm 15px -15mm; flex-direction: column; align-items: center; text-align: center; border-bottom: 4px solid #f59e0b; }
        .template-coaching_center .header-left h1 { color: #fff; }
        .template-coaching_center .header-left p { color: #cbd5e1; }
        .template-coaching_center .header-badge { background: #f59e0b; color: #fff; border-radius: 4px; margin-top: 10px; }
        .template-coaching_center .exam-title-band { border: 2px dashed #cbd5e1; background: transparent; color: #1e293b; font-weight: bold; }
        .template-coaching_center .stats-row { border: 2px solid #1e293b; background: #f8fafc; border-radius: 6px; }
        .template-coaching_center .stat-val { color: #1e293b; }
        .template-coaching_center .stat-cell { border-right: 2px solid #1e293b; }
        .template-coaching_center .q-separator { border-bottom: 1px dashed #cbd5e1; background: transparent; height: 1px; margin: 15px 0; }
        .template-coaching_center .q-num { background: #1e293b; color: #fff; border-radius: 4px; }
        .template-coaching_center .option-lbl { border-color: #1e293b; color: #1e293b; border-radius: 4px; }
        .template-coaching_center .option-item { background: #fff; border: 1px solid #e2e8f0; border-radius: 4px; }

        /* ── Template: Elegant Serif ── */
        .template-elegant_serif .print-container { font-family: 'Noto Serif Bengali', serif; border: 1px solid #e5e7eb; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .template-elegant_serif .pdf-header { border-bottom: 2px solid #374151; padding-bottom: 12px; margin-bottom: 15px; }
        .template-elegant_serif .header-left h1 { color: #111827; font-weight: 700; letter-spacing: normal; }
        .template-elegant_serif .header-left p { color: #4b5563; font-size: 12px; }
        .template-elegant_serif .header-badge { background: #374151; }
        .template-elegant_serif .exam-title-band { background: #f3f4f6; color: #1f2937; border-radius: 2px; }
        .template-elegant_serif .exam-title-band h2 { font-weight: 700; }
        .template-elegant_serif .stats-row { border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb; border-radius: 0; background: transparent; padding: 4px 0; }
        .template-elegant_serif .stat-cell { border-right: 1px solid #e5e7eb; }
        .template-elegant_serif .stat-val { color: #111827; }
        .template-elegant_serif .q-num { background: transparent; color: #111827; border-radius: 0; font-weight: bold; font-size: 14px; min-width: auto; height: auto; }
        .template-elegant_serif .q-num::after { content: "."; }
        .template-elegant_serif .option-lbl { border-radius: 0; border: none; color: #374151; font-weight: bold; background: transparent; min-width: auto; height: auto; }
        .template-elegant_serif .option-lbl::after { content: ")"; }
        .template-elegant_serif .option-item { background: transparent; border: none; padding: 2px 0; }
        .template-elegant_serif .q-separator { border-bottom: 1px solid #e5e7eb; background: transparent; height: 1px; width: 60px; margin: 15px auto; }

        /* ── Template: Dark Mode (For Digital Export) ── */
        .template-dark_mode body { background: #111827; }
        .template-dark_mode .print-container { background: #1f2937; border: 1px solid #374151; color: #e5e7eb; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .template-dark_mode .controls { background: #1f2937; border-color: #374151; box-shadow: 0 4px 15px rgba(0,0,0,0.4); }
        .template-dark_mode .controls-title { color: #f9fafb; }
        .template-dark_mode .pdf-header { border-bottom-color: #374151; }
        .template-dark_mode .header-left h1 { color: #f9fafb; }
        .template-dark_mode .header-left p { color: #9ca3af; }
        .template-dark_mode .exam-title-band { background: #374151; color: #f9fafb; }
        .template-dark_mode .exam-title-band p { color: #d1d5db; }
        .template-dark_mode .stats-row { border: 1px solid #374151; background: #111827; }
        .template-dark_mode .stat-cell { border-right-color: #374151; }
        .template-dark_mode .stat-label { color: #9ca3af; }
        .template-dark_mode .stat-val { color: #f9fafb; }
        .template-dark_mode .q-num { background: #374151; color: #f9fafb; }
        .template-dark_mode .q-text { color: #e5e7eb; }
        .template-dark_mode .option-item { background: #111827; border-color: #374151; color: #d1d5db; }
        .template-dark_mode .option-lbl { border-color: #4b5563; color: #9ca3af; background: #1f2937; }
        .template-dark_mode .q-separator { background: #374151; }
        .template-dark_mode .watermark { opacity: 0.05; color: #ffffff; }
        .template-dark_mode .signature-row { border-top-color: #374151; }
        .template-dark_mode .signature-box span { color: #9ca3af; border-top-color: #4b5563; }
        .template-dark_mode .pdf-footer { border-top-color: #374151; color: #9ca3af; }
        /* ── Rich content: table, list, code inside questions ── */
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
        function handlePrint() {
            setTimeout(() => window.print(), 500);
        }
        function exportImage() {
            const el = document.querySelector('.print-container');
            const btn = document.getElementById('btn-export-img');
            const oldText = btn.innerHTML;
            btn.innerHTML = '⏳ Exporting...';
            btn.disabled = true;
            
            html2canvas(el, { scale: 2, useCORS: true }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'mcq_question_paper.jpg';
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
    <!-- Controls -->
    <div class="controls no-print">
        <div>
            <div class="controls-title">প্রশ্নপত্র প্রিভিউ</div>
            <div class="controls-sub">Print বা Export করার আগে লেআউট ঠিক করুন</div>
        </div>
        <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; justify-content:center;">
            <form method="GET" action="" style="margin:0; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (isset($_GET['show_answers'])): ?>
                    <input type="hidden" name="show_answers" value="<?php echo htmlspecialchars($_GET['show_answers'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                
                <select name="template" onchange="this.form.submit()" style="padding:6px 10px; border:1px solid var(--border); border-radius:8px; font-size:12px; font-weight:700; color:var(--gray-dark); outline:none;">
                    <option value="classic" <?php echo $template==='classic'?'selected':''; ?>>Classic টেমপ্লেট</option>
                    <option value="bd_school" <?php echo $template==='bd_school'?'selected':''; ?>>বাংলাদেশি স্কুল টেমপ্লেট</option>
                    <option value="modern_minimal" <?php echo $template==='modern_minimal'?'selected':''; ?>>Modern Minimal টেমপ্লেট</option>
                    <option value="coaching_center" <?php echo $template==='coaching_center'?'selected':''; ?>>কোচিং সেন্টার টেমপ্লেট</option>
                    <option value="elegant_serif" <?php echo $template==='elegant_serif'?'selected':''; ?>>Elegant Serif টেমপ্লেট</option>
                    <option value="dark_mode" <?php echo $template==='dark_mode'?'selected':''; ?>>Dark Mode (ডিজিটাল)</option>
                </select>
                
                <select name="font" onchange="this.form.submit()" style="padding:6px 10px; border:1px solid var(--border); border-radius:8px; font-size:12px; font-weight:700; color:var(--gray-dark); outline:none;">
                    <option value="Hind Siliguri" <?php echo $font==='Hind Siliguri'?'selected':''; ?>>Hind Siliguri (ডিফল্ট)</option>
                    <option value="Noto Serif Bengali" <?php echo $font==='Noto Serif Bengali'?'selected':''; ?>>Noto Serif Bengali</option>
                    <option value="Noto Sans Bengali" <?php echo $font==='Noto Sans Bengali'?'selected':''; ?>>Noto Sans Bengali</option>
                    <option value="Mina" <?php echo $font==='Mina'?'selected':''; ?>>Mina</option>
                    <option value="Anek Bangla" <?php echo $font==='Anek Bangla'?'selected':''; ?>>Anek Bangla</option>
                </select>

                <div class="btn-group">
                    <label style="cursor:pointer; display:flex; align-items:center; padding:0; margin:0;">
                        <input type="radio" name="cols" value="1" <?php echo $columns==1?'checked':''; ?> onchange="this.form.submit()" style="display:none;">
                        <span class="btn-sm <?php echo $columns==1?'active':''; ?>">Single Col</span>
                    </label>
                    <label style="cursor:pointer; display:flex; align-items:center; padding:0; margin:0;">
                        <input type="radio" name="cols" value="2" <?php echo $columns==2?'checked':''; ?> onchange="this.form.submit()" style="display:none;">
                        <span class="btn-sm <?php echo $columns==2?'active':''; ?>">Double Col</span>
                    </label>
                </div>
                
                <label style="display:flex;align-items:center;gap:6px;font-size:11px;font-weight:800;color:var(--gray-mid);padding:6px 10px;border:1px solid var(--border);border-radius:8px;background:#fff;cursor:pointer;">
                    <input
                        id="show-answers-toggle"
                        type="checkbox"
                        name="show_answers"
                        value="1"
                        <?php echo $show_answers ? 'checked' : ''; ?>
                        onchange="this.form.submit()"
                    >
                    উত্তরপত্র
                </label>
            </form>
            <button id="btn-export-img" onclick="exportImage()" class="btn-print" style="background:#059669;">🖼 এক্সপোর্ট ইমেজ</button>
            <button onclick="handlePrint()" class="btn-print">🖨 প্রিন্ট / PDF</button>
        </div>
    </div>

    <!-- Paper -->
    <div class="print-container">
        <!-- Header -->
        <div class="pdf-header">
            <div class="header-left">
                <h1><?php echo $institute_name; ?></h1>
                <p><?php echo htmlspecialchars($settings['institute_address'] ?? ''); ?><?php if($mobile) echo ' | ☎ ' . $mobile; ?><?php if($website) echo ' | 🌐 ' . $website; ?></p>
            </div>
            <div class="header-badge">MCQ Exam Paper</div>
        </div>
        
        <!-- Exam Title -->
        <div class="exam-title-band">
            <h2><?php echo htmlspecialchars($exam['title']); ?></h2>
            <p>বিষয়: <?php echo htmlspecialchars($sub_name); ?> &nbsp;|&nbsp; তারিখ: <?php echo date('d M Y'); ?></p>
        </div>
        
        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-cell">
                <div class="stat-label">মোট প্রশ্ন</div>
                <div class="stat-val"><?php echo count($ordered_questions); ?></div>
            </div>
            <div class="stat-cell">
                <div class="stat-label">সময়সীমা</div>
                <div class="stat-val"><?php echo $exam['duration']; ?> মি.</div>
            </div>
            <div class="stat-cell">
                <div class="stat-label">পূর্ণমান</div>
                <div class="stat-val"><?php echo count($ordered_questions); ?></div>
            </div>
            <div class="stat-cell">
                <div class="stat-label">নেগেটিভ মার্ক</div>
                <div class="stat-val"><?php echo $settings['negative_mark'] ?? '০.২৫'; ?></div>
            </div>
        </div>
        
        <!-- Notice -->
        <div class="notice">
            📌 বিশেষ দ্রষ্টব্য: প্রতিটি সঠিক উত্তরের জন্য ১ নম্বর এবং প্রতিটি ভুল উত্তরের জন্য <?php echo $settings['negative_mark'] ?? '০.২৫'; ?> নম্বর কাটা যাবে।
        </div>
        
        <!-- Questions -->
        <div class="<?php echo $columns==2 ? 'question-col-2' : ''; ?>">
        <?php foreach($ordered_questions as $idx => $q): 
            // Safely decode question fields — handle any encoding issues
            $q_text    = isset($q['question']) ? (string)$q['question'] : '';
            $q_stim    = isset($q['stimulus']) ? (string)$q['stimulus'] : '';
            $q_options = isset($q['options']) && is_array($q['options']) ? $q['options'] : [];
        ?>
            <div class="question-item">
                <?php
                $stim_trim = trim((string)$q_stim);
                $show_stim = false;
                $stim_header = '';
                if ($stim_trim !== '' && empty($stim_rendered[$stim_trim])) {
                    $show_stim = true;
                    $stim_rendered[$stim_trim] = true;
                    $serials_for_stim = $stimulus_serials_map[$stim_trim] ?? [$idx + 1];
                    $stim_header = pdf_build_stimulus_header($serials_for_stim);
                }
                ?>
                <?php if($show_stim): ?>
                <?php if (!empty($stim_header)): ?>
                <div style="font-size:11px;font-weight:900;color:var(--accent);margin-bottom:6px;letter-spacing:.3px;"><?php echo htmlspecialchars($stim_header, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <div class="stimulus-box q-content"><?php echo format_question_content($q_stim); ?></div>
                <?php endif; ?>
                
                <div class="q-row">
                    <span class="q-num"><?php echo $idx+1; ?></span>
                    <div class="q-body">
                        <?php
                        $q_parts = preg_split('/\n(i+|v|x)\.\s*/iu', $q_text, -1, PREG_SPLIT_DELIM_CAPTURE);
                        if ($q_parts === false) $q_parts = [$q_text];
                        ?>
                        <div class="q-text q-content"><?php echo format_question_content($q_parts[0]); ?></div>
                        
                        <?php if(count($q_parts) > 1): ?>
                        <div class="roman-container">
                            <?php
                            $footer_txt = '';
                            for($j=1; $j<count($q_parts); $j+=2):
                                $rn = $q_parts[$j];
                                $rt = $q_parts[$j+1] ?? '';
                                if(strpos($rt, 'নিচের কোনটি সঠিক?') !== false) {
                                    $rp = explode('নিচের কোনটি সঠিক?', $rt);
                                    echo '<span class="roman-item q-content">'.$rn.'. '.format_question_content(trim($rp[0])).'</span>';
                                    $footer_txt = 'নিচের কোনটি সঠিক?';
                                } else {
                                    echo '<span class="roman-item q-content">'.$rn.'. '.format_question_content(trim($rt)).'</span>';
                                }
                            endfor;
                            ?>
                        </div>
                        <?php if($footer_txt): ?>
                        <div class="roman-footer"><?php echo $footer_txt; ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                        
                        <div class="options-grid">
                            <?php foreach(['A'=>'ক','B'=>'খ','C'=>'গ','D'=>'ঘ'] as $key=>$lbl): ?>
                            <div class="option-item">
                                <span class="option-lbl"><?php echo $lbl; ?></span>
                                <span class="q-content"><?php echo format_question_content((string)($q_options[$key] ?? '—')); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($show_answers): ?>
                        <?php
                        $correct_answer_raw = strtoupper(trim((string)($q['answer'] ?? '')));
                        $correct_answer_label = $answer_label_map[$correct_answer_raw] ?? $correct_answer_raw;
                        ?>
                        <div class="answer-badge">
                            <span>সঠিক উত্তর:</span>
                            <span><?php echo htmlspecialchars($correct_answer_label, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if($idx < count($ordered_questions)-1): ?>
                <div class="q-separator"></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
        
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
        
        <!-- Footer -->
        <div class="pdf-footer">
            <span><?php echo $footer_text; ?></span>
            <span>Generated: <?php echo date('d M Y, h:i A'); ?></span>
        </div>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();
if ($html === false) $html = '';
echo $html;
?>