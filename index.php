<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/includes/config.php';

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Redirect legacy submitted=1 to thanks page
if (isset($_GET['submitted']) && $_GET['submitted'] === '1') {
    $rname = urlencode($_GET['name'] ?? 'শিক্ষার্থী');
    header('Location: ' . url_for('/thanks.php?name=' . $rname));
    exit;
}

require_once __DIR__ . '/includes/functions.php';
$settings = read_json('settings');
$exams = read_json('exams', true); // Force fresh read to avoid sync issues

$selected_exam = null;
$page_type = 'home';
$seo_data = [];

if (isset($_GET['exam_id'])) {
    $found = array_filter($exams, function($e) { return $e['id'] == $_GET['exam_id']; });
    $selected_exam = reset($found);
    if ($selected_exam) {
        $page_type = 'exam';
        $seo_data = $selected_exam;
    }
} elseif (isset($_GET['subject'])) {
    $page_type = 'subject';
    $sub_id = $_GET['subject'];
    $subjects = read_json('subjects');
    $sub = array_filter($subjects, function($s) use ($sub_id) { return $s['id'] === $sub_id; });
    if (!empty($sub)) {
        $seo_data = reset($sub);
        if (isset($_GET['chapter'])) {
            $page_type = 'chapter';
            $ch_id = $_GET['chapter'];
            $chapters = read_json('chapters');
            $ch = array_filter($chapters, function($c) use ($ch_id) { return $c['id'] === $ch_id; });
            if (!empty($ch)) {
                $seo_data = reset($ch);
                $seo_data['subject_name'] = $seo_data['name']; // Fallback
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <?php render_favicon(); ?>
    <?php render_seo_tags($page_type, $seo_data); ?>
    <script>
        // Force fetch to be writable and configurable to prevent errors from injectors (like Profreehost)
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
    <!-- Preconnect for performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="//cdn.tailwindcss.com"></script>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; background-color: #f0f4f8; }
        .hero-gradient { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #6366f1 100%); }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.3); }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <?php echo get_seo_meta($page_type, $seo_data)['custom_body'] ?? ''; ?>
    <!-- Notice Banner -->
    <?php
    $notices_data = read_json('notices', true);
    $now_ts = time();
    $active_notices = array_filter($notices_data, function($n) use ($now_ts) {
        if (!($n['active'] ?? true)) return false;
        if (!empty($n['expiry']) && strtotime($n['expiry']) < $now_ts) return false;
        return true;
    });
    $notice_colors = [
        'info'    => ['bg'=>'bg-blue-50',   'border'=>'border-blue-200',  'text'=>'text-blue-800',  'icon'=>'ℹ️'],
        'success' => ['bg'=>'bg-green-50',  'border'=>'border-green-200', 'text'=>'text-green-800', 'icon'=>'✅'],
        'warning' => ['bg'=>'bg-yellow-50', 'border'=>'border-yellow-200','text'=>'text-yellow-800','icon'=>'⚠️'],
        'danger'  => ['bg'=>'bg-red-50',    'border'=>'border-red-200',   'text'=>'text-red-800',   'icon'=>'🔴'],
    ];
    foreach (array_slice($active_notices, 0, 3) as $idx => $ntc):
        $nc = $notice_colors[$ntc['type']] ?? $notice_colors['info'];
    ?>
    <div id="notice-<?php echo $idx; ?>" class="<?php echo $nc['bg'].' '.$nc['border'].' '.$nc['text']; ?> border-b px-4 py-2.5 flex items-start justify-between gap-3 text-sm">
        <div class="flex items-start gap-2 flex-1">
            <span class="text-base leading-none mt-0.5 flex-shrink-0"><?php echo $nc['icon']; ?></span>
            <div class="min-w-0">
                <span class="font-black"><?php echo htmlspecialchars($ntc['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="ml-1 opacity-80"><?php echo htmlspecialchars($ntc['message'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </div>
        <button onclick="this.closest('[id]').remove()" class="opacity-50 hover:opacity-100 transition-opacity font-black text-xl leading-none flex-shrink-0">×</button>
    </div>
    <?php endforeach; ?>

    <!-- Navbar -->
    <nav class="h-16 flex items-center justify-center px-6 md:px-12 bg-white/90 backdrop-blur-md border-b border-slate-100 sticky top-0 z-50 shadow-sm" aria-label="Main Navigation">
        <div class="flex items-center gap-3">
            <?php if (!empty($settings['institute_logo'])): ?>
                <div class="flex items-center gap-3 group">
                    <div class="relative">
                        <img src="<?php echo htmlspecialchars($settings['institute_logo'], ENT_QUOTES, 'UTF-8'); ?>"
                             alt="<?php echo htmlspecialchars($settings['institute_name'] ?? 'Logo', ENT_QUOTES, 'UTF-8'); ?> লোগো"
                             width="40" height="40"
                             style="height:40px;width:auto;max-height:40px;max-width:120px;object-fit:contain;display:block;"
                             class="drop-shadow-sm group-hover:scale-105 transition-transform duration-300"
                             onerror="this.style.display='none';document.getElementById('nav-logo-fallback').style.display='flex';"
                             loading="eager">
                        <div id="nav-logo-fallback" style="display:none;" class="w-9 h-9 bg-gradient-to-br from-indigo-600 to-violet-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-indigo-200">
                            <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                        </div>
                    </div>
                    <!-- Institute name removed next to logo as per request -->
                </div>
            <?php else: ?>
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 bg-gradient-to-br from-indigo-600 to-violet-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-indigo-200">
                        <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                    </div>
                    <?php if (!empty($settings['institute_name'])): ?>
                    <span class="text-sm font-black text-slate-800 tracking-tight hidden sm:block">
                        <?php echo htmlspecialchars($settings['institute_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <main class="flex-1 flex flex-col items-center justify-center p-6 py-12 md:py-24" id="main-content">
        <?php if ($page_type !== 'home'): ?>
        <!-- Breadcrumb -->
        <nav class="w-full max-w-4xl mb-8 flex items-center space-x-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
            <a href="<?php echo esc(url_for('/')); ?>" class="hover:text-indigo-600 transition-colors">Home</a>
            <i data-lucide="chevron-right" class="w-3 h-3"></i>
            <?php if ($page_type === 'subject'): ?>
                <span class="text-indigo-600"><?php echo $seo_data['name']; ?></span>
            <?php elseif ($page_type === 'chapter'): ?>
                <a href="<?php echo esc(url_for('/?subject=' . rawurlencode($_GET['subject'] ?? ''))); ?>" class="hover:text-indigo-600 transition-colors"><?php echo htmlspecialchars($seo_data['name'] ?? $_GET["subject"], ENT_QUOTES, "UTF-8"); ?></a>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
                <span class="text-indigo-600"><?php echo $seo_data['name']; ?></span>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
        
        <!-- Hero Section -->
        <div class="text-center space-y-6 max-w-2xl mb-12">
            <span class="inline-block py-2 px-4 bg-indigo-50 text-indigo-600 rounded-full text-xs font-bold tracking-widest uppercase">
                অফিসিয়াল এক্সাম পোর্টাল
            </span>
            <h1 class="text-4xl md:text-5xl font-black text-slate-900 leading-tight">
                সবচেয়ে উন্নত অনলাইন <br>
                <span class="bg-clip-text text-transparent bg-gradient-to-r from-indigo-600 to-violet-600">মেধা যাচাই সিস্টেম</span>
            </h1>
        </div>

        <!-- Exam Portal Card -->
        <div class="w-full max-w-xl bg-white border border-slate-100 rounded-[2.5rem] shadow-2xl p-8 md:p-12 space-y-8 relative group">
            <div class="relative w-20 h-20 bg-indigo-600 rounded-3xl flex items-center justify-center mx-auto mb-8 shadow-2xl shadow-indigo-200 group-hover:scale-110 transition-transform duration-500">
                <i data-lucide="graduation-cap" class="w-10 h-10 text-white"></i>
                <div class="absolute inset-0 bg-white/20 rounded-3xl scale-0 group-hover:scale-100 transition-transform duration-500"></div>
            </div>
            
            <?php
$error_msgs = [
    'exam_not_found'  => '❌ পরীক্ষাটি পাওয়া যায়নি। সঠিক লিঙ্ক ব্যবহার করুন।',
    'missing_info'    => '⚠️ নাম ও আইডি নম্বর অবশ্যই পূরণ করুন।',
    'exam_closed'     => '🔒 এই পরীক্ষাটি বর্তমানে বন্ধ।',
    'exam_expired'    => '⏰ এই পরীক্ষার সময় শেষ হয়ে গেছে।',
    'no_questions'    => '⚠️ এই পরীক্ষায় কোনো প্রশ্ন নেই।',
    'missing_data'    => '⚠️ তথ্য অসম্পূর্ণ। আবার চেষ্টা করুন।',
];
$err_key = $_GET['error'] ?? '';
if ($err_key && isset($error_msgs[$err_key])): ?>
<div class="mb-4 p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-sm font-bold text-center">
    <?php echo $error_msgs[$err_key]; ?>
</div>
<?php endif; ?>
<form action="exam.php" method="GET" class="space-y-6">
                <div class="space-y-5">
                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-slate-700 ml-1">পূর্ণ নাম</label>
                        <div class="relative">
                            <i data-lucide="user" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                            <input type="text" name="student_name" required class="w-full pl-12 pr-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white transition-all font-medium" placeholder="আপনার নাম লিখুন">
                        </div>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-slate-700 ml-1">আইডি নম্বর</label>
                        <div class="relative">
                            <i data-lucide="fingerprint" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                            <input type="text" name="student_roll" required class="w-full pl-12 pr-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white transition-all font-medium" placeholder="আপনার আইডি নম্বর">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-slate-700 ml-1">মোবাইল নম্বর</label>
                        <div class="relative">
                            <i data-lucide="phone" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                            <input type="tel" name="student_phone" class="w-full pl-12 pr-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white transition-all font-medium" placeholder="আপনার ফোন নম্বর (ঐচ্ছিক)">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-slate-700 ml-1">পরীক্ষা নির্বাচন</label>
                        <div class="relative">
                            <i data-lucide="book-open" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                            <select name="exam_id" required class="w-full pl-12 pr-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white transition-all font-medium appearance-none">
                                <option value="">নির্বাচন করুন...</option>
                                <?php 
                                $now = time();
                                $subjects = read_json('subjects');
                                $sub_map = [];
                                if (is_array($subjects)) {
                                    foreach($subjects as $s) $sub_map[$s['id'] ?? ''] = $s['name'] ?? 'Unknown';
                                }

                                $live_exams = array_filter($exams, function($e) use ($now) {
                                    $status = $e['status'] ?? 'published';
                                    
                                    // 1. If Draft, hide completely
                                    if ($status === 'draft') return false;
                                    
                                    // 2. If Expired, hide
                                    if ($status === 'expired') return false;
                                    
                                    // 3. Check Date/Time constraints
                                    $start = !empty($e['start_date']) ? strtotime($e['start_date']) : 0;
                                    $end = !empty($e['end_date']) ? strtotime($e['end_date']) : 0;
                                    
                                    // Scheduled exams only show if time is current
                                    if ($status === 'scheduled') {
                                        if ($start > 0 && $now < $start) return false;
                                        if ($end > 0 && $now > $end) return false;
                                    } else {
                                        // Published/Active exams still respect end date if set
                                        if ($end > 0 && $now > $end) return false;
                                    }

                                    return true;
                                });

                                if (!empty($_GET['subject'])) {
                                    $live_exams = array_filter($live_exams, function($e) { return ($e['subject_id'] ?? '') === $_GET['subject']; });
                                }
                                if (empty($live_exams)) {
                                    echo '<option disabled>বর্তমানে কোনো লাইভ পরীক্ষা চালু নেই</option>';
                                } else {
                                    foreach($live_exams as $ex): 
                                        $sub_name = $sub_map[$ex['subject_id']] ?? 'Unknown';
                                        $q_count = count($ex['questions'] ?? []);
                                ?>
                                    <option value="<?php echo $ex['id']; ?>" <?php echo (isset($_GET['exam_id']) && $_GET['exam_id'] == $ex['id']) ? 'selected' : ''; ?>>
                                        <?php echo $ex['title']; ?> (<?php echo $sub_name; ?> | <?php echo $ex['duration']; ?> মি. | <?php echo $q_count; ?>টি প্রশ্ন)
                                    </option>
                                <?php 
                                    endforeach; 
                                }
                                ?>
                            </select>
                            <i data-lucide="chevron-down" class="absolute right-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400 pointer-events-none"></i>
                        </div>
                        <?php if(empty($live_exams)): ?>
                            <p class="text-center text-rose-500 text-sm font-bold pt-2">⚠️ বর্তমানে কোনো পরীক্ষা চালু নেই</p>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" <?php echo empty($live_exams) ? 'disabled' : ''; ?> class="w-full py-5 bg-indigo-600 disabled:bg-slate-300 disabled:cursor-not-allowed text-white rounded-2xl font-black text-lg shadow-xl shadow-indigo-100 hover:bg-indigo-700 active:scale-[0.98] transition-all flex items-center justify-center">
                    পরীক্ষা শুরু করুন
                    <i data-lucide="play-circle" class="ml-2 w-6 h-6"></i>
                </button>
            </form>
        </div><!-- /.exam-portal-card -->
        <!-- Features -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 w-full max-w-4xl mt-12 stats-grid">
            <div class="bg-white p-6 rounded-3xl text-center shadow-md hover:shadow-xl transition-shadow">
                <div class="text-blue-600 mb-2 flex justify-center"><i data-lucide="clock" class="w-6 h-6"></i></div>
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">সময় ভিত্তিক</div>
            </div>
            <div class="bg-white p-6 rounded-3xl text-center shadow-md hover:shadow-xl transition-shadow">
                <div class="text-green-600 mb-2 flex justify-center"><i data-lucide="shield-check" class="w-6 h-6"></i></div>
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">নিরাপদ</div>
            </div>
            <div class="bg-white p-6 rounded-3xl text-center shadow-md hover:shadow-xl transition-shadow">
                <div class="text-purple-600 mb-2 flex justify-center"><i data-lucide="zap" class="w-6 h-6"></i></div>
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">ফাস্ট লোডিং</div>
            </div>
            <div class="bg-white p-6 rounded-3xl text-center shadow-md hover:shadow-xl transition-shadow">
                <div class="text-orange-600 mb-2 flex justify-center"><i data-lucide="smartphone" class="w-6 h-6"></i></div>
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">মোবাইল ফ্রেন্ডলি</div>
            </div>
        </div>
    </main>

    <footer class="p-8 text-center text-slate-400 text-sm border-t border-slate-200">
        <?php echo esc($settings['footer_text'] ?? ''); ?>
        <div class="mt-3">
            <a href="<?php echo esc(url_for('/admin/login.php')); ?>" class="inline-flex items-center gap-1 text-slate-400 hover:text-indigo-500 transition-colors text-xs font-medium opacity-60 hover:opacity-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 1 0-16 0"/><path d="M16 11h2a2 2 0 0 1 2 2v1"/></svg>
                Admin Access
            </a>
        </div>
    </footer>

    <script src="//unpkg.com/lucide@0.474.0"></script>
    <script>
        // Performance: Lazy load images and optimize lucide icons
        document.addEventListener('DOMContentLoaded', () => {
            const images = document.querySelectorAll('img');
            if ('loading' in HTMLImageElement.prototype) {
                images.forEach(img => img.loading = 'lazy');
            }
            lucide.createIcons();
        });
    </script>
</body>
</html>
