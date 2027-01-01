<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

/**
 * Header Template - Admin
 */
require_once __DIR__ . '/../includes/functions.php';
$settings = read_json('settings');
?>
<!DOCTYPE html>
<html lang="bn" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#020617">
    <meta name="robots" content="noindex, nofollow">
    <?php render_favicon(); ?>
    <?php render_seo_tags('admin_login', array(), ucwords(str_replace('_', ' ', basename($_SERVER['SCRIPT_NAME'], '.php'))) . ' | Admin'); ?>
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
    <!-- Preconnect for performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="//cdn.tailwindcss.com"></script>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="//unpkg.com/lucide@0.474.0"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const images = document.querySelectorAll('img');
            if ('loading' in HTMLImageElement.prototype) {
                images.forEach(img => img.loading = 'lazy');
            }
            lucide.createIcons();
        });
    </script>
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; background-color: #020617; color: #cbd5e1; font-size: 13px; margin: 0; padding: 0; overflow-x: hidden; scroll-behavior: smooth; -webkit-tap-highlight-color: transparent; }
        .glass { background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .sidebar-item-active { background: rgba(99, 102, 241, 0.1); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2); }
        .radial-bg { background: radial-gradient(circle at 0% 0%, #0f172a 0%, #020617 100%); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Mobile overlay: no Tailwind "hidden" (it overrides display). */
        #sidebar-overlay {
            display: none;
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        @media (max-width: 1024px) {
            #sidebar-overlay {
                display: block;
                opacity: 0;
                pointer-events: none;
            }
            #sidebar.active { transform: translateX(0); }
            #sidebar-overlay.active {
                opacity: 1;
                pointer-events: auto;
            }
        }
 
        /* Global Dark Mode Input Fixes */
        input, select, textarea { 
            background: #0f172a !important; 
            color: #f8fafc !important; 
            border: 1px solid rgba(255,255,255,0.1) !important;
            transition: all 0.2s ease;
            box-sizing: border-box;
            max-width: 100%;
            border-radius: 0.75rem !important;
            padding: 0.75rem 1rem !important;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.1);
            outline: none;
        }
        
        /* Table Responsiveness */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; margin-bottom: 1rem; border-radius: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        
        /* Button Touch Area */
        button, a.button {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        @media (max-width: 768px) {
            .grid-cols-2 { grid-template-columns: 1fr !important; }
            .grid-cols-3 { grid-template-columns: 1fr !important; }
            .grid-cols-4 { grid-template-columns: 1fr !important; }
            .grid-cols-5 { grid-template-columns: 1fr !important; }
            
            .stats-grid { grid-template-columns: 1fr 1fr !important; }
            
            .hide-mobile { display: none !important; }
            .full-mobile { width: 100% !important; }
            
            .main-content-padding { padding: 1rem !important; padding-bottom: 90px !important; }
            
            /* Typography for mobile */
            h1 { font-size: 1.5rem !important; }
            h2 { font-size: 1.25rem !important; }
            h3 { font-size: 1.125rem !important; }
            
            /* Table fixes */
            table { min-width: 500px; }
            .table-responsive { border-radius: 0.75rem; }
            td, th { padding: 0.5rem 0.75rem !important; font-size: 11px !important; }
            
            /* Form fixes */
            .modal-content { width: 95vw !important; max-height: 92vh !important; }
            
            /* Card padding */
            .card { padding: 1rem !important; }
            
            /* Word break for long text */
            td { word-break: break-word; max-width: 200px; }
        }
        
        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr !important; }
            .p-6 { padding: 0.875rem !important; }
        }

        /* Prevent Horizontal Scroll */
        html, body {
            max-width: 100vw;
            overflow-x: hidden;
        }

        /* ── Extra Mobile Fixes for MCQ Create + Results ── */
        @media (max-width: 640px) {
            /* Modal full-screen on very small phones */
            .modal-content {
                width: 99vw !important;
                max-height: 98vh !important;
                border-radius: 1rem !important;
                margin: 4px !important;
            }
            .modal-scroll {
                max-height: calc(98vh - 110px) !important;
                padding-bottom: 90px !important;
            }
            /* Option inputs on MCQ create */
            .modal-content input[type="text"],
            .modal-content select,
            .modal-content textarea {
                font-size: 16px !important; /* Prevent iOS zoom */
                min-height: 44px !important;
            }
            /* Results table compact */
            .table-responsive table { min-width: 420px; }
            /* Stats grid 2 cols on small */
            .stats-grid { grid-template-columns: 1fr 1fr !important; }
        }
        @media (max-width: 380px) {
            /* Extra small phones */
            .modal-content { margin: 2px !important; }
            .stats-grid { grid-template-columns: 1fr !important; }
        }

        /* Compact Layouts */
        .card { background: rgba(30, 41, 59, 0.3); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 1.25rem; }
        .modal-scroll { max-height: calc(100vh - 200px); overflow-y: auto; padding-bottom: 2rem; }
        .modal-scroll::-webkit-scrollbar { width: 4px; }
        .modal-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }

        /* Sticky Bottom Mobile Bar */
        @media (max-width: 768px) {
            .sticky-mobile-bottom {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: rgba(15, 23, 42, 0.95);
                backdrop-filter: blur(12px);
                padding: 1rem;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                z-index: 100;
                display: flex;
                gap: 0.5rem;
                box-shadow: 0 -10px 25px -5px rgba(0, 0, 0, 0.5);
            }
            .main-content-padding { padding-bottom: 90px; }
            .modal-content { 
                max-height: 90vh; 
                width: 95vw; 
                margin: auto;
            }
            .modal-scroll {
                max-height: calc(90vh - 120px);
                padding-bottom: 100px;
            }
            input, select, textarea {
                font-size: 16px !important; /* Prevent zoom on iOS */
            }
        }
        /* Admin Mobile Enhancements */
        @media (max-width: 1024px) {
            .admin-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                z-index: 1000;
                width: 280px;
            }
            .admin-sidebar.active { transform: translateX(0); }
            .admin-main { margin-left: 0 !important; }
            .mobile-table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .sticky-mobile-header { position: sticky; top: 0; z-index: 50; }
            .responsive-grid { grid-template-columns: 1fr !important; }
        }

        /* ── Admin-wide mobile polish (all panel sections) ── */
        @media (max-width: 768px) {
            main.admin-main .main-content-padding {
                padding-left: max(0.75rem, env(safe-area-inset-left, 0px));
                padding-right: max(0.75rem, env(safe-area-inset-right, 0px));
            }
            main.admin-main .table-responsive {
                -webkit-overflow-scrolling: touch;
            }
            /* Readable tables without crushing cells */
            main.admin-main .table-responsive table { min-width: 280px; }
            main.admin-main .table-responsive td,
            main.admin-main .table-responsive th { max-width: none !important; }
            /* Modal / card headers: stack on narrow screens */
            main.admin-main .modal-content .border-b.flex.justify-between {
                flex-wrap: wrap;
                gap: 0.75rem;
                align-items: flex-start;
            }
        }
        @media (max-width: 640px) {
            .admin-mobile-fab {
                bottom: calc(1.25rem + env(safe-area-inset-bottom, 0px)) !important;
                right: calc(0.75rem + env(safe-area-inset-right, 0px)) !important;
            }
            /* Slightly smaller heading scale inside cards */
            main.admin-main h2.text-2xl { font-size: 1.35rem !important; }
            main.admin-main h3.text-xl { font-size: 1.1rem !important; }
        }
        /* ── Rich question content: table, list, code ── */
        .q-content table { border-collapse: collapse; width: 100%; margin: 0.5rem 0; font-size: 0.8rem; }
        .q-content th, .q-content td { border: 1px solid #334155; padding: 0.35rem 0.6rem; text-align: left; }
        .q-content th { background: #1e1b4b; font-weight: 700; color: #a5b4fc; }
        .q-content tr:nth-child(even) td { background: #0f172a; }
        .q-content ul { list-style: disc; padding-left: 1.3rem; margin: 0.2rem 0; }
        .q-content ol { list-style: decimal; padding-left: 1.3rem; margin: 0.2rem 0; }
        .q-content li { margin-bottom: 0.1rem; }
        .q-content pre, .q-content code { font-family: monospace; background: #0f172a; border-radius: 4px; padding: 0.1rem 0.35rem; font-size: 0.75rem; white-space: pre-wrap; word-break: break-all; color: #a5f3fc; }
        .q-content pre { display: block; padding: 0.4rem 0.65rem; margin: 0.3rem 0; }
        .q-content blockquote { border-left: 3px solid #6366f1; padding-left: 0.7rem; color: #94a3b8; margin: 0.3rem 0; font-style: italic; }
        .q-content p { margin-bottom: 0.3rem; }
        .q-content h1,.q-content h2,.q-content h3,.q-content h4 { font-weight: 700; margin: 0.35rem 0 0.15rem; color: #f1f5f9; }
        .q-content figure { margin: 0.4rem 0; }
        .q-content figcaption { font-size: 0.75rem; color: #64748b; text-align: center; }
    </style>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
    </script>
</head>
<body class="flex min-h-screen text-slate-300 radial-bg antialiased selection:bg-indigo-500 selection:text-white">
    <?php echo get_seo_meta('admin_login')['custom_body'] ?? ''; ?>
    <!-- Sidebar Overlay -->
    <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[900]" aria-hidden="true"></div>
    
    <aside id="sidebar" class="admin-sidebar fixed left-0 top-0 h-full w-60 bg-[#070b14] border-r border-white/5 z-[1000] flex flex-col lg:translate-x-0">
        <!-- Sidebar Header -->
        <div class="p-5 pb-6 flex items-center gap-3 relative">
            <div class="absolute -top-16 -left-16 w-32 h-32 bg-indigo-600/10 rounded-full blur-[60px]"></div>
            <?php if (!empty($settings['institute_logo'])): ?>
                <img src="<?php echo htmlspecialchars($settings['institute_logo'], ENT_QUOTES, 'UTF-8'); ?>" 
                     alt="Logo" class="relative h-9 w-auto max-w-[36px] object-contain rounded-xl shadow-2xl shadow-indigo-600/20"
                     onerror="this.style.display='none';document.getElementById('sidebar-logo-fallback').style.display='flex';">
                <div id="sidebar-logo-fallback" style="display:none;" class="relative w-9 h-9 bg-gradient-to-tr from-indigo-600 to-purple-600 rounded-xl flex items-center justify-center shadow-2xl shadow-indigo-600/20 group">
                    <i data-lucide="zap" class="w-4 h-4 text-white group-hover:scale-110 transition-all duration-300"></i>
                </div>
            <?php else: ?>
                <div class="relative w-9 h-9 bg-gradient-to-tr from-indigo-600 to-purple-600 rounded-xl flex items-center justify-center shadow-2xl shadow-indigo-600/20 group">
                    <i data-lucide="zap" class="w-4 h-4 text-white group-hover:scale-110 transition-all duration-300"></i>
                </div>
            <?php endif; ?>
            <div class="relative">
                <h1 class="text-base font-black text-white tracking-tighter leading-none mb-1">PRO EXAM</h1>
                <span class="text-[7px] font-black text-indigo-400 uppercase tracking-widest bg-indigo-400/10 px-1.5 py-0.5 rounded border border-indigo-400/10">v2.5</span>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto no-scrollbar">
            <p class="text-[7px] font-black text-slate-600 uppercase tracking-[0.2em] mb-2 ml-3">MAIN NAVIGATION</p>
            
            <?php
            $req_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $menu_items = [
                ['name' => 'ড্যাশবোর্ড', 'icon' => 'layout-dashboard', 'url' => '/admin/index.php'],
                ['name' => 'MCQ ব্যাংক', 'icon' => 'help-circle', 'url' => '/admin/questions.php'],
                ['name' => 'CQ ব্যাংক', 'icon' => 'book-open', 'url' => '/admin/cq_list.php'],
                ['name' => 'বিষয় ও অধ্যায়', 'icon' => 'layers', 'url' => '/admin/subjects.php'],
                ['name' => 'পরীক্ষা সেটআপ', 'icon' => 'gauge', 'url' => '/admin/exams.php'],
                ['name' => 'ফলাফল ও শিট', 'icon' => 'bar-chart-2', 'url' => '/admin/results.php'],
                ['name' => 'অ্যাকাউন্ট সেটিংস', 'icon' => 'user-cog', 'url' => '/admin/account.php'],
                ['name' => 'এক্সপোর্ট সেন্টার', 'icon' => 'download-cloud', 'url' => '/admin/export_center.php'],
                ['name' => 'স্মার্ট ইমপোর্ট', 'icon' => 'zap', 'url' => '/admin/smart_import.php'],
                ['name' => 'অ্যানালিটিক্স', 'icon' => 'bar-chart-2', 'url' => '/admin/analytics.php'],
                ['name' => 'নোটিশ বোর্ড', 'icon' => 'bell', 'url' => '/admin/notices.php'],
                ['name' => 'SEO সেটিংস', 'icon' => 'globe', 'url' => '/admin/seo_settings.php'],
                ['name' => 'সিস্টেম সেটিংস', 'icon' => 'settings', 'url' => '/admin/settings.php']
            ];

            foreach($menu_items as $item):
                $item_href = url_for($item['url']);
                $active = ($req_path === $item_href) || (str_ends_with($req_path, $item['url']));
            ?>
            <a href="<?php echo esc($item_href); ?>" onclick="if(window.innerWidth<1024){document.getElementById('sidebar')?.classList.remove('active');document.getElementById('sidebar-overlay')?.classList.remove('active');}" 
               class="<?php echo $active ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/20 border-white/10' : 'text-slate-500 hover:bg-white/5 hover:text-white border-transparent'; ?> group p-2.5 rounded-xl flex items-center transition-all duration-300 border text-[12px]">
                <div class="w-7 h-7 <?php echo $active ? 'bg-white/20' : 'bg-white/5 group-hover:scale-110'; ?> rounded-lg flex items-center justify-center mr-3 transition-all duration-500">
                    <i data-lucide="<?php echo $item['icon']; ?>" class="<?php echo $active ? 'w-3.5 h-3.5 text-white' : 'w-3.5 h-3.5 group-hover:text-white'; ?>"></i>
                </div>
                <span class="font-bold tracking-tight"><?php echo $item['name']; ?></span>
                <?php if($active): ?>
                    <div class="ml-auto w-1 h-1 bg-white rounded-full shadow-[0_0_8px_#fff] animate-pulse"></div>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- Sidebar Footer -->
        <div class="p-4">
            <a href="<?php echo esc(url_for('/admin/logout.php')); ?>" class="bg-rose-500/5 text-rose-500/80 p-2.5 rounded-xl flex items-center hover:bg-rose-600 hover:text-white transition-all duration-500 border border-rose-500/10 group text-[12px]">
                <div class="w-7 h-7 bg-rose-500/10 rounded-lg flex items-center justify-center mr-3 group-hover:bg-white/20 transition-all">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                </div>
                <span class="font-bold">সিস্টেম বন্ধ</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 lg:ml-60 transition-all admin-main min-w-0">
        <header class="min-h-14 glass sticky top-0 z-40 px-4 sm:px-6 py-2 sm:py-0 flex items-center justify-between gap-2">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden p-2 bg-white/5 rounded-xl text-slate-400">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 bg-white/2 rounded-full border border-white/5 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-indigo-500"></i>
                    Admin Verified
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <div class="text-right hidden sm:block">
                    <p class="text-[10px] font-black text-white leading-none"><?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></p>
                    <p class="text-[8px] text-slate-500 font-bold uppercase tracking-widest mt-0.5">Administrator</p>
                </div>
                <div class="h-7 w-7 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-black shadow-lg shadow-indigo-600/20 border border-white/10 uppercase text-[10px]">
                    <?php echo substr($_SESSION['admin_name'] ?? 'A', 0, 1); ?>
                </div>
                <a href="<?php echo esc(url_for('/')); ?>" target="_blank" rel="noopener noreferrer" class="bg-white/5 text-slate-400 p-2 rounded-lg border border-white/5 hover:bg-indigo-600 hover:text-white transition-all group" title="Visit Homepage">
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                </a>
            </div>
        </header>
        <div class="p-6 max-w-7xl mx-auto main-content-padding">
            <!-- Mobile Quick Actions -->
            <div class="lg:hidden fixed bottom-6 right-6 z-50 flex flex-col gap-3 admin-mobile-fab">
                <button onclick="window.scrollTo({top: 0, behavior: 'smooth'})" class="w-12 h-12 bg-slate-900/80 backdrop-blur-xl text-slate-400 rounded-2xl border border-white/10 shadow-2xl flex items-center justify-center">
                    <i data-lucide="arrow-up" class="w-5 h-5"></i>
                </button>
                <button onclick="toggleSidebar()" class="w-14 h-14 bg-indigo-600 text-white rounded-[1.5rem] shadow-2xl shadow-indigo-600/40 flex items-center justify-center">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
            </div>
