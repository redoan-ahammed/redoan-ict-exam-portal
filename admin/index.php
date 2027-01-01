<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../templates/admin_header.php';
require_admin();
$stats = get_stats();
$submissions = read_json('submissions');
$exams = read_json('exams');
$recent_results = array_slice(array_reverse($submissions), 0, 5);

// Pass Rate Calculation
$total_submissions = count($submissions);
$pass_count = 0;
foreach($submissions as $s) {
    if(($s['obtained_marks'] / max(1, $s['total_questions'])) >= 0.4) $pass_count++;
}
$pass_rate = $total_submissions > 0 ? ($pass_count / $total_submissions) * 100 : 0;

// Average Score Calculation
$total_marks = 0;
foreach($submissions as $s) {
    $total_marks += ($s['obtained_marks'] ?? 0);
}
$avg_score = $total_submissions > 0 ? $total_marks / $total_submissions : 0;

// Unique Students (based on Roll)
$unique_students = count(array_unique(array_column($submissions, 'student_roll')));

// Analyze problematic questions
$problematic_questions = [];
foreach($submissions as $s) {
    if(isset($s['details'])) {
        foreach($s['details'] as $d) {
            if($d['status'] === 'wrong') {
                $qid = $d['question_id'];
                if(!isset($problematic_questions[$qid])) $problematic_questions[$qid] = ['count' => 0, 'subject_id' => $d['subject_id'] ?? null];
                $problematic_questions[$qid]['count']++;
            }
        }
    }
}
uasort($problematic_questions, function($a, $b) { return $b['count'] <=> $a['count']; });
$top_problematic_raw = array_slice($problematic_questions, 0, 3, true);

$top_problematic = [];
foreach($top_problematic_raw as $qid => $info) {
    $sub_qs = read_questions($info['subject_id']);
    foreach($sub_qs as $sq) {
        if($sq['id'] == $qid) {
            $top_problematic[$qid] = ['q' => $sq, 'count' => $info['count']];
            break;
        }
    }
}
?>

<div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">
    <!-- Welcome Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-white tracking-tighter leading-tight">হ্যালো, অ্যাডমিন!</h1>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1 flex items-center">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5 animate-pulse"></span>
                সিস্টেম অনলাইন এবং সুরক্ষিত আছে
            </p>
        </div>
        <div class="flex gap-2">
             <a href="<?php echo esc(url_for('/admin/questions.php')); ?>" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl font-black shadow-lg shadow-indigo-600/20 hover:scale-[1.02] active:scale-95 transition-all text-[11px] flex items-center">
                <i data-lucide="plus" class="w-3.5 h-3.5 mr-2"></i>
                নতুন প্রশ্ন
            </a>
            <a href="<?php echo esc(url_for('/admin/exams.php')); ?>" class="bg-white/5 text-slate-300 px-5 py-2.5 rounded-xl font-black border border-white/10 hover:bg-white/10 active:scale-95 transition-all text-[11px] flex items-center">
                <i data-lucide="clipboard-list" class="w-3.5 h-3.5 mr-2"></i>
                পরীক্ষা তৈরি
            </a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 stats-grid">
        <?php
        $cards = [
            ['title' => 'মোট শিক্ষার্থী', 'value' => $unique_students, 'icon' => 'users', 'color' => 'indigo'],
            ['title' => 'মোট পরীক্ষা', 'value' => count($exams), 'icon' => 'gauge', 'color' => 'purple'],
            ['title' => 'মোট সাবমিশন', 'value' => $total_submissions, 'icon' => 'check-square', 'color' => 'amber'],
            ['title' => 'গড় স্কোর', 'value' => number_format($avg_score, 1), 'icon' => 'star', 'color' => 'blue'],
            ['title' => 'গড় পাস রেট', 'value' => number_format($pass_rate, 1) . '%', 'icon' => 'trending-up', 'color' => 'emerald']
        ];

        foreach($cards as $card):
        ?>
        <div class="group relative bg-white/5 p-4 rounded-3xl border border-white/5 shadow-xl overflow-hidden hover:border-<?php echo $card['color']; ?>-500/30 transition-all duration-500">
            <div class="absolute -right-6 -top-6 w-16 h-16 bg-<?php echo $card['color']; ?>-600/10 rounded-full blur-2xl group-hover:scale-150 transition-transform duration-1000"></div>
            <div class="flex justify-between items-start relative z-10">
                <div class="w-9 h-9 bg-<?php echo $card['color']; ?>-600/10 text-<?php echo $card['color']; ?>-500 rounded-lg flex items-center justify-center border border-<?php echo $card['color']; ?>-500/20 transition-transform duration-500">
                    <i data-lucide="<?php echo $card['icon']; ?>" class="w-4 h-4"></i>
                </div>
                <div class="text-right">
                    <p class="text-[7px] font-black text-slate-500 uppercase tracking-widest mb-0.5 whitespace-nowrap"><?php echo $card['title']; ?></p>
                    <h3 class="text-xl font-black text-white"><?php echo $card['value']; ?></h3>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
        <!-- Recent Results -->
        <div class="lg:col-span-3 bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl relative overflow-hidden backdrop-blur-sm">
            <div class="flex justify-between items-center mb-6 relative z-10">
                <div>
                    <h3 class="text-lg font-black text-white tracking-tight">সাম্প্রতিক ফলাফল</h3>
                    <p class="text-slate-500 text-[8px] font-bold uppercase tracking-widest mt-0.5">রিয়েল-টাইম ৫টি পরীক্ষা রেজাল্ট</p>
                </div>
                <a href="<?php echo esc(url_for('/admin/results.php')); ?>" class="text-[8px] font-black text-indigo-400 uppercase tracking-widest hover:text-white transition-all bg-indigo-600/10 px-2.5 py-1 rounded-lg border border-indigo-500/20">সব দেখুন</a>
            </div>

            <div class="space-y-2.5 relative z-10">
                <?php if(empty($recent_results)): ?>
                    <div class="text-center py-10 bg-white/2 rounded-2xl border border-white/5">
                        <i data-lucide="inbox" class="w-8 h-8 text-slate-700 mx-auto mb-2"></i>
                        <p class="text-slate-500 font-bold text-[9px] tracking-wide uppercase">কোন সাবমিশন নেই</p>
                    </div>
                <?php else: ?>
                    <?php foreach($recent_results as $r): ?>
                    <div class="p-3 bg-white/[0.02] border border-white/5 rounded-xl flex items-center justify-between group hover:bg-white/[0.05] hover:border-indigo-500/20 transition-all duration-300">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-slate-900 rounded-lg flex items-center justify-center text-sm font-black text-white border border-white/5 group-hover:scale-105 transition-transform">
                                <?php echo substr((string)($r['student_name'] ?? '?'), 0, 1); ?>
                            </div>
                            <div>
                                <h4 class="text-[13px] font-black text-white leading-none"><?php echo htmlspecialchars($r['student_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h4>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-[8px] font-black text-slate-500 uppercase tracking-widest">ID: <?php echo htmlspecialchars($r['student_roll'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="text-[8px] font-black text-indigo-500 uppercase tracking-widest"><?php echo date('h:i A', strtotime($r['submitted_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-black text-white"><?php echo number_format($r['obtained_marks'] ?? 0, 1); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Insights -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-indigo-600/5 p-6 rounded-[2rem] border border-indigo-500/10 shadow-xl">
                 <h3 class="text-base font-black text-indigo-400 mb-4 flex items-center">
                    <i data-lucide="shield" class="w-4 h-4 mr-2"></i>
                    অ্যাডমিন অ্যাক্টিভিটি
                </h3>
                <div class="space-y-2">
                    <?php 
                    $admins = read_json('admins');
                    $admin = array_filter($admins, function($a) { return $a['id'] === $_SESSION['admin_id']; });
                    $admin = reset($admin);
                    $activities = $admin['login_activity'] ?? [];
                    if(empty($activities)): ?>
                         <p class="text-slate-500 font-bold text-[9px] uppercase tracking-widest">অ্যাক্টিভিটি পাওয়া যায়নি...</p>
                    <?php endif; ?>
                    <?php foreach(array_reverse(array_slice($activities, -3)) as $act): ?>
                    <div class="p-3 bg-white/5 border border-white/5 rounded-xl flex justify-between items-center">
                        <div>
                            <div class="text-[10px] text-slate-300 font-bold leading-tight">লগইন সফল (<?php echo $act['ip']; ?>)</div>
                            <div class="text-[8px] font-black text-slate-500 uppercase tracking-widest"><?php echo date('d M, h:i A', $act['time']); ?></div>
                        </div>
                        <i data-lucide="check-circle" class="w-3 h-3 text-emerald-500"></i>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-rose-500/5 p-6 rounded-[2rem] border border-rose-500/10 shadow-xl">
                 <h3 class="text-base font-black text-rose-400 mb-4 flex items-center">
                    <i data-lucide="alert-circle" class="w-4 h-4 mr-2"></i>
                    কঠিন প্রশ্ন
                </h3>
                <div class="space-y-2">
                    <?php if(empty($top_problematic)): ?>
                         <p class="text-slate-500 font-bold text-[9px] uppercase tracking-widest">প্রশ্নের ডেটা বিশ্লেষণ হচ্ছে...</p>
                    <?php endif; ?>
                    <?php foreach($top_problematic as $qid => $data): 
                        $q_data = $data['q'];
                    ?>
                    <div class="p-3 bg-white/5 border border-white/5 rounded-xl">
                        <div class="text-[11px] text-slate-300 font-bold leading-tight mb-1.5 line-clamp-1">"<?php echo $q_data['question'] ?? 'Unknown Question'; ?>"</div>
                        <div class="flex items-center text-[8px] font-black text-rose-400 uppercase tracking-widest">
                            <i data-lucide="trending-down" class="w-3 h-3 mr-1.5"></i>
                            <?php echo $data['count']; ?> বার ভুল করা হয়েছে
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-indigo-600 p-6 rounded-[2rem] shadow-xl shadow-indigo-600/20 group hover:scale-[1.02] transition-all relative overflow-hidden text-white">
                <h3 class="text-xl font-black tracking-tighter mb-1">প্রো সিস্টেম </h3>
                <p class="text-indigo-100 text-[10px] font-bold opacity-75 mb-5 leading-tight">আপনার এক্সাম প্ল্যাটফর্মকে হাই-পারফরম্যান্স মোডে অপারেট করুন।</p>
                <div class="grid grid-cols-2 gap-2">
                    <a href="<?php echo esc(url_for('/admin/smart_import.php')); ?>" class="bg-white/10 p-2.5 rounded-lg flex flex-col items-center gap-1 hover:bg-white/20 transition-all">
                        <i data-lucide="zap" class="w-4 h-4"></i>
                        <span class="text-[7px] font-black uppercase tracking-widest">স্মার্ট ইমপোর্ট</span>
                    </a>
                    <a href="<?php echo esc(url_for('/admin/analytics.php')); ?>" class="bg-white/10 p-2.5 rounded-lg flex flex-col items-center gap-1 hover:bg-white/20 transition-all">
                        <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                        <span class="text-[7px] font-black uppercase tracking-widest">অ্যানালিটিক্স</span>
                    </a>
                    <a href="<?php echo esc(url_for('/admin/notices.php')); ?>" class="bg-white/10 p-2.5 rounded-lg flex flex-col items-center gap-1 hover:bg-white/20 transition-all">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        <span class="text-[7px] font-black uppercase tracking-widest">নোটিশ</span>
                    </a>
                    <a href="<?php echo esc(url_for('/admin/settings.php')); ?>" class="bg-white/10 p-2.5 rounded-lg flex flex-col items-center gap-1 hover:bg-white/20 transition-all">
                        <i data-lucide="settings" class="w-4 h-4"></i>
                        <span class="text-[7px] font-black uppercase tracking-widest">সেটিংস</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>