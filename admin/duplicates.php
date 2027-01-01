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

$type = $_GET['type'] ?? 'mcq';
$questions = [];
$duplicate_groups = [];

if ($type === 'mcq') {
    // For MCQ, we check per subject to be efficient
    $subjects = read_json('subjects');
    foreach($subjects as $s) {
        $sub_questions = read_questions($s['id']);
        $groups = find_duplicates($sub_questions);
        foreach($groups as $g) $duplicate_groups[] = $g;
    }
} else {
    $cqs = read_json('cq_questions');
    // For CQ, we use a slightly different comparison
    $duplicate_groups = find_cq_duplicates($cqs);
}

function find_cq_duplicates($cqs) {
    $duplicates = [];
    $processed  = [];

    // Pre-compute normalized fields
    $meta = [];
    foreach ($cqs as $q) {
        $normTitle    = normalize_text($q['title']    ?? '');
        $normStimulus = normalize_text($q['stimulus'] ?? '');

        // Collect sub-question texts
        $subTexts = [];
        foreach ($q['questions'] ?? [] as $sq) {
            $t = normalize_text($sq['text'] ?? ($sq['question'] ?? ''));
            if ($t !== '') $subTexts[] = $t;
        }

        $meta[$q['id']] = [
            'normTitle'    => $normTitle,
            'normStimulus' => $normStimulus,
            'subTexts'     => $subTexts,
            'fingerprint'  => $normTitle . '||' . $normStimulus . '||' . implode('|', $subTexts),
        ];
    }

    foreach ($cqs as $i => $q1) {
        if (in_array($q1['id'], $processed)) continue;
        $group = [$q1];
        $m1    = $meta[$q1['id']];

        foreach ($cqs as $j => $q2) {
            if ($i === $j || in_array($q2['id'], $processed)) continue;
            $m2 = $meta[$q2['id']];

            $isDuplicate = false;

            // Rule 1: Full fingerprint exact match
            if ($m1['fingerprint'] !== '' && $m1['fingerprint'] === $m2['fingerprint']) {
                $isDuplicate = true;
            }

            if (!$isDuplicate) {
                // Rule 2: Exact title match
                if ($m1['normTitle'] !== '' && $m1['normTitle'] === $m2['normTitle']) {
                    $isDuplicate = true;
                }
            }

            if (!$isDuplicate) {
                // Rule 3: Exact stimulus match
                if ($m1['normStimulus'] !== '' && $m1['normStimulus'] === $m2['normStimulus']) {
                    $isDuplicate = true;
                }
            }

            if (!$isDuplicate) {
                // Rule 4: High similarity on BOTH title AND stimulus (≥92% each)
                $simTitle    = get_similarity($m1['normTitle'],    $m2['normTitle']);
                $simStimulus = get_similarity($m1['normStimulus'], $m2['normStimulus']);

                if ($simTitle >= 92 && $simStimulus >= 92) {
                    $isDuplicate = true;
                } elseif ($simStimulus >= 95) {
                    // Rule 5: Stimulus alone very high
                    $isDuplicate = true;
                } elseif ($simTitle >= 95) {
                    // Rule 6: Title alone very high
                    $isDuplicate = true;
                }
            }

            if (!$isDuplicate && !empty($m1['subTexts']) && !empty($m2['subTexts'])) {
                // Rule 7: ≥50% sub-questions match exactly
                $matchCount = 0;
                foreach ($m1['subTexts'] as $st) {
                    if (in_array($st, $m2['subTexts'])) $matchCount++;
                }
                $minSubs = min(count($m1['subTexts']), count($m2['subTexts']));
                if ($minSubs > 0 && ($matchCount / $minSubs) >= 0.5) {
                    $isDuplicate = true;
                }
            }

            if ($isDuplicate) {
                $group[]     = $q2;
                $processed[] = $q2['id'];
            }
        }

        if (count($group) > 1) {
            $duplicates[] = $group;
        }
        $processed[] = $q1['id'];
    }
    return $duplicates;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id_to_delete = $_POST['delete_id'];
    $file = ($type === 'mcq') ? 'questions' : 'cq_questions';
    
    if ($type === 'mcq') {
        // Find which subject file it's in
        $subjects = read_json('subjects');
        foreach($subjects as $s) {
            $qs = read_questions($s['id']);
            $new_qs = array_filter($qs, function($q) use ($id_to_delete) { return $q['id'] !== $id_to_delete; });
            if (count($qs) !== count($new_qs)) {
                write_questions($s['id'], array_values($new_qs));
                break;
            }
        }
    } else {
        $all_cqs = read_json('cq_questions');
        $new_all = array_filter($all_cqs, function($q) use ($id_to_delete) { return $q['id'] !== $id_to_delete; });
        write_json('cq_questions', array_values($new_all));
    }
    
    $message = 'success:প্রশ্নটি সফলভাবে মুছে ফেলা হয়েছে!';
    redirect("/admin/duplicates.php?type=$type&msg=deleted");
    exit;
}
?>

<div class="space-y-10 animate-in fade-in duration-700">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">ডুপ্লিকেট প্রশ্ন</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full mr-2"></span>
                সিস্টেমের সকল ডুপ্লিকেট প্রশ্ন খুঁজে বের করুন
            </p>
        </div>
        <div class="flex bg-white/5 p-1.5 rounded-2xl border border-white/5">
            <a href="?type=mcq" class="px-6 py-2.5 rounded-xl text-sm font-black transition-all <?php echo $type == 'mcq' ? 'bg-indigo-600 text-white shadow-xl' : 'text-slate-500 hover:text-white'; ?>">MCQ</a>
            <a href="?type=cq" class="px-6 py-2.5 rounded-xl text-sm font-black transition-all <?php echo $type == 'cq' ? 'bg-indigo-600 text-white shadow-xl' : 'text-slate-500 hover:text-white'; ?>">CQ</a>
        </div>
    </div>

    <!-- Stats summary -->
    <div class="bg-amber-500/10 border border-amber-500/20 p-5 sm:p-8 rounded-[2rem] sm:rounded-[3rem] backdrop-blur-xl flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="w-16 h-16 bg-amber-500/10 text-amber-500 rounded-3xl flex items-center justify-center border border-amber-500/20">
                <i data-lucide="alert-triangle" class="w-8 h-8"></i>
            </div>
            <div>
                <h3 class="text-2xl font-black text-white"><?php echo count($duplicate_groups); ?>টি সম্ভাব্য ডুপ্লিকেট গ্রুপ</h3>
                <p class="text-amber-500/70 text-sm font-bold uppercase tracking-wider">সিস্টেম স্ক্যান সম্পন্ন হয়েছে</p>
            </div>
        </div>
        <a href="<?php echo esc(url_for('/admin/index.php')); ?>" class="bg-white/5 text-slate-400 px-6 py-3 rounded-xl text-xs font-bold uppercase tracking-widest hover:bg-white/10 transition-all text-center shrink-0">ড্যাশবোর্ড</a>
    </div>

    <?php if(empty($duplicate_groups)): ?>
        <div class="bg-white/5 p-24 rounded-[4rem] text-center border border-white/5 shadow-2xl relative overflow-hidden">
             <div class="absolute -top-24 -right-24 w-64 h-64 bg-emerald-500/5 rounded-full blur-[100px]"></div>
            <div class="w-24 h-24 bg-emerald-500/10 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-8 border border-emerald-500/20 shadow-2xl shadow-emerald-500/10">
                <i data-lucide="shield-check" class="w-12 h-12"></i>
            </div>
            <h3 class="text-3xl font-black text-white uppercase italic tracking-tighter">সিস্টেম ক্লিন!</h3>
            <p class="text-slate-500 mt-4 font-medium max-w-md mx-auto">চমৎকার! আপনার প্রশ্ন ব্যাংকে বর্তমানে কোনো ডুপ্লিকেট প্রশ্ন নেই। সিস্টেম একদম নির্ভুল এবং পরিষ্কার।</p>
        </div>
    <?php else: ?>
        <div class="space-y-8">
            <?php foreach($duplicate_groups as $index => $group): ?>
            <div class="bg-white/5 rounded-[3rem] border border-white/5 shadow-2xl overflow-hidden backdrop-blur-xl group hover:border-amber-500/30 transition-all">
                <div class="bg-white/[0.03] px-4 sm:px-10 py-4 sm:py-6 border-b border-white/5 flex flex-wrap justify-between items-center gap-3">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-amber-500/10 text-amber-500 rounded-xl flex items-center justify-center mr-4 border border-amber-500/20">
                             <span class="font-black text-xs">#<?php echo $index + 1; ?></span>
                        </div>
                        <span class="text-white font-black uppercase tracking-widest text-[10px]">
                            <?php echo count($group); ?>টি কাছাকাছি প্রশ্ন পাওয়া গেছে
                        </span>
                    </div>
                </div>
                <div class="p-4 space-y-4">
                    <?php foreach($group as $q): ?>
                    <div class="p-8 bg-white/[0.02] rounded-[2.5rem] border border-white/5 flex flex-col md:flex-row justify-between items-start md:items-center hover:bg-white/[0.04] transition-all gap-6">
                        <div class="flex-1">
                            <div class="text-slate-200 font-bold text-lg mb-3 leading-relaxed"><?php echo $type === 'mcq' ? $q['question'] : $q['title']; ?></div>
                            <div class="flex flex-wrap gap-3">
                                <span class="bg-slate-900 border border-white/10 text-[9px] font-black text-slate-500 px-3 py-1.5 rounded-lg uppercase tracking-widest">UID: <?php echo $q['id']; ?></span>
                                <span class="bg-indigo-600/10 text-indigo-400 border border-indigo-500/20 text-[9px] font-black px-3 py-1.5 rounded-lg uppercase tracking-widest italic"><?php echo $type; ?></span>
                            </div>
                        </div>
                        <div class="flex shrink-0">
                             <form action="" method="POST" onsubmit="return confirm('আপনি কি নিশ্চিত যে এই প্রশ্নটি ডিলিট করতে চান?')">
                                <input type="hidden" name="delete_id" value="<?php echo $q['id']; ?>">
                                <input type="hidden" name="type" value="<?php echo $type; ?>">
                                <button type="submit" class="bg-rose-600 p-4 rounded-2xl text-white shadow-2xl shadow-rose-600/30 hover:bg-rose-700 transition-all">
                                    <i data-lucide="trash-2" class="w-6 h-6"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>