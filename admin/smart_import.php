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

// Handle Template Download
if (isset($_GET['download_template'])) {
    $type = $_GET['download_template'];
    
    if ($type === 'txt') {
        $template_content = "নিচের উদ্দীপকটি পড়ো এবং ১-২ নং প্রশ্নের উত্তর দাও:
রহিম একটি HTML ওয়েবসাইট তৈরি করলো। সে এতে CSS ব্যবহার করে ডিজাইন করলো।

১. HTML কী?
ক. Markup Language
খ. Programming Language
গ. Database
ঘ. Protocol

২. রহিম কেন CSS ব্যবহার করলো?
ক. সার্ভার কানেকশনের জন্য
খ. ডিজাইনের জন্য
গ. ডাটাবেসের জন্য
ঘ. নেটওয়ার্কের জন্য

৩. নিচের কোনটি সঠিক?
i. HTML একটি মার্কআপ ল্যাঙ্গুয়েজ
ii. CSS দিয়ে স্টাইলিং করা হয়
iii. PHP একটি সার্ভার সাইড ল্যাঙ্গুয়েজ
ক. i ও ii
খ. i ও iii
গ. ii ও iii
ঘ. i, ii ও iii

৪. বিশ্বের সবচেয়ে বড় নেটওয়ার্ক কোনটি?
ক. ল্যান
খ. ম্যান
গ. প্যান
ঘ. ইন্টারনেট

--- উত্তরমালা ---
১. ক
২. খ
৩. ঘ
৪. ঘ";
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="MCQ_IMPORT_TEMPLATE.txt"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM
        echo $template_content;
    } elseif ($type === 'mcq_json') {
        $mcq_demo = [
            '_instruction' => '🚀 এটি একটি আকর্ষণীয় MCQ JSON ইম্পোর্ট ফাইল। আপনি চাইলে সহজেই JSON ফরম্যাটে শত শত প্রশ্ন আপলোড করতে পারবেন। "questions" অ্যারের ভেতরে প্রশ্নগুলো রাখুন। "options" এর ভেতরে ৪টি অপশন দিন।',
            'subject' => 'HSC ICT',
            'chapter' => 'Chapter 3',
            'questions' => [
                [
                    'question' => 'HTML এর পূর্ণরূপ কী?',
                    'options' => [
                        'A' => 'Hyper Text Markup Language',
                        'B' => 'High Tech Mark Language',
                        'C' => 'Hyper Tool Markup Link',
                        'D' => 'None of the above'
                    ],
                    'answer' => 'A',
                    'difficulty' => 'easy',
                    'explanation' => 'HTML (Hyper Text Markup Language) হলো ওয়েবের মূল স্ট্রাকচার তৈরি করার ভাষা।'
                ],
                [
                    'question' => 'নিচের কোনগুলো Logic Gate?\ni. AND\nii. OR\niii. NOT\n\nনিচের কোনটি সঠিক?',
                    'stimulus' => 'ডিজিটাল ইলেকট্রনিক্সে লজিক গেট খুবই গুরুত্বপূর্ণ।',
                    'options' => [
                        'A' => 'i ও ii',
                        'B' => 'ii ও iii',
                        'C' => 'i ও iii',
                        'D' => 'i, ii ও iii'
                    ],
                    'answer' => 'D',
                    'difficulty' => 'medium',
                    'explanation' => 'AND, OR, NOT তিনটিই বেসিক লজিক গেট।'
                ],
                [
                    'question' => 'ডেটা কমিউনিকেশনের মাধ্যম কয় প্রকার?',
                    'options' => ['১ প্রকার', '২ প্রকার', '৩ প্রকার', '৪ প্রকার'],
                    'answer' => '২ প্রকার',
                    'difficulty' => 'easy',
                    'explanation' => 'ডেটা কমিউনিকেশন মাধ্যম প্রধানত ২ প্রকার: তার মাধ্যম (Wired) এবং তারবিহীন মাধ্যম (Wireless)।'
                ]
            ]
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="MCQ_DEMO.json"');
        echo json_encode($mcq_demo, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } elseif ($type === 'cq_json') {
        $cq_demo = [
            '_instruction' => '✨ এটি একটি আকর্ষণীয় সৃজনশীল (CQ) JSON ইম্পোর্ট ফাইল। "cq" অ্যারের ভেতরে প্রতিটি সৃজনশীল প্রশ্ন রাখুন। "stimulus" এ উদ্দীপক এবং "questions" এ ক, খ, গ, ঘ অংশের প্রশ্ন দিন।',
            'subject' => 'HSC ICT',
            'chapter' => 'Chapter 5',
            'cq' => [
                [
                    'title' => 'সংখ্যা পদ্ধতি (CQ-1)',
                    'topic' => 'সংখ্যা পদ্ধতি',
                    'stimulus' => 'রহিম স্যার ক্লাসে সংখ্যা পদ্ধতি পড়াচ্ছিলেন। তিনি বোর্ডে (11010)₂ এবং (5A)₁₆ দুটি সংখ্যা লিখলেন। এরপর তিনি ছাত্রদের সংখ্যা দুটির মধ্যে গাণিতিক সম্পর্ক বের করতে বললেন।',
                    'questions' => [
                        'ক' => 'সংখ্যা পদ্ধতি কী?',
                        'খ' => 'পজিশনাল সংখ্যা পদ্ধতির ভিত্তি বলতে কী বোঝায়? ব্যাখ্যা করো।',
                        'গ' => 'উদ্দীপকের প্রথম সংখ্যাটিকে দশমিকে রূপান্তর করো।',
                        'ঘ' => 'উদ্দীপকের সংখ্যা দুটির যোগফল বাইনারিতে প্রকাশ করা সম্ভব কি না— বিশ্লেষণ করো।'
                    ]
                ],
                [
                    'title' => 'ওয়েব ডিজাইন (CQ-2)',
                    'topic' => 'HTML ও ওয়েব ডিজাইন',
                    'stimulus' => '[table]রোল|নাম\n১|আসিফ\n২|সাকিব[/table]\nউপরের টেবিলটি কলেজের ওয়েবসাইটে প্রদর্শনের জন্য অধ্যক্ষ মহোদয় আইসিটি শিক্ষককে নির্দেশ দিলেন।',
                    'questions' => [
                        'ক' => 'HTML কী?',
                        'খ' => 'ওয়েব পেজ ডিজাইনে CSS কেন প্রয়োজন? ব্যাখ্যা করো।',
                        'গ' => 'উদ্দীপকের টেবিলটি তৈরির জন্য প্রয়োজনীয় HTML কোড লেখো।',
                        'ঘ' => 'টেবিলটিতে নতুন একটি কলাম যুক্ত করার পদ্ধতি বিশ্লেষণ করো।'
                    ]
                ]
            ]
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="CQ_DEMO.json"');
        echo json_encode($cq_demo, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    exit;
}

$subjects = read_json('subjects');
$chapters = read_json('chapters');
$message = '';
$preview_data = [];
$duplicates_found = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $duplicates_found = 0;
    if (isset($_POST['parse'])) {
        $subject_id = $_POST['subject_id'] ?? '';
        $chapter_id = $_POST['chapter_id'] ?? '';
        $temp_questions = [];

        // Check if a file was uploaded
        if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === 0) {
            $file_ext = strtolower(pathinfo($_FILES['import_file']['name'], PATHINFO_EXTENSION));
            $file_content = file_get_contents($_FILES['import_file']['tmp_name']);
            
            if ($file_ext === 'json') {
                try {
                    $json_data = json_decode($file_content, true);
                    if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("Invalid JSON: " . json_last_error_msg());
                    
                    if (isset($json_data['questions'])) {
                        foreach ($json_data['questions'] as $idx => $q) {
                            $q_text = $q['question'];
                            $current_items = $q['items'] ?? [];
                            if (isset($q['roman_items']) && is_array($q['roman_items'])) {
                                $current_items = array_unique(array_merge($current_items, $q['roman_items']));
                            }
                            
                            $options = $q['options'] ?? [];
                            $mapped_options = [];
                            $opt_map = ['ক' => 'A', 'খ' => 'B', 'গ' => 'C', 'ঘ' => 'D', 'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', '১'=>'A', '২'=>'B', '৩'=>'C', '৪'=>'D'];
                            $auto_keys = ['A', 'B', 'C', 'D'];
                            $opt_index = 0;
                            foreach($options as $okey => $oval) {
                                if(isset($opt_map[$okey])) {
                                    $mapped_options[$opt_map[$okey]] = $oval;
                                } else if (is_numeric($okey) && $opt_index < 4) {
                                    $mapped_options[$auto_keys[$opt_index]] = $oval;
                                }
                                $opt_index++;
                            }
                            
                            $ans = $q['answer'] ?? '';
                            if(isset($opt_map[$ans])) $ans = $opt_map[$ans];

                            $temp_questions[] = [
                                'num' => count($temp_questions) + 1,
                                'question' => $q_text,
                                'stimulus' => $q['stimulus'] ?? $q['passage'] ?? $q['uddibok'] ?? '',
                                'options' => $mapped_options,
                                'answer' => $ans,
                                'items' => $current_items,
                                'is_duplicate' => false,
                                'difficulty' => $q['difficulty'] ?? 'medium',
                                'explanation' => $q['explanation'] ?? ''
                            ];
                        }
                    } elseif (isset($json_data['cq'])) {
                        // Handle CQ JSON File
                        $cq_list = read_json('cq_questions');
                        $added_cq = 0;
                        foreach ($json_data['cq'] as $cq_item) {
                            $new_cq = [
                                'id' => generate_id('cq_'),
                                'title' => $cq_item['title'] ?? 'Imported CQ',
                                'subject_id' => $subject_id,
                                'chapter_id' => $chapter_id,
                                'topic' => $cq_item['topic'] ?? '',
                                'stimulus' => $cq_item['passage'] ?? $cq_item['stimulus'] ?? '',
                                'image' => '',
                                'q_ka' => $cq_item['questions']['ক'] ?? $cq_item['questions']['A'] ?? '',
                                'q_kha' => $cq_item['questions']['খ'] ?? $cq_item['questions']['B'] ?? '',
                                'q_ga' => $cq_item['questions']['গ'] ?? $cq_item['questions']['C'] ?? '',
                                'q_gha' => $cq_item['questions']['ঘ'] ?? $cq_item['questions']['D'] ?? '',
                                'created_at' => date('Y-m-d H:i:s')
                            ];
                            $cq_list[] = $new_cq;
                            $added_cq++;
                        }
                        write_json('cq_questions', $cq_list);
                        $message = "success:$added_cq টি CQ সফলভাবে ইম্পোর্ট করা হয়েছে।";
                    }
                } catch (Exception $e) {
                    $message = "error:JSON পার্সিং এরর: " . $e->getMessage();
                }
            } else {
                $questions_text = $file_content;
            }
        }

         if (empty($temp_questions) && !isset($e)) {
             // FIX: don't overwrite uploaded file content with empty POST textarea
             $posted_qt = $_POST['questions_text'] ?? '';
             if (empty(trim($posted_qt))) {
                 $questions_text = $questions_text ?? '';
             } else {
                 $questions_text = $posted_qt;
             }
             $answers_text = $_POST['answers_text'] ?? '';
             $mcq_json_text = $_POST['mcq_json_text'] ?? '';
             $cq_json_text = $_POST['cq_json_text'] ?? '';

             if (!empty($mcq_json_text)) {
                 try {
                     $json_data = json_decode($mcq_json_text, true);
                     if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("Invalid MCQ JSON: " . json_last_error_msg());
                     if (isset($json_data['question'])) $json_data = [$json_data];
                     foreach ($json_data as $idx => $q) {
                         $opt_map = ['ক' => 'A', 'খ' => 'B', 'গ' => 'C', 'ঘ' => 'D', 'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', '১'=>'A', '২'=>'B', '৩'=>'C', '৪'=>'D'];
                         $mapped_options = [];
                         $auto_keys = ['A', 'B', 'C', 'D'];
                         $opt_index = 0;
                         foreach(($q['options'] ?? []) as $okey => $oval) {
                             if(isset($opt_map[$okey])) {
                                 $mapped_options[$opt_map[$okey]] = $oval;
                             } else if (is_numeric($okey) && $opt_index < 4) {
                                 $mapped_options[$auto_keys[$opt_index]] = $oval;
                             }
                             $opt_index++;
                         }
                         $ans = $q['answer'] ?? '';
                         if(isset($opt_map[$ans])) $ans = $opt_map[$ans];
                         $temp_questions[] = [
                             'num' => count($temp_questions) + 1,
                             'question' => $q['question'] ?? '',
                             'stimulus' => $q['stimulus'] ?? $q['passage'] ?? $q['uddibok'] ?? '',
                             'options' => $mapped_options,
                             'answer' => $ans,
                             'items' => $q['items'] ?? $q['roman_items'] ?? [],
                             'is_duplicate' => false,
                             'difficulty' => $q['difficulty'] ?? 'medium',
                             'explanation' => $q['explanation'] ?? ''
                         ];
                     }
                 } catch (Exception $e) { $message = "error:" . $e->getMessage(); }
             }

             if (empty($temp_questions) && !empty($questions_text)) {
                 // Use the shared robust parser from functions.php
                 $pre_map = !empty(trim($answers_text)) ? parse_answer_key($answers_text) : [];
                 $parsed  = parse_mcq_text($questions_text, $pre_map);

                 foreach ($parsed as $pq) {
                     $temp_questions[] = [
                         'num'          => $pq['num'],
                         'question'     => $pq['question'],
                         'stimulus'     => $pq['stimulus'],
                         'options'      => [
                             'A' => $pq['options']['A'] ?? '',
                             'B' => $pq['options']['B'] ?? '',
                             'C' => $pq['options']['C'] ?? '',
                             'D' => $pq['options']['D'] ?? '',
                         ],
                         'answer'       => $pq['answer'] ?: '',
                         'items'        => $pq['items'],
                         'is_duplicate' => false,
                         'difficulty'   => $pq['difficulty'] ?? 'medium',
                         'explanation'  => $pq['explanation'] ?? '',
                     ];
                 }
             }
         }
        
        $existing_questions = read_questions($subject_id);
        $existing_texts = array_map(function($q) { return normalize_text($q['question']); }, $existing_questions);
        foreach ($temp_questions as &$tq) {
            if (in_array(normalize_text($tq['question']), $existing_texts)) { $tq['is_duplicate'] = true; $duplicates_found++; }
        }
        $preview_data = $temp_questions;
    }
}
?>

<div class="space-y-5 animate-in fade-in duration-500 pb-20">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">স্মার্ট ইমপোর্ট Engine</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1 flex items-center">
                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full mr-2"></span>
                ডুয়াল-বক্স অ্যাডভান্সড পার্সিং ইঞ্জিন v2.0
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="?download_template=txt" class="bg-white/5 text-slate-400 px-4 py-2.5 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all text-[11px] flex items-center">
                <i data-lucide="download" class="w-4 h-4 mr-2 text-indigo-400"></i>
                টেমপ্লেট (TXT)
            </a>
            <a href="?download_template=mcq_json" class="bg-white/5 text-slate-400 px-4 py-2.5 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all text-[11px] flex items-center">
                <i data-lucide="file-json" class="w-4 h-4 mr-2 text-amber-400"></i>
                MCQ (JSON)
            </a>
            <a href="?download_template=cq_json" class="bg-white/5 text-slate-400 px-4 py-2.5 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all text-[11px] flex items-center">
                <i data-lucide="file-json" class="w-4 h-4 mr-2 text-emerald-400"></i>
                CQ (JSON)
            </a>
        </div>
    </div>

    <?php if($message): list($type, $txt) = explode(':', $message); ?>
    <div class="p-4 rounded-xl border animate-in zoom-in-95 <?php echo $type === 'success' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20'; ?> font-bold flex items-center shadow-lg text-[11px]">
        <i data-lucide="<?php echo $type === 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-4 h-4 mr-2.5"></i>
        <?php echo $txt; ?>
    </div>
    <?php endif; ?>

    <?php if (empty($preview_data)): ?>
    <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-5 gap-5">
        <div class="lg:col-span-5">
            <div class="bg-white/2 p-4 rounded-[1.5rem] border border-white/5 flex flex-wrap items-end gap-4 shadow-xl">
                <div class="flex-1 min-w-[150px] space-y-1.5">
                    <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">বিষয় নির্বাচন</label>
                    <select name="subject_id" id="import_subject_id" required class="p-2.5 text-[11px]">
                        <option value="">সিলেক্ট করুন</option>
                        <?php foreach($subjects as $s): ?>
                        <option value="<?php echo $s['id']; ?>"><?php echo $s['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px] space-y-1.5">
                    <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">অধ্যায় নির্বাচন</label>
                    <select name="chapter_id" id="import_chapter_id" required class="p-2.5 text-[11px]">
                        <option value="">প্রথমে বিষয় সিলেক্ট করুন</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px] space-y-1.5">
                    <label class="text-[8px] text-slate-500 font-black uppercase tracking-widest ml-1">ফাইল আপলোড (ঐচ্ছিক)</label>
                    <input type="file" name="import_file" accept=".txt,.json" class="p-2 text-[10px] bg-slate-900 border border-white/10 rounded-xl w-full text-slate-400">
                </div>
                <button type="submit" name="parse" class="bg-indigo-600 text-white px-8 py-2.5 rounded-xl font-black shadow-xl shadow-indigo-600/20 hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center text-[11px] h-[40px]">
                    <i data-lucide="eye" class="w-4 h-4 mr-2"></i>
                    Preview Questions
                </button>
            </div>
        </div>

        <div class="lg:col-span-3">
            <div class="bg-white/2 p-5 rounded-[2rem] border border-white/5 space-y-3 shadow-xl h-[450px] flex flex-col">
                <h3 class="text-sm font-black text-white italic flex items-center border-b border-white/5 pb-2">
                    <i data-lucide="help-circle" class="w-3.5 h-3.5 mr-2 text-indigo-500"></i>
                    ১. প্রশ্ন ইনপুট (TXT)
                </h3>
                <textarea name="questions_text" placeholder="১. বাংলাদেশের রাজধানী কোনটি?
ক. ঢাকা
খ. চট্টগ্রাম..." class="flex-1 p-5 text-[12px] font-medium leading-relaxed no-scrollbar bg-slate-900 border border-white/5 rounded-2xl text-white"></textarea>
            </div>
        </div>

        <div class="lg:col-span-2">
            <div class="bg-white/2 p-5 rounded-[2rem] border border-white/5 space-y-3 shadow-xl h-[450px] flex flex-col">
                <h3 class="text-sm font-black text-white italic flex items-center border-b border-white/5 pb-2">
                    <i data-lucide="check-square" class="w-3.5 h-3.5 mr-2 text-emerald-500"></i>
                    ২. উত্তরমালা ইনপুট
                </h3>
                <textarea name="answers_text" placeholder="১. খ
২. গ..." class="flex-1 p-5 text-[12px] font-black leading-relaxed no-scrollbar bg-slate-900 border border-white/5 rounded-2xl text-white"></textarea>
            </div>
        </div>
    </form>
    <?php else: ?>
    <div id="importContainer" class="space-y-8 animate-in slide-in-from-bottom-10 duration-700">
        <div class="glass p-6 rounded-3xl flex flex-col md:flex-row justify-between items-center gap-6 border-white/10 sticky top-16 md:top-20 z-20 shadow-2xl">
            <div class="text-center md:text-left">
                <h3 class="text-lg md:text-xl font-black text-white">প্রিভিউ: <?php echo count($preview_data); ?>টি প্রশ্ন শনাক্ত হয়েছে</h3>
                <div id="importProgress" class="hidden w-full bg-white/5 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div id="progressBar" class="bg-indigo-600 h-full w-0 transition-all duration-300"></div>
                </div>
                <p id="importStatus" class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mt-1"></p>
            </div>
            
            <div class="flex flex-col md:flex-row items-center gap-4 md:gap-6 w-full md:w-auto">
                <div class="flex items-center gap-4">
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" id="keep_duplicates" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                        <span class="text-[9px] md:text-[10px] font-black text-slate-400 uppercase tracking-widest group-hover:text-white transition-all">ডুপ্লিকেট রাখুন</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" id="create_exam" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                        <span class="text-[9px] md:text-[10px] font-black text-indigo-400 uppercase tracking-widest group-hover:text-indigo-300 transition-all">পরীক্ষা তৈরি</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" id="exam_only" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-rose-600 focus:ring-0">
                        <span class="text-[9px] md:text-[10px] font-black text-rose-400 uppercase tracking-widest group-hover:text-rose-300 transition-all" title="এই প্রশ্নগুলো MCQ ব্যাংকে জমা হবে না, সরাসরি এই পরীক্ষার জন্য তৈরি হবে">সরাসরি প্রশ্ন (ব্যাংক ছাড়া)</span>
                    </label>
                </div>
                <div class="flex gap-2 w-full md:w-auto">
                    <a href="" class="flex-1 md:flex-none text-center px-4 py-3 md:py-2.5 bg-white/5 text-slate-400 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all text-xs">বাতিল</a>
                    <button type="button" id="startImportBtn" class="flex-2 md:flex-none px-6 md:px-8 py-3 md:py-2.5 bg-indigo-600 text-white rounded-xl font-black shadow-xl shadow-indigo-600/20 hover:bg-indigo-700 transition-all text-xs">ইম্পোর্ট শুরু করুন</button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($preview_data as $q): ?>
            <div class="bg-white/5 p-6 rounded-[2rem] border <?php echo ($q['is_duplicate'] ?? false) ? 'border-rose-500/30' : 'border-white/5'; ?> hover:border-indigo-500/50 transition-all flex flex-col group relative overflow-hidden">
                <div class="space-y-4 relative z-10 flex-1">
                    <div class="flex items-center justify-between">
                        <span class="text-[9px] bg-slate-800 text-slate-400 px-2.5 py-1 rounded-lg font-black uppercase">#<?php echo $q['num']; ?></span>
                        <div class="w-8 h-8 rounded-lg <?php echo $q['answer'] ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400'; ?> flex items-center justify-center font-black border border-current/20 text-xs shadow-lg">
                            <?php echo $q['answer'] ?: '?'; ?>
                        </div>
                    </div>
                    <?php if(!empty($q['stimulus'])): ?><div class="p-3 bg-indigo-500/5 rounded-xl border border-indigo-500/10 text-[10px] text-indigo-400/80 italic font-medium leading-relaxed"><?php echo nl2br(esc($q['stimulus']), false); ?></div><?php endif; ?>
                    <h4 class="font-bold text-slate-200 text-sm leading-snug"><?php echo nl2br(esc($q['question']), false); ?></h4>
                    <?php if(!empty($q['items'])): ?>
                    <div class="space-y-1.5 my-3 pl-2 border-l-2 border-white/5">
                        <?php foreach($q['items'] as $idx => $it): ?><div class="text-[11px] text-slate-400 flex items-start leading-tight"><span class="font-bold text-indigo-500 w-4 inline-block"><?php echo ['i','ii','iii','iv','v'][$idx]; ?>.</span><?php echo esc($it); ?></div><?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-auto pt-4">
                        <?php foreach(['A', 'B', 'C', 'D'] as $label): ?>
                        <div class="text-[10px] p-2.5 rounded-xl bg-white/2 border border-white/5 truncate <?php echo $q['answer'] === $label ? 'border-emerald-500/30 bg-emerald-500/5 text-emerald-400' : 'text-slate-500'; ?>"><span class="font-black mr-1"><?php echo $label; ?>.</span> <?php echo esc($q['options'][$label] ?? '---'); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        const previewData = <?php echo json_encode($preview_data, JSON_UNESCAPED_UNICODE); ?>;
        const startBtn = document.getElementById('startImportBtn');
        const progressDiv = document.getElementById('importProgress');
        const progressBar = document.getElementById('progressBar');
        const statusText = document.getElementById('importStatus');

        startBtn?.addEventListener('click', async function() {
            if (!confirm('আপনি কি নিশ্চিত?')) return;
            this.disabled = true; this.classList.add('opacity-50'); progressDiv.classList.remove('hidden');
            const subId = "<?php echo $_POST['subject_id'] ?? ''; ?>";
            const chId = "<?php echo $_POST['chapter_id'] ?? ''; ?>";
            const keepDup = document.getElementById('keep_duplicates').checked;
            const makeExam = document.getElementById('create_exam').checked;
            const examOnly = document.getElementById('exam_only').checked;
            const chunkSize = 30; // Smaller chunks for free hosting
            let totalImported = 0;
            let allNewIds = [];

            for (let i = 0; i < previewData.length; i += chunkSize) {
                const chunk = previewData.slice(i, i + chunkSize);
                statusText.textContent = `অংশ ${Math.floor(i/chunkSize)+1} ইম্পোর্ট হচ্ছে...`;
                progressBar.style.width = `${((i + chunk.length) / previewData.length) * 100}%`;
                try {
                    const res = await fetch(<?php echo json_encode(url_for('/api/process_import.php')); ?>, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ 
                            subject_id: subId, 
                            chapter_id: chId, 
                            questions: chunk, 
                            keep_duplicates: keepDup, 
                            is_last_chunk: (i + chunkSize >= previewData.length), 
                            create_exam: makeExam || examOnly, // If examOnly, we MUST create exam
                            exam_only: examOnly,
                            all_imported_ids: allNewIds // Pass accumulated IDs
                        })
                    });
                    const data = await res.json();
                    if (!data.success) throw new Error(data.message);
                    totalImported += data.count;
                    if (data.new_ids) allNewIds = allNewIds.concat(data.new_ids); // Accumulate
                } catch (e) { alert('ভুল হয়েছে: ' + e.message); this.disabled = false; return; }
            }
            statusText.textContent = 'সফল হয়েছে! রিডাইরেক্ট হচ্ছে...';
            setTimeout(() => { 
                if (examOnly) {
                    window.location.href = <?php echo json_encode(url_for('/admin/exams.php')); ?> + '?success=1';
                } else {
                    window.location.href = <?php echo json_encode(url_for('/admin/questions.php')); ?> + '?subject_id=' + encodeURIComponent(subId) + '&success=' + encodeURIComponent(totalImported); 
                }
            }, 1000);
        });
    </script>
    <?php endif; ?>
</div>

<script>
    const subIdEl = document.getElementById('import_subject_id');
    const chIdEl = document.getElementById('import_chapter_id');
    const chaptersData = <?php echo json_encode($chapters); ?>;
    subIdEl?.addEventListener('change', function() {
        const val = this.value; chIdEl.innerHTML = '<option value="">অধ্যায় নির্বাচন করুন</option>';
        chaptersData.filter(c => c.subject_id === val).forEach(c => {
            const opt = document.createElement('option'); opt.value = c.id; opt.textContent = c.name; chIdEl.appendChild(opt);
        });
    });
</script>
<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>