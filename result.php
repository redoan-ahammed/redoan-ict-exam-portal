<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . '/includes/functions.php';
$settings = read_json('settings') ?: [];

// Must come from session (set by submit_exam.php)
if (empty($_SESSION['instant_result'])) {
    redirect('/');
}

$r = $_SESSION['instant_result'];
unset($_SESSION['instant_result']); // consume once

$student_name    = htmlspecialchars($r['student_name']    ?? 'শিক্ষার্থী', ENT_QUOTES, 'UTF-8');
$exam_title      = htmlspecialchars($r['exam_title']      ?? 'পরীক্ষা',   ENT_QUOTES, 'UTF-8');
$total_questions = intval($r['total_questions'] ?? 0);
$correct_count   = intval($r['correct_count']   ?? 0);
$wrong_count     = intval($r['wrong_count']     ?? 0);
$skip_count      = intval($r['skip_count']      ?? 0);
$obtained_marks  = floatval($r['obtained_marks'] ?? 0);
$time_taken      = intval($r['time_taken']      ?? 0);
$negative_mark   = floatval($r['negative_mark'] ?? 0.25);
$institute       = htmlspecialchars($settings['institute_name'] ?? 'MCQ EMS', ENT_QUOTES, 'UTF-8');

$pct = $total_questions > 0 ? round(($correct_count / $total_questions) * 100) : 0;
$time_min = floor($time_taken / 60);
$time_sec = $time_taken % 60;
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <script>
        // Prevent ProFreeHost ad injection from breaking fetch/JS
        (function() {
            try {
                var f = window.fetch;
                Object.defineProperty(window, 'fetch', {
                    get: function() { return f; },
                    set: function(v) { f = v; },
                    configurable: true,
                    enumerable: true
                });
            } catch (e) {}
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <meta name="robots" content="noindex, nofollow">
    <?php render_favicon(); ?>
    <title>ফলাফল | <?php echo $institute; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="//cdn.tailwindcss.com"></script>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; background-color: #f0f4f8; }
        /* ── Rich content: table, list, code ── */
        .q-content table { border-collapse: collapse; width: 100%; margin: 0.5rem 0; font-size: 0.875rem; }
        .q-content th, .q-content td { border: 1px solid #cbd5e1; padding: 0.4rem 0.65rem; text-align: left; }
        .q-content th { background: #e0e7ff; font-weight: 700; color: #3730a3; }
        .q-content tr:nth-child(even) td { background: #f8fafc; }
        .q-content ul { list-style: disc; padding-left: 1.4rem; margin: 0.25rem 0; }
        .q-content ol { list-style: decimal; padding-left: 1.4rem; margin: 0.25rem 0; }
        .q-content li { margin-bottom: 0.15rem; }
        .q-content pre, .q-content code { font-family: monospace; background: #f1f5f9; border-radius: 4px; padding: 0.15rem 0.4rem; font-size: 0.8rem; white-space: pre-wrap; word-break: break-all; }
        .q-content pre { display: block; padding: 0.5rem 0.75rem; margin: 0.35rem 0; }
        .q-content blockquote { border-left: 3px solid #6366f1; padding-left: 0.75rem; color: #475569; margin: 0.35rem 0; font-style: italic; }
        .q-content p { margin-bottom: 0.35rem; }
        .q-content h1,.q-content h2,.q-content h3,.q-content h4 { font-weight: 700; margin: 0.4rem 0 0.2rem; }
        .q-content figure { margin: 0.5rem 0; }
        .q-content figcaption { font-size: 0.8rem; color: #64748b; text-align: center; }
        @keyframes score-in { 0%{transform:scale(0);opacity:0} 80%{transform:scale(1.05)} 100%{transform:scale(1);opacity:1} }
        .score-anim { animation: score-in 0.7s ease 0.3s both; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 flex flex-col items-center justify-start py-10 px-4">

    <!-- Header -->
    <div class="w-full max-w-2xl mb-8 text-center">
        <div class="inline-block py-2 px-4 bg-indigo-50 text-indigo-600 rounded-full text-xs font-bold tracking-widest uppercase mb-4">
            পরীক্ষার ফলাফল
        </div>
        <h1 class="text-2xl font-black text-slate-800"><?php echo $exam_title; ?></h1>
        <p class="text-slate-500 font-medium mt-1"><?php echo $student_name; ?></p>
    </div>

    <!-- Score Card -->
    <div class="w-full max-w-2xl bg-white rounded-3xl shadow-xl p-8 mb-6">
        <!-- Circular Score -->
        <div class="flex flex-col items-center mb-8">
            <div class="score-anim relative w-40 h-40">
                <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                    <circle cx="50" cy="50" r="42" fill="none" stroke="#e2e8f0" stroke-width="8"/>
                    <circle cx="50" cy="50" r="42" fill="none"
                        stroke="<?php echo $pct >= 70 ? '#16a34a' : ($pct >= 40 ? '#d97706' : '#dc2626'); ?>"
                        stroke-width="8"
                        stroke-dasharray="<?php echo round(2 * 3.14159 * 42 * $pct / 100, 1); ?> <?php echo round(2 * 3.14159 * 42, 1); ?>"
                        stroke-linecap="round"/>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center rotate-0">
                    <span class="text-3xl font-black text-slate-800"><?php echo $pct; ?>%</span>
                    <span class="text-xs font-bold text-slate-400">স্কোর</span>
                </div>
            </div>
            <div class="mt-4 text-center">
                <div class="text-4xl font-black <?php echo $pct >= 70 ? 'text-emerald-600' : ($pct >= 40 ? 'text-amber-600' : 'text-rose-600'); ?>">
                    <?php echo number_format($obtained_marks, 2); ?>
                </div>
                <div class="text-slate-400 text-sm font-medium">মোট <?php echo $total_questions; ?> নম্বরের মধ্যে</div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-emerald-50 rounded-2xl p-4 text-center border border-emerald-100">
                <div class="text-2xl font-black text-emerald-600"><?php echo $correct_count; ?></div>
                <div class="text-xs font-bold text-emerald-500 uppercase tracking-widest mt-1">সঠিক</div>
            </div>
            <div class="bg-rose-50 rounded-2xl p-4 text-center border border-rose-100">
                <div class="text-2xl font-black text-rose-600"><?php echo $wrong_count; ?></div>
                <div class="text-xs font-bold text-rose-500 uppercase tracking-widest mt-1">ভুল</div>
            </div>
            <div class="bg-slate-50 rounded-2xl p-4 text-center border border-slate-100">
                <div class="text-2xl font-black text-slate-600"><?php echo $skip_count; ?></div>
                <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">বাদ</div>
            </div>
            <div class="bg-indigo-50 rounded-2xl p-4 text-center border border-indigo-100">
                <div class="text-2xl font-black text-indigo-600"><?php echo $time_min; ?>:<?php echo str_pad($time_sec,2,'0',STR_PAD_LEFT); ?></div>
                <div class="text-xs font-bold text-indigo-400 uppercase tracking-widest mt-1">সময়</div>
            </div>
        </div>

        <!-- Breakdown -->
        <div class="bg-slate-50 rounded-2xl p-4 text-sm text-slate-600 border border-slate-100 space-y-2">
            <div class="flex justify-between font-medium">
                <span>সঠিক উত্তর (+১)</span>
                <span class="font-black text-emerald-600">+<?php echo $correct_count; ?></span>
            </div>
            <div class="flex justify-between font-medium">
                <span>ভুল উত্তর (-<?php echo $negative_mark; ?>)</span>
                <span class="font-black text-rose-600">-<?php echo number_format($wrong_count * $negative_mark, 2); ?></span>
            </div>
            <div class="border-t border-slate-200 pt-2 flex justify-between font-black text-slate-800">
                <span>মোট নম্বর</span>
                <span><?php echo number_format($obtained_marks, 2); ?> / <?php echo $total_questions; ?></span>
            </div>
        </div>
    </div>

    <!-- Grade Badge -->
    <div class="w-full max-w-2xl mb-6">
        <?php
        $grade = $pct >= 80 ? ['A+', 'অসাধারণ! 🎉', 'emerald'] :
                ($pct >= 70 ? ['A',  'চমৎকার! 👏',  'green'] :
                ($pct >= 60 ? ['B',  'ভালো করেছেন!', 'blue'] :
                ($pct >= 50 ? ['C',  'আরও চেষ্টা করুন', 'amber'] :
                              ['F',  'আরও পড়াশোনা দরকার', 'rose'])));
        ?>
        <div class="bg-<?php echo $grade[2]; ?>-50 border border-<?php echo $grade[2]; ?>-200 rounded-2xl p-5 flex items-center gap-4">
            <div class="w-14 h-14 bg-<?php echo $grade[2]; ?>-100 rounded-xl flex items-center justify-center text-2xl font-black text-<?php echo $grade[2]; ?>-700">
                <?php echo $grade[0]; ?>
            </div>
            <div>
                <div class="font-black text-<?php echo $grade[2]; ?>-800 text-lg"><?php echo $grade[1]; ?></div>
                <div class="text-<?php echo $grade[2]; ?>-600 text-sm font-medium">গ্রেড: <?php echo $grade[0]; ?> | স্কোর: <?php echo $pct; ?>%</div>
            </div>
        </div>
    </div>

    <a href="<?php echo esc(url_for('/')); ?>" class="px-8 py-4 bg-indigo-600 text-white rounded-2xl font-black text-base shadow-xl hover:bg-indigo-700 transition-all">
        হোমপেজে ফিরুন
    </a>

</body>
</html>
