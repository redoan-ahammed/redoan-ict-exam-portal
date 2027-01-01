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

$cqs = read_json('cq_questions');
$subjects = read_json('subjects');
$chapters = read_json('chapters');

// Filter logic
$sub_id = $_GET['subject_id'] ?? '';
$ch_id = $_GET['chapter_id'] ?? '';
$search = $_GET['search'] ?? '';

$filtered_cqs = $cqs;
if ($sub_id) $filtered_cqs = array_filter($filtered_cqs, function($q) use ($sub_id) { return $q['subject_id'] == $sub_id; });
if ($ch_id) $filtered_cqs = array_filter($filtered_cqs, function($q) use ($ch_id) { return $q['chapter_id'] == $ch_id; });
if ($search) {
    $fn = function_exists('mb_stripos') ? 'mb_stripos' : 'stripos';
    $filtered_cqs = array_filter($filtered_cqs, function($q) use ($search, $fn) {
        return $fn($q['title'] ?? '', $search) !== false || 
               $fn($q['stimulus'] ?? '', $search) !== false ||
               $fn($q['topic'] ?? '', $search) !== false ||
               $fn($q['q_ka'] ?? '', $search) !== false ||
               $fn($q['q_kha'] ?? '', $search) !== false ||
               $fn($q['q_ga'] ?? '', $search) !== false ||
               $fn($q['q_gha'] ?? '', $search) !== false;
    });
}

$incomplete_count = 0;
foreach ($filtered_cqs as $cq) {
    $qka = trim((string)($cq['q_ka'] ?? ''));
    $qkha = trim((string)($cq['q_kha'] ?? ''));
    $qga = trim((string)($cq['q_ga'] ?? ''));
    $qgha = trim((string)($cq['q_gha'] ?? ''));
    if ($qka === '' || $qkha === '' || $qga === '' || $qgha === '') {
        $incomplete_count++;
    }
}

$incomplete_filter = isset($_GET['incomplete']) && $_GET['incomplete'] === '1';

if ($incomplete_filter) {
    $filtered_cqs = array_filter($filtered_cqs, function($cq) {
        $qka = trim((string)($cq['q_ka'] ?? ''));
        $qkha = trim((string)($cq['q_kha'] ?? ''));
        $qga = trim((string)($cq['q_ga'] ?? ''));
        $qgha = trim((string)($cq['q_gha'] ?? ''));
        return ($qka === '' || $qkha === '' || $qga === '' || $qgha === '');
    });
}

// Delete logic
if (isset($_POST['delete']) && csrf_verify()) {
    $id = $_POST['delete'];
    $cqs = array_filter($cqs, function($q) use ($id) { return $q['id'] !== $id; });
    write_json('cq_questions', array_values($cqs));
    redirect('/admin/cq_list.php?msg=deleted');
    exit;
}
    // Simple Pagination
    $per_page = 10;
    $total_rows = count($filtered_cqs);
    $total_pages = ceil($total_rows / $per_page);
    $current_page_num = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $start_index = ($current_page_num - 1) * $per_page;
    $paginated_cqs = array_slice(array_reverse($filtered_cqs), $start_index, $per_page);
?>

<div class="space-y-6 animate-in fade-in duration-500">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">CQ ব্যাংক (Creative)</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full mr-2"></span>
                টোটাল <?php echo count($cqs); ?>টি সৃজনশীল প্রশ্ন এভেইলএবল
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="exportSelected()" class="bg-emerald-600 text-white px-5 py-2.5 rounded-xl font-black shadow-lg shadow-emerald-600/20 hover:scale-[1.02] transition-all flex items-center text-[11px]">
                <i data-lucide="printer" class="w-4 h-4 mr-2"></i>
                সিলেক্টেড PDF এক্সপোর্ট
            </button>
            <a href="<?php echo esc(url_for('/admin/cq_editor.php')); ?>" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl font-black shadow-lg shadow-indigo-600/20 hover:scale-[1.02] transition-all flex items-center text-[11px]">
                <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                নতুন CQ
            </a>
            <a href="<?php echo esc(url_for('/admin/cq_import.php')); ?>" class="bg-white/5 text-slate-400 px-4 py-2.5 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all flex items-center text-[11px]">
                <i data-lucide="upload-cloud" class="w-4 h-4 mr-2"></i>
                ইম্পোর্ট
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white/2 p-4 rounded-[1.5rem] border border-white/5">
        <form action="" method="GET" class="flex flex-wrap items-center gap-4">
            <select name="subject_id" class="p-2.5 text-[11px] rounded-xl outline-none">
                <option value="">সব বিষয়</option>
                <?php foreach($subjects as $s): ?>
                <option value="<?php echo $s['id']; ?>" <?php echo $sub_id == $s['id'] ? 'selected' : ''; ?>><?php echo $s['name']; ?></option>
                <?php endforeach; ?>
            </select>
            <select name="chapter_id" class="p-2.5 text-[11px] rounded-xl outline-none">
                <option value="">সব অধ্যায়</option>
                <?php foreach(array_filter($chapters, function($ch) use ($sub_id) { return $sub_id === '' || ($ch['subject_id'] ?? '') == $sub_id; }) as $ch): ?>
                <option value="<?php echo $ch['id']; ?>" <?php echo $ch_id == $ch['id'] ? 'selected' : ''; ?>><?php echo $ch['name']; ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="সার্চ টাইটেল..." class="p-2.5 text-[11px] rounded-xl outline-none flex-1 min-w-[150px]">
            <button type="submit" class="bg-indigo-600/10 text-indigo-400 p-2.5 rounded-xl border border-indigo-500/20 text-[11px] font-black hover:bg-indigo-600 hover:text-white transition-all">
                ফিল্টার করুন
            </button>
            <?php
                $inc_url_params = ['subject_id' => $sub_id, 'chapter_id' => $ch_id, 'search' => $search, 'incomplete' => '1'];
                $all_url_params = ['subject_id' => $sub_id, 'chapter_id' => $ch_id, 'search' => $search];
            ?>
            <a href="?<?php echo http_build_query($incomplete_filter ? $all_url_params : $inc_url_params); ?>"
               class="flex items-center gap-1.5 px-3 py-2.5 rounded-xl font-black text-[11px] transition-all whitespace-nowrap
                       <?php echo $incomplete_filter ? 'bg-amber-500 text-white shadow-lg shadow-amber-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20 hover:bg-amber-500/20'; ?>">
                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                অসম্পূর্ণ
                <?php if($incomplete_count > 0): ?>
                <span class="<?php echo $incomplete_filter ? 'bg-white/20' : 'bg-amber-500/20'; ?> px-1.5 py-0.5 rounded-md"><?php echo $incomplete_count; ?></span>
                <?php endif; ?>
            </a>
        </form>
    </div>

    <!-- CQ List -->
    <form id="exportForm" action="<?php echo esc(url_for('/api/generate_cq_pdf.php')); ?>" method="GET" target="_blank">
        <div class="grid grid-cols-1 gap-4">
            <?php if(empty($paginated_cqs)): ?>
            <div class="bg-white/2 p-12 rounded-[2rem] text-center border border-white/5">
                <p class="text-slate-500 font-bold text-[11px] uppercase italic">কোনো সৃজনশীল প্রশ্ন পাওয়া যায়নি</p>
            </div>
            <?php else: ?>
            <div class="flex items-center gap-3 px-4 py-2 bg-white/5 rounded-xl border border-white/5 mb-2">
                <input type="checkbox" id="selectAll" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                <label for="selectAll" class="text-[10px] font-black text-slate-400 uppercase tracking-widest cursor-pointer">সবগুলো সিলেক্ট করুন</label>
            </div>
            <div class="flex flex-wrap items-center gap-3 px-4 py-2.5 bg-white/5 rounded-xl border border-white/5 mb-3">
                <label for="answer_count" class="text-[10px] font-black text-slate-400 uppercase tracking-widest">লিখতে হবে</label>
                <input type="number" id="answer_count" name="answer_count" min="1" value="1" class="w-24 p-2 text-[11px]">
                <span class="text-[9px] text-slate-500 font-bold uppercase">টি প্রশ্ন</span>
            </div>
            <?php foreach($paginated_cqs as $cq): 
                $sub = array_filter($subjects, function($s) use ($cq) { return ($s['id'] ?? '') == ($cq['subject_id'] ?? ''); });
                $sub_name = empty($sub) ? 'N/A' : reset($sub)['name'];
                $ch = array_filter($chapters, function($c) use ($cq) { return ($c['id'] ?? '') == ($cq['chapter_id'] ?? ''); });
                $ch_name = empty($ch) ? 'N/A' : reset($ch)['name'];
                
                $is_incomplete = trim((string)($cq['q_ka'] ?? '')) === '' || 
                                 trim((string)($cq['q_kha'] ?? '')) === '' || 
                                 trim((string)($cq['q_ga'] ?? '')) === '' || 
                                 trim((string)($cq['q_gha'] ?? '')) === '';
            ?>
            <div class="bg-white/2 p-5 rounded-[1.5rem] border border-white/5 hover:border-indigo-500/30 transition-all group overflow-hidden flex gap-4 <?php echo $is_incomplete ? 'bg-amber-500/[0.04] border-l-2 border-l-amber-500/40' : ''; ?>">
                 <div class="pt-1">
                    <input type="checkbox" name="ids[]" value="<?php echo htmlspecialchars($cq['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="cq-checkbox w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                 </div>
                 <div class="flex-1">
                     <div class="flex flex-col sm:flex-row justify-between items-start gap-4 mb-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="bg-indigo-500/5 text-indigo-400 px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-widest border border-indigo-500/10"><?php echo $sub_name; ?></span>
                                <span class="bg-purple-500/5 text-purple-400 px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-widest border border-purple-500/10"><?php echo $ch_name; ?></span>
                                <?php if(!empty($cq['image'])): ?>
                                <span class="bg-emerald-500/5 text-emerald-400 px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-widest border border-emerald-500/10 flex items-center">
                                    <i data-lucide="image" class="w-2.5 h-2.5 mr-1"></i> IMAGE
                                </span>
                                <?php endif; ?>
                            </div>
                            <h3 class="text-sm font-black text-white tracking-tight truncate pr-4"><?php echo htmlspecialchars($cq['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
                        </div>
                        <div class="flex gap-1.5 shrink-0">
                            <a href="<?php echo esc(url_for('/admin/cq_editor.php?id=' . rawurlencode($cq['id'] ?? ''))); ?>" class="p-2 bg-white/5 text-slate-400 rounded-lg hover:bg-indigo-600 hover:text-white transition-all shadow-sm" title="Edit">
                                <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="?delete=<?php echo htmlspecialchars($cq['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" onclick="return confirm('মুছে ফেলতে চান?')" class="p-2 bg-white/5 text-slate-400 rounded-lg hover:bg-rose-500 hover:text-white transition-all shadow-sm" title="Delete">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                     </div>

                     <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <?php foreach(['ক' => 'q_ka', 'খ' => 'q_kha', 'গ' => 'q_ga', 'ঘ' => 'q_gha'] as $label => $key): ?>
                        <div class="p-2.5 bg-slate-900 border border-white/5 rounded-xl group/q hover:border-white/10 transition-all">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="w-4 h-4 bg-white/5 rounded flex items-center justify-center text-[8px] font-black text-slate-500"><?php echo $label; ?></span>
                                <p class="text-[9px] text-slate-200 font-bold line-clamp-1 group-hover/q:text-white"><?php echo $cq[$key] ?? 'N/A'; ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                     </div>
                 </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </form>

    <script>
        const selectAll = document.getElementById('selectAll');
        const answerCountInput = document.getElementById('answer_count');

        function getCheckedCount() {
            return document.querySelectorAll('.cq-checkbox:checked').length;
        }

        function syncAnswerCountBounds() {
            if (!answerCountInput) return;
            const checked = getCheckedCount();
            const safeMax = checked > 0 ? checked : 1;
            answerCountInput.max = String(safeMax);
            if (Number(answerCountInput.value || 0) > safeMax || Number(answerCountInput.value || 0) < 1) {
                answerCountInput.value = String(safeMax);
            }
        }

        selectAll?.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.cq-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
            syncAnswerCountBounds();
        });

        document.querySelectorAll('.cq-checkbox').forEach(cb => {
            cb.addEventListener('change', syncAnswerCountBounds);
        });

        answerCountInput?.addEventListener('input', function() {
            const max = Number(this.max || 1);
            const v = Number(this.value || 1);
            if (v < 1) this.value = '1';
            if (v > max) this.value = String(max);
        });

        function exportSelected() {
            const checkboxes = document.querySelectorAll('.cq-checkbox:checked');
            if (checkboxes.length === 0) {
                alert('অনুগ্রহ করে অন্তত একটি প্রশ্ন সিলেক্ট করুন!');
                return;
            }
            syncAnswerCountBounds();
            document.getElementById('exportForm').submit();
        }

        syncAnswerCountBounds();
    </script>

    <!-- Pagination -->
    <?php if($total_pages > 1): ?>
    <div class="flex items-center justify-between p-4 bg-white/2 rounded-2xl border border-white/5">
        <p class="text-[9px] text-slate-500 font-black italic">ধাপ <?php echo $current_page_num; ?> / <?php echo $total_pages; ?></p>
        <div class="flex gap-1">
            <?php if($current_page_num > 1): ?>
                <a href="?page=<?php echo $current_page_num - 1; ?>&subject_id=<?php echo $sub_id; ?>&chapter_id=<?php echo $ch_id; ?>" class="px-3 py-1.5 bg-white/5 text-slate-400 rounded-lg hover:bg-white/10 text-[9px] font-bold">আগের</a>
            <?php endif; ?>
            <?php if($current_page_num < $total_pages): ?>
                <a href="?page=<?php echo $current_page_num + 1; ?>&subject_id=<?php echo $sub_id; ?>&chapter_id=<?php echo $ch_id; ?>" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-[9px] font-bold">পরবর্তী</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>