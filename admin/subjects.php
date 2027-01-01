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

$subjects = read_json('subjects');
$chapters = read_json('chapters');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_subject'])) {
        $name = clean_input($_POST['subject_name']);
        if ($name) {
            $id = generate_id('sub_');
            $subjects[] = ['id' => $id, 'name' => $name];
            write_json('subjects', $subjects);
            $message = 'বিষয়টি সফলভাবে যোগ করা হয়েছে।';
        }
    }

    if (isset($_POST['add_chapter'])) {
        $name = clean_input($_POST['chapter_name']);
        $subject_id = $_POST['subject_id'];
        if ($name && $subject_id) {
            $id = generate_id('chp_');
            $chapters[] = ['id' => $id, 'name' => $name, 'subject_id' => $subject_id];
            write_json('chapters', $chapters);
            $message = 'অধ্যায়টি সফলভাবে যোগ করা হয়েছে।';
        }
    }
    if (isset($_POST['bulk_import_subjects'])) {
        $text = $_POST['bulk_text'];
        $lines = explode("\n", $text);
        foreach ($lines as $line) {
            $name = clean_input($line);
            if ($name && !in_array($name, array_column($subjects, 'name'))) {
                $subjects[] = ['id' => generate_id('sub_'), 'name' => $name];
            }
        }
        write_json('subjects', $subjects);
        $message = 'সফলভাবে বিষয়গুলো ইম্পোর্ট করা হয়েছে।';
    }

    if (isset($_POST['bulk_import_chapters'])) {
        $text = $_POST['bulk_text'];
        $subject_id = $_POST['subject_id'];
        $lines = explode("\n", $text);
        foreach ($lines as $line) {
            $name = clean_input($line);
            if ($name && $subject_id) {
                $chapters[] = ['id' => generate_id('chp_'), 'name' => $name, 'subject_id' => $subject_id];
            }
        }
        write_json('chapters', $chapters);
        $message = 'সফলভাবে অধ্যায়গুলো ইম্পোর্ট করা হয়েছে।';
    }

    if (isset($_POST['edit_subject'])) {
        $id   = $_POST['subject_id'];
        $name = clean_input($_POST['subject_name']);
        if ($id && $name) {
            foreach ($subjects as &$s) {
                if ($s['id'] === $id) { $s['name'] = $name; break; }
            }
            unset($s);
            write_json('subjects', $subjects);
            $message = 'বিষয়টি সফলভাবে আপডেট করা হয়েছে।';
        }
    }

    if (isset($_POST['edit_chapter'])) {
        $id   = $_POST['chapter_id'];
        $name = clean_input($_POST['chapter_name']);
        if ($id && $name) {
            foreach ($chapters as &$c) {
                if ($c['id'] === $id) { $c['name'] = $name; break; }
            }
            unset($c);
            write_json('chapters', $chapters);
            $message = 'অধ্যায়টি সফলভাবে আপডেট করা হয়েছে।';
        }
    }

    if (isset($_POST['clone_bank'])) {
        $source_id = $_POST['source_subject_id'];
        $new_name = clean_input($_POST['new_subject_name']);
        
        if ($source_id && $new_name) {
            $new_subject_id = generate_id('sub_');
            $subjects[] = ['id' => $new_subject_id, 'name' => $new_name];
            write_json('subjects', $subjects);
            
            // Clone Chapters
            $source_chapters = array_filter($chapters, function($c) use ($source_id) { return $c['subject_id'] === $source_id; });
            $chapter_map = []; // old_id => new_id
            foreach ($source_chapters as $ch) {
                $new_ch_id = generate_id('chp_');
                $chapter_map[$ch['id']] = $new_ch_id;
                $chapters[] = ['id' => $new_ch_id, 'name' => $ch['name'], 'subject_id' => $new_subject_id];
            }
            write_json('chapters', $chapters);
            
            // Clone Questions
            $source_questions = read_questions($source_id);
            $new_questions = [];
            foreach ($source_questions as $q) {
                $new_q = $q;
                $new_q['id'] = generate_id('q_');
                $new_q['subject_id'] = $new_subject_id;
                $new_q['chapter_id'] = $chapter_map[$q['chapter_id']] ?? '';
                $new_questions[] = $new_q;
            }
            write_questions($new_subject_id, $new_questions);
            
            $message = 'কোশ্চেন ব্যাংক সফলভাবে ক্লোন করা হয়েছে!';
        }
    }
}

// Delete Logic
if (isset($_POST['delete_subject']) && csrf_verify()) {
    $id = $_POST['delete_subject'];
    $subjects = array_filter($subjects, function($s) use ($id) { return $s['id'] !== $id; });
    write_json('subjects', array_values($subjects));
    redirect('/admin/subjects.php?msg=deleted');
    exit;
}

if (isset($_POST['delete_chapter']) && csrf_verify()) {
    $id = $_POST['delete_chapter'];
    $chapters = array_filter($chapters, function($c) use ($id) { return $c['id'] !== $id; });
    write_json('chapters', array_values($chapters));
    redirect('/admin/subjects.php?msg=deleted');
    exit;
}
?>

<div class="space-y-6 animate-in fade-in duration-500">
    <!-- Import Modals Toggle -->
    <div class="flex flex-wrap gap-2 mb-4">
        <button onclick="document.getElementById('subjectImportModal').classList.remove('hidden')" class="bg-indigo-600/10 text-indigo-400 px-4 py-2 rounded-xl text-[10px] font-black border border-indigo-500/20 hover:bg-indigo-600 hover:text-white transition-all uppercase tracking-widest">
            <i data-lucide="upload" class="w-3 h-3 inline mr-1"></i>
            Bulk Subject Import
        </button>
        <button onclick="document.getElementById('chapterImportModal').classList.remove('hidden')" class="bg-purple-600/10 text-purple-400 px-4 py-2 rounded-xl text-[10px] font-black border border-purple-500/20 hover:bg-purple-600 hover:text-white transition-all uppercase tracking-widest">
            <i data-lucide="upload" class="w-3 h-3 inline mr-1"></i>
            Bulk Chapter Import
        </button>
        <button onclick="document.getElementById('cloneModal').classList.remove('hidden')" class="bg-amber-600/10 text-amber-400 px-4 py-2 rounded-xl text-[10px] font-black border border-amber-500/20 hover:bg-amber-600 hover:text-white transition-all uppercase tracking-widest">
            <i data-lucide="copy" class="w-3 h-3 inline mr-1"></i>
            Clone Question Bank
        </button>
    </div>

    <!-- Clone Modal -->
    <div id="cloneModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div class="bg-[#0f172a] w-full max-w-lg p-8 rounded-[2rem] border border-white/5 shadow-2xl space-y-6">
            <h3 class="text-lg font-black text-white tracking-tight flex items-center">
                <i data-lucide="copy" class="w-5 h-5 mr-3 text-amber-500"></i>
                কোশ্চেন ব্যাংক ক্লোন করুন
            </h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="clone_bank" value="1">
                <div class="space-y-2">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">কোন সাবজেক্ট থেকে ক্লোন করবেন?</label>
                    <select name="source_subject_id" required class="w-full p-4 bg-slate-900 border border-white/10 rounded-2xl text-white font-bold">
                        <option value="">সিলেক্ট করুন</option>
                        <?php foreach($subjects as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($s['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">নতুন সাবজেক্টের নাম</label>
                    <input type="text" name="new_subject_name" required class="w-full p-4 bg-slate-900 border border-white/10 rounded-2xl text-white font-bold" placeholder="যেমন: ICT Copy...">
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="flex-1 bg-amber-600 text-white py-3 rounded-xl font-black">ক্লোন শুরু করুন</button>
                    <button type="button" onclick="document.getElementById('cloneModal').classList.add('hidden')" class="px-6 bg-white/5 text-slate-400 rounded-xl font-bold">বাতিল</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Subject Import Modal -->
    <div id="subjectImportModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div class="bg-[#0f172a] w-full max-w-lg p-8 rounded-[2rem] border border-white/5 shadow-2xl space-y-6">
            <h3 class="text-xl font-black text-white italic">Bulk Subject Import</h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="bulk_import_subjects" value="1">
                <p class="text-[10px] text-slate-500 font-bold uppercase">প্রতি লাইনে একটি বিষয়ের নাম লিখুন:</p>
                <textarea name="bulk_text" class="w-full h-48 bg-slate-900 border border-white/10 rounded-2xl p-4 text-white text-sm" placeholder="ICT&#10;Physics&#10;Math..."></textarea>
                <div class="flex gap-3">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white py-3 rounded-xl font-black">ইম্পোর্ট করুন</button>
                    <button type="button" onclick="document.getElementById('subjectImportModal').classList.add('hidden')" class="px-6 bg-white/5 text-slate-400 rounded-xl font-bold">বাতিল</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Chapter Import Modal -->
    <div id="chapterImportModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div class="bg-[#0f172a] w-full max-w-lg p-8 rounded-[2rem] border border-white/5 shadow-2xl space-y-6">
            <h3 class="text-lg font-black text-white tracking-tight flex items-center">
                <i data-lucide="layers" class="w-5 h-5 mr-3 text-emerald-500"></i>
                বাল্ক অধ্যায় ইম্পোর্ট
            </h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="bulk_import_chapters" value="1">
                <select name="subject_id" required class="w-full p-4 bg-slate-900 border border-white/10 rounded-2xl text-white font-bold mb-4">
                    <option value="">বিষয় সিলেক্ট করুন</option>
                    <?php foreach($subjects as $s): ?>
                    <option value="<?php echo htmlspecialchars($s['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($s['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="text-[10px] text-slate-500 font-bold uppercase">প্রতি লাইনে একটি অধ্যায়ের নাম লিখুন:</p>
                <textarea name="bulk_text" class="w-full h-48 bg-slate-900 border border-white/10 rounded-2xl p-4 text-white text-sm" placeholder="অধ্যায় ১: বল&#10;অধ্যায় ২: তড়িৎ..."></textarea>
                <div class="flex gap-3">
                    <button type="submit" class="flex-1 bg-purple-600 text-white py-3 rounded-xl font-black">ইম্পোর্ট করুন</button>
                    <button type="button" onclick="document.getElementById('chapterImportModal').classList.add('hidden')" class="px-6 bg-white/5 text-slate-400 rounded-xl font-bold">বাতিল</button>
                </div>
            </form>
        </div>
    </div>
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">বিষয় ও অধ্যায়</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-2"></span>
                সিস্টেমের সকল এডুকেশনাল কন্টেন্ট স্ট্রাকচার
            </p>
        </div>
    </div>

    <?php if($message): ?>
        <div class="bg-indigo-500/10 text-indigo-400 p-4 rounded-xl text-[11px] font-black border border-indigo-500/20 flex items-center animate-in slide-in-from-top-2">
            <i data-lucide="check-circle" class="w-4 h-4 mr-3"></i>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Add Subject -->
        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 flex flex-col">
            <h3 class="text-base font-black text-white mb-6 flex items-center tracking-tighter">
                <i data-lucide="folder-plus" class="w-5 h-5 mr-3 text-indigo-500"></i>
                নতুন বিষয় যোগ করুন
            </h3>
            <form action="" method="POST" class="space-y-6">
                <input type="hidden" name="add_subject" value="1">
                <div class="space-y-2">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">বিষয়ের নাম</label>
                    <input type="text" name="subject_name" required class="w-full px-5 py-4 bg-slate-900 border border-white/10 rounded-2xl text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm" placeholder="যেমন: ICT, বাংলা ১ম...">
                </div>
                <button type="submit" class="w-full py-4 bg-indigo-600 text-white rounded-2xl font-black shadow-lg shadow-indigo-600/20 hover:scale-[1.01] transition-all text-sm">
                    বিষয় যোগ করুন
                </button>
            </form>

            <div class="mt-8 overflow-hidden rounded-2xl border border-white/5 bg-white/2">
                <div class="table-responsive">
                    <table class="w-full text-left text-[11px]">
                        <thead>
                            <tr class="bg-white/5 border-b border-white/5">
                                <th class="px-6 py-4 font-black text-slate-500 uppercase tracking-widest text-[9px]">বিষয়ের নাম</th>
                                <th class="px-6 py-4 font-black text-slate-500 uppercase tracking-widest text-right text-[9px]">অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <?php foreach($subjects as $sub): ?>
                            <tr class="group hover:bg-white/[0.02] transition-all">
                                <td class="px-6 py-4 font-bold text-slate-300 group-hover:text-white transition-colors"><?php echo htmlspecialchars($sub['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button onclick="openEditSubject('<?php echo htmlspecialchars($sub['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars(addslashes($sub['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>')" class="text-slate-500 hover:text-indigo-400 p-2 rounded-lg transition-all" title="এডিট করুন">
                                            <i data-lucide="pencil" class="w-4 h-4"></i>
                                        </button>
                                        <a href="?delete_subject=<?php echo htmlspecialchars($sub['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" onclick="return confirm('এই বিষয়টি ডিলিট করলে এর সকল প্রশ্নও ডিলিট হয়ে যেতে পারে। আপনি কি নিশ্চিত?')" class="text-slate-500 hover:text-rose-500 p-2 rounded-lg transition-all" title="ডিলিট করুন">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add Chapter -->
        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 flex flex-col">
            <h3 class="text-base font-black text-white mb-6 flex items-center tracking-tighter">
                <i data-lucide="file-plus" class="w-5 h-5 mr-3 text-purple-500"></i>
                নতুন অধ্যায় যোগ করুন
            </h3>
            <form action="" method="POST" class="space-y-5">
                <input type="hidden" name="add_chapter" value="1">
                <div class="space-y-2">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">বিষয় নির্বাচন করুন</label>
                    <select name="subject_id" required class="w-full px-5 py-4 bg-slate-900 border border-white/10 rounded-2xl text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm h-[58px]">
                        <option value="">সিলেক্ট করুন...</option>
                        <?php foreach($subjects as $sub): ?>
                        <option value="<?php echo htmlspecialchars($sub['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($sub['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">অধ্যায়ের নাম</label>
                    <input type="text" name="chapter_name" required class="w-full px-5 py-4 bg-slate-900 border border-white/10 rounded-2xl text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm" placeholder="যেমন: অধ্যায় ১: বল...">
                </div>
                <button type="submit" class="w-full py-4 bg-purple-600 text-white rounded-2xl font-black shadow-lg shadow-purple-600/20 hover:scale-[1.01] transition-all text-sm">
                    অধ্যায় যোগ করুন
                </button>
            </form>

            <div class="mt-8 space-y-4">
                <?php foreach($subjects as $sub): ?>
                    <div class="bg-white/2 border border-white/5 rounded-2xl overflow-hidden group/sub">
                        <div class="bg-white/5 px-6 py-3 font-black text-white text-[10px] uppercase tracking-widest border-b border-white/5 transition-colors group-hover/sub:bg-white/10">
                            <?php echo htmlspecialchars($sub['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="p-4 space-y-2">
                            <?php 
                            $sub_chapters = array_filter($chapters, function($c) use ($sub) { return $c['subject_id'] === $sub['id']; });
                            if(empty($sub_chapters)): ?>
                                <p class="text-[10px] text-slate-600 font-black italic px-2 uppercase tracking-tight">কোন অধ্যায় নেই</p>
                            <?php else: ?>
                                <?php foreach($sub_chapters as $chp): ?>
                                    <div class="flex items-center justify-between p-2.5 rounded-xl hover:bg-white/5 transition-all group/item">
                                        <span class="text-[11px] font-bold text-slate-400 group-hover/item:text-slate-200 transition-colors"><?php echo $chp['name']; ?></span>
                                         <div class="flex items-center gap-1">
                                             <button onclick="openEditChapter('<?php echo htmlspecialchars($chp['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars(addslashes($chp['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>')" class="text-slate-600 hover:text-indigo-400 opacity-0 group-hover/item:opacity-100 transition-all" title="এডিট করুন">
                                                 <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                             </button>
                                             <a href="?delete_chapter=<?php echo $chp['id']; ?>" onclick="return confirm('এই অধ্যায়টি ডিলিট করতে চান?')" class="text-slate-600 hover:text-rose-500 opacity-0 group-hover/item:opacity-100 transition-all" title="ডিলিট করুন">
                                                 <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                             </a>
                                         </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>


<!-- Edit Subject Modal -->
<div id="editSubjectModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
    <div class="bg-[#0f172a] w-full max-w-lg p-8 rounded-[2rem] border border-white/5 shadow-2xl space-y-6">
        <h3 class="text-lg font-black text-white tracking-tight flex items-center">
            <i data-lucide="pencil" class="w-5 h-5 mr-3 text-indigo-500"></i>
            বিষয় এডিট করুন
        </h3>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="edit_subject" value="1">
            <input type="hidden" name="subject_id" id="editSubjectId">
            <div class="space-y-2">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">বিষয়ের নাম</label>
                <input type="text" name="subject_name" id="editSubjectName" required class="w-full p-4 bg-slate-900 border border-white/10 rounded-2xl text-white font-bold focus:border-indigo-500 outline-none transition-all">
            </div>
            <div class="flex gap-3">
                <button type="submit" class="flex-1 bg-indigo-600 text-white py-3 rounded-xl font-black hover:bg-indigo-500 transition-all">আপডেট করুন</button>
                <button type="button" onclick="document.getElementById('editSubjectModal').classList.add('hidden')" class="px-6 bg-white/5 text-slate-400 rounded-xl font-bold hover:bg-white/10 transition-all">বাতিল</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Chapter Modal -->
<div id="editChapterModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
    <div class="bg-[#0f172a] w-full max-w-lg p-8 rounded-[2rem] border border-white/5 shadow-2xl space-y-6">
        <h3 class="text-lg font-black text-white tracking-tight flex items-center">
            <i data-lucide="pencil" class="w-5 h-5 mr-3 text-purple-500"></i>
            অধ্যায় এডিট করুন
        </h3>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="edit_chapter" value="1">
            <input type="hidden" name="chapter_id" id="editChapterId">
            <div class="space-y-2">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">অধ্যায়ের নাম</label>
                <input type="text" name="chapter_name" id="editChapterName" required class="w-full p-4 bg-slate-900 border border-white/10 rounded-2xl text-white font-bold focus:border-purple-500 outline-none transition-all">
            </div>
            <div class="flex gap-3">
                <button type="submit" class="flex-1 bg-purple-600 text-white py-3 rounded-xl font-black hover:bg-purple-500 transition-all">আপডেট করুন</button>
                <button type="button" onclick="document.getElementById('editChapterModal').classList.add('hidden')" class="px-6 bg-white/5 text-slate-400 rounded-xl font-bold hover:bg-white/10 transition-all">বাতিল</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditSubject(id, name) {
    document.getElementById('editSubjectId').value = id;
    document.getElementById('editSubjectName').value = name;
    document.getElementById('editSubjectModal').classList.remove('hidden');
}

function openEditChapter(id, name) {
    document.getElementById('editChapterId').value = id;
    document.getElementById('editChapterName').value = name;
    document.getElementById('editChapterModal').classList.remove('hidden');
}

// Close modals on backdrop click
document.getElementById('editSubjectModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.add('hidden');
});
document.getElementById('editChapterModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.add('hidden');
});
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>