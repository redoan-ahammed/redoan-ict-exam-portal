<?php
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }

require_once __DIR__ . '/../templates/admin_header.php';
require_admin();

$pass_threshold = 40; // percent; label and calculation must stay in sync
$submissions = read_json('submissions', true);
$exams       = read_json('exams', true);
$subjects    = read_json('subjects', true);

// ── দৈনিক attempt (শেষ ৩০ দিন) ────────────────────────────────────────────
$daily = [];
for ($i = 29; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $daily[$day] = 0;
}
foreach ($submissions as $s) {
    $d = substr($s['submitted_at'] ?? ($s['created_at'] ?? ''), 0, 10);
    if (isset($daily[$d])) $daily[$d]++;
}

// ── পরীক্ষাওয়ারী স্ট্যাটিস্টিক্স ────────────────────────────────────────
$exam_stats = [];
foreach ($exams as $ex) {
    $exam_stats[$ex['id']] = [
        'title'      => $ex['title'] ?? 'অজানা',
        'attempts'   => 0,
        'total_score'=> 0,
        'pass'       => 0,
    ];
}
foreach ($submissions as $s) {
    $eid = $s['exam_id'] ?? '';
    if (!isset($exam_stats[$eid])) continue;
    $exam_stats[$eid]['attempts']++;
    $exam_stats[$eid]['total_score'] += ($s['obtained_marks'] ?? 0);
    $ratio = ($s['obtained_marks'] ?? 0) / max(1, ($s['total_questions'] ?? 1));
    if ($ratio * 100 >= $pass_threshold) $exam_stats[$eid]['pass']++;
}
usort($exam_stats, fn($a, $b) => $b['attempts'] <=> $a['attempts']);
$top_exams = array_slice($exam_stats, 0, 8);

// ── সময় বিশ্লেষণ ─────────────────────────────────────────────────────────
$hour_dist = array_fill(0, 24, 0);
foreach ($submissions as $s) {
    $h = (int) date('G', strtotime($s['submitted_at'] ?? 'now'));
    $hour_dist[$h]++;
}

// ── সামগ্রিক পরিসংখ্যান ──────────────────────────────────────────────────
$total_subs   = count($submissions);
$total_pass   = 0;
$total_score  = 0;
$score_dist   = ['0-25' => 0, '26-50' => 0, '51-75' => 0, '76-100' => 0];
foreach ($submissions as $s) {
    $pct = $total_subs > 0
        ? (($s['obtained_marks'] ?? 0) / max(1, ($s['total_questions'] ?? 1))) * 100
        : 0;
    $total_score += ($s['obtained_marks'] ?? 0);
    if ($pct >= $pass_threshold) $total_pass++;
    if      ($pct <= 25) $score_dist['0-25']++;
    elseif  ($pct <= 50) $score_dist['26-50']++;
    elseif  ($pct <= 75) $score_dist['51-75']++;
    else                 $score_dist['76-100']++;
}
$avg_score  = $total_subs > 0 ? $total_score / $total_subs : 0;
$pass_rate  = $total_subs > 0 ? ($total_pass / $total_subs) * 100 : 0;
$unique_stu = count(array_unique(array_column($submissions, 'student_roll')));

// ── সাপ্তাহিক তুলনা ──────────────────────────────────────────────────────
$this_week = 0; $last_week = 0;
foreach ($submissions as $s) {
    $ts = strtotime($s['submitted_at'] ?? '');
    if ($ts >= strtotime('monday this week'))      $this_week++;
    elseif ($ts >= strtotime('monday last week'))  $last_week++;
}
$week_growth = $last_week > 0 ? round((($this_week - $last_week) / $last_week) * 100) : 0;
?>

<div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">

    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-white tracking-tighter leading-tight">অ্যানালিটিক্স</h1>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1 flex items-center">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5 animate-pulse"></span>
                রিয়েল-টাইম ডেটা বিশ্লেষণ
            </p>
        </div>
        <div class="text-[9px] font-black text-slate-500 uppercase tracking-widest bg-white/5 px-3 py-1.5 rounded-lg border border-white/5">
            সর্বশেষ আপডেট: <?php echo date('d M Y, h:i A'); ?>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 stats-grid">
        <?php
        $summary = [
            ['label'=>'মোট পরীক্ষা দিয়েছে', 'val'=>$total_subs,                   'icon'=>'users',        'color'=>'indigo',  'sub'=>"এই সপ্তাহ: $this_week"],
            ['label'=>'গড় স্কোর',            'val'=>number_format($avg_score,1),    'icon'=>'star',         'color'=>'amber',   'sub'=>'মোট সাবমিশনের উপর'],
            ['label'=>'পাস রেট',              'val'=>number_format($pass_rate,1).'%','icon'=>'trending-up',  'color'=>'emerald', 'sub'=>$pass_threshold.'% নম্বরে পাস'],
            ['label'=>'অনন্য শিক্ষার্থী',    'val'=>$unique_stu,                    'icon'=>'graduation-cap','color'=>'purple', 'sub'=>'রোল নম্বর অনুযায়ী'],
        ];
        foreach ($summary as $c): ?>
        <div class="group bg-white/5 p-4 rounded-3xl border border-white/5 hover:border-<?php echo $c['color']; ?>-500/30 transition-all duration-500 relative overflow-hidden">
            <div class="absolute -right-4 -top-4 w-14 h-14 bg-<?php echo $c['color']; ?>-600/10 rounded-full blur-2xl group-hover:scale-150 transition-transform duration-1000"></div>
            <div class="flex justify-between items-start relative z-10">
                <div class="w-9 h-9 bg-<?php echo $c['color']; ?>-600/10 text-<?php echo $c['color']; ?>-500 rounded-lg flex items-center justify-center border border-<?php echo $c['color']; ?>-500/20">
                    <i data-lucide="<?php echo $c['icon']; ?>" class="w-4 h-4"></i>
                </div>
                <div class="text-right">
                    <p class="text-[7px] font-black text-slate-500 uppercase tracking-widest mb-0.5"><?php echo $c['label']; ?></p>
                    <h3 class="text-xl font-black text-white"><?php echo $c['val']; ?></h3>
                    <p class="text-[8px] text-slate-600 mt-0.5"><?php echo $c['sub']; ?></p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Charts Row 1 -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Daily Attempt Line Chart -->
        <div class="lg:col-span-2 bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="text-base font-black text-white tracking-tight">দৈনিক পরীক্ষার সংখ্যা</h3>
                    <p class="text-slate-500 text-[8px] font-bold uppercase tracking-widest mt-0.5">শেষ ৩০ দিন</p>
                </div>
                <?php if ($week_growth >= 0): ?>
                <span class="text-[9px] font-black text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-lg border border-emerald-500/20 flex items-center gap-1">
                    <i data-lucide="trending-up" class="w-3 h-3"></i> +<?php echo $week_growth; ?>% এই সপ্তাহ
                </span>
                <?php else: ?>
                <span class="text-[9px] font-black text-rose-400 bg-rose-500/10 px-2.5 py-1 rounded-lg border border-rose-500/20 flex items-center gap-1">
                    <i data-lucide="trending-down" class="w-3 h-3"></i> <?php echo $week_growth; ?>% এই সপ্তাহ
                </span>
                <?php endif; ?>
            </div>
            <div style="height:220px;position:relative;">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>

        <!-- Score Distribution Donut -->
        <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
            <h3 class="text-base font-black text-white tracking-tight mb-1">স্কোর বিতরণ</h3>
            <p class="text-slate-500 text-[8px] font-bold uppercase tracking-widest mb-4">% শ্রেণিতে ভাগ</p>
            <div style="height:160px;position:relative;" class="mb-4">
                <canvas id="donutChart"></canvas>
            </div>
            <div class="space-y-1.5">
                <?php
                $dist_colors = ['0-25'=>'#f43f5e','26-50'=>'#f59e0b','51-75'=>'#6366f1','76-100'=>'#10b981'];
                $dist_labels = ['0-25'=>'দুর্বল (০-২৫%)','26-50'=>'মাঝারি (২৬-৫০%)','51-75'=>'ভালো (৫১-৭৫%)','76-100'=>'চমৎকার (৭৬-১০০%)'];
                foreach ($score_dist as $k => $v): ?>
                <div class="flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1.5">
                        <div class="w-2.5 h-2.5 rounded-sm" style="background:<?php echo $dist_colors[$k]; ?>"></div>
                        <span class="text-slate-400"><?php echo $dist_labels[$k]; ?></span>
                    </div>
                    <span class="font-black text-white"><?php echo $v; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Exam Performance Bar Chart -->
        <div class="lg:col-span-2 bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
            <h3 class="text-base font-black text-white tracking-tight mb-1">পরীক্ষাওয়ারী পারফরম্যান্স</h3>
            <p class="text-slate-500 text-[8px] font-bold uppercase tracking-widest mb-5">সর্বোচ্চ ৮টি পরীক্ষা (attempt সংখ্যা)</p>
            <?php if (empty($top_exams)): ?>
                <div class="text-center py-10 text-slate-600 text-[10px] font-black uppercase tracking-widest">ডেটা নেই</div>
            <?php else: ?>
            <div class="space-y-3">
                <?php
                $max_att = max(array_column($top_exams, 'attempts')) ?: 1;
                foreach ($top_exams as $ex):
                    $pct_bar  = round(($ex['attempts'] / $max_att) * 100);
                    $pass_pct = $ex['attempts'] > 0 ? round(($ex['pass'] / $ex['attempts']) * 100) : 0;
                    $avg      = $ex['attempts'] > 0 ? number_format($ex['total_score'] / $ex['attempts'], 1) : '0';
                ?>
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-[10px] font-bold text-slate-300 truncate max-w-[60%]"><?php echo htmlspecialchars($ex['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <div class="flex gap-3 text-[9px] font-black">
                            <span class="text-slate-500"><?php echo $ex['attempts']; ?> attempt</span>
                            <span class="text-emerald-400"><?php echo $pass_pct; ?>% পাস</span>
                            <span class="text-amber-400">গড়: <?php echo $avg; ?></span>
                        </div>
                    </div>
                    <div class="h-2 bg-white/5 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-indigo-600 to-purple-600 rounded-full transition-all duration-1000" style="width:<?php echo $pct_bar; ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Hourly Heatmap -->
        <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
            <h3 class="text-base font-black text-white tracking-tight mb-1">পরীক্ষার সময় বিশ্লেষণ</h3>
            <p class="text-slate-500 text-[8px] font-bold uppercase tracking-widest mb-4">ঘণ্টা অনুযায়ী attempt</p>
            <div style="height:200px;position:relative;">
                <canvas id="hourChart"></canvas>
            </div>
            <?php
            $peak_hour = array_search(max($hour_dist), $hour_dist);
            $peak_label = $peak_hour < 12 ? $peak_hour . ':০০ AM' : ($peak_hour == 12 ? '১২:০০ PM' : ($peak_hour-12) . ':০০ PM');
            ?>
            <div class="mt-3 p-2.5 bg-indigo-600/10 rounded-xl border border-indigo-500/20 text-center">
                <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest mb-0.5">সবচেয়ে ব্যস্ত সময়</p>
                <p class="text-sm font-black text-indigo-400"><?php echo $peak_label; ?></p>
            </div>
        </div>
    </div>

    <!-- Detailed Exam Table -->
    <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
        <div class="flex justify-between items-center mb-5">
            <div>
                <h3 class="text-base font-black text-white tracking-tight">সকল পরীক্ষার বিস্তারিত রিপোর্ট</h3>
                <p class="text-slate-500 text-[8px] font-bold uppercase tracking-widest mt-0.5">সম্পূর্ণ পরিসংখ্যান</p>
            </div>
            <a href="<?php echo esc(url_for('/admin/results.php')); ?>" class="text-[8px] font-black text-indigo-400 bg-indigo-600/10 px-2.5 py-1 rounded-lg border border-indigo-500/20 hover:bg-indigo-600 hover:text-white transition-all">
                ফলাফল দেখুন →
            </a>
        </div>
        <div class="table-responsive">
            <table class="w-full text-[11px]">
                <thead>
                    <tr class="text-[8px] font-black text-slate-500 uppercase tracking-widest border-b border-white/5">
                        <th class="text-left py-3 px-2">পরীক্ষার নাম</th>
                        <th class="text-center py-3 px-2">Attempt</th>
                        <th class="text-center py-3 px-2">গড় স্কোর</th>
                        <th class="text-center py-3 px-2">পাস রেট</th>
                        <th class="text-center py-3 px-2">পারফরম্যান্স</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php foreach ($exam_stats as $ex):
                        $avg_ex   = $ex['attempts'] > 0 ? $ex['total_score'] / $ex['attempts'] : 0;
                        $pass_ex  = $ex['attempts'] > 0 ? ($ex['pass'] / $ex['attempts']) * 100 : 0;
                        $perf_w   = min(100, round($pass_ex));
                        $perf_col = $pass_ex >= 70 ? 'emerald' : ($pass_ex >= 40 ? 'amber' : 'rose');
                    ?>
                    <tr class="hover:bg-white/[0.03] transition-colors">
                        <td class="py-3 px-2 text-slate-300 font-bold max-w-[200px] truncate"><?php echo htmlspecialchars($ex['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="py-3 px-2 text-center text-white font-black"><?php echo $ex['attempts']; ?></td>
                        <td class="py-3 px-2 text-center text-amber-400 font-black"><?php echo number_format($avg_ex, 1); ?></td>
                        <td class="py-3 px-2 text-center font-black text-<?php echo $perf_col; ?>-400"><?php echo number_format($pass_ex, 1); ?>%</td>
                        <td class="py-3 px-2">
                            <div class="h-1.5 bg-white/5 rounded-full overflow-hidden w-20 mx-auto">
                                <div class="h-full bg-<?php echo $perf_col; ?>-500 rounded-full" style="width:<?php echo $perf_w; ?>%"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($exam_stats)): ?>
                    <tr><td colspan="5" class="text-center py-8 text-slate-600 font-black text-[9px] uppercase tracking-widest">কোনো ডেটা নেই</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
Chart.defaults.color = '#64748b';
Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';
Chart.defaults.font.family = "'Hind Siliguri', sans-serif";

// Daily line chart
const dailyLabels = <?php echo json_encode(array_map(fn($d) => date('d M', strtotime($d)), array_keys($daily))); ?>;
const dailyData   = <?php echo json_encode(array_values($daily)); ?>;

new Chart(document.getElementById('dailyChart'), {
    type: 'line',
    data: {
        labels: dailyLabels,
        datasets: [{
            label: 'Attempt',
            data: dailyData,
            borderColor: '#6366f1',
            backgroundColor: 'rgba(99,102,241,0.1)',
            fill: true,
            tension: 0.4,
            pointRadius: 3,
            pointBackgroundColor: '#6366f1',
            borderWidth: 2,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { maxTicksLimit: 8, font: { size: 9 } } },
            y: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { stepSize: 1, font: { size: 9 } }, beginAtZero: true }
        }
    }
});

// Donut chart
new Chart(document.getElementById('donutChart'), {
    type: 'doughnut',
    data: {
        labels: ['০-২৫%', '২৬-৫০%', '৫১-৭৫%', '৭৬-১০০%'],
        datasets: [{
            data: <?php echo json_encode(array_values($score_dist)); ?>,
            backgroundColor: ['#f43f5e','#f59e0b','#6366f1','#10b981'],
            borderWidth: 0,
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        cutout: '72%',
        plugins: { legend: { display: false } }
    }
});

// Hourly bar chart
const hourLabels = <?php echo json_encode(array_map(fn($h) => $h < 12 ? "{$h}am" : ($h == 12 ? '12pm' : ($h-12).'pm'), range(0,23))); ?>;
new Chart(document.getElementById('hourChart'), {
    type: 'bar',
    data: {
        labels: hourLabels,
        datasets: [{
            data: <?php echo json_encode(array_values($hour_dist)); ?>,
            backgroundColor: 'rgba(99,102,241,0.6)',
            borderRadius: 4,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size: 8 }, maxRotation: 0 } },
            y: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { font: { size: 8 } }, beginAtZero: true }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>
