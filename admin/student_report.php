<?php
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }

require_once __DIR__ . '/../templates/admin_header.php';
require_admin();

$submissions = read_json('submissions', true);
$exams       = read_json('exams', true);

// exam map
$exam_map = [];
foreach ($exams as $ex) { $exam_map[$ex['id']] = $ex['title'] ?? 'অজানা'; }

// ── সার্চ ──────────────────────────────────────────────────────────────────
$search_roll = trim($_GET['roll'] ?? '');
$search_name = trim($_GET['name'] ?? '');
$student_subs = [];
$student_info = null;

if ($search_roll !== '' || $search_name !== '') {
    foreach ($submissions as $s) {
        $match_roll = $search_roll === '' || stripos((string)($s['student_roll'] ?? ''), $search_roll) !== false;
        $match_name = $search_name === '' || stripos((string)($s['student_name'] ?? ''), $search_name) !== false;
        if ($match_roll && $match_name) {
            $student_subs[] = $s;
            if ($student_info === null) {
                $student_info = ['name' => $s['student_name'] ?? '', 'roll' => $s['student_roll'] ?? ''];
            }
        }
    }
    // সর্বশেষ আগে
    $student_subs = array_reverse($student_subs);
}

// ── শিক্ষার্থী তালিকা (সবার) ─────────────────────────────────────────────
$all_students = [];
foreach ($submissions as $s) {
    $roll = $s['student_roll'] ?? '';
    if (!isset($all_students[$roll])) {
        $all_students[$roll] = [
            'name'     => $s['student_name'] ?? '',
            'roll'     => $roll,
            'attempts' => 0,
            'total_score' => 0,
        ];
    }
    $all_students[$roll]['attempts']++;
    $all_students[$roll]['total_score'] += ($s['obtained_marks'] ?? 0);
}
usort($all_students, fn($a, $b) => $b['attempts'] <=> $a['attempts']);
$top_students = array_slice($all_students, 0, 20);

// ── নির্বাচিত শিক্ষার্থীর বিশ্লেষণ ──────────────────────────────────────
$stu_stats = null;
if (!empty($student_subs)) {
    $total_att    = count($student_subs);
    $total_score  = 0; $best = null; $worst = null;
    $exam_perf    = [];
    foreach ($student_subs as $s) {
        $score = $s['obtained_marks'] ?? 0;
        $total_score += $score;
        $pct = ($score / max(1, $s['total_questions'] ?? 1)) * 100;
        if ($best  === null || $score > $best['score'])  $best  = ['score' => $score, 'pct' => $pct, 'exam' => $exam_map[$s['exam_id'] ?? ''] ?? 'অজানা'];
        if ($worst === null || $score < $worst['score']) $worst = ['score' => $score, 'pct' => $pct, 'exam' => $exam_map[$s['exam_id'] ?? ''] ?? 'অজানা'];
        $exam_perf[] = ['exam' => $exam_map[$s['exam_id'] ?? ''] ?? 'অজানা', 'score' => $score, 'total' => $s['total_questions'] ?? 0, 'pct' => $pct, 'date' => $s['submitted_at'] ?? ''];
    }
    $stu_stats = [
        'attempts'  => $total_att,
        'avg'       => $total_att > 0 ? $total_score / $total_att : 0,
        'best'      => $best,
        'worst'     => $worst,
        'trend'     => array_slice($exam_perf, 0, 10), // chart data
    ];
}
?>

<div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">

    <!-- Header -->
    <div>
        <h1 class="text-2xl font-black text-white tracking-tighter">শিক্ষার্থী রিপোর্ট</h1>
        <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1 flex items-center">
            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5 animate-pulse"></span>
            রোল নম্বর বা নাম দিয়ে যেকোনো শিক্ষার্থীর পারফরম্যান্স দেখুন
        </p>
    </div>

    <!-- Search -->
    <form method="get" class="bg-white/5 p-5 rounded-[2rem] border border-white/5">
        <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest mb-3">শিক্ষার্থী খুঁজুন</p>
        <div class="flex gap-3 flex-col md:flex-row">
            <input type="text" name="roll" value="<?php echo htmlspecialchars($search_roll, ENT_QUOTES, 'UTF-8'); ?>"
                   placeholder="রোল নম্বর (যেমন: 101)" class="flex-1">
            <input type="text" name="name" value="<?php echo htmlspecialchars($search_name, ENT_QUOTES, 'UTF-8'); ?>"
                   placeholder="শিক্ষার্থীর নাম" class="flex-1">
            <button type="submit" class="bg-indigo-600 text-white px-6 py-3 rounded-xl font-black text-[12px] hover:bg-indigo-500 active:scale-95 transition-all flex items-center gap-2 whitespace-nowrap">
                <i data-lucide="search" class="w-4 h-4"></i> খুঁজুন
            </button>
            <?php if ($search_roll || $search_name): ?>
            <a href="<?php echo esc(url_for('/admin/student_report.php')); ?>" class="px-5 py-3 rounded-xl font-black text-[12px] text-slate-400 bg-white/5 border border-white/10 hover:bg-white/10 transition-all flex items-center gap-2 whitespace-nowrap">
                <i data-lucide="x" class="w-4 h-4"></i> রিসেট
            </a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($search_roll !== '' || $search_name !== ''): ?>

        <!-- No Result -->
        <?php if (empty($student_subs)): ?>
        <div class="text-center py-16 bg-white/5 rounded-[2rem] border border-white/5">
            <i data-lucide="user-x" class="w-10 h-10 text-slate-700 mx-auto mb-3"></i>
            <p class="text-slate-500 font-black text-[10px] uppercase tracking-widest">কোনো শিক্ষার্থী পাওয়া যায়নি।</p>
        </div>

        <?php else: ?>

        <!-- Student Profile Card -->
        <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
            <div class="flex items-center gap-5 mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-2xl flex items-center justify-center text-white text-2xl font-black shadow-lg shadow-indigo-600/20 flex-shrink-0">
                    <?php echo mb_substr($student_info['name'] ?? '?', 0, 1, 'UTF-8'); ?>
                </div>
                <div>
                    <h2 class="text-xl font-black text-white tracking-tight"><?php echo htmlspecialchars($student_info['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <p class="text-slate-500 text-[10px] font-black uppercase tracking-widest mt-1">রোল: <?php echo htmlspecialchars($student_info['roll'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <div class="ml-auto grid grid-cols-3 gap-4 text-center">
                    <div>
                        <p class="text-2xl font-black text-white"><?php echo $stu_stats['attempts']; ?></p>
                        <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest">মোট পরীক্ষা</p>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-amber-400"><?php echo number_format($stu_stats['avg'], 1); ?></p>
                        <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest">গড় স্কোর</p>
                    </div>
                    <div>
                        <?php
                        $overall_pct = $stu_stats['avg'] > 0 && !empty($student_subs)
                            ? ($stu_stats['avg'] / max(1, $student_subs[0]['total_questions'] ?? 1)) * 100
                            : 0;
                        $grade = $overall_pct >= 80 ? ['A+','emerald'] : ($overall_pct >= 65 ? ['A','indigo'] : ($overall_pct >= 50 ? ['B','amber'] : ($overall_pct >= 35 ? ['C','orange'] : ['D','rose'])));
                        ?>
                        <p class="text-2xl font-black text-<?php echo $grade[1]; ?>-400"><?php echo $grade[0]; ?></p>
                        <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest">গড় গ্রেড</p>
                    </div>
                </div>
            </div>

            <!-- Best / Worst -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <?php if ($stu_stats['best']): ?>
                <div class="p-4 bg-emerald-500/5 rounded-2xl border border-emerald-500/20">
                    <p class="text-[8px] font-black text-emerald-400 uppercase tracking-widest mb-1 flex items-center gap-1"><i data-lucide="trophy" class="w-3 h-3"></i> সেরা পারফরম্যান্স</p>
                    <p class="text-sm font-black text-white truncate"><?php echo htmlspecialchars($stu_stats['best']['exam'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-[10px] text-emerald-400 mt-1 font-black"><?php echo number_format($stu_stats['best']['score'], 1); ?> নম্বর (<?php echo round($stu_stats['best']['pct']); ?>%)</p>
                </div>
                <?php endif; ?>
                <?php if ($stu_stats['worst'] && $stu_stats['attempts'] > 1): ?>
                <div class="p-4 bg-rose-500/5 rounded-2xl border border-rose-500/20">
                    <p class="text-[8px] font-black text-rose-400 uppercase tracking-widest mb-1 flex items-center gap-1"><i data-lucide="alert-triangle" class="w-3 h-3"></i> সবচেয়ে দুর্বল</p>
                    <p class="text-sm font-black text-white truncate"><?php echo htmlspecialchars($stu_stats['worst']['exam'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-[10px] text-rose-400 mt-1 font-black"><?php echo number_format($stu_stats['worst']['score'], 1); ?> নম্বর (<?php echo round($stu_stats['worst']['pct']); ?>%)</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Trend chart -->
            <?php if (count($stu_stats['trend']) > 1): ?>
            <div>
                <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest mb-3">পারফরম্যান্স ট্রেন্ড</p>
                <div style="height:140px;position:relative;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Submissions Table -->
        <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
            <h3 class="text-base font-black text-white mb-5">পরীক্ষার ইতিহাস (<?php echo count($student_subs); ?>টি)</h3>
            <div class="table-responsive">
                <table class="w-full text-[11px]">
                    <thead>
                        <tr class="text-[8px] font-black text-slate-500 uppercase tracking-widest border-b border-white/5">
                            <th class="text-left py-3 px-2">পরীক্ষার নাম</th>
                            <th class="text-center py-3 px-2">স্কোর</th>
                            <th class="text-center py-3 px-2">সঠিক</th>
                            <th class="text-center py-3 px-2">ভুল</th>
                            <th class="text-center py-3 px-2">গ্রেড</th>
                            <th class="text-center py-3 px-2">তারিখ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($student_subs as $s):
                            $pct_s   = (($s['obtained_marks'] ?? 0) / max(1, $s['total_questions'] ?? 1)) * 100;
                            $g       = $pct_s >= 80 ? ['A+','emerald'] : ($pct_s >= 65 ? ['A','indigo'] : ($pct_s >= 50 ? ['B','amber'] : ($pct_s >= 35 ? ['C','orange'] : ['D','rose'])));
                        ?>
                        <tr class="hover:bg-white/[0.03] transition-colors">
                            <td class="py-3 px-2 text-slate-300 font-bold max-w-[180px] truncate"><?php echo htmlspecialchars($exam_map[$s['exam_id'] ?? ''] ?? 'অজানা', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="py-3 px-2 text-center text-white font-black"><?php echo number_format($s['obtained_marks'] ?? 0, 1); ?></td>
                            <td class="py-3 px-2 text-center text-emerald-400 font-black"><?php echo $s['correct_count'] ?? '-'; ?></td>
                            <td class="py-3 px-2 text-center text-rose-400 font-black"><?php echo $s['wrong_count'] ?? '-'; ?></td>
                            <td class="py-3 px-2 text-center font-black text-<?php echo $g[1]; ?>-400"><?php echo $g[0]; ?></td>
                            <td class="py-3 px-2 text-center text-slate-500"><?php echo !empty($s['submitted_at']) ? date('d M Y', strtotime($s['submitted_at'])) : '-'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
        <script>
        <?php if (count($stu_stats['trend']) > 1): ?>
        const trendData = <?php echo json_encode(array_map(fn($e) => round($e['pct'], 1), array_reverse($stu_stats['trend']))); ?>;
        const trendLabels = <?php echo json_encode(array_map(fn($e) => date('d M', strtotime($e['date'])), array_reverse($stu_stats['trend']))); ?>;
        Chart.defaults.color = '#64748b';
        Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';
        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [{
                    data: trendData,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99,102,241,0.15)',
                    fill: true, tension: 0.4,
                    pointRadius: 4, pointBackgroundColor: '#6366f1', borderWidth: 2
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 9 } } },
                    y: { min: 0, max: 100, grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { font: { size: 9 }, callback: v => v + '%' } }
                }
            }
        });
        <?php endif; ?>
        </script>

        <?php endif; ?>

    <?php else: ?>

    <!-- Default: Top Students -->
    <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
        <div class="flex justify-between items-center mb-5">
            <div>
                <h3 class="text-base font-black text-white">সক্রিয় শিক্ষার্থী তালিকা</h3>
                <p class="text-slate-500 text-[8px] font-bold uppercase tracking-widest mt-0.5">attempt সংখ্যা অনুযায়ী (সর্বোচ্চ ২০)</p>
            </div>
            <span class="text-[9px] font-black text-slate-500 bg-white/5 px-3 py-1.5 rounded-lg border border-white/5">
                মোট: <?php echo count($all_students); ?> জন
            </span>
        </div>
        <div class="table-responsive">
            <table class="w-full text-[11px]">
                <thead>
                    <tr class="text-[8px] font-black text-slate-500 uppercase tracking-widest border-b border-white/5">
                        <th class="text-left py-3 px-2">#</th>
                        <th class="text-left py-3 px-2">শিক্ষার্থী</th>
                        <th class="text-center py-3 px-2">রোল</th>
                        <th class="text-center py-3 px-2">মোট পরীক্ষা</th>
                        <th class="text-center py-3 px-2">গড় স্কোর</th>
                        <th class="text-center py-3 px-2">বিস্তারিত</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php foreach ($top_students as $i => $stu):
                        $avg_stu = $stu['attempts'] > 0 ? $stu['total_score'] / $stu['attempts'] : 0;
                        $medal   = $i === 0 ? '🥇' : ($i === 1 ? '🥈' : ($i === 2 ? '🥉' : ($i+1)));
                    ?>
                    <tr class="hover:bg-white/[0.03] transition-colors">
                        <td class="py-3 px-2 text-slate-400 font-black text-center"><?php echo $medal; ?></td>
                        <td class="py-3 px-2 text-white font-black"><?php echo htmlspecialchars($stu['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-3 px-2 text-center text-slate-400"><?php echo htmlspecialchars($stu['roll'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-3 px-2 text-center text-indigo-400 font-black"><?php echo $stu['attempts']; ?></td>
                        <td class="py-3 px-2 text-center text-amber-400 font-black"><?php echo number_format($avg_stu, 1); ?></td>
                        <td class="py-3 px-2 text-center">
                            <a href="?roll=<?php echo urlencode($stu['roll']); ?>" class="text-[8px] font-black text-indigo-400 bg-indigo-600/10 px-2.5 py-1 rounded-lg border border-indigo-500/20 hover:bg-indigo-600 hover:text-white transition-all">
                                দেখুন
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($top_students)): ?>
                    <tr><td colspan="6" class="text-center py-8 text-slate-600 font-black text-[9px] uppercase tracking-widest">কোনো শিক্ষার্থী নেই</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>
