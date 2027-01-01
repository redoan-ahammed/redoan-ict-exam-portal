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

$admins = read_json('admins');
$admin_id = $_SESSION['admin_id'];
$admin_index = -1;
foreach ($admins as $idx => $a) {
    if ($a['id'] === $admin_id) {
        $admin_index = $idx;
        break;
    }
}

if ($admin_index === -1) {
    die("Admin not found!");
}

$admin = $admins[$admin_index];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $admin['name'] = clean_input($_POST['name']);
        $admin['username'] = clean_input($_POST['username']);
        $admin['email'] = clean_input($_POST['email']);
        $admin['mobile'] = clean_input($_POST['mobile']);
        
        // Handle Profile Image Upload
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $upload_dir = __DIR__ . '/../storage/uploads/profile/';
                if (!file_exists($upload_dir)) @mkdir($upload_dir, 0755, true);
                $filename = 'admin_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_dir . $filename)) {
                    $admin['profile_image'] = '/storage/uploads/profile/' . $filename;
                }
            }
        }

        $admins[$admin_index] = $admin;
        if (write_json('admins', $admins)) {
            $_SESSION['admin_name'] = $admin['name'];
            $success = 'প্রোফাইল সফলভাবে আপডেট করা হয়েছে!';
        } else {
            $error = 'আপডেট করা সম্ভব হয়নি!';
        }
    }

    if (isset($_POST['update_password'])) {
        $current_pw = $_POST['current_password'];
        $new_pw = $_POST['new_password'];
        $confirm_pw = $_POST['confirm_password'];

        if (password_verify($current_pw, $admin['password'])) {
            if ($new_pw === $confirm_pw) {
                // Strong Password Validation
                if (strlen($new_pw) >= 8 && preg_match('/[A-Z]/', $new_pw) && preg_match('/[a-z]/', $new_pw) && preg_match('/[0-9]/', $new_pw)) {
                    $admin['password'] = password_hash($new_pw, PASSWORD_DEFAULT);
                    $admins[$admin_index] = $admin;
                    write_json('admins', $admins);
                    $success = 'পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে!';
                } else {
                    $error = 'পাসওয়ার্ড অন্তত ৮ অক্ষরের হতে হবে এবং এতে বড় হাতের অক্ষর, ছোট হাতের অক্ষর ও সংখ্যা থাকতে হবে!';
                }
            } else {
                $error = 'নতুন পাসওয়ার্ড দুটি মিলেনি!';
            }
        } else {
            $error = 'বর্তমান পাসওয়ার্ড ভুল!';
        }
    }
}
?>

<div class="space-y-6 animate-in fade-in duration-500">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">অ্যাকাউন্ট সেটিংস</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1 flex items-center">
                <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-2"></span>
                আপনার প্রোফাইল এবং নিরাপত্তা পরিচালনা করুন
            </p>
        </div>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profile Card -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white/2 p-5 sm:p-8 rounded-2xl sm:rounded-[2.5rem] border border-white/5 text-center relative overflow-hidden group">
                <div class="absolute inset-0 bg-indigo-600/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                
                <div class="relative inline-block mb-6">
                    <div class="w-32 h-32 rounded-[2.5rem] bg-slate-900 border-4 border-white/5 overflow-hidden mx-auto shadow-2xl">
                        <?php if(!empty($admin['profile_image'])): ?>
                            <img src="<?php echo htmlspecialchars($admin['profile_image'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-indigo-600 text-white text-4xl font-black">
                                <?php echo substr($admin['name'], 0, 1); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button onclick="document.getElementById('profile_image_input').click()" class="absolute bottom-0 right-0 p-3 bg-indigo-600 text-white rounded-2xl shadow-xl hover:scale-110 active:scale-90 transition-all border-4 border-[#020617]">
                        <i data-lucide="camera" class="w-4 h-4"></i>
                    </button>
                </div>

                <h3 class="text-xl font-black text-white"><?php echo htmlspecialchars($admin['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="text-slate-500 font-bold uppercase tracking-widest text-[9px] mt-1">System Administrator</p>
                
                <div class="mt-8 pt-8 border-t border-white/5 grid grid-cols-2 gap-4">
                    <div class="text-left">
                        <p class="text-[8px] text-slate-600 font-black uppercase tracking-widest">Username</p>
                        <p class="text-[11px] font-bold text-slate-300"><?php echo htmlspecialchars($admin['username'] ?? 'Not Set', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[8px] text-slate-600 font-black uppercase tracking-widest">Last Active</p>
                        <p class="text-[11px] font-bold text-slate-300"><?php echo isset($admin['last_login']) ? date('d M, h:i A', $admin['last_login']) : 'Never'; ?></p>
                    </div>
                </div>
            </div>

            <!-- Login Activity -->
            <div class="bg-white/2 p-5 sm:p-8 rounded-2xl sm:rounded-[2.5rem] border border-white/5">
                <h3 class="text-lg font-black text-white mb-6 flex items-center">
                    <i data-lucide="activity" class="w-5 h-5 mr-3 text-indigo-500"></i>
                    সাম্প্রতিক লগইন অ্যাক্টিভিটি
                </h3>
                <div class="space-y-4">
                    <?php if (!empty($admin['login_activity'])): ?>
                        <?php foreach (array_reverse($admin['login_activity']) as $act): ?>
                            <div class="flex items-center justify-between p-4 bg-slate-900/50 rounded-2xl border border-white/5">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-500/10 flex items-center justify-center text-indigo-400">
                                        <i data-lucide="monitor" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-bold text-white"><?php echo $act['ip']; ?></p>
                                        <p class="text-[9px] text-slate-500"><?php echo date('d M Y, h:i A', $act['time']); ?></p>
                                    </div>
                                </div>
                                <div class="text-[8px] font-black text-slate-600 uppercase tracking-widest bg-white/5 px-2 py-1 rounded-md">
                                    Success
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-slate-500 text-xs text-center py-4">কোনো অ্যাক্টিভিটি পাওয়া যায়নি</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Edit Profile -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white/2 p-5 sm:p-8 rounded-2xl sm:rounded-[2.5rem] border border-white/5">
                <h3 class="text-lg font-black text-white mb-8 flex items-center">
                    <i data-lucide="user" class="w-5 h-5 mr-3 text-indigo-500"></i>
                    প্রোফাইল তথ্য আপডেট
                </h3>

                <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="update_profile" value="1">
                    <input type="file" id="profile_image_input" name="profile_image" class="hidden" onchange="this.form.submit()">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">পূর্ণ নাম</label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($admin['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required class="w-full bg-slate-900 border border-white/10 rounded-2xl px-6 py-4 text-white outline-none focus:border-indigo-500 transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">ইউজারনেম</label>
                            <input type="text" name="username" value="<?php echo htmlspecialchars($admin['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required class="w-full bg-slate-900 border border-white/10 rounded-2xl px-6 py-4 text-white outline-none focus:border-indigo-500 transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">ইমেইল ঠিকানা</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($admin['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required class="w-full bg-slate-900 border border-white/10 rounded-2xl px-6 py-4 text-white outline-none focus:border-indigo-500 transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">মোবাইল নম্বর</label>
                            <input type="text" name="mobile" value="<?php echo htmlspecialchars($admin['mobile'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full bg-slate-900 border border-white/10 rounded-2xl px-6 py-4 text-white outline-none focus:border-indigo-500 transition-all font-bold">
                        </div>
                    </div>
                    <button type="submit" name="update_profile" class="px-8 py-4 bg-indigo-600 text-white rounded-2xl font-black text-sm shadow-xl shadow-indigo-600/20 hover:scale-[1.02] active:scale-95 transition-all">
                        প্রোফাইল সেভ করুন
                    </button>
                </form>
            </div>

            <!-- Password Change -->
            <div class="bg-white/2 p-5 sm:p-8 rounded-2xl sm:rounded-[2.5rem] border border-white/5">
                <h3 class="text-lg font-black text-white mb-8 flex items-center">
                    <i data-lucide="lock" class="w-5 h-5 mr-3 text-rose-500"></i>
                    নিরাপত্তা ও পাসওয়ার্ড
                </h3>

                <form action="" method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">বর্তমান পাসওয়ার্ড</label>
                            <input type="password" name="current_password" required class="w-full bg-slate-900 border border-white/10 rounded-2xl px-6 py-4 text-white outline-none focus:border-indigo-500 transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">নতুন পাসওয়ার্ড</label>
                            <input type="password" name="new_password" required class="w-full bg-slate-900 border border-white/10 rounded-2xl px-6 py-4 text-white outline-none focus:border-indigo-500 transition-all font-bold">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">কনফার্ম পাসওয়ার্ড</label>
                            <input type="password" name="confirm_password" required class="w-full bg-slate-900 border border-white/10 rounded-2xl px-6 py-4 text-white outline-none focus:border-indigo-500 transition-all font-bold">
                        </div>
                    </div>
                    <button type="submit" name="update_password" class="px-8 py-4 bg-rose-600 text-white rounded-2xl font-black text-sm shadow-xl shadow-rose-600/20 hover:scale-[1.02] active:scale-95 transition-all">
                        পাসওয়ার্ড আপডেট করুন
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>