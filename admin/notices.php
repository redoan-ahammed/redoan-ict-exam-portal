<?php
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }

require_once __DIR__ . '/../templates/admin_header.php';
require_admin();

$notices_file = 'notices'; // storage/notices.json

// ── POST হ্যান্ডলার ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $notices = read_json($notices_file, true);
        $new = [
            'id'         => generate_id('notice_'),
            'title'      => trim($_POST['title'] ?? ''),
            'message'    => trim($_POST['message'] ?? ''),
            'type'       => in_array($_POST['type'] ?? '', ['info','success','warning','danger']) ? $_POST['type'] : 'info',
            'expiry'     => trim($_POST['expiry'] ?? ''),
            'active'     => true,
            'created_at' => date('Y-m-d H:i:s'),
        ];
        if (!empty($new['title']) && !empty($new['message'])) {
            $notices[] = $new;
            write_json($notices_file, $notices);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'নোটিশ যোগ করা হয়েছে।'];
        }
    } elseif ($action === 'toggle') {
        $nid     = $_POST['notice_id'] ?? '';
        $notices = read_json($notices_file, true);
        foreach ($notices as &$n) {
            if ($n['id'] === $nid) { $n['active'] = !($n['active'] ?? true); break; }
        } unset($n);
        write_json($notices_file, $notices);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'নোটিশ আপডেট হয়েছে।'];
    } elseif ($action === 'delete') {
        $nid     = $_POST['notice_id'] ?? '';
        $notices = read_json($notices_file, true);
        $notices = array_values(array_filter($notices, fn($n) => $n['id'] !== $nid));
        write_json($notices_file, $notices);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'নোটিশ মুছে ফেলা হয়েছে।'];
    }

    $redirect_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
        . '://' . $_SERVER['HTTP_HOST']
        . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/notices.php';
    header('Location: ' . $redirect_url);
    exit;
}

$notices = read_json($notices_file, true);
$notices = array_reverse($notices); // latest first

// মেয়াদোত্তীর্ণ check
$now = time();
foreach ($notices as $n) {
    if (!empty($n['expiry']) && strtotime($n['expiry']) < $now && ($n['active'] ?? true)) {
        // auto-deactivate expired ones (read-only pass — will deactivate on next save)
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$type_map = [
    'info'    => ['color'=>'indigo', 'icon'=>'info',          'label'=>'তথ্য'],
    'success' => ['color'=>'emerald','icon'=>'check-circle',   'label'=>'সাফল্য'],
    'warning' => ['color'=>'amber',  'icon'=>'alert-triangle', 'label'=>'সতর্কতা'],
    'danger'  => ['color'=>'rose',   'icon'=>'x-circle',       'label'=>'জরুরি'],
];
?>

<div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">

    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-white tracking-tighter">নোটিশ বোর্ড</h1>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1 flex items-center">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5 animate-pulse"></span>
                হোমপেজে ব্যানার হিসেবে দেখানো হবে
            </p>
        </div>
        <button onclick="document.getElementById('addModal').classList.remove('hidden')"
                class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl font-black shadow-lg shadow-indigo-600/20 hover:scale-[1.02] active:scale-95 transition-all text-[11px] flex items-center gap-2">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i> নতুন নোটিশ
        </button>
    </div>

    <!-- Flash -->
    <?php if ($flash): ?>
    <div class="p-4 rounded-2xl border font-black text-[11px] flex items-center gap-3
        <?php echo $flash['type'] === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-rose-500/10 border-rose-500/20 text-rose-400'; ?>">
        <i data-lucide="<?php echo $flash['type'] === 'success' ? 'check-circle' : 'x-circle'; ?>" class="w-4 h-4 flex-shrink-0"></i>
        <?php echo htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <?php endif; ?>

    <!-- Preview Box -->
    <div class="bg-white/5 p-5 rounded-[2rem] border border-white/5">
        <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest mb-3">হোমপেজে কেমন দেখাবে — প্রিভিউ</p>
        <?php
        $active_notices = array_values(array_filter($notices, function($n) use ($now) {
            if (!($n['active'] ?? true)) return false;
            if (!empty($n['expiry']) && strtotime($n['expiry']) < $now) return false;
            return true;
        }));
        if (empty($active_notices)): ?>
        <div class="text-center py-6 text-slate-600 text-[10px] font-black uppercase tracking-widest">কোনো সক্রিয় নোটিশ নেই</div>
        <?php else: foreach (array_slice($active_notices, 0, 3) as $n):
            $t = $type_map[$n['type']] ?? $type_map['info'];
        ?>
        <div class="mb-2 flex items-start gap-3 p-3 rounded-xl bg-<?php echo $t['color']; ?>-500/10 border border-<?php echo $t['color']; ?>-500/20">
            <i data-lucide="<?php echo $t['icon']; ?>" class="w-4 h-4 text-<?php echo $t['color']; ?>-400 flex-shrink-0 mt-0.5"></i>
            <div>
                <p class="text-[11px] font-black text-<?php echo $t['color']; ?>-400"><?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="text-[10px] text-slate-400 mt-0.5"><?php echo htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>

    <!-- Notices List -->
    <div class="bg-white/5 p-6 rounded-[2rem] border border-white/5 shadow-xl">
        <h3 class="text-base font-black text-white mb-5">সকল নোটিশ (<?php echo count($notices); ?>টি)</h3>

        <?php if (empty($notices)): ?>
        <div class="text-center py-12">
            <i data-lucide="bell-off" class="w-10 h-10 text-slate-700 mx-auto mb-3"></i>
            <p class="text-slate-500 font-black text-[9px] uppercase tracking-widest">কোনো নোটিশ নেই। উপরের বাটন দিয়ে প্রথম নোটিশ যোগ করুন।</p>
        </div>
        <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($notices as $n):
                $t       = $type_map[$n['type']] ?? $type_map['info'];
                $expired = !empty($n['expiry']) && strtotime($n['expiry']) < $now;
                $active  = ($n['active'] ?? true) && !$expired;
            ?>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-start gap-4 p-4 rounded-2xl border transition-all <?php echo $active ? 'bg-white/[0.03] border-white/5 hover:border-'.$t['color'].'-500/20' : 'bg-white/[0.01] border-white/5 opacity-50'; ?>">

                <div class="w-9 h-9 bg-<?php echo $t['color']; ?>-600/10 rounded-xl flex items-center justify-center flex-shrink-0 border border-<?php echo $t['color']; ?>-500/20">
                    <i data-lucide="<?php echo $t['icon']; ?>" class="w-4 h-4 text-<?php echo $t['color']; ?>-400"></i>
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <h4 class="text-[12px] font-black text-white"><?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                        <span class="text-[7px] font-black uppercase tracking-widest px-2 py-0.5 rounded border bg-<?php echo $t['color']; ?>-500/10 text-<?php echo $t['color']; ?>-400 border-<?php echo $t['color']; ?>-500/20"><?php echo $t['label']; ?></span>
                        <?php if ($expired): ?>
                        <span class="text-[7px] font-black uppercase tracking-widest px-2 py-0.5 rounded border bg-rose-500/10 text-rose-400 border-rose-500/20">মেয়াদ শেষ</span>
                        <?php elseif (!($n['active'] ?? true)): ?>
                        <span class="text-[7px] font-black uppercase tracking-widest px-2 py-0.5 rounded border bg-slate-500/10 text-slate-500 border-slate-500/20">নিষ্ক্রিয়</span>
                        <?php else: ?>
                        <span class="text-[7px] font-black uppercase tracking-widest px-2 py-0.5 rounded border bg-emerald-500/10 text-emerald-400 border-emerald-500/20">সক্রিয়</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-[11px] text-slate-400 mb-2"><?php echo htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <div class="flex items-center gap-4 text-[8px] font-black text-slate-600 uppercase tracking-widest">
                        <span><?php echo date('d M Y', strtotime($n['created_at'] ?? 'now')); ?></span>
                        <?php if (!empty($n['expiry'])): ?>
                        <span>মেয়াদ: <?php echo date('d M Y', strtotime($n['expiry'])); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex gap-2 flex-shrink-0 justify-end sm:justify-start sm:self-start pt-1 sm:pt-0 border-t border-white/5 sm:border-0">
                    <!-- Toggle Active -->
                    <form method="post">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="notice_id" value="<?php echo htmlspecialchars($n['id'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="p-2 rounded-lg text-[9px] font-black border transition-all
                            <?php echo ($n['active'] ?? true) ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20 hover:bg-emerald-500 hover:text-white' : 'bg-slate-500/10 text-slate-400 border-slate-500/20 hover:bg-slate-500 hover:text-white'; ?>"
                            title="<?php echo ($n['active'] ?? true) ? 'নিষ্ক্রিয় করুন' : 'সক্রিয় করুন'; ?>">
                            <i data-lucide="<?php echo ($n['active'] ?? true) ? 'eye-off' : 'eye'; ?>" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                    <!-- Delete -->
                    <form method="post" onsubmit="return confirm('এই নোটিশ মুছে ফেলবেন?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="notice_id" value="<?php echo htmlspecialchars($n['id'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="p-2 rounded-lg bg-rose-500/10 text-rose-400 border border-rose-500/20 hover:bg-rose-500 hover:text-white transition-all" title="মুছুন">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Notice Modal -->
<div id="addModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-[#0f172a] border border-white/10 rounded-[2rem] p-8 w-full max-w-lg shadow-2xl animate-in fade-in zoom-in-95 duration-300">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-black text-white">নতুন নোটিশ যোগ করুন</h3>
            <button onclick="document.getElementById('addModal').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white/5 flex items-center justify-center hover:bg-white/10 transition-all">
                <i data-lucide="x" class="w-4 h-4 text-slate-400"></i>
            </button>
        </div>
        <form method="post" class="space-y-4">
            <input type="hidden" name="action" value="add">

            <div>
                <label class="block text-[9px] font-black text-slate-500 uppercase tracking-widest mb-2">শিরোনাম *</label>
                <input type="text" name="title" required placeholder="নোটিশের শিরোনাম লিখুন" class="w-full">
            </div>

            <div>
                <label class="block text-[9px] font-black text-slate-500 uppercase tracking-widest mb-2">বিস্তারিত বার্তা *</label>
                <textarea name="message" required rows="3" placeholder="নোটিশের বিস্তারিত বিবরণ..." class="w-full resize-none"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[9px] font-black text-slate-500 uppercase tracking-widest mb-2">ধরন</label>
                    <select name="type" class="w-full">
                        <option value="info">ℹ️ তথ্য (নীল)</option>
                        <option value="success">✅ সাফল্য (সবুজ)</option>
                        <option value="warning">⚠️ সতর্কতা (হলুদ)</option>
                        <option value="danger">🔴 জরুরি (লাল)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[9px] font-black text-slate-500 uppercase tracking-widest mb-2">মেয়াদ শেষ (ঐচ্ছিক)</label>
                    <input type="date" name="expiry" class="w-full" min="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-indigo-600 text-white py-3 rounded-xl font-black text-[12px] hover:bg-indigo-500 active:scale-95 transition-all shadow-lg shadow-indigo-600/20">
                    নোটিশ প্রকাশ করুন
                </button>
                <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')"
                        class="px-5 py-3 rounded-xl font-black text-[12px] text-slate-400 bg-white/5 border border-white/10 hover:bg-white/10 transition-all">
                    বাতিল
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>
