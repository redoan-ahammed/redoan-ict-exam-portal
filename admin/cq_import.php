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

$subjects = read_json('subjects');
$chapters = read_json('chapters');
$message  = '';
$error    = '';

// ── Helper: map a raw CQ item array into a normalized storage record ──────
function _cq_item_to_record($item, $subject_id, $chapter_id) {
    // Support both old keys (q_ka) and human-friendly keys (ক / ka / a etc.)
    $q_map = [
        'q_ka'  => ['q_ka',  'ক', 'ka', 'a', 'A', 'question_a', 'q_a'],
        'q_kha' => ['q_kha', 'খ', 'kha','b', 'B', 'question_b', 'q_b'],
        'q_ga'  => ['q_ga',  'গ', 'ga', 'c', 'C', 'question_c', 'q_c'],
        'q_gha' => ['q_gha', 'ঘ', 'gha','d', 'D', 'question_d', 'q_d'],
    ];

    $get = function($keys) use ($item) {
        foreach ($keys as $k) {
            if (!empty($item[$k])) return $item[$k];
        }
        // Also check 'questions' sub-array
        if (isset($item['questions']) && is_array($item['questions'])) {
            foreach ($keys as $k) {
                if (!empty($item['questions'][$k])) return $item['questions'][$k];
            }
        }
        return '';
    };

    // Stimulus: support 'passage', 'stimulus', 'uddibok', 'text'
    $stimulus = $item['stimulus'] ?? $item['passage'] ?? $item['uddibok'] ?? $item['text'] ?? '';

    return [
        'id'         => generate_id('cq_'),
        'title'      => $item['title']   ?? $item['heading'] ?? '',
        'subject_id' => $item['subject_id'] ?? $subject_id,
        'chapter_id' => $item['chapter_id'] ?? $chapter_id,
        'topic'      => $item['topic']   ?? $item['subtopic'] ?? '',
        'stimulus'   => $stimulus,
        'image'      => $item['image']   ?? '',
        'q_ka'       => $get($q_map['q_ka']),
        'q_kha'      => $get($q_map['q_kha']),
        'q_ga'       => $get($q_map['q_ga']),
        'q_gha'      => $get($q_map['q_gha']),
        'created_at' => date('Y-m-d H:i:s'),
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file']) && $_FILES['import_file']['error'] === 0) {
    $subject_id = $_POST['subject_id'] ?? '';
    $chapter_id = $_POST['chapter_id'] ?? '';
    $file       = $_FILES['import_file'];
    $ext        = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $content    = file_get_contents($file['tmp_name']);

    $items_to_import = [];

    if ($ext === 'json') {
        $decoded = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error = 'ভুল JSON ফরম্যাট: ' . json_last_error_msg();
        } else {
            // Support: root array, or {cq:[...]}, or {questions:[...]}, or single object
            if (isset($decoded['cq']) && is_array($decoded['cq'])) {
                $items_to_import = $decoded['cq'];
            } elseif (isset($decoded['questions']) && is_array($decoded['questions'])) {
                $items_to_import = $decoded['questions'];
            } elseif (isset($decoded[0])) {
                $items_to_import = $decoded; // root array
            } elseif (isset($decoded['title']) || isset($decoded['stimulus']) || isset($decoded['passage'])) {
                $items_to_import = [$decoded]; // single CQ object
            } else {
                $error = 'JSON ফরম্যাট সঠিক নয়। টেমপ্লেট দেখুন।';
            }
        }

    } elseif ($ext === 'txt') {
        // Use the shared CQ text parser
        $parsed = parse_cq_text($content);
        if (empty($parsed)) {
            $error = 'কোনো সৃজনশীল প্রশ্ন শনাক্ত হয়নি। ফরম্যাট চেক করুন।';
        } else {
            foreach ($parsed as $cq) {
                $items_to_import[] = [
                    'title'      => $cq['title'],
                    'topic'      => $cq['topic'],
                    'stimulus'   => $cq['stimulus'],
                    'q_ka'       => $cq['q_ka'],
                    'q_kha'      => $cq['q_kha'],
                    'q_ga'       => $cq['q_ga'],
                    'q_gha'      => $cq['q_gha'],
                    'subject_id' => $subject_id,
                    'chapter_id' => $chapter_id,
                ];
            }
        }

    } elseif ($ext === 'csv') {
        if (($handle = fopen($file['tmp_name'], 'r')) !== false) {
            $headers = fgetcsv($handle, 2000, ',');
            if ($headers) {
                // Strip UTF-8 BOM if present
                $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
                $headers = array_map('trim', $headers);
                while (($row = fgetcsv($handle, 2000, ',')) !== false) {
                    if (count($row) >= count($headers)) {
                        $items_to_import[] = array_combine($headers, array_slice($row, 0, count($headers)));
                    }
                }
            }
            fclose($handle);
        } else {
            $error = 'CSV ফাইল ওপেন করা যায়নি।';
        }

    } else {
        $error = 'শুধুমাত্র .json, .txt এবং .csv ফাইল সাপোর্ট করে।';
    }

    if (empty($error) && !empty($items_to_import)) {
        $existing_cqs = read_json('cq_questions');
        $count = 0;
        foreach ($items_to_import as $item) {
            $rec = _cq_item_to_record($item, $subject_id, $chapter_id);
            // Skip if both stimulus and all sub-questions are empty
            if (empty($rec['stimulus']) && empty($rec['q_ka'])) continue;
            $existing_cqs[] = $rec;
            $count++;
        }
        write_json('cq_questions', array_values($existing_cqs));
        $message = "সফলভাবে {$count}টি সৃজনশীল প্রশ্ন ইম্পোর্ট করা হয়েছে!";
    } elseif (empty($error) && empty($items_to_import)) {
        $error = 'ফাইলে কোনো তথ্য পাওয়া যায়নি।';
    }
}
?>

<div class="space-y-6 animate-in fade-in duration-500">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white italic tracking-tighter">বাল্ক ইম্পোর্ট (CQ)</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-2"></span>
                JSON, TXT বা CSV ফাইলের মাধ্যমে একসাথে অনেক প্রশ্ন যুক্ত করুন
            </p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo esc(url_for('/templates/cq_template.txt')); ?>" download class="bg-emerald-600/10 text-emerald-400 px-4 py-2.5 rounded-xl font-bold border border-emerald-500/20 hover:bg-emerald-600 hover:text-white transition-all flex items-center text-[11px]">
                <i data-lucide="download" class="w-4 h-4 mr-2"></i>
                টেমপ্লেট (TXT)
            </a>
            <a href="<?php echo esc(url_for('/admin/cq_list.php')); ?>" class="bg-white/5 text-slate-400 px-4 py-2.5 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all flex items-center text-[11px]">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                ফিরে যান
            </a>
        </div>
    </div>

    <?php if($message): ?>
        <div class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 p-4 rounded-xl flex items-center text-[11px] font-bold">
            <i data-lucide="check-circle" class="w-4 h-4 mr-2.5"></i>
            <span><?php echo $message; ?></span>
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="bg-rose-500/10 text-rose-400 border border-rose-500/20 p-4 rounded-xl flex items-center text-[11px] font-bold">
            <i data-lucide="alert-circle" class="w-4 h-4 mr-2.5"></i>
            <span><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 space-y-6">
            <h3 class="text-sm font-black text-white italic flex items-center border-b border-white/5 pb-3">
                <i data-lucide="upload" class="w-4 h-4 mr-2 text-indigo-500"></i>
                ফাইল আপলোড
            </h3>

            <form action="" method="POST" enctype="multipart/form-data" class="space-y-5">
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">বিষয়</label>
                        <select name="subject_id" id="cq_import_subject" required class="w-full p-2.5 text-[11px] bg-slate-900 border border-white/10 rounded-xl text-white">
                            <option value="">সিলেক্ট করুন</option>
                            <?php foreach($subjects as $s): ?>
                            <option value="<?php echo esc($s['id']); ?>"><?php echo esc($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">অধ্যায়</label>
                        <select name="chapter_id" id="cq_import_chapter" class="w-full p-2.5 text-[11px] bg-slate-900 border border-white/10 rounded-xl text-white">
                            <option value="">প্রথমে বিষয় সিলেক্ট</option>
                        </select>
                    </div>
                </div>

                <div class="relative group">
                    <input type="file" name="import_file" required accept=".json,.txt,.csv" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                    <div class="border-2 border-dashed border-white/10 rounded-2xl p-10 text-center group-hover:border-indigo-500/50 transition-all bg-white/2">
                        <i data-lucide="file-up" class="w-10 h-10 text-slate-500 mx-auto mb-3 group-hover:scale-110 transition-all"></i>
                        <p class="text-slate-400 font-bold text-xs">ফাইল সিলেক্ট করুন অথবা ড্র্যাগ এন্ড ড্রপ</p>
                        <p class="text-slate-600 text-[10px] mt-1 uppercase tracking-widest font-black">JSON / TXT / CSV</p>
                    </div>
                </div>

                <button type="submit" class="w-full bg-indigo-600 text-white py-3.5 rounded-xl font-black text-sm shadow-xl shadow-indigo-600/20 hover:scale-[1.01] active:scale-95 transition-all flex items-center justify-center">
                    <i data-lucide="zap" class="w-4 h-4 mr-2"></i>
                    ইম্পোর্ট প্রসেস করুন
                </button>
            </form>
        </div>

        <div class="bg-white/2 p-6 rounded-[2rem] border border-white/5 space-y-4">
            <h3 class="text-sm font-black text-white italic flex items-center border-b border-white/5 pb-3">
                <i data-lucide="info" class="w-4 h-4 mr-2 text-indigo-500"></i>
                ইম্পোর্ট গাইডলাইন
            </h3>

            <div class="space-y-3 text-slate-400 text-xs leading-relaxed">
                <div class="p-3.5 bg-white/2 rounded-xl border border-white/5">
                    <p class="text-slate-200 font-bold mb-2 uppercase tracking-wide text-[10px]">TXT ফরম্যাট (সবচেয়ে সহজ):</p>
                    <pre class="bg-slate-950 p-2 rounded text-[9px] text-emerald-400/80 border border-white/5 overflow-x-auto m-0 no-scrollbar">=== CQ START ===
শিরোনাম: লজিক গেট
টপিক: NAND গেট
উদ্দীপক: এখানে উদ্দীপকের বিবরণ...
ক: জ্ঞানমূলক প্রশ্ন?
খ: অনুধাবনমূলক প্রশ্ন?
গ: প্রয়োগমূলক প্রশ্ন?
ঘ: উচ্চতর দক্ষতামূলক প্রশ্ন?
=== CQ END ===</pre>
                </div>

                <div class="p-3.5 bg-white/2 rounded-xl border border-white/5">
                    <p class="text-slate-200 font-bold mb-2 uppercase tracking-wide text-[10px]">JSON ফরম্যাট:</p>
                    <pre class="bg-slate-950 p-2 rounded text-[9px] text-emerald-400/80 border border-white/5 overflow-x-auto m-0 no-scrollbar">[
  {
    "title": "ICT CQ 01",
    "topic": "লজিক গেট",
    "stimulus": "উদ্দীপক...",
    "q_ka": "জ্ঞানমূলক?",
    "q_kha": "অনুধাবন?",
    "q_ga": "প্রয়োগ?",
    "q_gha": "উচ্চতর?"
  }
]</pre>
                </div>

                <div class="p-3.5 bg-white/2 rounded-xl border border-white/5">
                    <p class="text-slate-200 font-bold mb-2 uppercase tracking-wide text-[10px]">CSV হেডার:</p>
                    <div class="bg-slate-950 p-2 rounded text-[10px] font-mono text-indigo-400 border border-white/5 overflow-x-auto">
                        title, subject_id, chapter_id, topic, stimulus, q_ka, q_kha, q_ga, q_gha
                    </div>
                </div>

                <div class="flex items-start gap-3 text-amber-400 bg-amber-500/5 p-3.5 rounded-xl border border-amber-500/10 italic">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5 mt-0.5 shrink-0"></i>
                    <p class="text-[10px] font-bold leading-tight">TXT ফাইলে একাধিক CQ থাকলে প্রতিটি === CQ START === দিয়ে শুরু এবং === CQ END === দিয়ে শেষ করুন।</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const cqSubEl  = document.getElementById('cq_import_subject');
const cqChapEl = document.getElementById('cq_import_chapter');
const chaptersData = <?php echo json_encode($chapters, JSON_UNESCAPED_UNICODE); ?>;

cqSubEl?.addEventListener('change', function() {
    const val = this.value;
    cqChapEl.innerHTML = '<option value="">অধ্যায় নির্বাচন করুন</option>';
    chaptersData.filter(c => c.subject_id === val).forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.name;
        cqChapEl.appendChild(opt);
    });
});
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>
