<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

// Load functions early so POST redirect works BEFORE any HTML output
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../api/init_dirs.php';
require_admin();

$cqs = read_json('cq_questions');
$subjects = read_json('subjects');
$chapters = read_json('chapters');

$id = $_GET['id'] ?? null;
$cq = [
    'id' => generate_id('cq_'),
    'title' => '',
    'subject_id' => '',
    'chapter_id' => '',
    'topic' => '',
    'stimulus' => '',
    'q_ka' => '',
    'q_kha' => '',
    'q_ga' => '',
    'q_gha' => '',
    'created_at' => date('Y-m-d H:i:s')
];

if ($id) {
    foreach ($cqs as $item) {
        if ($item['id'] === $id) {
            $cq = $item;
            break;
        }
    }
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cq['title'] = $_POST['title'];
    $cq['subject_id'] = $_POST['subject_id'];
    $cq['chapter_id'] = $_POST['chapter_id'];
    $cq['topic'] = $_POST['topic'];
    $cq['stimulus'] = $_POST['stimulus'];
    $cq['q_ka'] = $_POST['q_ka'];
    $cq['q_kha'] = $_POST['q_kha'];
    $cq['q_ga'] = $_POST['q_ga'];
    $cq['q_gha'] = $_POST['q_gha'];

    // Handle Image — uploaded via AJAX before form submit, filename stored in hidden field
    $posted_image = trim($_POST['uploaded_image_name'] ?? '');
    if ($posted_image !== '' && preg_match('/^cq_[\w]+\.(jpg|jpeg|png|webp|gif)$/i', $posted_image)) {
        // Delete old image if it changed
        if (!empty($cq['image']) && $cq['image'] !== $posted_image && file_exists(UPLOAD_PATH . '/' . $cq['image'])) {
            @unlink(UPLOAD_PATH . '/' . $cq['image']);
        }
        $cq['image'] = $posted_image;
    }

    // Handle Image Removal
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if (!empty($cq['image']) && file_exists(UPLOAD_PATH . '/' . $cq['image'])) {
            @unlink(UPLOAD_PATH . '/' . $cq['image']);
        }
        $cq['image'] = '';
    }

    // Duplicate detection (bounded check to avoid slowdowns on large passages)
    $duplicate = false;
    $current_stimulus_for_check = trim(strip_tags((string)$cq['stimulus']));
    $current_stimulus_for_check = function_exists('mb_substr')
        ? mb_substr($current_stimulus_for_check, 0, 2000)
        : substr($current_stimulus_for_check, 0, 2000);
    foreach($cqs as $existing) {
        if (($existing['id'] ?? '') === $cq['id']) continue;
        if (($existing['subject_id'] ?? '') !== ($cq['subject_id'] ?? '')) continue;
        if (($existing['chapter_id'] ?? '') !== ($cq['chapter_id'] ?? '')) continue;
        $existing_stimulus_for_check = trim(strip_tags((string)($existing['stimulus'] ?? '')));
        $existing_stimulus_for_check = function_exists('mb_substr')
            ? mb_substr($existing_stimulus_for_check, 0, 2000)
            : substr($existing_stimulus_for_check, 0, 2000);
        if ($existing_stimulus_for_check === '' || $current_stimulus_for_check === '') continue;
        if (get_similarity($existing_stimulus_for_check, $current_stimulus_for_check) > 90) {
            $duplicate = true;
            break;
        }
    }

    if ($duplicate && !isset($_POST['ignore_duplicate'])) {
        $message = "warning:সম্ভাব্য ডুপ্লিকেট প্রশ্ন পাওয়া গেছে!";
    } else {
        $updated = false;
        foreach ($cqs as &$item) {
            if ($item['id'] === $cq['id']) {
                $item = $cq;
                $updated = true;
                break;
            }
        }
        if (!$updated) {
            $cqs[] = $cq;
        }
        write_json('cq_questions', array_values($cqs));
        redirect('/admin/cq_list.php?msg=saved');
    }
}

// Now it is safe to output HTML — no redirects needed beyond this point
require_once __DIR__ . '/../templates/admin_header.php';
?>

<div class="space-y-6 animate-in fade-in duration-500">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">সৃজনশীল প্রশ্ন এডিটর</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1 flex items-center">
                <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-2"></span>
                উদ্দীপক ও প্রশ্ন সেটআপ করুন
            </p>
        </div>
        <a href="<?php echo esc(url_for('/admin/cq_list.php')); ?>" class="bg-white/5 text-slate-400 px-4 py-2 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all flex items-center text-[11px]">
            <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
            ফিরে যান
        </a>
    </div>

    <?php if($message): 
        $parts = explode(':', $message);
        $type = $parts[0];
        $text = $parts[1];
    ?>
        <div class="<?php echo $type === 'warning' ? 'bg-amber-500/10 text-amber-500 border-amber-500/20' : 'bg-emerald-500/10 text-emerald-500 border-emerald-500/20'; ?> p-4 rounded-xl border flex items-center justify-between text-[11px] font-bold">
            <div class="flex items-center">
                <i data-lucide="<?php echo $type === 'warning' ? 'alert-triangle' : 'check-circle'; ?>" class="w-4 h-4 mr-2.5"></i>
                <span><?php echo $text; ?></span>
            </div>
            <?php if ($type === 'warning'): ?>
            <button onclick="document.getElementById('ignore_duplicate').value='1'; document.getElementById('cqForm').submit();" class="bg-amber-500 text-white px-4 py-1.5 rounded-lg text-[9px] font-black uppercase">তবুও সেভ</button>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form id="cqForm" method="POST" class="grid grid-cols-1 lg:grid-cols-4 gap-6 pb-32 md:pb-20">
        <input type="hidden" name="ignore_duplicate" id="ignore_duplicate" value="">
        <input type="hidden" name="remove_image" id="remove_image" value="0">
        <input type="hidden" name="uploaded_image_name" id="uploaded_image_name" value="<?php echo htmlspecialchars($cq['image'] ?? ''); ?>">
        
        <!-- Left Column: Details -->
        <div class="lg:col-span-1 space-y-5">
            <div class="bg-white/2 p-5 rounded-[1.5rem] border border-white/5 space-y-4 shadow-xl">
                <h3 class="text-sm font-black text-white border-b border-white/5 pb-2 mb-2">Primary Info</h3>
                
                <div class="space-y-1.5">
                    <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">টাইটেল</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($cq['title']); ?>" required class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm" placeholder="যেমন: ৩য় অধ্যায় অনুশীলন">
                </div>

                <div class="space-y-3">
                     <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">বিষয়</label>
                        <select name="subject_id" id="subject_id" required class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm h-[48px]">
                            <option value="">নির্বাচন করুন</option>
                            <?php foreach($subjects as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $cq['subject_id'] == $s['id'] ? 'selected' : ''; ?>><?php echo $s['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">অধ্যায়</label>
                        <select name="chapter_id" id="chapter_id" required class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm h-[48px]">
                            <option value="">নির্বাচন করুন</option>
                            <?php foreach($chapters as $ch): ?>
                            <option value="<?php echo $ch['id']; ?>" class="chapter-option sub-<?php echo $ch['subject_id']; ?>" <?php echo $cq['chapter_id'] == $ch['id'] ? 'selected' : ''; ?>><?php echo $ch['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">টপিক</label>
                    <input type="text" name="topic" value="<?php echo htmlspecialchars($cq['topic']); ?>" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm" placeholder="যেমন: লজিক গেট">
                </div>
            </div>

            <div class="bg-indigo-600 p-6 rounded-[1.5rem] shadow-xl shadow-indigo-600/20 group hover:scale-[1.02] transition-all relative overflow-hidden hidden md:block">
                <div class="absolute -right-4 -bottom-4 w-20 h-20 bg-white/10 rounded-full blur-2xl"></div>
                <h3 class="text-base font-black text-white mb-1">পাবলিশ করুন</h3>
                <p class="text-indigo-100 text-[10px] font-bold opacity-70 mb-5">সব তথ্য সঠিক থাকলে সেভ করুন।</p>
                
                <button type="submit" id="cqSubmitDesktopLeft" class="w-full py-3 bg-white text-indigo-600 rounded-xl font-black text-sm shadow-xl hover:bg-slate-50 transition-all flex items-center justify-center">
                    <i data-lucide="save" class="w-4 h-4 mr-2"></i>
                    সেভ করুন
                </button>
            </div>
        </div>

        <!-- Right Column: Editor & Questions -->
        <div class="lg:col-span-3 space-y-6">
            <!-- Passage Image Upload -->
            <div class="bg-white/2 p-4 md:p-6 rounded-[1.5rem] md:rounded-[2rem] border border-white/5">
                <h3 class="text-sm font-black text-white border-b border-white/5 pb-2 mb-4 flex items-center">
                    <i data-lucide="image" class="w-4 h-4 mr-2 text-indigo-500"></i>
                    উদ্দীপক ইমেজ (ঐচ্ছিক)
                </h3>
                
                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <div class="w-full md:w-1/3">
                        <div id="image-preview-container" class="relative group aspect-video bg-slate-900 rounded-2xl border-2 border-dashed border-white/10 flex items-center justify-center overflow-hidden">
                            <?php if(!empty($cq['image']) && file_exists(UPLOAD_PATH . '/' . $cq['image'])): ?>
                                <img src="<?php echo esc(url_for('/storage/uploads/cq-images/' . ($cq['image'] ?? ''))); ?>" class="w-full h-full object-contain">
                                <button type="button" onclick="removeImage()" class="absolute top-2 right-2 p-2 bg-rose-600 text-white rounded-xl shadow-xl opacity-0 group-hover:opacity-100 transition-all">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            <?php else: ?>
                                <div class="text-center p-4">
                                    <i data-lucide="upload-cloud" class="w-8 h-8 text-slate-700 mx-auto mb-2"></i>
                                    <p class="text-[9px] font-bold text-slate-600 uppercase">কোনো ছবি নেই</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex-1 space-y-4">
                        <div class="relative">
                            <input type="file" id="passage_image" accept="image/jpeg,image/png,image/webp,image/gif" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="uploadImageAjax(this)">
                            <div class="p-4 border-2 border-dashed border-white/10 rounded-2xl bg-white/2 hover:bg-white/5 transition-all text-center">
                                <p class="text-[11px] font-bold text-slate-400">নতুন ছবি আপলোড করতে ক্লিক করুন</p>
                                <p class="text-[8px] font-black text-slate-600 uppercase tracking-widest mt-1">JPG, PNG, WEBP (Max 2MB)</p>
                            </div>
                        </div>
                        <div id="upload-status" class="hidden p-3 rounded-xl text-[10px] font-bold"></div>
                        <div class="p-4 bg-indigo-500/5 border border-indigo-500/10 rounded-xl">
                            <p class="text-[9px] text-indigo-400/80 font-bold leading-relaxed">
                                <i data-lucide="info" class="w-3 h-3 inline mr-1"></i>
                                আপনি চাইলে বইয়ের স্ক্রিনশট বা কোনো ডায়াগ্রাম এখানে আপলোড করতে পারেন। এটি উদ্দীপকের উপরে প্রদর্শিত হবে।
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white/2 p-4 md:p-6 rounded-[1.5rem] md:rounded-[2rem] border border-white/5">
                <div class="flex justify-between items-center border-b border-white/5 pb-2 mb-4">
                    <h3 class="text-sm font-black text-white flex items-center">
                        <i data-lucide="layout" class="w-4 h-4 mr-2 text-indigo-500"></i>
                        ১. উদ্দীপক (Stimulus) মেকার
                    </h3>
                    <div class="flex gap-2">
                        <button type="button" onclick="insertTag('stimulus_editor', '[code]', '[/code]')" class="text-[8px] bg-indigo-500/10 text-indigo-400 px-2 py-1 rounded border border-indigo-500/20 font-black uppercase">Code</button>
                        <button type="button" onclick="insertTag('stimulus_editor', '[table]রোল|নাম\n১|রহিম\n২|করিম', '[/table]')" class="text-[8px] bg-emerald-500/10 text-emerald-400 px-2 py-1 rounded border border-emerald-500/20 font-black uppercase">Table</button>
                        <button type="button" onclick="insertTag('stimulus_editor', '[image: flowchart.png]', '')" class="text-[8px] bg-purple-500/10 text-purple-400 px-2 py-1 rounded border border-purple-500/20 font-black uppercase">Image</button>
                    </div>
                </div>
                <textarea id="stimulus_editor" name="stimulus" required class="w-full min-h-[250px] md:min-h-[300px] bg-slate-900 border border-white/10 rounded-xl md:rounded-2xl p-4 md:p-5 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold leading-relaxed"><?php echo $cq['stimulus']; ?></textarea>
            </div>

            <div class="bg-white/2 p-4 md:p-6 rounded-[1.5rem] md:rounded-[2rem] border border-white/5">
                <h3 class="text-sm font-black text-white border-b border-white/5 pb-2 mb-6 flex items-center">
                    <i data-lucide="list-plus" class="w-4 h-4 mr-2 text-emerald-500"></i>
                    ২. প্রশ্নসমূহ (ক, খ, গ, ঘ)
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach(['ক' => 'q_ka', 'খ' => 'q_kha', 'গ' => 'q_ga', 'ঘ' => 'q_gha'] as $label => $key): ?>
                    <div class="space-y-1.5 p-4 bg-slate-900 border border-white/5 rounded-xl group/q hover:border-indigo-500/20 transition-all">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest flex items-center">
                             <span class="w-4 h-4 bg-indigo-500/10 text-indigo-500 rounded flex items-center justify-center mr-2"><?php echo $label; ?></span>
                             <?php echo ['q_ka' => 'জ্ঞানমূলক', 'q_kha' => 'অনুধাবনমূলক', 'q_ga' => 'প্রয়োগমূলক', 'q_gha' => 'উচ্চতর দক্ষতা'][$key]; ?>
                        </label>
                        <input type="text" name="<?php echo $key; ?>" value="<?php echo htmlspecialchars($cq[$key]); ?>" required class="w-full bg-transparent border-b border-white/10 outline-none text-[11px] font-bold text-white focus:border-indigo-500 transition-all py-1">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Desktop Submit Button -->
            <div class="hidden md:flex justify-end mt-6">
                <button type="submit" id="cqSubmitDesktopBottom" class="px-8 py-3.5 bg-indigo-600 text-white rounded-xl font-black text-sm shadow-xl shadow-indigo-600/20 hover:scale-[1.02] active:scale-95 transition-all flex items-center">
                    <i data-lucide="save" class="w-5 h-5 mr-2"></i>
                    সেভ করুন
                </button>
            </div>
        </div>

        <!-- Mobile Sticky Footer -->
        <div class="md:hidden sticky-mobile-bottom">
            <button type="submit" id="cqSubmitMobile" class="flex-1 py-4 bg-indigo-600 text-white rounded-xl font-black text-sm shadow-xl flex items-center justify-center">
                <i data-lucide="save" class="w-5 h-5 mr-2"></i>
                সেভ করুন
            </button>
        </div>
    </form>
</div>

<script>
    function insertTag(id, openTag, closeTag) {
        const textarea = document.getElementById(id);
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;
        const before = text.substring(0, start);
        const after = text.substring(end, text.length);
        const selected = text.substring(start, end);
        textarea.value = before + openTag + selected + closeTag + after;
        textarea.focus();
        textarea.selectionStart = start + openTag.length;
        textarea.selectionEnd = start + openTag.length + selected.length;
    }

    const subId = document.getElementById('subject_id');
    const chId = document.getElementById('chapter_id');
    const allOptions = Array.from(chId.querySelectorAll('.chapter-option'));

    subId.addEventListener('change', function() {
        const selectedSubId = this.value;
        chId.innerHTML = '<option value="">নির্বাচন করুন</option>';
        allOptions.forEach(opt => {
            if (opt.classList.contains('sub-' + selectedSubId)) {
                chId.appendChild(opt.cloneNode(true));
            }
        });
    });

    // Initial filter if in edit mode
    if (subId.value) {
        const selectedSubId = subId.value;
        const currentChId = '<?php echo $cq['chapter_id']; ?>';
        chId.innerHTML = '<option value="">নির্বাচন করুন</option>';
        allOptions.forEach(opt => {
            if (opt.classList.contains('sub-' + selectedSubId)) {
                const newOpt = opt.cloneNode(true);
                if (newOpt.value === currentChId) newOpt.selected = true;
                chId.appendChild(newOpt);
            }
        });
    }

    // AJAX image upload — ছবি form submit ছাড়াই আলাদা upload হয়
    // এতে ProFreeHost এর 502 Bad Gateway এড়ানো যায়
    function uploadImageAjax(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const status = document.getElementById('upload-status');
        const container = document.getElementById('image-preview-container');

        // Client-side size check
        if (file.size > 2 * 1024 * 1024) {
            status.className = 'p-3 rounded-xl text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20';
            status.textContent = 'ছবির সাইজ ২MB এর বেশি হবে না!';
            input.value = '';
            return;
        }

        // Show uploading state
        status.className = 'p-3 rounded-xl text-[10px] font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20';
        status.textContent = 'আপলোড হচ্ছে...';

        const formData = new FormData();
        formData.append('file', file);

        fetch(<?php echo json_encode(url_for('/api/upload_image.php')); ?>, {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.filename) {
                // Save filename in hidden field
                document.getElementById('uploaded_image_name').value = data.filename;
                document.getElementById('remove_image').value = '0';

                // Show preview
                container.innerHTML = `
                    <img src="${data.location}" class="w-full h-full object-contain">
                    <button type="button" onclick="removeImage()" class="absolute top-2 right-2 p-2 bg-rose-600 text-white rounded-xl shadow-xl transition-all">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                `;
                lucide.createIcons();

                status.className = 'p-3 rounded-xl text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20';
                status.textContent = '✓ ছবি আপলোড সফল হয়েছে!';
            } else {
                status.className = 'p-3 rounded-xl text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20';
                status.textContent = 'আপলোড ব্যর্থ: ' + (data.error || 'অজানা সমস্যা');
                input.value = '';
            }
        })
        .catch(() => {
            status.className = 'p-3 rounded-xl text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20';
            status.textContent = 'আপলোড ব্যর্থ হয়েছে। আবার চেষ্টা করুন।';
            input.value = '';
        });
    }

    function removeImage() {
        const container = document.getElementById('image-preview-container');
        container.innerHTML = `
            <div class="text-center p-4">
                <i data-lucide="upload-cloud" class="w-8 h-8 text-slate-700 mx-auto mb-2"></i>
                <p class="text-[9px] font-bold text-slate-600 uppercase">কোনো ছবি নেই</p>
            </div>
        `;
        lucide.createIcons();
        document.getElementById('remove_image').value = '1';
        document.getElementById('uploaded_image_name').value = '';
        document.getElementById('passage_image').value = '';
    }

    // Prevent accidental double submit that can feel like UI hang.
    const cqForm = document.getElementById('cqForm');
    const cqSubmitDesktopLeft = document.getElementById('cqSubmitDesktopLeft');
    const cqSubmitDesktopBottom = document.getElementById('cqSubmitDesktopBottom');
    const cqSubmitMobile = document.getElementById('cqSubmitMobile');
    let cqSubmitting = false;
    
    cqForm?.addEventListener('submit', function(e) {
        if (cqSubmitting) {
            e.preventDefault();
            return false;
        }
        cqSubmitting = true;
        
        // Show loading state
        const loadingText = '<i data-lucide="loader-2" class="w-5 h-5 mr-2 animate-spin"></i>সেভ হচ্ছে...';
        
        [cqSubmitDesktopLeft, cqSubmitDesktopBottom, cqSubmitMobile].forEach(btn => {
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = loadingText;
                btn.classList.add('opacity-70', 'cursor-not-allowed');
            }
        });
        setTimeout(() => lucide.createIcons(), 10);
        
        return true;
    });
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>