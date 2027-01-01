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

$seo = read_json('seo_settings');
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_seo'])) {
        $seo['global']['site_title'] = clean_input($_POST['site_title']);
        $seo['global']['meta_title'] = clean_input($_POST['meta_title']);
        $seo['global']['meta_description'] = clean_input($_POST['meta_description']);
        $seo['global']['meta_keywords'] = clean_input($_POST['meta_keywords']);
        $seo['global']['author'] = clean_input($_POST['author']);
        $seo['global']['canonical_url'] = clean_input($_POST['canonical_url']);
        $seo['global']['robots'] = clean_input($_POST['robots']);
        $seo['global']['google_verification'] = $_POST['google_verification'];
        $seo['global']['bing_verification'] = $_POST['bing_verification'];
        $seo['global']['custom_head_script'] = $_POST['custom_head_script'];
        $seo['global']['custom_body_script'] = $_POST['custom_body_script'];

        // Page specific
        $seo['pages']['home']['title'] = clean_input($_POST['home_title']);
        $seo['pages']['home']['description'] = clean_input($_POST['home_description']);
        $seo['pages']['exam']['title'] = clean_input($_POST['exam_title']);
        $seo['pages']['exam']['description'] = clean_input($_POST['exam_description']);
        $seo['pages']['result']['title'] = clean_input($_POST['result_title']);
        $seo['pages']['result']['description'] = clean_input($_POST['result_description']);
        $seo['pages']['admin_login']['title'] = clean_input($_POST['admin_login_title']);
        $seo['pages']['admin_login']['description'] = clean_input($_POST['admin_login_description']);
        $seo['pages']['subject']['title'] = clean_input($_POST['subject_title']);
        $seo['pages']['subject']['description'] = clean_input($_POST['subject_description']);
        $seo['pages']['chapter']['title'] = clean_input($_POST['chapter_title']);
        $seo['pages']['chapter']['description'] = clean_input($_POST['chapter_description']);

        // Handle Favicon Upload
        if (isset($_FILES['favicon']) && $_FILES['favicon']['error'] === 0) {
            $allowed = ['png', 'ico', 'jpg', 'jpeg'];
            $ext = strtolower(pathinfo($_FILES['favicon']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $upload_dir = __DIR__ . '/../storage/uploads/';
                if (!file_exists($upload_dir)) @mkdir($upload_dir, 0755, true);
                $filename = 'favicon_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['favicon']['tmp_name'], $upload_dir . $filename)) {
                    // Remove old favicon if exists
                    if (!empty($seo['global']['favicon'])) {
                        @unlink(__DIR__ . '/..' . $seo['global']['favicon']);
                    }
                    $seo['global']['favicon'] = '/storage/uploads/' . $filename;
                }
            }
        }

        if (write_json('seo_settings', $seo)) {
            $message = 'success:SEO সেটিংস সফলভাবে আপডেট করা হয়েছে!';
            // Generate robots.txt
            $robots_txt = "User-agent: *\nDisallow: /admin/\nDisallow: /api/\nAllow: /\n\nSitemap: " . ($seo['global']['canonical_url'] ?: (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']) . "/sitemap.xml";
            @file_put_contents(__DIR__ . '/../robots.txt', $robots_txt);
            
            // Auto generate sitemap
            require_once __DIR__ . '/../api/generate_sitemap.php';
            generate_sitemap();
        } else {
            $message = 'error:সেটিংস সেভ করতে সমস্যা হয়েছে!';
        }
    }
}
?>

<div class="space-y-10 animate-in fade-in slide-in-from-bottom-4 duration-700">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
             <h2 class="text-2xl font-black text-white tracking-tighter">SEO এবং মেটা সেটিংস</h2>
             <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-2"></span>
                সার্চ ইঞ্জিন অপ্টিমাইজেশান এবং সাইট ভিজিবিলিটি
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

    <form action="" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <input type="hidden" name="update_seo" value="1">
        
        <!-- Left Column: Global & Page SEO -->
        <div class="lg:col-span-2 space-y-8">
            <!-- Global SEO Card -->
            <div class="bg-white/5 p-5 sm:p-8 rounded-2xl sm:rounded-[3rem] border border-white/5 shadow-2xl backdrop-blur-xl space-y-6 sm:space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:space-x-4 mb-4">
                    <div class="w-12 h-12 bg-indigo-600/10 text-indigo-500 rounded-2xl flex items-center justify-center border border-indigo-500/20 shrink-0">
                        <i data-lucide="globe" class="w-6 h-6"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-lg sm:text-xl font-black text-white tracking-tight">গ্লোবাল SEO সেটিংস</h3>
                        <p class="text-slate-500 text-xs font-bold uppercase tracking-widest">পুরো সাইটের জন্য ডিফল্ট মেটা ট্যাগ</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">সাইট টাইটেল</label>
                        <input type="text" name="site_title" value="<?php echo htmlspecialchars($seo['global']['site_title'] ?? "", ENT_QUOTES, "UTF-8"); ?>" class="w-full" placeholder="যেমন: Pro Exam Maker">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">মেটা টাইটেল (SEO)</label>
                        <input type="text" name="meta_title" value="<?php echo htmlspecialchars($seo['global']['meta_title'] ?? "", ENT_QUOTES, "UTF-8"); ?>" class="w-full">
                    </div>
                    <div class="space-y-2 md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">মেটা ডেসক্রিপশন</label>
                        <textarea name="meta_description" rows="3" class="w-full"><?php echo $seo['global']['meta_description']; ?></textarea>
                    </div>
                    <div class="space-y-2 md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">কীওয়ার্ডস (কমা দিয়ে আলাদা করুন)</label>
                        <input type="text" name="meta_keywords" value="<?php echo htmlspecialchars($seo['global']['meta_keywords'] ?? "", ENT_QUOTES, "UTF-8"); ?>" class="w-full">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">Robots Meta</label>
                        <select name="robots" class="w-full">
                            <option value="index, follow" <?php echo $seo['global']['robots'] == 'index, follow' ? 'selected' : ''; ?>>Index, Follow</option>
                            <option value="noindex, follow" <?php echo $seo['global']['robots'] == 'noindex, follow' ? 'selected' : ''; ?>>NoIndex, Follow</option>
                            <option value="index, nofollow" <?php echo $seo['global']['robots'] == 'index, nofollow' ? 'selected' : ''; ?>>Index, NoFollow</option>
                            <option value="noindex, nofollow" <?php echo $seo['global']['robots'] == 'noindex, nofollow' ? 'selected' : ''; ?>>NoIndex, NoFollow</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">Author Name</label>
                        <input type="text" name="author" value="<?php echo htmlspecialchars($seo['global']['author'] ?? "", ENT_QUOTES, "UTF-8"); ?>" class="w-full">
                    </div>
                    <div class="space-y-2 md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2">Canonical URL (ঐচ্ছিক)</label>
                        <input type="url" name="canonical_url" value="<?php echo htmlspecialchars($seo['global']['canonical_url'] ?? "", ENT_QUOTES, "UTF-8"); ?>" class="w-full" placeholder="https://yourdomain.com">
                    </div>
                </div>
            </div>

            <!-- Page Specific SEO Card -->
            <div class="bg-white/5 p-5 sm:p-8 rounded-2xl sm:rounded-[3rem] border border-white/5 shadow-2xl backdrop-blur-xl space-y-6 sm:space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:space-x-4 mb-4">
                    <div class="w-12 h-12 bg-amber-500/10 text-amber-500 rounded-2xl flex items-center justify-center border border-amber-500/20 shrink-0">
                        <i data-lucide="layout" class="w-6 h-6"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-lg sm:text-xl font-black text-white tracking-tight">পেজ ভিত্তিক SEO</h3>
                        <p class="text-slate-500 text-xs font-bold uppercase tracking-widest">আলাদা আলাদা পেজের জন্য টাইটেল ও ডেসক্রিপশন</p>
                    </div>
                </div>

                <div class="space-y-8">
                    <!-- Home -->
                    <div class="p-4 sm:p-6 bg-white/2 rounded-2xl border border-white/5 space-y-4">
                        <h4 class="text-sm font-black text-indigo-400 uppercase tracking-widest">হোমপেজ (Homepage)</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="home_title" value="<?php echo htmlspecialchars($seo['pages']['home']['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full" placeholder="টাইটেল টেম্পলেট">
                            <input type="text" name="home_description" value="<?php echo htmlspecialchars($seo['pages']['home']['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full" placeholder="ডেসক্রিপশন টেম্পলেট">
                        </div>
                    </div>
                    <!-- Exam -->
                    <div class="p-4 sm:p-6 bg-white/2 rounded-2xl border border-white/5 space-y-4">
                        <h4 class="text-sm font-black text-indigo-400 uppercase tracking-widest">পরীক্ষা পেজ (Exam Page)</h4>
                        <p class="text-[8px] text-slate-500 font-bold uppercase">ব্যবহারযোগ্য ট্যাগ: [EXAM_TITLE], [DURATION]</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="exam_title" value="<?php echo htmlspecialchars($seo['pages']['exam']['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full">
                            <input type="text" name="exam_description" value="<?php echo htmlspecialchars($seo['pages']['exam']['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full">
                        </div>
                    </div>
                    <!-- Result -->
                    <div class="p-4 sm:p-6 bg-white/2 rounded-2xl border border-white/5 space-y-4">
                        <h4 class="text-sm font-black text-indigo-400 uppercase tracking-widest">রেজাল্ট পেজ (Result Page)</h4>
                        <p class="text-[8px] text-slate-500 font-bold uppercase">ব্যবহারযোগ্য ট্যাগ: [STUDENT_NAME], [EXAM_TITLE], [MARKS]</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="result_title" value="<?php echo htmlspecialchars($seo['pages']['result']['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full">
                            <input type="text" name="result_description" value="<?php echo htmlspecialchars($seo['pages']['result']['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full">
                        </div>
                    </div>
                    <!-- Admin Login -->
                    <div class="p-4 sm:p-6 bg-white/2 rounded-2xl border border-white/5 space-y-4">
                        <h4 class="text-sm font-black text-indigo-400 uppercase tracking-widest">অ্যাডমিন লগইন</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="admin_login_title" value="<?php echo htmlspecialchars($seo['pages']['admin_login']['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full">
                            <input type="text" name="admin_login_description" value="<?php echo htmlspecialchars($seo['pages']['admin_login']['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full">
                        </div>
                    </div>
                    <!-- Subject -->
                    <div class="p-4 sm:p-6 bg-white/2 rounded-2xl border border-white/5 space-y-4">
                        <h4 class="text-sm font-black text-indigo-400 uppercase tracking-widest">বিষয় ভিত্তিক পেজ (Subject)</h4>
                        <p class="text-[8px] text-slate-500 font-bold uppercase">ব্যবহারযোগ্য ট্যাগ: [SUBJECT_NAME]</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="subject_title" value="<?php echo htmlspecialchars($seo['pages']['subject']['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full">
                            <input type="text" name="subject_description" value="<?php echo htmlspecialchars($seo['pages']['subject']['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full">
                        </div>
                    </div>
                    <!-- Chapter -->
                    <div class="p-4 sm:p-6 bg-white/2 rounded-2xl border border-white/5 space-y-4">
                        <h4 class="text-sm font-black text-indigo-400 uppercase tracking-widest">অধ্যায় ভিত্তিক পেজ (Chapter)</h4>
                        <p class="text-[8px] text-slate-500 font-bold uppercase">ব্যবহারযোগ্য ট্যাগ: [CHAPTER_NAME], [SUBJECT_NAME]</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="chapter_title" value="<?php echo $seo['pages']['chapter']['title']; ?>" class="w-full">
                            <input type="text" name="chapter_description" value="<?php echo $seo['pages']['chapter']['description']; ?>" class="w-full">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Verification & Scripts -->
        <div class="lg:col-span-1 space-y-6">
            <!-- Favicon Card -->
            <div class="bg-white/5 p-6 rounded-[2.5rem] border border-white/5 shadow-2xl">
                <h3 class="text-sm font-black text-white mb-6 flex items-center">
                    <i data-lucide="image" class="w-4 h-4 mr-2 text-indigo-500"></i>
                    Favicon সেটিংস
                </h3>
                <div class="space-y-4">
                    <?php if(!empty($seo['global']['favicon'])): ?>
                    <div class="flex items-center gap-4 p-4 bg-white/2 rounded-2xl border border-white/5">
                        <img src="<?php echo $seo['global']['favicon']; ?>" class="w-10 h-10 rounded-lg object-contain bg-white/10 p-1">
                        <div>
                            <p class="text-[8px] text-slate-500 font-black uppercase">বর্তমান আইকন</p>
                            <p class="text-[10px] font-bold text-white">favicon.png</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">আপলোড Favicon (PNG/ICO)</label>
                        <input type="file" name="favicon" class="w-full text-xs text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-black file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                    </div>
                </div>
            </div>

            <!-- Verification Card -->
            <div class="bg-white/5 p-6 rounded-[2.5rem] border border-white/5 shadow-2xl">
                <h3 class="text-sm font-black text-white mb-6 flex items-center">
                    <i data-lucide="shield-check" class="w-4 h-4 mr-2 text-indigo-500"></i>
                    সার্চ ইঞ্জিন ভেরিফিকেশন
                </h3>
                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">Google Search Console (Meta Tag)</label>
                        <input type="text" name="google_verification" value="<?php echo htmlspecialchars($seo['global']['google_verification']); ?>" class="w-full text-xs" placeholder='<meta name="google-site-verification" content="...">'>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">Bing Webmaster (Meta Tag)</label>
                        <input type="text" name="bing_verification" value="<?php echo htmlspecialchars($seo['global']['bing_verification']); ?>" class="w-full text-xs" placeholder='<meta name="msvalidate.01" content="...">'>
                    </div>
                </div>
            </div>

            <!-- Custom Scripts Card -->
            <div class="bg-white/5 p-6 rounded-[2.5rem] border border-white/5 shadow-2xl">
                <h3 class="text-sm font-black text-white mb-6 flex items-center">
                    <i data-lucide="code" class="w-4 h-4 mr-2 text-indigo-500"></i>
                    কাস্টম স্ক্রিপ্ট ইনজেকশন
                </h3>
                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">Custom HEAD Script (Analytics/Pixel)</label>
                        <textarea name="custom_head_script" rows="4" class="w-full text-[10px] font-mono"><?php echo $seo['global']['custom_head_script']; ?></textarea>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">Custom BODY Script (Chat/Tags)</label>
                        <textarea name="custom_body_script" rows="4" class="w-full text-[10px] font-mono"><?php echo $seo['global']['custom_body_script']; ?></textarea>
                    </div>
                </div>
            </div>

            <div class="mt-6">
                <button type="submit" class="w-full py-5 bg-indigo-600 text-white rounded-[2rem] font-black shadow-2xl shadow-indigo-600/40 hover:scale-[1.02] active:scale-95 transition-all text-lg flex items-center justify-center">
                    <i data-lucide="save" class="w-6 h-6 mr-3"></i>
                    SEO সেটিংস সেভ করুন
                </button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>