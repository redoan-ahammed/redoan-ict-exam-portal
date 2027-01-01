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

$exams = read_json('exams');
$subjects = read_json('subjects');
$submissions = read_json('submissions');

?>

<div class="space-y-6 animate-in fade-in duration-500">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">এক্সপোর্ট সেন্টার</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-2"></span>
                আপনার ডেটা PDF এবং অফলাইন ফরম্যাটে এক্সপোর্ট করুন
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- MCQ Bank Export -->
        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 space-y-4 hover:border-indigo-500/30 transition-all group">
            <div class="w-12 h-12 bg-indigo-600/10 text-indigo-400 rounded-2xl flex items-center justify-center border border-indigo-500/20 group-hover:scale-110 transition-transform">
                <i data-lucide="help-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <h3 class="text-lg font-black text-white tracking-tight">MCQ ব্যাংক এক্সপোর্ট</h3>
                <p class="text-slate-500 text-[10px] font-bold uppercase tracking-widest mt-1">পুরো প্রশ্ন ব্যাংক ডাউনলোড করুন</p>
            </div>
            <div class="space-y-2 pt-2">
                <?php foreach($subjects as $sub): ?>
                <a href="<?php echo esc(url_for('/admin/export_questions.php?subject_id=' . rawurlencode($sub['id'] ?? '') . '&format=pdf')); ?>" class="flex items-center justify-between p-3 bg-white/5 rounded-xl hover:bg-white/10 transition-all border border-white/5">
                    <span class="text-[11px] font-bold text-slate-300"><?php echo $sub['name']; ?></span>
                    <i data-lucide="download" class="w-3.5 h-3.5 text-indigo-400"></i>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Exam Paper Export -->
        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 space-y-4 hover:border-purple-500/30 transition-all group">
            <div class="w-12 h-12 bg-purple-600/10 text-purple-400 rounded-2xl flex items-center justify-center border border-purple-500/20 group-hover:scale-110 transition-transform">
                <i data-lucide="printer" class="w-6 h-6"></i>
            </div>
            <div>
                <h3 class="text-lg font-black text-white tracking-tight">পরীক্ষা শিট এক্সপোর্ট</h3>
                <p class="text-slate-500 text-[10px] font-bold uppercase tracking-widest mt-1">তৈরি করা পরীক্ষার প্রশ্ন ডাউনলোড</p>
            </div>
            <div class="space-y-2 pt-2 max-h-60 overflow-y-auto no-scrollbar">
                <?php if(empty($exams)): ?>
                    <p class="text-[10px] text-slate-600 font-bold text-center py-4">কোন পরীক্ষা পাওয়া যায়নি</p>
                <?php endif; ?>
                <?php foreach(array_reverse($exams) as $ex): ?>
                <a href="<?php echo esc(url_for('/api/generate_exam_paper.php?id=' . rawurlencode($ex['id'] ?? ''))); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between p-3 bg-white/5 rounded-xl hover:bg-white/10 transition-all border border-white/5">
                    <span class="text-[11px] font-bold text-slate-300 truncate pr-4"><?php echo $ex['title']; ?></span>
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-purple-400"></i>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Result/Marksheet Export -->
        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 space-y-4 hover:border-emerald-500/30 transition-all group">
            <div class="w-12 h-12 bg-emerald-600/10 text-emerald-400 rounded-2xl flex items-center justify-center border border-emerald-500/20 group-hover:scale-110 transition-transform">
                <i data-lucide="award" class="w-6 h-6"></i>
            </div>
            <div>
                <h3 class="text-lg font-black text-white tracking-tight">রেজাল্ট ও মার্কশিট</h3>
                <p class="text-slate-500 text-[10px] font-bold uppercase tracking-widest mt-1">শিক্ষার্থীদের ফলাফল পিডিএফ</p>
            </div>
            <div class="space-y-2 pt-2 max-h-60 overflow-y-auto no-scrollbar">
                <?php if(empty($submissions)): ?>
                    <p class="text-[10px] text-slate-600 font-bold text-center py-4">কোন সাবমিশন পাওয়া যায়নি</p>
                <?php endif; ?>
                <?php foreach(array_slice(array_reverse($submissions), 0, 10) as $sub): ?>
                <a href="<?php echo esc(url_for('/api/generate_result_pdf.php?id=' . rawurlencode($sub['id'] ?? ''))); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between p-3 bg-white/5 rounded-xl hover:bg-white/10 transition-all border border-white/5">
                    <div class="flex flex-col">
                        <span class="text-[11px] font-bold text-slate-300"><?php echo $sub['student_name']; ?></span>
                        <span class="text-[8px] text-slate-500 font-black uppercase">Roll: <?php echo $sub['student_roll']; ?></span>
                    </div>
                    <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-400"></i>
                </a>
                <?php endforeach; ?>
                <?php if(count($submissions) > 10): ?>
                    <a href="<?php echo esc(url_for('/admin/results.php')); ?>" class="block text-center text-[9px] font-black text-indigo-400 hover:text-white transition-all pt-2 uppercase">সব রেজাল্ট দেখুন</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- CQ Bank Export -->
        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 space-y-4 hover:border-amber-500/30 transition-all group">
            <div class="w-12 h-12 bg-amber-600/10 text-amber-400 rounded-2xl flex items-center justify-center border border-amber-500/20 group-hover:scale-110 transition-transform">
                <i data-lucide="book-open" class="w-6 h-6"></i>
            </div>
            <div>
                <h3 class="text-lg font-black text-white tracking-tight">CQ ব্যাংক এক্সপোর্ট</h3>
                <p class="text-slate-500 text-[10px] font-bold uppercase tracking-widest mt-1">সৃজনশীল প্রশ্ন ব্যাংক ডাউনলোড</p>
            </div>
            <div class="pt-2">
                <a href="<?php echo esc(url_for('/admin/cq_list.php')); ?>" class="w-full py-3 bg-white/5 text-slate-300 rounded-xl font-black text-[10px] border border-white/5 hover:bg-white/10 transition-all flex items-center justify-center uppercase">
                    CQ ব্যাংক ম্যানেজমেন্ট এ যান
                </a>
            </div>
        </div>

        <!-- JSON Backup Export -->
        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 space-y-4 hover:border-rose-500/30 transition-all group">
            <div class="w-12 h-12 bg-rose-600/10 text-rose-400 rounded-2xl flex items-center justify-center border border-rose-500/20 group-hover:scale-110 transition-transform">
                <i data-lucide="database" class="w-6 h-6"></i>
            </div>
            <div>
                <h3 class="text-lg font-black text-white tracking-tight">সিস্টেম ব্যাকআপ</h3>
                <p class="text-slate-500 text-[10px] font-bold uppercase tracking-widest mt-1">সম্পূর্ণ সিস্টেম ডেটা ব্যাকআপ</p>
            </div>
            <div class="pt-2">
                <a href="<?php echo esc(url_for('/admin/backup.php')); ?>" class="w-full py-3 bg-rose-600/10 text-rose-400 rounded-xl font-black text-[10px] border border-rose-400/20 hover:bg-rose-600 hover:text-white transition-all flex items-center justify-center uppercase">
                    ব্যাকআপ ফাইল ডাউনলোড
                </a>
                <a href="<?php echo esc(url_for('/admin/restore.php')); ?>" class="w-full py-3 mt-2 bg-white/5 text-slate-400 rounded-xl font-black text-[10px] border border-white/5 hover:bg-white/10 transition-all flex items-center justify-center uppercase">
                    ডেটা রিস্টোর করুন
                </a>
            </div>
        </div>
    </div>

    <!-- Advanced Filtered Export -->
    <div class="bg-white/2 p-8 rounded-[2.5rem] border border-white/5">
        <h3 class="text-xl font-black text-white mb-6 flex items-center">
            <i data-lucide="layers" class="w-6 h-6 mr-3 text-indigo-500"></i>
            অ্যাডভান্সড ফিল্টারড এক্সপোর্ট
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Chapter Wise -->
            <div class="space-y-3">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">অধ্যায় ভিত্তিক MCQ</label>
                <select onchange="window.location.href=<?php echo json_encode(url_for('/admin/export_questions.php')); ?>+'?chapter_id='+encodeURIComponent(this.value)+'&amp;format=pdf'" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-[11px]">
                    <option value="">অধ্যায় সিলেক্ট করুন</option>
                    <?php 
                    $chapters = read_json('chapters');
                    $sub_names = []; foreach (($subjects ?? []) as $sn) $sub_names[$sn['id'] ?? ''] = $sn['name'] ?? ''; foreach($chapters as $ch): ?>
                    <option value="<?php echo $ch['id']; ?>"><?php echo htmlspecialchars(($sub_names[$ch['subject_id'] ?? ''] ?? '') . ' - ' . ($ch['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Student Wise Result -->
            <div class="space-y-3">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">শিক্ষার্থী ভিত্তিক রেজাল্ট</label>
                <select onchange="window.location.href=<?php echo json_encode(url_for('/api/generate_result_pdf.php')); ?>+'?id='+encodeURIComponent(this.value)" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-emerald-500 transition-all font-bold text-[11px]">
                    <option value="">শিক্ষার্থী সিলেক্ট করুন</option>
                    <?php 
                    $unique_rolls = [];
                    foreach(array_reverse($submissions) as $sub): 
                        if(in_array($sub['student_roll'], $unique_rolls)) continue;
                        $unique_rolls[] = $sub['student_roll'];
                    ?>
                    <option value="<?php echo $sub['id']; ?>"><?php echo $sub['student_name']; ?> (Roll: <?php echo $sub['student_roll']; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Batch Result Export -->
            <div class="space-y-3">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">ব্যাচ রেজাল্ট (পরীক্ষা ভিত্তিক)</label>
                <select onchange="window.location.href=<?php echo json_encode(url_for('/api/generate_batch_result.php')); ?>+'?exam_id='+encodeURIComponent(this.value)" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-purple-500 transition-all font-bold text-[11px]">
                    <option value="">পরীক্ষা সিলেক্ট করুন</option>
                    <?php foreach(array_reverse($exams) as $ex): ?>
                    <option value="<?php echo $ex['id']; ?>"><?php echo $ex['title']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Question Bank JSON -->
            <div class="space-y-3">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">ফুল প্রশ্ন ব্যাংক (JSON)</label>
                <a href="<?php echo esc(url_for('/admin/export_questions.php?format=json')); ?>" class="flex items-center justify-center gap-2 w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-indigo-400 hover:bg-indigo-600 hover:text-white transition-all font-black text-[11px] uppercase">
                    <i data-lucide="file-json" class="w-4 h-4"></i>
                    JSON ডাউনলোড
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>