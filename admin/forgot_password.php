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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email']);
    $admins = read_json('admins');
    $found_index = -1;

    foreach ($admins as $i => $admin) {
        if ($admin['email'] === $email) {
            $found_index = $i;
            break;
        }
    }

    if ($found_index !== -1) {
        $token = bin2hex(random_bytes(32));
        $admins[$found_index]['reset_token'] = $token;
        $admins[$found_index]['reset_expires'] = time() + 3600; // 1 hour
        write_json('admins', $admins);

        // In a real system, you would send an email here.
        // For this project, we will show the reset link for demo purposes 
        // as per "Email Reset Support (Optional)" and the fact it's a JSON based local system.
        $safe_host = htmlspecialchars($_SERVER["HTTP_HOST"] ?? "", ENT_QUOTES, "UTF-8"); $safe_token = urlencode($token); $reset_link = (isset($_SERVER["HTTPS"]) ? "https" : "http") . "://{$safe_host}/admin/reset_password.php?token={$safe_token}&email=" . urlencode($email);
        $success = "পাসওয়ার্ড রিসেট লিঙ্ক জেনারেট করা হয়েছে! <br><br> <a href='" . htmlspecialchars($reset_link, ENT_QUOTES, 'UTF-8') . "' class='text-blue-600 font-bold underline'>রিসেট লিঙ্কটি এখানে (সিমুলেটেড ইমেইল)</a>";
    } else {
        $error = 'এই ইমেইলটি সিস্টেমে পাওয়া যায়নি!';
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পাসওয়ার্ড ভুলে গেছেন? - অ্যাডমিন প্যানেল</title>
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
            <h1 class="text-3xl font-bold text-slate-800">পাসওয়ার্ড রিসেট</h1>
            <p class="text-slate-500 mt-2">আপনার নিবন্ধিত ইমেইল ঠিকানা প্রদান করুন</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-xl text-sm font-medium border border-red-100">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-emerald-50 text-emerald-600 p-4 rounded-xl text-sm font-medium border border-emerald-100">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">ইমেইল ঠিকানা</label>
                <input type="email" name="email" required class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all outline-none" placeholder="admin@ems.com">
            </div>
            <button type="submit" class="w-full py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl font-bold shadow-lg shadow-blue-200 hover:scale-[1.02] active:scale-[0.98] transition-all">
                রিসেট লিঙ্ক পাঠান
            </button>
        </form>

        <div class="text-center">
            <a href="<?php echo esc(url_for('/admin/login.php')); ?>" class="text-sm font-bold text-indigo-600 hover:text-indigo-700 transition-colors">ফিরে যান লগইন পাতায়</a>
        </div>
    </div>
</body>
</html>