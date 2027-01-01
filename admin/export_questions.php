<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../templates/admin_header.php';
require_once __DIR__ . '/../includes/pdf_branding.php';
require_admin();

$settings = read_json('settings') ?: [];
$font = isset($_GET['font']) ? $_GET['font'] : ($settings['pdf_font'] ?? 'Hind Siliguri');
if (isset($_GET['font']) && $_GET['font'] !== ($settings['pdf_font'] ?? '')) {
    $settings['pdf_font'] = $_GET['font'];
    write_json('settings', $settings);
}

$subjects = read_json('subjects');
$chapters = read_json('chapters');
$exams = read_json('exams');

$exported_questions = [];
$title = "প্রশ্নপত্র";
$show_answers = isset($_POST['show_answers']) || isset($_GET['show_answers']);

if (isset($_POST['export_action']) || isset($_GET['export_action']) || isset($_GET['format'])) {
    $type = $_POST['export_type'] ?? $_GET['export_type'] ?? '';
    
    if ($type === 'exam') {
        $ex_id = $_POST['exam_id'] ?? $_GET['exam_id'];
        $found = array_filter($exams, function($ex) use ($ex_id) { return $ex['id'] == $ex_id; });
        $exam = reset($found);
        if ($exam) {
            $all_questions = read_questions($exam['subject_id']);
            $exported_questions = array_filter($all_questions, function($q) use ($exam) { return in_array($q['id'], $exam['questions']); });
            $title = $exam['title'];
        }
    } elseif ($type === 'chapter') {
        $ch_id = $_POST['chapter_id'] ?? $_GET['chapter_id'];
        $found = array_filter($chapters, function($ch) use ($ch_id) { return $ch['id'] == $ch_id; });
        $chapter = reset($found);
        if ($chapter) {
            $all_questions = read_questions($chapter['subject_id']);
            $exported_questions = array_filter($all_questions, function($q) use ($ch_id) { return $q['chapter_id'] == $ch_id; });
            $title = $chapter['name'];
        }
    } elseif ($type === 'subject') {
        $sub_id = $_POST['subject_id'] ?? $_GET['subject_id'];
        $found = array_filter($subjects, function($s) use ($sub_id) { return $s['id'] == $sub_id; });
        $subject = reset($found);
        if ($subject) {
            $exported_questions = read_questions($sub_id);
            $title = $subject['name'] . " - সকল প্রশ্ন";
        }
    } else {
        // Full Question Bank Export (JSON)
        if (isset($_GET['format']) && $_GET['format'] === 'json') {
            $full_bank = [];
            foreach($subjects as $s) {
                $full_bank[$s['name']] = read_questions($s['id']);
            }
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="full_question_bank.json"');
            echo json_encode($full_bank, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit();
        }
    }

    if (isset($_POST['randomize']) || isset($_GET['randomize'])) {
        shuffle($exported_questions);
    }
}
?>

<div class="space-y-8 no-print">
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-end gap-4">
        <div class="min-w-0">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-800">অ্যাডভান্সড প্রশ্ন এক্সপোর্ট</h2>
            <p class="text-slate-500 text-sm sm:text-base">প্রফেশনাল পিডিএফ বা প্রিন্ট কপি তৈরি করুন</p>
        </div>
        <a href="<?php echo esc(url_for('/admin/questions.php')); ?>" class="bg-slate-800 text-white px-6 py-3 rounded-2xl font-semibold hover:bg-slate-900 transition-all flex items-center justify-center w-full sm:w-auto shrink-0">
            <i data-lucide="arrow-left" class="w-5 h-5 mr-2"></i>
            ফিরে যান
        </a>
    </div>

    <!-- Export Form -->
    <div class="bg-white p-5 sm:p-8 md:p-10 rounded-2xl sm:rounded-[2.5rem] shadow-xl border border-slate-100">
        <form action="<?php echo esc(url_for('/admin/export_questions.php')); ?>" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-8 items-end">
            <input type="hidden" name="export_action" value="1">
            
            <div class="space-y-4">
                <label class="block text-sm font-bold text-slate-700">এক্সপোর্ট টাইপ</label>
                <select name="export_type" id="export_type" class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 transition-all font-medium">
                    <option value="exam">পরীক্ষা অনুযায়ী (Exam Wise)</option>
                    <option value="chapter">অধ্যায় অনুযায়ী (Chapter Wise)</option>
                    <option value="subject">বিষয় অনুযায়ী (Subject Wise)</option>
                </select>
            </div>

            <div class="space-y-4" id="selector_container">
                <label id="selector_label" class="block text-sm font-bold text-slate-700">সিলেক্ট করুন</label>
                <select name="exam_id" id="exam_selector" class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 transition-all font-medium">
                    <?php foreach($exams as $ex): ?>
                    <option value="<?php echo $ex['id']; ?>"><?php echo $ex['title']; ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="chapter_id" id="chapter_selector" class="hidden w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 transition-all font-medium">
                    <?php $sub_names = []; foreach (($subjects ?? []) as $sn) $sub_names[$sn['id'] ?? ''] = $sn['name'] ?? ''; foreach($chapters as $ch): ?>
                    <option value="<?php echo $ch['id']; ?>"><?php echo htmlspecialchars(($sub_names[$ch['subject_id'] ?? ''] ?? '') . ' - ' . ($ch['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="subject_id" id="subject_selector" class="hidden w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 transition-all font-medium">
                    <?php foreach($subjects as $s): ?>
                    <option value="<?php echo $s['id']; ?>"><?php echo $s['name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-center space-x-6 h-14">
                <label class="flex items-center space-x-2 cursor-pointer group">
                    <input type="checkbox" name="show_answers" class="w-5 h-5 rounded-lg text-indigo-600 focus:ring-indigo-500 border-slate-300">
                    <span class="text-sm font-bold text-slate-600 group-hover:text-indigo-600 transition-colors">সঠিক উত্তরসহ</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer group">
                    <input type="checkbox" name="randomize" class="w-5 h-5 rounded-lg text-indigo-600 focus:ring-indigo-500 border-slate-300">
                    <span class="text-sm font-bold text-slate-600 group-hover:text-indigo-600 transition-colors">এলোমেলো (Shuffle)</span>
                </label>
            </div>

            <div class="md:col-span-3">
                 <button type="submit" class="w-full py-5 bg-indigo-600 text-white rounded-2xl font-black text-lg shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all flex items-center justify-center">
                    <i data-lucide="file-check" class="w-6 h-6 mr-2"></i>
                    প্রিভিউ ও প্রিন্ট করুন
                </button>
            </div>
        </form>
    </div>
</div>

<?php if(!empty($exported_questions)):
    $mcq_bn_option = static function ($key) {
        $k = strtoupper(trim((string) $key));
        $map = ['A' => 'ক.', 'B' => 'খ.', 'C' => 'গ.', 'D' => 'ঘ.'];
        return $map[$k] ?? (string) $key;
    };
    $bn_map_export = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];
    $to_bn_num_export = static function ($n) use ($bn_map_export) {
        return strtr((string) $n, $bn_map_export);
    };
    $build_stim_header_export = static function (array $serials) use ($to_bn_num_export) {
        if (empty($serials)) {
            return '';
        }
        if (count($serials) === 1) {
            return 'নিচের উদ্দীপকটি পড়ো এবং ' . $to_bn_num_export($serials[0]) . ' নং প্রশ্নের উত্তর দাও:';
        }
        sort($serials);
        $is_seq = true;
        for ($i = 1; $i < count($serials); $i++) {
            if ($serials[$i] !== $serials[$i - 1] + 1) {
                $is_seq = false;
                break;
            }
        }
        if ($is_seq) {
            return 'নিচের উদ্দীপকটি পড়ো এবং ' . $to_bn_num_export($serials[0]) . '-' . $to_bn_num_export(end($serials)) . ' নং প্রশ্নের উত্তর দাও:';
        }
        $bn = array_map($to_bn_num_export, $serials);
        $last = array_pop($bn);

        return 'নিচের উদ্দীপকটি পড়ো এবং ' . implode(', ', $bn) . ' ও ' . $last . ' নং প্রশ্নের উত্তর দাও:';
    };
    $stimulus_serials_export = [];
    foreach ($exported_questions as $pi => $pq) {
        $st = trim((string) ($pq['stimulus'] ?? ''));
        if ($st !== '') {
            $stimulus_serials_export[$st][] = $pi + 1;
        }
    }
    $export_stim_rendered = [];
?>
<link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@400;700&family=Noto+Sans+Bengali:wght@400;700&family=Mina:wght@400;700&family=Anek+Bangla:wght@400;700&display=swap" rel="stylesheet">
<style>
#printArea.question-export-preview, #printArea.question-export-preview * {
    font-family: '<?php echo htmlspecialchars($font, ENT_QUOTES, "UTF-8"); ?>', 'Hind Siliguri', 'Noto Serif Bengali', sans-serif !important;
}
<?php echo get_pdf_branding_css(); ?>
/* Branding CSS must live in <style>; body is dark admin theme — force readable ink on white preview */
#printArea.question-export-preview {
    color: #0f172a;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}
#printArea.question-export-preview .pdf-header {
    border-bottom-color: #4338ca;
}
#printArea.question-export-preview .pdf-header h1 {
    color: #312e81;
}
#printArea.question-export-preview .pdf-header p {
    color: #475569 !important;
}
#printArea.question-export-preview .pdf-footer {
    color: #64748b !important;
    border-top-color: #e2e8f0;
}
#printArea.question-export-preview .q-export-question-title {
    color: #0f172a;
}
#printArea.question-export-preview .q-export-option-label {
    color: #3730a3;
    font-weight: 800;
}
#printArea.question-export-preview .q-export-option-body {
    color: #1e293b;
    font-weight: 600;
}
#printArea.question-export-preview .q-export-answer-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
    padding: 0.35rem 0.75rem;
    border-radius: 0.5rem;
    font-size: 11px;
    font-weight: 800;
    font-style: normal;
    text-transform: none;
    letter-spacing: 0.02em;
}
#printArea.question-export-preview .q-export-stimulus-head {
    font-size: 10px;
    font-weight: 800;
    color: #4f46e5;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
}
#printArea.question-export-preview .q-export-stimulus-box {
    background: #f8fafc;
    border-left: 4px solid #818cf8;
    padding: 1rem 1.25rem;
    border-radius: 0 0.75rem 0.75rem 0;
    font-size: 0.875rem;
    color: #334155;
    font-weight: 600;
    line-height: 1.65;
    margin-bottom: 1rem;
}
#printArea.question-export-preview .q-export-roman-box {
    background: #eef2ff;
    border: 1px solid #c7d2fe;
    border-radius: 0.75rem;
    padding: 0.75rem 1rem;
    margin: 0 0 1rem 0;
}
#printArea.question-export-preview .q-export-roman-line {
    font-size: 0.875rem;
    color: #334155;
    font-weight: 600;
    line-height: 1.65;
}
#printArea.question-export-preview .q-export-roman-line + .q-export-roman-line {
    margin-top: 0.35rem;
}
@media print {
    #printArea.question-export-preview {
        background: #fff !important;
        color: #0f172a !important;
    }
}
/* ── Rich question content ── */
#printArea .q-content table { border-collapse: collapse; width: 100%; margin: 0.4rem 0; font-size: 0.85rem; }
#printArea .q-content th, #printArea .q-content td { border: 1px solid #94a3b8; padding: 0.35rem 0.6rem; text-align: left; }
#printArea .q-content th { background: #e0e7ff; font-weight: 700; color: #3730a3; }
#printArea .q-content tr:nth-child(even) td { background: #f8fafc; }
#printArea .q-content ul { list-style: disc; padding-left: 1.3rem; margin: 0.2rem 0; }
#printArea .q-content ol { list-style: decimal; padding-left: 1.3rem; margin: 0.2rem 0; }
#printArea .q-content li { margin-bottom: 0.1rem; }
#printArea .q-content pre, #printArea .q-content code { font-family: monospace; background: #f1f5f9; border-radius: 3px; padding: 0.1rem 0.3rem; font-size: 0.8rem; white-space: pre-wrap; }
#printArea .q-content pre { display: block; padding: 0.4rem 0.6rem; margin: 0.3rem 0; }
#printArea .q-content blockquote { border-left: 3px solid #6366f1; padding-left: 0.65rem; color: #475569; margin: 0.3rem 0; font-style: italic; }
#printArea .q-content p { margin-bottom: 0.3rem; }
</style>
<form method="GET" action="" class="max-w-5xl mx-auto no-print mt-12 mb-4 flex justify-between items-center bg-slate-800 p-4 rounded-2xl border border-slate-700">
    <?php
    foreach ($_GET as $k => $v) {
        if ($k !== 'font' && !is_array($v)) {
            echo '<input type="hidden" name="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($v, ENT_QUOTES, 'UTF-8') . '">';
        }
    }
    ?>
    <span class="text-sm font-bold text-white">পিডিএফ সেটিংস ও প্রিন্ট প্রিভিউ</span>
    <select name="font" onchange="this.form.submit()" style="padding:10px 14px; border:1px solid #4b5563; border-radius:12px; font-size:12px; font-weight:700; color:#f3f4f6; outline:none; cursor:pointer; background:#1f2937;">
        <option value="Hind Siliguri" <?php echo $font==='Hind Siliguri'?'selected':''; ?>>Hind Siliguri (ডিফল্ট)</option>
        <option value="Noto Serif Bengali" <?php echo $font==='Noto Serif Bengali'?'selected':''; ?>>Noto Serif Bengali</option>
        <option value="Noto Sans Bengali" <?php echo $font==='Noto Sans Bengali'?'selected':''; ?>>Noto Sans Bengali</option>
        <option value="Mina" <?php echo $font==='Mina'?'selected':''; ?>>Mina</option>
        <option value="Anek Bangla" <?php echo $font==='Anek Bangla'?'selected':''; ?>>Anek Bangla</option>
    </select>
</form>
<div class="mt-12 bg-white p-12 md:p-20 shadow-2xl rounded-[3rem] border border-slate-100 max-w-5xl mx-auto print:shadow-none print:border-none print:p-0 print:m-0 print-container question-export-preview" id="printArea">
    <?php echo get_pdf_branding_html('Question Paper'); ?>

    <div class="space-y-8">
        <?php foreach($exported_questions as $idx => $q):
            $option_keys = ['a', 'b', 'c', 'd'];
            $opts = [];
            foreach ($option_keys as $k) {
                if (!empty($q[$k])) {
                    $opts[$k] = $q[$k];
                }
            }
            if (empty($opts) && !empty($q['options']) && is_array($q['options'])) {
                foreach ($q['options'] as $ok => $ov) {
                    $lk = strtolower((string) $ok);
                    if (in_array($lk, $option_keys, true) && $ov !== '' && $ov !== null) {
                        $opts[$lk] = $ov;
                    }
                }
            }
            $oa = $opts['a'] ?? '';
            $ob = $opts['b'] ?? '';
            $oc = $opts['c'] ?? '';
            $od = $opts['d'] ?? '';

            $q_type = $q['type'] ?? 'normal';
            $question_main = (string) ($q['question'] ?? '');
            $roman_statements = [];
            $has_inline_roman = (bool) preg_match('/(?:^|\s)i\.\s+.+?\s+ii\.\s/ui', $question_main);
            $has_line_start_roman = (bool) preg_match('/^\s*(i{1,3}|iv|v|vi{0,3})\.\s+/mi', $question_main);
            $has_roman_lines = $has_inline_roman || $has_line_start_roman;
            if ($q_type === 'roman' || $has_roman_lines) {
                $question_main = preg_replace('/\s+(i{1,3}|iv|v|vi{0,3})\.\s+/ui', "\n$1. ", $question_main);
                $lines = preg_split('/\r?\n/', $question_main);
                $main_parts = [];
                foreach ($lines as $line) {
                    if (preg_match('/^\s*(i{1,3}|iv|v|vi{0,3})\.\s*/ui', $line)) {
                        $roman_statements[] = trim($line);
                    } else {
                        $main_parts[] = $line;
                    }
                }
                $question_main = implode("\n", $main_parts);
            }

            $stim = trim((string) ($q['stimulus'] ?? ''));
            $show_stim_block = false;
            $passage_header = '';
            if ($stim !== '' && empty($export_stim_rendered[$stim])) {
                $show_stim_block = true;
                $export_stim_rendered[$stim] = true;
                $serials_for_stim = $stimulus_serials_export[$stim] ?? [$idx + 1];
                $passage_header = $build_stim_header_export($serials_for_stim);
            }
        ?>
        <div class="space-y-4 break-inside-avoid">
            <?php if ($show_stim_block && $stim !== ''): ?>
            <div class="mb-2">
                <?php if ($passage_header !== ''): ?>
                <div class="q-export-stimulus-head"><?php echo htmlspecialchars($passage_header, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <div class="q-export-stimulus-box q-content"><?php echo format_question_content($stim); ?></div>
            </div>
            <?php endif; ?>

            <div class="font-bold text-lg q-export-question-title q-content leading-relaxed">
                <span class="mr-2">#<?php echo $idx + 1; ?>.</span>
                <?php echo format_question_content(trim($question_main)); ?>
            </div>
            <?php if (!empty($roman_statements)): ?>
            <div class="q-export-roman-box">
                <?php foreach ($roman_statements as $rs): ?>
                <div class="q-export-roman-line q-content"><?php echo format_question_content($rs); ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div class="grid grid-cols-2 gap-4 pl-8">
                <div class="text-sm q-export-option-body q-content"><span class="q-export-option-label mr-2">ক.</span> <?php echo format_question_content($oa); ?></div>
                <div class="text-sm q-export-option-body q-content"><span class="q-export-option-label mr-2">খ.</span> <?php echo format_question_content($ob); ?></div>
                <div class="text-sm q-export-option-body q-content"><span class="q-export-option-label mr-2">গ.</span> <?php echo format_question_content($oc); ?></div>
                <div class="text-sm q-export-option-body q-content"><span class="q-export-option-label mr-2">ঘ.</span> <?php echo format_question_content($od); ?></div>
            </div>
            <?php if ($show_answers):
                $ans_bn = $mcq_bn_option($q['answer'] ?? '');
            ?>
            <div class="pl-8 pt-2">
                <span class="q-export-answer-pill">
                    <span aria-hidden="true">✓</span>
                    সঠিক উত্তর: <?php echo htmlspecialchars($ans_bn, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="mt-10">
        <?php echo get_pdf_footer_html(); ?>
    </div>
</div>

<div class="fixed bottom-10 right-10 no-print flex flex-col space-y-4">
    <button onclick="window.print()" class="w-16 h-16 bg-indigo-600 text-white rounded-2xl shadow-2xl flex items-center justify-center hover:scale-110 active:scale-95 transition-all">
        <i data-lucide="printer" class="w-8 h-8"></i>
    </button>
</div>
<?php endif; ?>

<script>
    function updateSelectorVisibility(val) {
        const exam = document.getElementById('exam_selector');
        const chapter = document.getElementById('chapter_selector');
        const subject = document.getElementById('subject_selector');
        const label = document.getElementById('selector_label');

        // Hide all and disable so they don't submit unwanted values
        exam.classList.add('hidden');
        chapter.classList.add('hidden');
        subject.classList.add('hidden');
        exam.disabled = true;
        chapter.disabled = true;
        subject.disabled = true;

        if (val === 'exam') {
            exam.classList.remove('hidden');
            exam.disabled = false;
            label.textContent = 'পরীক্ষা সিলেক্ট করুন';
        } else if (val === 'chapter') {
            chapter.classList.remove('hidden');
            chapter.disabled = false;
            label.textContent = 'অধ্যায় সিলেক্ট করুন';
        } else {
            subject.classList.remove('hidden');
            subject.disabled = false;
            label.textContent = 'বিষয় সিলেক্ট করুন';
        }
    }

    const typeSelector = document.getElementById('export_type');

    // Apply on page load to match current selected value
    updateSelectorVisibility(typeSelector.value);

    typeSelector.addEventListener('change', function() {
        updateSelectorVisibility(this.value);
    });
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>