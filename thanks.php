<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . '/includes/functions.php';
$settings = read_json('settings') ?: [];

$student_name = htmlspecialchars(clean_input($_GET['name'] ?? 'শিক্ষার্থী'), ENT_QUOTES, 'UTF-8');
$exam_title   = htmlspecialchars(clean_input($_GET['exam']  ?? 'পরীক্ষা'),   ENT_QUOTES, 'UTF-8');
$institute    = htmlspecialchars($settings['institute_name'] ?? 'MCQ EMS',    ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <script>
        // Prevent ProFreeHost ad injection from breaking fetch/JS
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#3b82f6">
    <meta name="robots" content="noindex, nofollow">
    <?php render_favicon(); ?>
    <title>অভিনন্দন! | <?php echo $institute; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="//cdn.tailwindcss.com"></script>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #6366f1 100%); min-height: 100vh; }
        @keyframes bounce-in { 0%{transform:scale(0.5);opacity:0} 70%{transform:scale(1.1)} 100%{transform:scale(1);opacity:1} }
        .bounce-in { animation: bounce-in 0.6s ease forwards; }
        @keyframes confetti-fall { 0%{transform:translateY(-20px) rotate(0deg);opacity:1} 100%{transform:translateY(100vh) rotate(720deg);opacity:0} }
        .confetti { position:fixed; width:10px; height:10px; top:-20px; animation: confetti-fall linear infinite; border-radius:2px; }
    </style>
</head>
<body class="flex items-center justify-center p-6">

    <!-- Confetti particles -->
    <div id="confetti-container"></div>

    <div class="text-center max-w-lg w-full">
        <!-- Success Icon -->
        <div class="bounce-in w-28 h-28 bg-white rounded-full flex items-center justify-center mx-auto mb-8 shadow-2xl">
            <svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
        </div>

        <h1 class="text-4xl md:text-5xl font-black text-white mb-4 leading-tight">
            অভিনন্দন! 🎉
        </h1>
        <p class="text-xl text-blue-100 font-bold mb-2"><?php echo $student_name; ?></p>
        <p class="text-blue-200 font-medium mb-8">
            আপনার <strong class="text-white"><?php echo $exam_title; ?></strong> পরীক্ষা সফলভাবে জমা হয়েছে।
        </p>

        <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-3xl p-6 mb-8 text-blue-100 text-sm font-medium leading-relaxed">
            ✅ আপনার উত্তরপত্র সফলভাবে রেকর্ড করা হয়েছে।<br>
            ফলাফল প্রকাশিত হলে আপনাকে জানানো হবে।
        </div>

        <!-- Auto redirect countdown -->
        <p class="text-blue-200 text-sm font-medium mb-4">
            <span id="countdown">5</span> সেকেন্ড পরে স্বয়ংক্রিয়ভাবে হোমপেজে ফিরে যাবেন...
        </p>

        <a href="<?php echo esc(url_for('/')); ?>" class="inline-block px-8 py-4 bg-white text-indigo-700 rounded-2xl font-black text-base shadow-xl hover:bg-blue-50 transition-all">
            এখনই হোমপেজে যান
        </a>
    </div>

    <script>
    // Confetti
    (function() {
        var colors = ['#fbbf24','#34d399','#60a5fa','#f472b6','#a78bfa','#fb923c'];
        var container = document.getElementById('confetti-container');
        for (var i = 0; i < 40; i++) {
            var el = document.createElement('div');
            el.className = 'confetti';
            el.style.left = Math.random() * 100 + 'vw';
            el.style.background = colors[Math.floor(Math.random() * colors.length)];
            el.style.animationDuration = (Math.random() * 3 + 2) + 's';
            el.style.animationDelay = (Math.random() * 3) + 's';
            el.style.width = (Math.random() * 8 + 6) + 'px';
            el.style.height = (Math.random() * 8 + 6) + 'px';
            container.appendChild(el);
        }
    })();

    // Countdown redirect
    var count = 5;
    var el = document.getElementById('countdown');
    var timer = setInterval(function() {
        count--;
        el.textContent = count;
        if (count <= 0) {
            clearInterval(timer);
            window.location.href = <?php echo json_encode(url_for('/')); ?>;
        }
    }, 1000);
    </script>
</body>
</html>
