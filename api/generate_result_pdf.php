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
    @error_log("PDF Error [$errno]: $errstr in $errfile:$errline");
    return true;
});
@ini_set('default_charset', 'UTF-8');
while (ob_get_level() > 0) { ob_end_clean(); }
ob_start();

set_time_limit(120);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/pdf_branding.php';
$settings = read_json('settings') ?: [];

while (ob_get_level() > 1) { ob_end_clean(); }

$id = isset($_GET['id']) ? trim($_GET['id']) : null;
$submissions = read_json('submissions') ?: [];
$s = array_filter($submissions, function($item) use ($id) { return ($item['id'] ?? '') === $id; });
$s = !empty($s) ? reset($s) : null;

if (!$s) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><title>Error</title></head><body><p style="font-family:sans-serif;padding:20px;color:red;">সাবমিশন খুঁজে পাওয়া যায়নি। (Submission not found)</p></body></html>';
    ob_end_flush(); exit;
}

$exams = read_json('exams') ?: [];
$exam = array_filter($exams, function($ex) use ($s) { return ($ex['id'] ?? '') === ($s['exam_id'] ?? ''); });
$exam = !empty($exam) ? reset($exam) : null;

$subjects = read_json('subjects') ?: [];
$sub = array_filter($subjects, function($sub) use ($exam) { return ($sub['id'] ?? '') === ($exam['subject_id'] ?? ''); });
$sub_name = !empty($sub) ? htmlspecialchars((string)(reset($sub)['name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') : 'N/A';

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
$template = isset($_GET['template']) ? $_GET['template'] : ($settings['result_pdf_template'] ?? 'classic');
if (isset($_GET['template']) && $_GET['template'] !== ($settings['result_pdf_template'] ?? '')) {
    $settings['result_pdf_template'] = $_GET['template'];
    write_json('settings', $settings);
}
$font = isset($_GET['font']) ? $_GET['font'] : ($settings['pdf_font'] ?? 'Hind Siliguri');
if (isset($_GET['font']) && $_GET['font'] !== ($settings['pdf_font'] ?? '')) {
    $settings['pdf_font'] = $_GET['font'];
    write_json('settings', $settings);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>Result - <?php echo $s['student_name']; ?></title>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@400;700&family=Noto+Sans+Bengali:wght@400;700&family=Mina:wght@400;700&family=Anek+Bangla:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Include padding/border in width so A4 max-width is not exceeded (prevents right-edge clipping). */
        .print-container, .print-container * { box-sizing: border-box; }
        body { 
            font-family: 'Hind Siliguri', sans-serif; 
            background: #f8fafc; 
            color: #1e293b;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: white; padding: 0 !important; margin: 0 !important; }
            .print-container { 
                width: 100%; 
                max-width: 100% !important;
                margin: 0 !important; 
                padding: 4mm 8mm 8mm !important; 
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                overflow: visible !important;
            }
            @page { margin: 4mm; size: A4; }
        }
        <?php echo get_pdf_branding_css(); ?>
        
        body, .print-container, .pdf-header, .pdf-footer, .q-text, .q-num, .option-item, .stimulus-box, .q-content, th, td, h1, h2, h3, h4, span, div, p {
            font-family: '<?php echo htmlspecialchars($font, ENT_QUOTES, "UTF-8"); ?>', 'Hind Siliguri', 'Noto Serif Bengali', sans-serif !important;
        }
        
        .print-container { 
            max-width: 210mm; 
            min-height: 297mm; 
            margin: 0 auto 30px; 
            background: white; 
            padding: 18mm 20mm; 
            border: 1px solid #e2e8f0; 
            box-shadow: 0 8px 30px rgba(0,0,0,.1); 
            border-radius: 16px; 
            position: relative; 
            overflow: visible;
        }
        .pdf-header {
            border-bottom: 3px solid #1e3a5f;
            padding-bottom: 14px; margin-bottom: 20px;
            display: flex; justify-content: space-between; align-items: flex-start;
            gap: 12px;
        }
        .pdf-header > div:first-child {
            flex: 1;
            min-width: 0;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }
        .pdf-header > div:last-child { flex-shrink: 0; }
        .pdf-header h1 { font-size: 22px; font-weight: 900; color: #1e3a5f; margin: 0 0 3px; text-transform: uppercase; }
        .pdf-header p { font-size: 11px; color: #475569; margin: 0; font-weight: 600; }
        .pdf-header-badge { background: #1e3a5f; color: white; font-size: 9px; font-weight: 900; letter-spacing: 1.5px; text-transform: uppercase; padding: 5px 12px; border-radius: 6px; }

        @media (max-width: 768px) {
            .print-container { padding: 10mm; margin: 10px; border-radius: 10px; }
            .student-info { grid-template-columns: 1fr; }
            .result-summary { grid-template-columns: 1fr 1fr; }
            .ans-grid { grid-template-columns: 1fr; margin-left: 0; }
        }
        .student-info { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 15px; margin-bottom: 30px; }
        .info-item { background: #f8fafc; padding: 12px 15px; border-radius: 12px; border: 1px solid #e2e8f0; min-width: 0; }
        .info-label { font-size: 9px; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; display: block; }
        .info-value { font-size: 14px; font-weight: 700; color: #1e293b; overflow-wrap: break-word; word-wrap: break-word; }
        .result-summary { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin-bottom: 35px; }
        .summary-card { text-align: center; padding: 12px; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; min-width: 0; overflow-wrap: break-word; }
        .score-value { font-size: 18px; font-weight: 900; margin-top: 2px; }
        .review-item { margin-bottom: 25px; page-break-inside: avoid; border-bottom: 1px solid #f1f5f9; padding-bottom: 20px; }
        .q-text { font-size: 15px; font-weight: 700; margin-bottom: 10px; display: flex; gap: 10px; color: #1e293b; line-height: 1.5; align-items: flex-start; }
        .q-text > span:last-child { flex: 1; min-width: 0; overflow-wrap: break-word; word-wrap: break-word; }
        .ans-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 10px; margin-left: 30px; }
        .ans-item { 
            font-size: 12px; 
            padding: 8px 12px; 
            border-radius: 10px; 
            font-weight: 700; 
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            min-width: 0;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }
        .ans-correct { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
        .ans-wrong { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .stimulus-box {
            background: #f1f5f9;
            border-left: 4px solid #1e293b;
            padding: 12px 15px;
            margin: 0 0 15px 30px;
            border-radius: 0 8px 8px 0;
            font-size: 13px;
            color: #0f172a;
            line-height: 1.6;
            border: 1px solid #e2e8f0;
            border-left-width: 4px;
            max-width: 100%;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        /* ── Template: Bangladeshi School ── */
        .template-bd_school .print-container { border: none; box-shadow: none; font-family: 'Noto Serif Bengali', serif; }
        .template-bd_school .pdf-header { flex-direction: column; align-items: center; text-align: center; border-bottom: 2px solid #000; margin-bottom: 15px; padding-bottom: 10px; }
        .template-bd_school .pdf-header h1 { color: #000; font-size: 24px; font-weight: bold; }
        .template-bd_school .pdf-header p { color: #000; font-size: 14px; font-weight: normal; }
        .template-bd_school .pdf-header-badge { display: none; }
        .template-bd_school .student-info { grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; border: 1px solid #000; padding: 10px; }
        .template-bd_school .info-item { background: transparent; border: none; padding: 0; display: flex; gap: 5px; align-items: baseline; }
        .template-bd_school .info-label { display: inline; color: #000; font-size: 14px; font-weight: normal; text-transform: none; letter-spacing: normal; }
        .template-bd_school .info-label::after { content: ":"; }
        .template-bd_school .info-value { display: inline; color: #000; font-size: 14px; font-weight: bold; }
        .template-bd_school .result-summary { grid-template-columns: repeat(5, 1fr); gap: 5px; border: 1px solid #000; padding: 10px; margin-bottom: 20px; }
        .template-bd_school .summary-card { background: transparent; border: none; padding: 0; }
        .template-bd_school .summary-card .info-label { color: #000; font-size: 12px; }
        .template-bd_school .score-value { color: #000 !important; font-size: 16px; font-weight: bold; }
        .template-bd_school .question-review { border-top: 2px solid #000; padding-top: 15px; }
        .template-bd_school .question-review > div:first-child { border-bottom: none; color: #000; font-size: 16px; margin-bottom: 10px; text-decoration: underline; }
        .template-bd_school .review-item { border-bottom: 1px dashed #ccc; padding-bottom: 15px; margin-bottom: 15px; }
        .template-bd_school .q-text { color: #000; font-weight: normal; }
        .template-bd_school .ans-item { background: transparent; border: 1px solid #ccc; color: #000; padding: 4px 8px; font-weight: normal; }
        .template-bd_school .ans-correct { border-color: #000; }
        .template-bd_school .ans-wrong { border-color: #000; }

        /* ── Template: Modern Minimal ── */
        .template-modern_minimal .print-container { border: 1px solid #eaeaea; box-shadow: none; font-family: 'Hind Siliguri', sans-serif; }
        .template-modern_minimal .pdf-header { border-bottom: 1px solid #eaeaea; padding-bottom: 20px; margin-bottom: 20px; align-items: center; justify-content: center; text-align: center; flex-direction: column; gap: 8px; }
        .template-modern_minimal .pdf-header h1 { color: #222; font-weight: 400; letter-spacing: 2px; }
        .template-modern_minimal .pdf-header-badge { display: none; }
        .template-modern_minimal .info-item { background: #fafafa; border: 1px solid #eaeaea; }
        .template-modern_minimal .info-label { color: #666; }
        .template-modern_minimal .summary-card { background: #fafafa; border: 1px solid #eaeaea; }
        .template-modern_minimal .ans-item { background: #fafafa; border: 1px solid #eaeaea; }

        /* ── Template: Coaching Center ── */
        .template-coaching_center .print-container { border: 2px solid #222; border-radius: 0; box-shadow: 6px 6px 0px rgba(0,0,0,0.1); padding: 15mm; }
        .template-coaching_center .pdf-header { background: #1e293b; color: #fff; padding: 20px; border-radius: 8px 8px 0 0; margin: -15mm -15mm 15px -15mm; flex-direction: column; align-items: center; text-align: center; border-bottom: 4px solid #f59e0b; }
        .template-coaching_center .pdf-header h1 { color: #fff; }
        .template-coaching_center .pdf-header p { color: #cbd5e1; }
        .template-coaching_center .pdf-header-badge { background: #f59e0b; color: #fff; border-radius: 4px; margin-top: 10px; }
        .template-coaching_center .info-item { background: #f8fafc; border: 1px dashed #1e293b; border-radius: 4px; }
        .template-coaching_center .summary-card { background: #f8fafc; border: 2px solid #1e293b; border-radius: 4px; }
        .template-coaching_center .score-value { color: #1e293b !important; }
        .template-coaching_center .question-review > div:first-child { color: #1e293b; border-bottom-style: dashed; }

        /* ── Template: Elegant Serif ── */
        .template-elegant_serif .print-container { font-family: 'Noto Serif Bengali', serif; border: 1px solid #e5e7eb; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .template-elegant_serif .pdf-header { border-bottom: 2px solid #374151; padding-bottom: 12px; margin-bottom: 15px; }
        .template-elegant_serif .pdf-header h1 { color: #111827; font-weight: 700; letter-spacing: normal; }
        .template-elegant_serif .pdf-header p { color: #4b5563; font-size: 12px; }
        .template-elegant_serif .pdf-header-badge { background: #374151; }
        .template-elegant_serif .info-item { background: transparent; border: 1px solid #e5e7eb; border-radius: 2px; }
        .template-elegant_serif .summary-card { background: transparent; border: 1px solid #e5e7eb; border-radius: 2px; }
        .template-elegant_serif .ans-item { border-radius: 2px; }

        /* ── Template: Dark Mode (For Digital Export) ── */
        .template-dark_mode body { background: #111827; }
        .template-dark_mode .print-container { background: #1f2937; border: 1px solid #374151; color: #e5e7eb; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .template-dark_mode .pdf-header { border-bottom-color: #374151; }
        .template-dark_mode .pdf-header h1 { color: #f9fafb; }
        .template-dark_mode .pdf-header p { color: #9ca3af; }
        .template-dark_mode .info-item { background: #111827; border-color: #374151; }
        .template-dark_mode .info-value { color: #f9fafb; }
        .template-dark_mode .summary-card { background: #111827; border-color: #374151; }
        .template-dark_mode .question-review > div:first-child { color: #e5e7eb; border-bottom-color: #374151; }
        .template-dark_mode .q-text { color: #d1d5db; }
        .template-dark_mode .ans-item { background: #111827; border-color: #374151; color: #d1d5db; }
        .template-dark_mode .ans-correct { background: #064e3b; color: #34d399; border-color: #065f46; }
        .template-dark_mode .ans-wrong { background: #7f1d1d; color: #f87171; border-color: #991b1b; }
        .template-dark_mode .stimulus-box { background: #111827; border-color: #374151; color: #d1d5db; border-left-color: #4f46e5; }
        .template-dark_mode .review-item { border-bottom-color: #374151; }
    </style>
</head>
<body class="template-<?php echo htmlspecialchars($template, ENT_QUOTES, 'UTF-8'); ?> p-4 md:p-12">
    <form method="GET" action="" class="max-w-5xl mx-auto no-print mb-8" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8'); ?>">
        <select name="template" onchange="this.form.submit()" style="padding:12px 15px; border:1px solid #e2e8f0; border-radius:12px; font-size:14px; font-weight:700; color:#1e293b; outline:none; cursor:pointer;">
            <option value="classic" <?php echo $template==='classic'?'selected':''; ?>>Classic টেমপ্লেট</option>
            <option value="bd_school" <?php echo $template==='bd_school'?'selected':''; ?>>বাংলাদেশি স্কুল টেমপ্লেট</option>
            <option value="modern_minimal" <?php echo $template==='modern_minimal'?'selected':''; ?>>Modern Minimal টেমপ্লেট</option>
            <option value="coaching_center" <?php echo $template==='coaching_center'?'selected':''; ?>>কোচিং সেন্টার টেমপ্লেট</option>
            <option value="elegant_serif" <?php echo $template==='elegant_serif'?'selected':''; ?>>Elegant Serif টেমপ্লেট</option>
            <option value="dark_mode" <?php echo $template==='dark_mode'?'selected':''; ?>>Dark Mode (ডিজিটাল)</option>
        </select>
        <select name="font" onchange="this.form.submit()" style="padding:12px 15px; border:1px solid #e2e8f0; border-radius:12px; font-size:14px; font-weight:700; color:#1e293b; outline:none; cursor:pointer;">
            <option value="Hind Siliguri" <?php echo $font==='Hind Siliguri'?'selected':''; ?>>Hind Siliguri (ডিফল্ট)</option>
            <option value="Noto Serif Bengali" <?php echo $font==='Noto Serif Bengali'?'selected':''; ?>>Noto Serif Bengali</option>
            <option value="Noto Sans Bengali" <?php echo $font==='Noto Sans Bengali'?'selected':''; ?>>Noto Sans Bengali</option>
            <option value="Mina" <?php echo $font==='Mina'?'selected':''; ?>>Mina</option>
            <option value="Anek Bangla" <?php echo $font==='Anek Bangla'?'selected':''; ?>>Anek Bangla</option>
        </select>
        <button id="btn-export-img" type="button" onclick="exportImage()" style="background: #059669; color: white; padding: 12px 30px; border-radius: 12px; font-weight: 900; border: none; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
            🖼 এক্সপোর্ট ইমেজ (JPG)
        </button>
        <button type="button" onclick="handlePrint()" style="background: #1e293b; color: white; padding: 12px 30px; border-radius: 12px; font-weight: 900; border: none; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
            🖨 ডাউনলোড / প্রিন্ট রেজাল্ট
        </button>
    </form>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script>
        function handlePrint() {
            setTimeout(() => {
                window.print();
            }, 500);
        }
        function exportImage() {
            const el = document.querySelector('.print-container');
            const btn = document.getElementById('btn-export-img');
            const oldText = btn.innerHTML;
            btn.innerHTML = '⏳ Exporting...';
            btn.disabled = true;
            
            html2canvas(el, { scale: 2, useCORS: true }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'result_sheet.jpg';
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

    <div class="print-container">
        <?php echo get_pdf_branding_html('Result Sheet'); ?>
        
        <div class="student-info">
            <div class="info-item">
                <span class="info-label">Student Name</span>
                <span class="info-value"><?php echo $s['student_name']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Exam Title</span>
                <span class="info-value"><?php echo $exam['title'] ?? 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">ID Number</span>
                <span class="info-value"><?php echo htmlspecialchars($s['student_roll'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Subject</span>
                <span class="info-value"><?php echo $sub_name; ?></span>
            </div>
        </div>

        <div class="result-summary">
            <div class="summary-card">
                <div class="info-label">Total Q</div>
                <div class="score-value"><?php echo $s['total_questions']; ?></div>
            </div>
            <div class="summary-card">
                <div class="info-label">Correct</div>
                <div class="score-value" style="color: #10b981;"><?php echo $s['correct_count']; ?></div>
            </div>
            <div class="summary-card">
                <div class="info-label">Wrong</div>
                <div class="score-value" style="color: #ef4444;"><?php echo $s['wrong_count']; ?></div>
            </div>
            <div class="summary-card">
                <div class="info-label">Obtained</div>
                <div class="score-value" style="color: #4f46e5;"><?php echo number_format($s['obtained_marks'], 2); ?></div>
            </div>
            <div class="summary-card">
                <div class="info-label">Rate</div>
                <div class="score-value">
                    <?php echo number_format(($s['obtained_marks'] / max(1, $s['total_questions'])) * 100, 1); ?>%
                </div>
            </div>
        </div>

        <div class="question-review">
            <div style="font-size: 14px; font-weight: 900; border-bottom: 2px solid #1e293b; padding-bottom: 10px; margin-bottom: 20px;">QUESTION REVIEW</div>
            <?php 
            $exam_sub_id = $exam['subject_id'] ?? null;
            $all_questions = [];
            
            if ($exam_sub_id) {
                $all_questions = read_questions($exam_sub_id);
            } else {
                $subjects_list = read_json('subjects');
                foreach($subjects_list as $sub_item) {
                    $all_questions = array_merge($all_questions, read_questions($sub_item['id']));
                }
            }

            foreach($s['details'] as $idx => $d): 
                $q_id_to_find = $d['question_id'];
                $q_data = null;
                foreach($all_questions as $item_q) {
                    if($item_q['id'] == $q_id_to_find) {
                        $q_data = $item_q;
                        break;
                    }
                }
                if(!$q_data) continue;
                $option_map = [];
                foreach (['A', 'B', 'C', 'D'] as $ok) {
                    if (!empty($q_data['options'][$ok])) {
                        $option_map[$ok] = (string)$q_data['options'][$ok];
                    } elseif (!empty($q_data['options'][strtolower($ok)])) {
                        $option_map[$ok] = (string)$q_data['options'][strtolower($ok)];
                    } elseif (!empty($q_data[strtolower($ok)])) {
                        $option_map[$ok] = (string)$q_data[strtolower($ok)];
                    }
                }
                $student_key = strtoupper(trim((string)($d['student_answer'] ?? '')));
                $correct_key = strtoupper(trim((string)($q_data['answer'] ?? ($d['correct_answer'] ?? ''))));
                $student_text = $option_map[$student_key] ?? '';
                $correct_text = $option_map[$correct_key] ?? '';
            ?>
            <div class="review-item">
                <div class="q-text">
                    <span style="color: #94a3b8;"><?php echo $idx + 1; ?>.</span>
                    <span><?php echo format_question_content($q_data['question']); ?></span>
                </div>
                <?php if(!empty($q_data['stimulus'])): ?>
                <div class="stimulus-box">
                    <?php echo format_question_content($q_data['stimulus']); ?>
                </div>
                <?php endif; ?>
                <div class="ans-grid">
                    <div class="ans-item <?php echo $d['status'] == 'correct' ? 'ans-correct' : 'ans-wrong'; ?>">
                        Your Answer: <?php echo $student_key ?: 'N/A'; ?><?php echo $student_text !== '' ? ' (' . strip_tags(format_question_content($student_text)) . ')' : ''; ?>
                    </div>
                    <div class="ans-item ans-correct">
                        Correct Answer: <?php echo $correct_key ?: 'N/A'; ?><?php echo $correct_text !== '' ? ' (' . strip_tags(format_question_content($correct_text)) . ')' : ''; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php echo get_pdf_footer_html(); ?>
    </div>

    <div class="no-print" style="position: fixed; bottom: 20px; right: 20px;">
        <button onclick="window.print()" style="background: #4f46e5; color: white; padding: 12px 25px; border: none; border-radius: 12px; font-weight: 900; cursor: pointer;">PRINT RESULT</button>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();
if ($html === false) $html = '';
echo $html;
?>