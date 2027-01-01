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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];

    $admins = read_json('admins');
    $found = false;

    foreach ($admins as $i => $admin) {
        // Support both email AND username login
        $email_match    = ($admin['email']    ?? '') === $email;
        $username_match = ($admin['username'] ?? '') === $email; // input field accepts both
        if (($email_match || $username_match) && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            
            // Update login activity
            $admins[$i]['last_login'] = time();
            $admins[$i]['last_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
            if (!isset($admins[$i]['login_activity'])) $admins[$i]['login_activity'] = [];
            $admins[$i]['login_activity'][] = [
                'time' => time(),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ];
            // Keep only last 10 activities
            if (count($admins[$i]['login_activity']) > 10) {
                array_shift($admins[$i]['login_activity']);
            }
            write_json('admins', $admins);
            
            $found = true;
            break;
        }
    }

    if ($found) {
        redirect('/admin/index.php');
    } else {
        $error = 'ইমেইল অথবা পাসওয়ার্ড ভুল হয়েছে!';
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php render_favicon(); ?>
    <?php render_seo_tags('admin_login'); ?>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1e293b">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script>
        // Force fetch to be writable and configurable to prevent errors from injectors (like Profreehost)
        (function() {
            try {
                var f = window.fetch;
                Object.defineProperty(window, 'fetch', {
                    get: function() { return f; },
                    set: function(v) { f = v; },
                    configurable: true,
                    enumerable: true
                });
            } catch (e) {}
        })();
    </script>
    <script src="//cdn.tailwindcss.com"></script>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">
    <?php echo get_seo_meta('admin_login')['custom_body'] ?? ''; ?>
    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl p-10 space-y-8 relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-blue-600 to-indigo-600"></div>
        
        <div class="text-center">
            <h1 class="text-3xl font-bold text-slate-800">অ্যাডমিন প্যানেল</h1>
            <p class="text-slate-500 mt-2">ফিরে আসার জন্য লগইন করুন</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-xl text-sm font-medium border border-red-100">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">ইমেইল বা ইউজারনেম</label>
                <input type="text" name="email" required class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all outline-none" placeholder="admin@ems.com বা admin">
            </div>
            <div>
                <div class="flex justify-between items-center mb-2">
                    <label class="block text-sm font-semibold text-slate-700">পাসওয়ার্ড</label>
                    <a href="<?php echo esc(url_for('/admin/forgot_password.php')); ?>" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 transition-colors">পাসওয়ার্ড ভুলে গেছেন?</a>
                </div>
                <input type="password" name="password" required class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all outline-none" placeholder="••••••••">
            </div>
            <button type="submit" class="w-full py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl font-bold shadow-lg shadow-blue-200 hover:scale-[1.02] active:scale-[0.98] transition-all">
                প্রবেশ করুন
            </button>
        </form>

        <div class="text-center text-sm text-slate-400">
            © <?php echo date('Y'); ?> অ্যাডভান্সড এমসিকিউ ইএমএস
        </div>
    </div>
</body>
</html>
