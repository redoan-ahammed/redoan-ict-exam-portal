<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

error_reporting(0);
@ini_set('display_errors', '0');
@ini_set('default_charset', 'UTF-8');
while (ob_get_level() > 0) { ob_end_clean(); }
ob_start();

require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) { while(ob_get_level()>0)ob_end_clean(); http_response_code(403); echo '<!DOCTYPE html><html><body><p>Unauthorized</p></body></html>'; exit; }
require_once __DIR__ . '/../includes/pdf_branding.php';
$settings = read_json('settings') ?: [];

$exam_id = isset($_GET['exam_id']) ? trim($_GET['exam_id']) : '';
if (empty($exam_id)) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"></head><body><p style="font-family:sans-serif;padding:20px;color:red;">Exam ID প্রয়োজন।</p></body></html>';
    ob_end_flush(); exit;
}

$exams = read_json('exams') ?: [];
$found_exam = array_filter($exams, function($e) use ($exam_id) { return ($e['id'] ?? '') === $exam_id; });
$exam = !empty($found_exam) ? reset($found_exam) : null;
if (!$exam) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"></head><body><p style="font-family:sans-serif;padding:20px;color:red;">পরীক্ষা খুঁজে পাওয়া যায়নি।</p></body></html>';
    ob_end_flush(); exit;
}

$submissions = read_json('submissions') ?: [];
$exam_submissions = array_filter($submissions, function($s) use ($exam_id) { return ($s['exam_id'] ?? '') === $exam_id; });

// Sort by Marks
usort($exam_submissions, function($a, $b) { return ($b['obtained_marks'] ?? 0) <=> ($a['obtained_marks'] ?? 0); });

$template = isset($_GET['template']) ? $_GET['template'] : ($settings['batch_result_pdf_template'] ?? 'classic');
if (isset($_GET['template']) && $_GET['template'] !== ($settings['batch_result_pdf_template'] ?? '')) {
    $settings['batch_result_pdf_template'] = $_GET['template'];
    write_json('settings', $settings);
}
$font = isset($_GET['font']) ? $_GET['font'] : ($settings['pdf_font'] ?? 'Hind Siliguri');
if (isset($_GET['font']) && $_GET['font'] !== ($settings['pdf_font'] ?? '')) {
    $settings['pdf_font'] = $_GET['font'];
    write_json('settings', $settings);
}
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ব্যাচ রেজাল্ট - <?php echo $exam['title']; ?></title>
    <script src="//cdn.tailwindcss.com"></script>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@400;700&family=Noto+Sans+Bengali:wght@400;700&family=Mina:wght@400;700&family=Anek+Bangla:wght@400;700&display=swap" rel="stylesheet">
    <style>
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
            margin: 20px auto; 
            background: white; 
            padding: 20mm; 
            border: 1px solid #e2e8f0; 
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); 
            border-radius: 20px; 
            position: relative; 
            overflow: hidden; 
        }

        @media (max-width: 768px) {
            .print-container { padding: 10mm; margin: 10px; border-radius: 10px; }
            th, td { padding: 8px; font-size: 11px; }
        }
        table { width: 100%; border-collapse: collapse; margin-bottom: 40px; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0; }
        th { background: #1e293b; color: white; padding: 12px; font-size: 11px; text-transform: uppercase; font-weight: 900; letter-spacing: 1px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #f1f5f9; font-size: 14px; font-weight: 700; color: #1e293b; text-align: left; }
        .rank-badge { background: #f1f5f9; color: #64748b; padding: 4px 10px; border-radius: 8px; font-size: 12px; font-weight: 900; }
        .marks-val { color: #4f46e5; font-weight: 900; }

        /* ── Template: Bangladeshi School ── */
        .template-bd_school .print-container { border: none; box-shadow: none; font-family: 'Noto Serif Bengali', serif; border-radius: 0; }
        .template-bd_school table { border: 1px solid #000; border-radius: 0; }
        .template-bd_school th { background: transparent; color: #000; border: 1px solid #000; padding: 8px; font-weight: bold; text-transform: none; letter-spacing: normal; }
        .template-bd_school td { border: 1px solid #000; color: #000; font-weight: normal; padding: 8px; }
        .template-bd_school .rank-badge { background: transparent; border: none; color: #000; font-weight: normal; padding: 0; }
        .template-bd_school .marks-val { color: #000; font-weight: bold; }

        /* ── Template: Modern Minimal ── */
        .template-modern_minimal .print-container { border: 1px solid #eaeaea; box-shadow: none; border-radius: 4px; }
        .template-modern_minimal table { border: none; border-radius: 0; border-bottom: 2px solid #222; }
        .template-modern_minimal th { background: transparent; color: #222; border-bottom: 2px solid #222; font-weight: 600; }
        .template-modern_minimal td { border-bottom: 1px solid #eaeaea; color: #444; font-weight: normal; }
        .template-modern_minimal .rank-badge { background: #f5f5f5; color: #555; }

        /* ── Template: Coaching Center ── */
        .template-coaching_center .print-container { border: 2px solid #222; border-radius: 0; box-shadow: 6px 6px 0px rgba(0,0,0,0.1); }
        .template-coaching_center table { border: 2px solid #222; border-radius: 0; }
        .template-coaching_center th { background: #1e293b; color: #fff; border-bottom: 2px solid #222; border-right: 1px solid #475569; }
        .template-coaching_center td { border-bottom: 1px solid #e2e8f0; border-right: 1px dashed #cbd5e1; }
        .template-coaching_center .rank-badge { background: #1e293b; color: #fff; }
        .template-coaching_center .marks-val { color: #1e293b; font-weight: 900; }

        /* ── Template: Elegant Serif ── */
        .template-elegant_serif .print-container { font-family: 'Noto Serif Bengali', serif; border: 1px solid #e5e7eb; border-radius: 2px; }
        .template-elegant_serif table { border: 1px solid #374151; border-radius: 0; }
        .template-elegant_serif th { background: #f3f4f6; color: #111827; border-bottom: 2px solid #374151; font-weight: 700; letter-spacing: normal; }
        .template-elegant_serif td { border-bottom: 1px solid #e5e7eb; color: #374151; font-weight: normal; }

        /* ── Template: Dark Mode (For Digital Export) ── */
        .template-dark_mode body { background: #111827; }
        .template-dark_mode .print-container { background: #1f2937; border: 1px solid #374151; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .template-dark_mode table { border: 1px solid #374151; }
        .template-dark_mode th { background: #111827; color: #f9fafb; border-bottom: 2px solid #4b5563; }
        .template-dark_mode td { border-bottom: 1px solid #374151; color: #d1d5db; }
        .template-dark_mode .rank-badge { background: #374151; color: #f9fafb; }
        .template-dark_mode .marks-val { color: #818cf8; }
    </style>
</head>
<body class="template-<?php echo esc($template); ?> p-4 md:p-12">
    <form method="GET" action="" class="max-w-5xl mx-auto no-print mb-8" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <input type="hidden" name="exam_id" value="<?php echo htmlspecialchars((string)$exam_id, ENT_QUOTES, 'UTF-8'); ?>">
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
            🖨 ডাউনলোড / প্রিন্ট তালিকা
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
                link.download = 'batch_result.jpg';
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
        <?php echo get_pdf_branding_html('Batch Result Sheet'); ?>

        <table class="w-full border-collapse">
            <thead>
                <tr class="bg-slate-900 text-white text-xs uppercase tracking-widest">
                    <th class="p-4 text-left rounded-tl-xl">র‍্যাঙ্ক</th>
                    <th class="p-4 text-left">নাম</th>
                    <th class="p-4 text-left">রোল</th>
                    <th class="p-4 text-center">সঠিক</th>
                    <th class="p-4 text-center">ভুল</th>
                    <th class="p-4 text-center rounded-tr-xl">প্রাপ্ত নম্বর</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $rank = 1;
                foreach($exam_submissions as $sub): ?>
                <tr class="border-b border-slate-100 hover:bg-slate-50 transition-all">
                    <td class="p-4 font-black text-slate-400">#<?php echo $rank++; ?></td>
                    <td class="p-4 font-bold text-slate-800"><?php echo $sub['student_name']; ?></td>
                    <td class="p-4 text-slate-600 font-bold"><?php echo $sub['student_roll']; ?></td>
                    <td class="p-4 text-center text-emerald-600 font-bold"><?php echo $sub['correct_count']; ?></td>
                    <td class="p-4 text-center text-rose-600 font-bold"><?php echo $sub['wrong_count']; ?></td>
                    <td class="p-4 text-center font-black text-indigo-600"><?php echo number_format($sub['obtained_marks'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($exam_submissions)): ?>
                <tr>
                    <td colspan="6" class="p-10 text-center text-slate-400 font-bold uppercase tracking-widest">কোনো ফলাফল পাওয়া যায়নি</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php echo get_pdf_footer_html(); ?>
    </div>
</body>
</html>