<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

// Force no-cache so admin always sees fresh submission data
if (!headers_sent()) {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
}

require_once __DIR__ . '/../templates/admin_header.php';
require_admin();

// Force OPcache to read fresh file (important on InfinityFree/ProFreeHost)
if (function_exists('opcache_invalidate')) {
    @opcache_invalidate(STORAGE_PATH . '/submissions.json', true);
}
clearstatcache(true);

$exams = read_json('exams') ?: [];
$all_submissions_raw = read_json('submissions') ?: [];

// Guard: if somehow not array, default to empty
if (!is_array($all_submissions_raw)) $all_submissions_raw = [];
if (!is_array($exams)) $exams = [];

// Exam lookup map (id → title)
$exam_map = [];
foreach ($exams as $ex) {
    $exam_map[$ex['id'] ?? ''] = $ex['title'] ?? 'অজানা পরীক্ষা';
}

// Active Tab
$active_tab = $_GET['tab'] ?? 'results';
if (!in_array($active_tab, ['results', 'marksheet'])) $active_tab = 'results';

// Delete single result
if (isset($_POST['delete_result']) && csrf_verify()) {
    $del_id = clean_input($_POST['delete_result']);
    $all_submissions_raw = array_values(array_filter($all_submissions_raw, function($s) use ($del_id) {
        return ($s['id'] ?? '') !== $del_id;
    }));
    write_json('submissions', $all_submissions_raw);
    $redirect = url_for('/admin/results.php') . '?tab=results';
    if (!empty($_GET['exam_id'])) $redirect .= '&exam_id=' . urlencode($_GET['exam_id']);
    redirect($redirect);
}

// Filter by exam if ID provided
$exam_id = $_GET['exam_id'] ?? null;
$submissions = $all_submissions_raw;
if ($exam_id) {
    $submissions = array_values(array_filter($submissions, function($s) use ($exam_id) {
        return ($s['exam_id'] ?? '') === (string)$exam_id;
    }));
}

// Marksheet: Search
$search_roll  = trim($_GET['roll'] ?? '');
$search_name  = trim($_GET['name'] ?? '');
$student_subs = [];
$student_info = null;

if ($active_tab === 'marksheet' && ($search_roll !== '' || $search_name !== '')) {
    foreach ($all_submissions_raw as $s) {
        $match_roll = $search_roll === '' || stripos((string)($s['student_roll'] ?? ''), $search_roll) !== false;
        $match_name = $search_name === '' || stripos((string)($s['student_name'] ?? ''), $search_name) !== false;
        if ($match_roll && $match_name) {
            $student_subs[] = $s;
            if ($student_info === null) {
                $student_info = ['name' => $s['student_name'] ?? '', 'roll' => $s['student_roll'] ?? ''];
            }
        }
    }
    $student_subs = array_reverse($student_subs);
}

// Marksheet: Student list
$all_students = [];
foreach ($all_submissions_raw as $s) {
    $roll = $s['student_roll'] ?? '';
    if (!isset($all_students[$roll])) {
        $all_students[$roll] = ['name' => $s['student_name'] ?? '', 'roll' => $roll, 'attempts' => 0, 'total_score' => 0];
    }
    $all_students[$roll]['attempts']++;
    $all_students[$roll]['total_score'] += ($s['obtained_marks'] ?? 0);
}
usort($all_students, fn($a, $b) => $b['attempts'] <=> $a['attempts']);
$top_students = array_slice($all_students, 0, 20);

// Marksheet: Student stats
$stu_stats = null;
if (!empty($student_subs)) {
    $total_att = count($student_subs);
    $total_score = 0; $best = null; $worst = null; $exam_perf = [];
    foreach ($student_subs as $s) {
        $score = $s['obtained_marks'] ?? 0;
        $total_score += $score;
        $pct = ($score / max(1, $s['total_questions'] ?? 1)) * 100;
        if ($best  === null || $score > $best['score'])  $best  = ['score' => $score, 'pct' => $pct, 'exam' => $exam_map[$s['exam_id'] ?? ''] ?? 'অজানা'];
        if ($worst === null || $score < $worst['score']) $worst = ['score' => $score, 'pct' => $pct, 'exam' => $exam_map[$s['exam_id'] ?? ''] ?? 'অজানা'];
        $exam_perf[] = ['exam' => $exam_map[$s['exam_id'] ?? ''] ?? 'অজানা', 'score' => $score, 'total' => $s['total_questions'] ?? 0, 'pct' => $pct, 'date' => $s['submitted_at'] ?? ''];
    }
    $stu_stats = ['attempts' => $total_att, 'avg' => $total_att > 0 ? $total_score / $total_att : 0, 'best' => $best, 'worst' => $worst, 'trend' => array_slice($exam_perf, 0, 10)];
}

$results_tab_url   = url_for('/admin/results.php') . '?tab=results' . ($exam_id ? '&exam_id=' . urlencode($exam_id) : '');
$marksheet_tab_url = url_for('/admin/results.php') . '?tab=marksheet';
?>

<div class="space-y-6 animate-in fade-in duration-500">

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">ফলাফল ও মার্কশিট</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-2"></span>
                মোট <?php echo count($all_submissions_raw); ?>টি সাবমিশন রেকর্ড
            </p>
        </div>
        <?php if ($active_tab === 'results'): ?>
        <button onclick="window.print()" class="bg-white/5 text-slate-400 px-4 py-2 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all flex items-center text-[11px]">
            <i data-lucide="printer" class="w-4 h-4 mr-2"></i>
            প্রিন্ট করুন
        </button>
        <?php endif; ?>
    </div>

    <!-- Tab Switcher -->
    <div class="flex gap-1.5 bg-white/2 p-1.5 rounded-2xl border border-white/5 w-fit">
        <a href="<?php echo esc($results_tab_url); ?>"
           class="<?php echo $active_tab === 'results' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/20' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?> flex items-center gap-2 px-5 py-2.5 rounded-xl font-black text-[11px] transition-all">
            <i data-lucide="bar-chart-2" class="w-3.5 h-3.5"></i>
            পরীক্ষার ফলাফল
        </a>
        <a href="<?php echo esc($marksheet_tab_url); ?>"
           class="<?php echo $active_tab === 'marksheet' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/20' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?> flex items-center gap-2 px-5 py-2.5 rounded-xl font-black text-[11px] transition-all">
            <i data-lucide="users" class="w-3.5 h-3.5"></i>
            মার্কশিট
        </a>
    </div>

<?php if ($active_tab === 'results'): ?>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 stats-grid">
        <div class="bg-white/2 p-4 rounded-2xl border border-white/5">
            <h3 class="text-slate-500 text-[8px] font-bold uppercase mb-1">মোট অংশগ্রহণ</h3>
            <p class="text-xl font-black text-white"><?php echo count($submissions); ?></p>
        </div>
        <div class="bg-white/2 p-4 rounded-2xl border border-white/5">
            <h3 class="text-slate-500 text-[8px] font-bold uppercase mb-1">গড় নম্বর</h3>
            <p class="text-xl font-black text-indigo-400">
                <?php
                    $total = count($submissions);
                    if($total > 0) {
                        $marks = array_map(function($s) { return $s['obtained_marks'] ?? ($s['score'] ?? 0); }, $submissions);
                        $avg = array_sum($marks) / $total;
                        echo number_format($avg, 1);
                    } else echo '0';
                ?>
            </p>
        </div>
        <div class="bg-white/2 p-4 rounded-2xl border border-white/5">
            <h3 class="text-slate-500 text-[8px] font-bold uppercase mb-1">সর্বোচ্চ</h3>
            <p class="text-xl font-black text-emerald-400">
                <?php
                    if(!empty($submissions)) {
                        $marks = array_map(function($s) { return $s['obtained_marks'] ?? ($s['score'] ?? 0); }, $submissions);
                        echo number_format(max($marks), 1);
                    } else echo '0';
                ?>
            </p>
        </div>
        <div class="bg-white/2 p-4 rounded-2xl border border-white/5">
            <h3 class="text-slate-500 text-[8px] font-bold uppercase mb-1">পাস রেট (%)</h3>
            <p class="text-xl font-black text-rose-400">
                <?php
                    if($total > 0) {
                        $pass_count = count(array_filter($submissions, function($s) {
                            $score = $s['obtained_marks'] ?? ($s['score'] ?? 0);
                            $t = $s['total_questions'] ?? ($s['total'] ?? 1);
                            return ($score / max(1,$t)) >= 0.4;
                        }));
                        echo number_format(($pass_count / $total) * 100, 0) . '%';
                    } else echo '0%';
                ?>
            </p>
        </div>
    </div>

    <div class="bg-white/2 rounded-[1.5rem] border border-white/5 overflow-hidden">
        <div class="p-3 sm:p-4 border-b border-white/5 flex flex-col gap-3 bg-white/2">
            <div class="relative w-full">
                <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500"></i>
                <input type="text" id="studentSearch" placeholder="শিক্ষার্থীর নাম বা রোল দিয়ে খুঁজুন..." class="w-full bg-slate-900 border border-white/10 rounded-xl pl-10 pr-4 py-2 text-[11px] text-white outline-none focus:border-indigo-500 transition-all font-bold" style="font-size:16px;">
            </div>
            <div class="flex gap-2 flex-wrap">
                <select onchange="window.location.href=<?php echo json_encode(url_for('/admin/results.php')); ?>+'?tab=results&exam_id='+encodeURIComponent(this.value)" class="flex-1 min-w-0 bg-slate-900 border border-white/10 rounded-xl px-3 py-2 text-[11px] text-slate-400 outline-none focus:border-indigo-500 transition-all font-bold" style="font-size:16px;">
                    <option value="">সব পরীক্ষা</option>
                    <?php foreach($exams as $ex): ?>
                    <option value="<?php echo $ex['id']; ?>" <?php echo $exam_id == $ex['id'] ? 'selected' : ''; ?>><?php echo $ex['title']; ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="resultFilter" class="flex-1 min-w-0 bg-slate-900 border border-white/10 rounded-xl px-3 py-2 text-[11px] text-slate-400 outline-none focus:border-indigo-500 transition-all font-bold" style="font-size:16px;">
                    <option value="all">সব রেজাল্ট</option>
                    <option value="passed">শুধুমাত্র পাস</option>
                    <option value="failed">শুধুমাত্র ফেল</option>
                    <option value="toppers">টপার (৮০%+ মার্কস)</option>
                </select>
            </div>
        </div>
        <div class="table-responsive">
            <table class="w-full text-left">
                <thead class="bg-white/2">
                    <tr>
                        <th class="px-5 py-3 text-[9px] font-bold text-slate-500 uppercase">শিক্ষার্থী ও আইডি</th>
                        <th class="px-5 py-3 text-[9px] font-bold text-slate-500 uppercase">পরীক্ষার নাম</th>
                        <th class="px-5 py-3 text-[9px] font-bold text-slate-500 uppercase text-center">সময়</th>
                        <th class="px-5 py-3 text-[9px] font-bold text-slate-500 uppercase text-center">বিশ্লেষণ</th>
                        <th class="px-5 py-3 text-[9px] font-bold text-slate-500 uppercase text-center">নম্বর</th>
                        <th class="px-5 py-3 text-[9px] font-bold text-slate-500 uppercase text-right">পিডিএফ</th>
                        <th class="px-5 py-3 text-[9px] font-bold text-slate-500 uppercase text-center">মুছুন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php if(empty($submissions)): ?>
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500 text-[10px]">কোনো তথ্য পাওয়া যায়নি</td></tr>
                    <?php endif; ?>
                    <?php foreach(array_reverse($submissions) as $s): ?>
                    <tr class="hover:bg-white/2 transition-all group" data-name="<?php echo mb_strtolower(htmlspecialchars($s['student_name'] ?? '', ENT_QUOTES, 'UTF-8')); ?>" data-roll="<?php echo mb_strtolower(htmlspecialchars($s['student_roll'] ?? '', ENT_QUOTES, 'UTF-8')); ?>" data-marks="<?php echo floatval($s['obtained_marks'] ?? ($s['score'] ?? 0)); ?>" data-total="<?php echo max(1, intval($s['total_questions'] ?? ($s['total'] ?? 1))); ?>" data-exam="<?php echo htmlspecialchars($s['exam_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        <td class="px-5 py-4">
                            <div class="font-bold text-slate-200 text-sm group-hover:text-indigo-400 transition-colors"><?php echo htmlspecialchars($s['student_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="text-[9px] text-slate-500 font-bold uppercase tracking-widest mt-0.5">আইডি: <?php echo htmlspecialchars($s['student_roll'] ?? '', ENT_QUOTES, 'UTF-8'); ?><?php if(!empty($s['student_phone'])): ?> | <?php echo htmlspecialchars($s['student_phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="text-[10px] text-slate-300 font-bold leading-snug"><?php echo htmlspecialchars($exam_map[$s['exam_id'] ?? ''] ?? 'অজানা', ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="text-[8px] text-slate-500 font-black uppercase tracking-widest mt-0.5"><?php echo date('d M Y', strtotime($s['submitted_at'] ?? 'now')); ?></div>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <div class="text-[10px] text-slate-300 font-bold"><?php echo isset($s['submitted_at']) ? date('h:i A', strtotime($s['submitted_at'])) : 'N/A'; ?></div>
                            <div class="text-[8px] text-slate-500 font-black uppercase tracking-widest mt-0.5">
                                <?php
                                    $tt = $s['time_taken'] ?? 0;
                                    echo floor($tt/60) . 'm ' . ($tt%60) . 's';
                                ?>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                <span class="bg-emerald-500/5 text-emerald-400 px-1.5 py-0.5 rounded text-[10px] font-black border border-emerald-500/10">
                                    <?php echo $s['correct_count'] ?? ($s['score'] ?? 0); ?>✓
                                </span>
                                <span class="bg-rose-500/5 text-rose-400 px-1.5 py-0.5 rounded text-[10px] font-black border border-rose-500/10">
                                    <?php echo $s['wrong_count'] ?? 0; ?>✗
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="text-base font-black text-white">
                                <?php echo number_format($s['obtained_marks'] ?? ($s['score'] ?? 0), 1); ?>
                            </span>
                            <span class="text-[9px] font-black text-slate-500">/ <?php echo $s['total_questions'] ?? ($s['total'] ?? 0); ?></span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <a href="<?php echo esc(url_for('/api/generate_result_pdf.php?id=' . rawurlencode($s['id'] ?? ''))); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-3 py-1.5 bg-indigo-600/10 text-indigo-400 rounded-lg outline-none hover:bg-indigo-600 hover:text-white transition-all border border-indigo-500/20 text-[9px] font-black uppercase tracking-widest">
                                <i data-lucide="download-cloud" class="w-3.5 h-3.5"></i>
                                PDF
                            </a>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <button onclick="confirmDelete('<?php echo $s['id']; ?>','<?php echo addslashes(htmlspecialchars($s['student_name'], ENT_QUOTES)); ?>')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-500/10 text-rose-400 rounded-lg hover:bg-rose-600 hover:text-white transition-all border border-rose-500/20 text-[9px] font-black uppercase tracking-widest">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-[#0f172a] w-full max-w-sm rounded-[2rem] border border-white/5 shadow-2xl p-8 text-center">
            <div class="w-14 h-14 bg-rose-500/10 rounded-full flex items-center justify-center mx-auto mb-5 border border-rose-500/20">
                <i data-lucide="trash-2" class="w-6 h-6 text-rose-400"></i>
            </div>
            <h3 class="text-lg font-black text-white mb-2">ফলাফল মুছে ফেলবেন?</h3>
            <p class="text-slate-400 text-[11px] font-bold mb-1">আপনি কি এই ফলাফলটি ডিলিট করতে চান?</p>
            <p id="deleteStudentName" class="text-indigo-400 text-[12px] font-black mb-6"></p>
            <div class="flex gap-3">
                <button onclick="document.getElementById('deleteModal').classList.add('hidden')" class="flex-1 py-3 bg-white/5 text-slate-400 rounded-xl font-black text-xs border border-white/5 hover:bg-white/10 transition-all">বাতিল</button>
                <a id="deleteConfirmBtn" href="#" class="flex-1 py-3 bg-rose-600 text-white rounded-xl font-black text-xs hover:bg-rose-700 transition-all flex items-center justify-center">
                    হ্যাঁ, মুছুন
                </a>
            </div>
        </div>
    </div>

    <script>
        function confirmDelete(id, name) {
            document.getElementById('deleteStudentName').textContent = name;
            const base = <?php echo json_encode(url_for('/admin/results.php')); ?> + '?tab=results&delete_result=' + encodeURIComponent(id)<?php echo !empty($exam_id) ? " + '&exam_id=' + encodeURIComponent(" . json_encode((string)$exam_id) . ")" : ''; ?>;
            document.getElementById('deleteConfirmBtn').href = base;
            document.getElementById('deleteModal').classList.remove('hidden');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        const studentSearch = document.getElementById('studentSearch');
        const resultFilter  = document.getElementById('resultFilter');

        function filterTable() {
            const query  = studentSearch.value.toLocaleLowerCase('bn').trim();
            const filter = resultFilter.value;
            const rows   = document.querySelectorAll('tbody tr[data-name]');

            rows.forEach(row => {
                const name       = (row.dataset.name  || '').toLocaleLowerCase('bn');
                const roll       = (row.dataset.roll  || '').toLocaleLowerCase('bn');
                const marks      = parseFloat(row.dataset.marks || '0');
                const total      = parseFloat(row.dataset.total || '1');
                const percentage = marks / Math.max(1, total);

                let show = query === '' || name.includes(query) || roll.includes(query);

                if (show && filter !== 'all') {
                    if      (filter === 'passed')  show = percentage >= 0.4;
                    else if (filter === 'failed')  show = percentage <  0.4;
                    else if (filter === 'toppers') show = percentage >= 0.8;
                }

                row.style.display = show ? '' : 'none';
            });
        }

        if (studentSearch) studentSearch.addEventListener('input', filterTable);
        if (resultFilter)  resultFilter.addEventListener('change', filterTable);
    </script>

<?php else: ?>

    <!-- MARKSHEET TAB -->
    <form method="get" class="bg-white/5 p-5 rounded-[2rem] border border-white/5">
        <input type="hidden" name="tab" value="marksheet">
        <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest mb-3">শিক্ষার্থী খুঁজুন</p>
        <div class="flex gap-3 flex-col md:flex-row">
            <input type="text" name="roll" value="<?php echo htmlspecialchars($search_roll, ENT_QUOTES, 'UTF-8'); ?>"
                   placeholder="রোল নম্বর (যেমন: 101)" class="flex-1 bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-[12px] text-white outline-none focus:border-emerald-500 transition-all font-bold" style="font-size:16px;">
            <input type="text" name="name" value="<?php echo htmlspecialchars($search_name, ENT_QUOTES, 'UTF-8'); ?>"
                   placeholder="শিক্ষার্থীর নাম" class="flex-1 bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-[12px] text-white outline-none focus:border-emerald-500 transition-all font-bold" style="font-size:16px;">
            <button type="submit" class="bg-emerald-600 text-white px-6 py-3 rounded-xl font-black text-[12px] hover:bg-emerald-500 active:scale-95 transition-all flex items-center gap-2 whitespace-nowrap">
                <i data-lucide="search" class="w-4 h-4"></i> খুঁজুন
            </button>
            <?php if ($search_roll || $search_name): ?>
            <a href="<?php echo esc(url_for('/admin/results.php')); ?>?tab=marksheet" class="px-5 py-3 rounded-xl font-black text-[12px] text-slate-400 bg-white/5 border border-white/10 hover:bg-white/10 transition-all flex items-center gap-2 whitespace-nowrap">
                <i data-lucide="x" class="w-4 h-4"></i> রিসেট
            </a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($search_roll !== '' || $search_name !== ''): ?>
        <?php if (empty($student_subs)): ?>
        <div class="text-center py-16 bg-white/5 rounded-[2rem] border border-white/5">
            <i data-lucide="user-x" class="w-10 h-10 text-slate-700 mx-auto mb-3"></i>
            <p class="text-slate-500 font-black text-[10px] uppercase tracking-widest">কোনো শিক্ষার্থী পাওয়া যায়নি।</p>
        </div>
        <?php else: ?>

        <!-- Student Profile Card -->
        <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
            <div class="flex items-center gap-5 mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-emerald-600 to-teal-600 rounded-2xl flex items-center justify-center text-white text-2xl font-black shadow-lg shadow-emerald-600/20 flex-shrink-0">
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
                            <th class="text-center py-3 px-2">PDF</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($student_subs as $s):
                            $pct_s = (($s['obtained_marks'] ?? 0) / max(1, $s['total_questions'] ?? 1)) * 100;
                            $g     = $pct_s >= 80 ? ['A+','emerald'] : ($pct_s >= 65 ? ['A','indigo'] : ($pct_s >= 50 ? ['B','amber'] : ($pct_s >= 35 ? ['C','orange'] : ['D','rose'])));
                        ?>
                        <tr class="hover:bg-white/[0.03] transition-colors">
                            <td class="py-3 px-2 text-slate-300 font-bold max-w-[180px] truncate"><?php echo htmlspecialchars($exam_map[$s['exam_id'] ?? ''] ?? 'অজানা', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="py-3 px-2 text-center text-white font-black"><?php echo number_format($s['obtained_marks'] ?? 0, 1); ?></td>
                            <td class="py-3 px-2 text-center text-emerald-400 font-black"><?php echo $s['correct_count'] ?? '-'; ?></td>
                            <td class="py-3 px-2 text-center text-rose-400 font-black"><?php echo $s['wrong_count'] ?? '-'; ?></td>
                            <td class="py-3 px-2 text-center font-black text-<?php echo $g[1]; ?>-400"><?php echo $g[0]; ?></td>
                            <td class="py-3 px-2 text-center text-slate-500"><?php echo !empty($s['submitted_at']) ? date('d M Y', strtotime($s['submitted_at'])) : '-'; ?></td>
                            <td class="py-3 px-2 text-center">
                                <a href="<?php echo esc(url_for('/api/generate_result_pdf.php?id=' . rawurlencode($s['id'] ?? ''))); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-600/10 text-emerald-400 rounded-lg hover:bg-emerald-600 hover:text-white transition-all border border-emerald-500/20 text-[8px] font-black uppercase tracking-widest">
                                    <i data-lucide="download-cloud" class="w-3 h-3"></i> PDF
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
        <script>
        <?php if (count($stu_stats['trend']) > 1): ?>
        const trendData   = <?php echo json_encode(array_map(fn($e) => round($e['pct'], 1), array_reverse($stu_stats['trend']))); ?>;
        const trendLabels = <?php echo json_encode(array_map(fn($e) => date('d M', strtotime($e['date'])), array_reverse($stu_stats['trend']))); ?>;
        Chart.defaults.color       = '#64748b';
        Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';
        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: { labels: trendLabels, datasets: [{ data: trendData, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.15)', fill: true, tension: 0.4, pointRadius: 4, pointBackgroundColor: '#10b981', borderWidth: 2 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false }, ticks: { font: { size: 9 } } }, y: { min: 0, max: 100, grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { font: { size: 9 }, callback: v => v + '%' } } } }
        });
        <?php endif; ?>
        </script>

        <?php endif; ?>

    <?php else: ?>

    <!-- Default: Active Students List -->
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
                            <a href="?tab=marksheet&roll=<?php echo urlencode($stu['roll']); ?>" class="text-[8px] font-black text-emerald-400 bg-emerald-600/10 px-2.5 py-1 rounded-lg border border-emerald-500/20 hover:bg-emerald-600 hover:text-white transition-all">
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

<?php endif; ?>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>
