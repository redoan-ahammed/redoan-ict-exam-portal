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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['backup_file'])) {
    $file = $_FILES['backup_file'];
    if ($file['error'] === 0) {
        $content = file_get_contents($file['tmp_name']);
        $data = json_decode($content, true);

        if ($data && is_array($data)) {
            foreach ($data as $filename => $file_data) {
                if ($filename === 'questions') {
                    foreach ($file_data as $q_filename => $q_data) {
                        write_json('questions/' . $q_filename, $q_data);
                    }
                } else {
                    write_json($filename, $file_data);
                }
            }
            $success = 'সিস্টেম ডেটা সফলভাবে রিস্টোর করা হয়েছে!';
        } else {
            $error = 'অবৈধ্য ব্যাকআপ ফাইল!';
        }
    } else {
        $error = 'ফাইল আপলোড করতে সমস্যা হয়েছে!';
    }
}
?>

<div class="max-w-2xl mx-auto space-y-6 animate-in fade-in duration-500">
    <div class="bg-white/2 p-8 rounded-[2.5rem] border border-white/5 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-16 h-16 bg-rose-600/10 text-rose-500 rounded-2xl flex items-center justify-center mx-auto border border-rose-500/20">
                <i data-lucide="upload-cloud" class="w-8 h-8"></i>
            </div>
            <h2 class="text-2xl font-black text-white tracking-tighter">সিস্টেম রিস্টোর</h2>
            <p class="text-slate-500 text-[10px] font-bold uppercase tracking-widest">ব্যাকআপ ফাইল (.json) আপলোড করুন</p>
        </div>

        <?php if($success): ?>
            <div class="p-4 rounded-2xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-bold text-xs flex items-center">
                <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="p-4 rounded-2xl bg-rose-500/10 text-rose-400 border border-rose-500/20 font-bold text-xs flex items-center">
                <i data-lucide="alert-circle" class="w-4 h-4 mr-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
            <div class="relative group">
                <input type="file" name="backup_file" required accept=".json" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                <div class="p-12 border-2 border-dashed border-white/10 rounded-3xl bg-white/2 group-hover:bg-white/5 group-hover:border-indigo-500/30 transition-all text-center">
                    <p class="text-slate-400 font-bold text-sm">ক্লিক করুন অথবা ফাইল ড্র্যাগ করুন</p>
                    <p class="text-slate-600 text-[9px] font-black uppercase tracking-widest mt-2">Supported Format: JSON</p>
                </div>
            </div>

            <div class="bg-amber-500/10 border border-amber-500/20 p-4 rounded-2xl">
                <div class="flex gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-500 shrink-0"></i>
                    <p class="text-[11px] text-amber-200/70 font-bold leading-relaxed">
                        সতর্কতা: রিস্টোর করলে বর্তমান সব ডেটা মুছে গিয়ে ব্যাকআপ ফাইলের ডেটা দিয়ে রিপ্লেস হবে। এই কাজটি করার আগে নিশ্চিত হয়ে নিন।
                    </p>
                </div>
            </div>

            <button type="submit" class="w-full py-4 bg-indigo-600 text-white rounded-2xl font-black text-sm shadow-xl shadow-indigo-600/20 hover:scale-[1.02] active:scale-95 transition-all">
                রিস্টোর শুরু করুন
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>