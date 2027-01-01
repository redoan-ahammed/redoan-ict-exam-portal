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

$settings = read_json('settings');
$message = '';

if (isset($_POST['institute_name'])) {
        $settings['institute_name'] = clean_input($_POST['institute_name']);
        $settings['negative_mark'] = floatval($_POST['negative_mark']);
        $settings['prepared_by'] = clean_input($_POST['prepared_by']);
        $settings['designation'] = clean_input($_POST['designation']);
        // Duplicate PDF-section fields renamed pdf_*; whichever the admin changed wins
        foreach (['institute_mobile', 'institute_website'] as $dup_key) {
            $main_val = clean_input($_POST[$dup_key] ?? '');
            $pdf_val  = clean_input($_POST['pdf_' . $dup_key] ?? $main_val);
            $old_val  = $settings[$dup_key] ?? '';
            $settings[$dup_key] = ($main_val !== $old_val) ? $main_val : $pdf_val;
        }
        $settings['watermark_text']     = clean_input($_POST['watermark_text']);
        $settings['watermark_opacity']  = max(1, min(20, intval($_POST['watermark_opacity'] ?? 5)));
        $settings['watermark_position'] = in_array($_POST['watermark_position'] ?? 'center', ['center','top','bottom']) ? $_POST['watermark_position'] : 'center';
        $settings['footer_text'] = clean_input($_POST['footer_text']);
        
        $settings['institute_logo'] = clean_input($_POST['institute_logo'] ?? '');
        $settings['institute_address'] = clean_input($_POST['institute_address'] ?? '');
        $settings['social_link']   = clean_input($_POST['social_link']   ?? '');
        $settings['favicon_url']   = clean_input($_POST['favicon_url']   ?? '');
        
        write_json('settings', $settings);
        $message = 'success:সেটিংস সফলভাবে আপডেট করা হয়েছে!';
    }
?>

<div class="space-y-10 animate-in fade-in slide-in-from-bottom-4 duration-700">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
             <h2 class="text-2xl font-black text-white tracking-tighter">সিস্টেম সেটিংস</h2>
             <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-rose-500 rounded-full mr-2"></span>
                আপনার প্রোফাইল এবং সিস্টেম কনফিগারেশন
            </p>
        </div>
    </div>

    <?php if($message): 
        $type = str_contains($message, 'success') ? 'success' : 'error';
        $text = str_replace(['success:', 'error:'], '', $message);
    ?>
        <div class="p-6 <?php echo $type == 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-rose-500/10 border-rose-500/20 text-rose-400'; ?> rounded-3xl border flex items-center shadow-2xl backdrop-blur-xl">
            <i data-lucide="<?php echo $type == 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-6 h-6 mr-4"></i>
            <span class="font-bold"><?php echo $text; ?></span>
        </div>
    <?php endif; ?>

    <form action="" method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Branding Card -->
        <div class="lg:col-span-2 space-y-8">
            <div class="bg-white/5 p-5 sm:p-8 md:p-10 rounded-2xl sm:rounded-[3rem] border border-white/5 shadow-2xl backdrop-blur-xl space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:space-x-4 mb-4">
                    <div class="w-12 h-12 bg-indigo-600/10 text-indigo-500 rounded-2xl flex items-center justify-center border border-indigo-500/20 shrink-0">
                        <i data-lucide="building-2" class="w-6 h-6"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-lg sm:text-xl font-black text-white tracking-tight">প্রতিষ্ঠানের তথ্য</h3>
                        <p class="text-slate-500 text-xs font-bold uppercase tracking-widest">এটি PDF এবং রিপোর্ট হেডার এ দেখা যাবে</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">প্রতিষ্ঠানের নাম</label>
                        <input type="text" name="institute_name" value="<?php echo htmlspecialchars($settings['institute_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required 
                               class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
                    </div>
                    <!-- ── Logo Upload Widget ── -->
                    <div class="space-y-3 md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">সাইট লোগো আপলোড করুন</label>
                        
                        <!-- Preview Box -->
                        <div id="logo-preview-box" class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5 p-4 bg-white/5 border border-white/10 rounded-2xl">
                            <?php if (!empty($settings['institute_logo'])): ?>
                                <img id="logo-preview-img" src="<?php echo htmlspecialchars($settings['institute_logo'], ENT_QUOTES, 'UTF-8'); ?>" 
                                     alt="Site Logo" class="h-14 max-w-[180px] object-contain rounded-xl bg-white/10 p-1.5">
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-black text-emerald-400 flex items-center gap-1.5">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> লোগো সেট আছে
                                    </p>
                                    <p class="text-[9px] text-slate-500 font-bold mt-0.5 truncate"><?php echo htmlspecialchars($settings['institute_logo'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                            <?php else: ?>
                                <div id="logo-placeholder" class="w-14 h-14 bg-white/5 border border-dashed border-white/20 rounded-xl flex items-center justify-center">
                                    <i data-lucide="image" class="w-6 h-6 text-slate-600"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-xs font-bold text-slate-500">কোনো লোগো সেট নেই</p>
                                    <p class="text-[9px] text-slate-600 mt-0.5">PNG, JPG, WEBP সাপোর্টেড (সর্বোচ্চ 2MB)</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Upload Button -->
                        <div class="flex gap-3 flex-wrap">
                            <label for="logo-file-input" class="cursor-pointer flex items-center gap-2 px-5 py-3 bg-indigo-600/20 border border-indigo-500/30 text-indigo-400 rounded-xl font-black text-xs hover:bg-indigo-600/30 transition-all">
                                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                                লোগো আপলোড করুন
                            </label>
                            <input id="logo-file-input" type="file" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" class="hidden" onchange="uploadLogo(this)">
                            <?php if (!empty($settings['institute_logo'])): ?>
                            <button type="button" onclick="removeLogo()" class="flex items-center gap-2 px-5 py-3 bg-rose-600/10 border border-rose-500/20 text-rose-400 rounded-xl font-black text-xs hover:bg-rose-600/20 transition-all">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                লোগো মুছুন
                            </button>
                            <?php endif; ?>
                        </div>

                        <!-- Hidden field to store logo path -->
                        <input type="hidden" name="institute_logo" id="institute_logo_hidden" value="<?php echo htmlspecialchars($settings['institute_logo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        
                        <!-- Upload Status -->
                        <div id="logo-upload-status" class="hidden"></div>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">Favicon URL (ICO/PNG)</label>
                        <input type="text" name="favicon_url" value="<?php echo htmlspecialchars($settings['favicon_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                               placeholder="https://example.com/favicon.ico"
                               class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
                        <p class="text-[9px] text-slate-500 font-bold ml-2">ব্রাউজার ট্যাবে ছোট আইকন দেখাবে। 32×32px PNG বা ICO ব্যবহার করুন।</p>
                    </div>
                    <div class="space-y-2 md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">ঠিকানা</label>
                        <input type="text" name="institute_address" value="<?php echo htmlspecialchars($settings['institute_address'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                               class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">মোবাইল নম্বর</label>
                        <input type="text" name="institute_mobile" value="<?php echo htmlspecialchars($settings['institute_mobile'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                               class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">ওয়েবসাইট / ফেসবুক পেজ</label>
                        <input type="text" name="institute_website" value="<?php echo htmlspecialchars($settings['institute_website'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                               class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
                    </div>
                </div>
            </div>

    <!-- PDF Branding Settings -->
    <div class="bg-white/5 p-6 md:p-10 rounded-[2.5rem] border border-white/5 space-y-8 shadow-2xl backdrop-blur-xl">
        <div class="flex items-center justify-between border-b border-white/5 pb-4">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-amber-500/10 text-amber-500 rounded-2xl flex items-center justify-center border border-amber-500/20">
                    <i data-lucide="award" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-xl font-black text-white tracking-tight">PDF Branding Settings</h3>
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-widest">সব PDF রিপোর্টে এই তথ্যগুলো দেখানো হবে</p>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <div class="space-y-2">
                <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">প্রস্তুতকারকের নাম (Prepared By)</label>
                <input type="text" name="prepared_by" value="<?php echo htmlspecialchars($settings['prepared_by'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                       class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold" 
                       placeholder="যেমন: মো: রহিম উল্লাহ">
            </div>
            <div class="space-y-2">
                <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">পদবী (Designation)</label>
                <input type="text" name="designation" value="<?php echo htmlspecialchars($settings['designation'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                       class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold" 
                       placeholder="যেমন: প্রভাষক (আইসিটি)">
            </div>
            <div class="space-y-2">
                <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">ওয়াটারমার্ক টেক্সট (Watermark)</label>
                <input type="text" name="watermark_text" value="<?php echo htmlspecialchars($settings['watermark_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                       class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold" 
                       placeholder="যেমন: BD MCQ EMS">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-2">
                    <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">ওয়াটারমার্ক অপাসিটি % (১-২০)</label>
                    <input type="number" name="watermark_opacity" min="1" max="20" value="<?php echo intval($settings['watermark_opacity'] ?? 5); ?>"
                           class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
                </div>
                <div class="space-y-2">
                    <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">ওয়াটারমার্ক পজিশন</label>
                    <select name="watermark_position" class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
                        <option value="center" <?php echo ($settings['watermark_position'] ?? 'center') === 'center' ? 'selected' : ''; ?>>মাঝখানে (Center)</option>
                        <option value="top"    <?php echo ($settings['watermark_position'] ?? 'center') === 'top'    ? 'selected' : ''; ?>>উপরে (Top)</option>
                        <option value="bottom" <?php echo ($settings['watermark_position'] ?? 'center') === 'bottom' ? 'selected' : ''; ?>>নিচে (Bottom)</option>
                    </select>
                </div>
            </div>
            <div class="space-y-2">
                <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">ফুটার ব্রান্ডিং (Footer Text)</label>
                <input type="text" name="footer_text" value="<?php echo htmlspecialchars($settings['footer_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                       class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold" 
                       placeholder="যেমন: আইসিটি কেয়ার, ঢাকা">
            </div>
            <div class="space-y-2">
                <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">মোবাইল নম্বর (PDF)</label>
                <input type="text" name="pdf_institute_mobile" value="<?php echo htmlspecialchars($settings['institute_mobile'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                       class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
            </div>
            <div class="space-y-2">
                <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">ওয়েবসাইট / ফেসবুক (PDF)</label>
                <input type="text" name="pdf_institute_website" value="<?php echo htmlspecialchars($settings['institute_website'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                       class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
            </div>
            <div class="space-y-2">
                <label class="text-[10px] text-slate-400 font-black uppercase tracking-widest ml-2">নেগেটিভ মার্ক (প্রতি ভুল উত্তরে)</label>
                <input type="number" step="0.01" name="negative_mark" value="<?php echo floatval($settings['negative_mark'] ?? 0.25); ?>" 
                       class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl text-white outline-none focus:border-indigo-500/50 transition-all font-bold">
            </div>
        </div>
    </div>
</div>

<!-- Right Column: Security & Actions -->
<div class="lg:col-span-1 space-y-6">
    <div class="sticky top-24 space-y-6">
        <button type="submit" class="w-full py-6 bg-indigo-600 text-white rounded-[2rem] font-black shadow-2xl shadow-indigo-600/40 hover:scale-[1.02] active:scale-95 transition-all text-xl flex items-center justify-center">
            <i data-lucide="save" class="w-7 h-7 mr-3"></i>
            সেটিংস আপডেট করুন
        </button>
        
        <!-- Security Card -->
        <div class="bg-indigo-600 p-8 rounded-[2.5rem] shadow-2xl shadow-indigo-600/20 relative overflow-hidden group">
            <div class="absolute -top-10 -right-10 w-40 h-40 bg-white/10 rounded-full blur-3xl group-hover:scale-150 transition-all duration-1000"></div>
            <h3 class="text-xl font-black italic tracking-tighter mb-2">অ্যাডমিন প্রোফাইল</h3>
            <p class="text-indigo-100/70 text-xs font-bold mb-6 tracking-wide">নিরাপত্তার স্বার্থে নিয়মিত পাসওয়ার্ড পরিবর্তন করুন।</p>
            <div class="space-y-4">
                <div class="bg-white/10 p-4 rounded-2xl border border-white/10">
                    <div class="text-[8px] font-black uppercase text-indigo-200 tracking-widest mb-1">অ্যাডমিন আইডি</div>
                    <div class="font-bold text-sm"><?php echo $_SESSION['admin_email'] ?? 'admin@ems.com'; ?></div>
                </div>
            </div>
            <a href="<?php echo esc(url_for('/admin/account.php')); ?>" class="w-full mt-6 bg-white py-4 rounded-2xl text-indigo-600 font-black text-xs uppercase tracking-widest hover:bg-slate-50 transition-all shadow-xl block text-center">
                পাসওয়ার্ড পরিবর্তন করুন
            </a>
        </div>

        <!-- System Info -->
        <div class="bg-white/5 p-8 rounded-[2.5rem] border border-white/5">
            <h3 class="text-sm font-black text-white mb-4 flex items-center">
                <i data-lucide="info" class="w-4 h-4 mr-2 text-indigo-500"></i>
                সিস্টেম তথ্য
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between text-[10px] font-bold">
                    <span class="text-slate-500">সংস্করণ</span>
                    <span class="text-slate-300">v2.5.0</span>
                </div>
                <div class="flex justify-between text-[10px] font-bold">
                    <span class="text-slate-500">পিএইচপি সংস্করণ</span>
                    <span class="text-slate-300"><?php echo PHP_VERSION; ?></span>
                </div>
                <div class="flex justify-between text-[10px] font-bold">
                    <span class="text-slate-500">স্টোরেজ মোড</span>
                    <span class="text-slate-300">JSON DB</span>
                </div>
            </div>
        </div>
    </div>
</div>

    </form>
</div>

<script>
async function uploadLogo(input) {
    const file = input.files[0];
    if (!file) return;

    const status = document.getElementById('logo-upload-status');
    status.className = 'p-3 bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 rounded-xl text-xs font-bold flex items-center gap-2';
    status.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg> আপলোড হচ্ছে...';
    status.classList.remove('hidden');

    const formData = new FormData();
    formData.append('logo', file);

    try {
        const res = await fetch(<?php echo json_encode(url_for('/api/upload_logo.php')); ?>, { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            // Update hidden input
            document.getElementById('institute_logo_hidden').value = data.logo_url;

            // Update preview
            const box = document.getElementById('logo-preview-box');
            box.innerHTML = `
                <img id="logo-preview-img" src="${data.logo_url}?t=${Date.now()}" alt="Site Logo" 
                     class="h-14 max-w-[180px] object-contain rounded-xl bg-white/10 p-1.5">
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-black text-emerald-400 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        লোগো সফলভাবে আপলোড হয়েছে!
                    </p>
                    <p class="text-[9px] text-slate-500 font-bold mt-0.5 truncate">${data.logo_url}</p>
                </div>`;
            lucide.createIcons();

            status.className = 'p-3 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded-xl text-xs font-bold flex items-center gap-2';
            status.innerHTML = '✔ লোগো সফলভাবে সেট হয়েছে। সেটিংস আপডেট করতে "সেটিংস আপডেট করুন" বাটনে ক্লিক করুন।';
        } else {
            status.className = 'p-3 bg-rose-500/10 border border-rose-500/20 text-rose-400 rounded-xl text-xs font-bold';
            status.innerHTML = '✖ ' + (data.message || 'আপলোড ব্যর্থ হয়েছে');
        }
    } catch (e) {
        status.className = 'p-3 bg-rose-500/10 border border-rose-500/20 text-rose-400 rounded-xl text-xs font-bold';
        status.innerHTML = '✖ নেটওয়ার্ক এরর। পুনরায় চেষ্টা করুন।';
    }
    input.value = '';
}

function removeLogo() {
    if (!confirm('লোগো মুছে ফেলবেন?')) return;
    document.getElementById('institute_logo_hidden').value = '';
    const box = document.getElementById('logo-preview-box');
    box.innerHTML = `
        <div class="w-14 h-14 bg-white/5 border border-dashed border-white/20 rounded-xl flex items-center justify-center">
            <svg class="w-6 h-6 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div class="flex-1">
            <p class="text-xs font-bold text-slate-500">লোগো মুছে ফেলা হয়েছে</p>
            <p class="text-[9px] text-slate-600 mt-0.5">সেটিংস সেভ করলে পরিবর্তন কার্যকর হবে।</p>
        </div>`;
    const status = document.getElementById('logo-upload-status');
    status.className = 'p-3 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-xl text-xs font-bold';
    status.innerHTML = '⚠ লোগো রিমুভ করা হয়েছে। "সেটিংস আপডেট করুন" ক্লিক করুন।';
    status.classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>