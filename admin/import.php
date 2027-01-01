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
$questions = read_json('questions');

$message = '';
$preview = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['parse_text'])) {
        $text        = $_POST['import_text'];
        $subject_id  = $_POST['subject_id'];
        $chapter_id  = $_POST['chapter_id'];
        foreach ($chapters as $chp) { if (($chp['id'] ?? '') === $chapter_id && ($chp['subject_id'] ?? '') !== $subject_id) { $chapter_id = ''; break; } }
        $ans_text    = $_POST['answers_text'] ?? '';

        // Use the shared robust parser (HTML tags encoded inside)
        $pre_map         = !empty(trim($ans_text)) ? parse_answer_key($ans_text) : [];
        $parsed_raw      = parse_mcq_text($text, $pre_map);
        $parsed_questions = [];

        foreach ($parsed_raw as $pq) {
            $q_text = $pq['question'];
            if (!empty($pq['items'])) {
                $romans = ['i','ii','iii','iv','v','vi','vii','viii'];
                $item_str = '';
                foreach ($pq['items'] as $idx => $it) {
                    $item_str .= "\n" . ($romans[$idx] ?? ($idx+1)) . '. ' . $it;
                }
                $clean_q = preg_replace('/[\r\n]*নিচের\s+কোনটি\s+সঠিক\?*/iu', '', $q_text);
                $q_text = trim($clean_q) . "\n" . trim($item_str) . "\n\nনিচের কোনটি সঠিক?";
            }
            $parsed_questions[] = [
                'num'        => $pq['num'],
                'question'   => $q_text,
                'stimulus'   => $pq['stimulus'],
                'options'    => $pq['options'],
                'answer'     => $pq['answer'] ?: 'A',
                'items'      => $pq['items'],
                'difficulty' => 'medium',
                'explanation'=> '',
            ];
        }

        $preview = $parsed_questions;
        $_SESSION['preview_import'] = $preview;
        $_SESSION['import_subject'] = $subject_id;
        $_SESSION['import_chapter'] = $chapter_id;
    }

    if (isset($_POST['confirm_import'])) {
        $preview    = $_SESSION['preview_import'] ?? [];
        $subject_id = $_SESSION['import_subject'];
        $chapter_id = $_SESSION['import_chapter'];

        foreach ($preview as $q) {
            $questions[] = [
                'id'         => generate_id('q_'),
                'subject_id' => $subject_id,
                'chapter_id' => $chapter_id,
                'question'   => $q['question'],
                'stimulus'   => $q['stimulus'] ?? '',
                'options'    => $q['options'],
                'answer'     => $q['answer'],
                'explanation' => '',
                'difficulty' => 'medium',
                'created_at' => date('Y-m-d H:i:s')
            ];
        }
        write_json('questions', $questions);
        unset($_SESSION['preview_import']);
        $message = count($preview) . 'টি প্রশ্ন সফলভাবে ইমপোর্ট করা হয়েছে।';
        $preview = [];
    }
}
?>

<div class="space-y-8">
    <div class="flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-end">
        <div class="min-w-0">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-800">বাল্ক প্রশ্ন ইমপোর্ট</h2>
            <p class="text-slate-500 text-sm sm:text-base">টেক্সট থেকে সরাসরি প্রশ্ন ইম্পোর্ট করুন</p>
        </div>
    </div>

    <?php if($message): ?>
        <div class="bg-green-50 text-green-600 p-4 rounded-xl text-sm font-medium border border-green-100 flex items-center">
            <i data-lucide="check-circle" class="w-5 h-5 mr-2"></i>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Input Area -->
        <div class="bg-white p-5 sm:p-8 rounded-2xl sm:rounded-3xl shadow-xl shadow-slate-100 border border-slate-50">
            <h3 class="text-lg sm:text-xl font-bold text-slate-800 mb-6">প্রশ্নসমূহ ইনপুট দিন</h3>
            <form action="" method="POST" class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">বিষয়</label>
                        <select name="subject_id" required class="w-full px-5 py-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none">
                            <?php foreach($subjects as $sub): ?>
                            <option value="<?php echo $sub['id']; ?>"><?php echo $sub['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">অধ্যায়</label>
                        <select name="chapter_id" class="w-full px-5 py-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none">
                            <option value="">সিলেক্ট করুন...</option>
                            <?php foreach($chapters as $chp): ?>
                            <option value="<?php echo $chp['id']; ?>"><?php echo $chp['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">টেক্সট ফরম্যাট (নিচের মতো কপি করুন)</label>
                    <textarea name="import_text" rows="12" required class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none font-mono text-sm leading-relaxed" placeholder="১. বাংলাদেশের রাজধানী কোনটি?
ক. চট্টগ্রাম
খ. ঢাকা
গ. খুলনা
ঘ. রাজশাহী

উত্তরমালা:
১. খ"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <button type="button" id="previewBtn" class="py-4 bg-indigo-600/10 text-indigo-400 border border-indigo-500/20 rounded-2xl font-bold hover:bg-indigo-600/20 transition-all flex items-center justify-center">
                        <i data-lucide="eye" class="w-5 h-5 mr-2"></i>
                        প্রিভিউ দেখুন
                    </button>
                    <button type="submit" name="parse_text" class="py-4 bg-indigo-600 text-white rounded-2xl font-bold hover:bg-indigo-500 transition-all shadow-lg shadow-indigo-600/20 flex items-center justify-center">
                        পার্স করুন
                    </button>
                </div>
            </form>
        </div>

        <!-- Preview Area -->
        <div class="bg-white/5 p-5 sm:p-8 rounded-2xl sm:rounded-3xl shadow-xl backdrop-blur-xl border border-white/10 flex flex-col min-w-0">
            <h3 class="text-lg sm:text-xl font-bold text-white mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2">
                প্রিভিউ
                <span id="qCount" class="hidden text-sm bg-indigo-500/10 text-indigo-400 px-3 py-1 rounded-full border border-indigo-500/20">0টি প্রশ্ন</span>
                <?php if(!empty($preview)): ?>
                <span class="text-sm bg-indigo-500/10 text-indigo-400 px-3 py-1 rounded-full border border-indigo-500/20"><?php echo count($preview); ?>টি প্রশ্ন</span>
                <?php endif; ?>
            </h3>
            
            <div id="previewContainer" class="flex-1 overflow-y-auto max-h-[500px] space-y-4 mb-6 scrollbar-hide">
                <?php if(empty($preview)): ?>
                    <div id="emptyPreview" class="flex flex-col items-center justify-center h-full text-slate-500 py-12">
                        <i data-lucide="eye-off" class="w-12 h-12 mb-4 opacity-20"></i>
                        <p>এখনো কোনো প্রিভিউ নেই</p>
                    </div>
                <?php else: ?>
                    <?php foreach($preview as $i => $q): ?>
                    <div class="p-5 rounded-2xl border border-white/5 bg-white/5 hover:bg-white/10 transition-all group">
                        <div class="q-content font-bold text-slate-200 mb-3 group-hover:text-indigo-400 transition-colors leading-relaxed"><?php echo ($i+1) . '. ' . format_question_content($q['question']); ?></div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            <div class="q-content p-2 rounded-lg <?php echo $q['answer'] == 'A' ? 'bg-indigo-500/20 text-indigo-300 font-bold border border-indigo-500/30' : 'bg-slate-900/50 border border-white/5 text-slate-400'; ?>">ক. <?php echo format_question_content($q['options']['A']); ?></div>
                            <div class="q-content p-2 rounded-lg <?php echo $q['answer'] == 'B' ? 'bg-indigo-500/20 text-indigo-300 font-bold border border-indigo-500/30' : 'bg-slate-900/50 border border-white/5 text-slate-400'; ?>">খ. <?php echo format_question_content($q['options']['B']); ?></div>
                            <div class="q-content p-2 rounded-lg <?php echo $q['answer'] == 'C' ? 'bg-indigo-500/20 text-indigo-300 font-bold border border-indigo-500/30' : 'bg-slate-900/50 border border-white/5 text-slate-400'; ?>">গ. <?php echo format_question_content($q['options']['C']); ?></div>
                            <div class="q-content p-2 rounded-lg <?php echo $q['answer'] == 'D' ? 'bg-indigo-500/20 text-indigo-300 font-bold border border-indigo-500/30' : 'bg-slate-900/50 border border-white/5 text-slate-400'; ?>">ঘ. <?php echo format_question_content($q['options']['D']); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if(!empty($preview)): ?>
            <form action="" method="POST" id="confirmForm">
                <button type="submit" name="confirm_import" class="w-full py-4 bg-emerald-600 text-white rounded-2xl font-bold hover:bg-emerald-500 transition-all shadow-lg shadow-emerald-600/20 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-5 h-5 mr-2"></i>
                    ইমপোর্ট কনফার্ম করুন
                </button>
            </form>
            <?php endif; ?>
            
            <div id="ajaxConfirmBtn" class="hidden">
                 <form action="" method="POST">
                    <button type="submit" name="parse_text" id="finalParseAction" class="hidden"></button>
                    <button type="button" onclick="document.getElementById('finalParseAction').click()" class="w-full py-4 bg-emerald-600 text-white rounded-2xl font-bold hover:bg-emerald-500 transition-all shadow-lg shadow-emerald-600/20 flex items-center justify-center">
                        <i data-lucide="upload-cloud" class="w-5 h-5 mr-2"></i>
                        ইমপোর্ট শুরু করুন
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('previewBtn').addEventListener('click', async function() {
    const text = document.querySelector('textarea[name="import_text"]').value;
    const container = document.getElementById('previewContainer');
    const qCount = document.getElementById('qCount');
    const emptyPreview = document.getElementById('emptyPreview');
    const ajaxConfirmBtn = document.getElementById('ajaxConfirmBtn');
    
    if(!text.trim()) {
        alert('অনুগ্রহ করে আগে প্রশ্ন ইনপুট দিন');
        return;
    }

    this.disabled = true;
    this.innerHTML = '<i class="animate-spin mr-2" data-lucide="refresh-cw"></i> লোড হচ্ছে...';
    lucide.createIcons();

    try {
        const escapeHtml = (value) => {
            const div = document.createElement('div');
            div.textContent = value || '';
            return div.innerHTML;
        };
        const withBreaks = (value) => escapeHtml(value).replace(/\r?\n/g, '<br>');

        const formData = new FormData();
        formData.append('text', text);

        const response = await fetch(<?php echo json_encode(url_for('/api/parse_questions.php')); ?>, {
            method: 'POST',
            body: formData
        });

        const data = await response.json();
        
        if(data.questions && data.questions.length > 0) {
            container.innerHTML = '';
            data.questions.forEach((q, i) => {
                const qDiv = document.createElement('div');
                qDiv.className = 'p-5 rounded-2xl border border-white/5 bg-white/5 hover:bg-white/10 transition-all group';
                qDiv.innerHTML = `
                    <div class="font-bold text-slate-200 mb-3 group-hover:text-indigo-400 transition-colors leading-relaxed">${i + 1}. ${withBreaks(q.question)}</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        <div class="p-2 rounded-lg ${q.answer == 'A' ? 'bg-indigo-500/20 text-indigo-300 font-bold border border-indigo-500/30' : 'bg-slate-900/50 border border-white/5 text-slate-400'}">ক. ${withBreaks(q.options.A)}</div>
                        <div class="p-2 rounded-lg ${q.answer == 'B' ? 'bg-indigo-500/20 text-indigo-300 font-bold border border-indigo-500/30' : 'bg-slate-900/50 border border-white/5 text-slate-400'}">খ. ${withBreaks(q.options.B)}</div>
                        <div class="p-2 rounded-lg ${q.answer == 'C' ? 'bg-indigo-500/20 text-indigo-300 font-bold border border-indigo-500/30' : 'bg-slate-900/50 border border-white/5 text-slate-400'}">গ. ${withBreaks(q.options.C)}</div>
                        <div class="p-2 rounded-lg ${q.answer == 'D' ? 'bg-indigo-500/20 text-indigo-300 font-bold border border-indigo-500/30' : 'bg-slate-900/50 border border-white/5 text-slate-400'}">ঘ. ${withBreaks(q.options.D)}</div>
                    </div>
                `;
                container.appendChild(qDiv);
            });
            
            qCount.textContent = data.questions.length + 'টি প্রশ্ন';
            qCount.classList.remove('hidden');
            if(emptyPreview) emptyPreview.classList.add('hidden');
            ajaxConfirmBtn.classList.remove('hidden');
            
            // Hide static confirm if exists
            const staticConfirm = document.getElementById('confirmForm');
            if(staticConfirm) staticConfirm.classList.add('hidden');
            
        } else {
            alert('কোনো বৈধ প্রশ্ন পাওয়া যায়নি। ফরম্যাট চেক করুন।');
        }
    } catch (error) {
        console.error('Error parsing:', error);
        alert('সার্ভার ত্রুটি। আবার চেষ্টা করুন।');
    } finally {
        this.disabled = false;
        this.innerHTML = '<i data-lucide="eye" class="w-5 h-5 mr-2"></i> প্রিভিউ দেখুন';
        lucide.createIcons();
    }
});
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>