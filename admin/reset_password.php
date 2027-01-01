<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../includes/functions.php';

if (is_admin()) {
    redirect('/admin/index.php');
}

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

if (empty($token) || empty($email)) {
    redirect('/admin/login.php');
}

$admins = read_json('admins');
$found_index = -1;

foreach ($admins as $i => $admin) {
    if ($admin['email'] === $email && isset($admin['reset_token']) && $admin['reset_token'] === $token) {
        if (time() <= $admin['reset_expires']) {
            $found_index = $i;
        }
        break;
    }
}

if ($found_index === -1) {
    $error = 'রিসেট টোকেনটি অবৈধ অথবা মেয়াদোত্তীর্ণ হয়েছে!';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $found_index !== -1) {
    $new_pw = $_POST['new_password'];
    $confirm_pw = $_POST['confirm_password'];

    if ($new_pw === $confirm_pw) {
        // Strong Password Validation
        if (strlen($new_pw) >= 8 && preg_match('/[A-Z]/', $new_pw) && preg_match('/[a-z]/', $new_pw) && preg_match('/[0-9]/', $new_pw)) {
            $admins[$found_index]['password'] = password_hash($new_pw, PASSWORD_DEFAULT);
            unset($admins[$found_index]['reset_token']);
            unset($admins[$found_index]['reset_expires']);
            write_json('admins', $admins);
            $success = 'পাসওয়ার্ড সফলভাবে রিসেট করা হয়েছে! এখন আপনি নতুন পাসওয়ার্ড দিয়ে লগইন করতে পারবেন।';
        } else {
            $error = 'পাসওয়ার্ড অন্তত ৮ অক্ষরের হতে হবে এবং এতে বড় হাতের অক্ষর, ছোট হাতের অক্ষর ও সংখ্যা থাকতে হবে!';
        }
    } else {
        $error = 'পাসওয়ার্ড দুটি মিলেনি!';
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>নতুন পাসওয়ার্ড সেট করুন - অ্যাডমিন প্যানেল</title>
    <script src="//cdn.tailwindcss.com"></script>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl p-10 space-y-8 relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-blue-600 to-indigo-600"></div>
        
        <div class="text-center">
            <h1 class="text-3xl font-bold text-slate-800">নতুন পাসওয়ার্ড</h1>
            <p class="text-slate-500 mt-2">আপনার অ্যাকাউন্টের জন্য নতুন পাসওয়ার্ড সেট করুন</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-xl text-sm font-medium border border-red-100">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-emerald-50 text-emerald-600 p-4 rounded-xl text-sm font-medium border border-emerald-100">
                <?php echo $success; ?>
                <div class="mt-4">
                    <a href="<?php echo esc(url_for('/admin/login.php')); ?>" class="inline-block py-2 px-6 bg-emerald-600 text-white rounded-xl font-bold">লগইন করুন</a>
                </div>
            </div>
        <?php elseif ($found_index !== -1): ?>
            <form action="" method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">নতুন পাসওয়ার্ড</label>
                    <input type="password" name="new_password" required class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all outline-none" placeholder="••••••••">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">কনফার্ম পাসওয়ার্ড</label>
                    <input type="password" name="confirm_password" required class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all outline-none" placeholder="••••••••">
                </div>
                <button type="submit" class="w-full py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl font-bold shadow-lg shadow-blue-200 hover:scale-[1.02] active:scale-[0.98] transition-all">
                    পাসওয়ার্ড সেট করুন
                </button>
            </form>
        <?php endif; ?>

        <div class="text-center">
            <a href="<?php echo esc(url_for('/admin/login.php')); ?>" class="text-sm font-bold text-indigo-600 hover:text-indigo-700 transition-colors">ফিরে যান লগইন পাতায়</a>
        </div>
    </div>
</body>
</html>