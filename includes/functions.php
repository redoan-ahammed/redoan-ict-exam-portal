<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

/**
 * Core Functions Library
 * ProFreeHost / InfinityFree / PHP 7.3+ Compatible
 *
 * Covers:
 *  - JSON safe read/write
 *  - Auth helpers
 *  - Admin session
 *  - SEO rendering
 *  - Question helpers
 *  - Stats
 *  - Utility functions
 *  - PDF branding stubs
 */

// Pull in config (safe double-include guard)
if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/config.php';
}

// ─────────────────────────────────────────────────────────────────────────────
// PHP 7.3 POLYFILLS
// ─────────────────────────────────────────────────────────────────────────────

if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle) {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return strpos($haystack, $needle) === 0;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        if ($needle === '') return true;
        $len = strlen($needle);
        return substr($haystack, -$len) === $needle;
    }
}
if (!function_exists('array_key_last')) {
    function array_key_last(array $arr) {
        if (empty($arr)) return null;
        end($arr);
        return key($arr);
    }
}


// ── Favicon helper ────────────────────────────────────────────────────────
function render_favicon() {
    static $settings_cache = null;
    if ($settings_cache === null) {
        $settings_cache = read_json('settings') ?: [];
    }
    $favicon = $settings_cache['favicon_url'] ?? '';
    if (!empty($favicon)) {
        $url = htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8');
        $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        $type = ($ext === 'png') ? 'image/png' : 'image/x-icon';
        echo "<link rel=\"icon\" type=\"{$type}\" href=\"{$url}\">";
        echo "<link rel=\"shortcut icon\" href=\"{$url}\">";
        echo "<link rel=\"apple-touch-icon\" href=\"{$url}\">";
    } else {
        // Default inline SVG favicon (indigo graduation cap)
        echo '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 24 24%27%3E%3Crect width=%2724%27 height=%2724%27 rx=%276%27 fill=%27%234f46e5%27/%3E%3Cpath fill=%27white%27 d=%27M12 3L2 8l10 5 10-5-10-5zM2 13l10 5 10-5M2 18l10 5 10-5%27/%3E%3C/svg%3E">';
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// LOGGING
// ─────────────────────────────────────────────────────────────────────────────

function log_error($msg, $level = 'ERROR') {
    $log = LOGS_PATH . '/error.log';
    $line = date('[Y-m-d H:i:s]') . " [$level] $msg" . PHP_EOL;
    @file_put_contents($log, $line, FILE_APPEND | LOCK_EX);
}

// ─────────────────────────────────────────────────────────────────────────────
// JSON SAFE READ / WRITE
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Read a JSON file from storage safely.
 * @param string $name  filename without .json (e.g. 'settings', 'questions/sub_1')
 * @param bool   $force_array  always return array even on empty/invalid
 * @return array|mixed
 */
function read_json($name, $force_array = false) {
    $path = STORAGE_PATH . '/' . ltrim($name, '/') . '.json';

    if (!file_exists($path)) {
        _ensure_default_json($name);
        if (!file_exists($path)) {
            return $force_array ? [] : [];
        }
    }

    // Use shared lock for reading to prevent reading partial files during a write
    $data = [];
    $fh = @fopen($path, 'r');
    if ($fh !== false) {
        if (@flock($fh, LOCK_SH)) {
            $content = '';
            while (!feof($fh)) {
                $content .= fread($fh, 8192);
            }
            @flock($fh, LOCK_UN);
            @fclose($fh);

            if (trim($content) === '') {
                return $force_array ? [] : [];
            }

            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                log_error("JSON decode error in $name.json: " . json_last_error_msg() . " | Content preview: " . substr($content, 0, 200));
                return $force_array ? [] : [];
            }
        } else {
            @fclose($fh);
            // Fallback to simple read if lock fails
            $content = @file_get_contents($path);
            $data = json_decode($content, true) ?: [];
        }
    } else {
        // Final fallback
        $content = @file_get_contents($path);
        $data = json_decode($content, true) ?: [];
    }

    return is_array($data) ? $data : ($force_array ? [] : $data);
}

/**
 * Write data to a JSON file in storage safely.
 * @param string $name
 * @param mixed  $data
 * @return bool
 */
function write_json($name, $data) {
    $path = STORAGE_PATH . '/' . ltrim($name, '/') . '.json';
    $dir  = dirname($path);

    if (!file_exists($dir)) {
        @mkdir($dir, 0755, true);
    }

    if (!is_writable($dir)) {
        @chmod($dir, 0755);
    }
    
    if (!is_writable($dir)) {
        log_error("Directory not writable: $dir");
        // We might still be able to write to the file if it exists and is writable
        if (!file_exists($path) || !is_writable($path)) return false;
    }

    if (file_exists($path) && !is_writable($path)) {
        @chmod($path, 0644);
    }

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR);
    if ($json === false) {
        log_error("JSON encode error for $name: " . json_last_error_msg());
        return false;
    }

    $expected_len = strlen($json);
    if ($expected_len === 0 && !empty($data)) {
        log_error("JSON encode produced empty string for non-empty data in $name");
        return false;
    }

    // ── Method 1: Atomic write via temp file (Safest) ────────────────────────
    $tmp_path = $path . '.tmp_' . uniqid(getmypid() . '_', true);
    $ok = @file_put_contents($tmp_path, $json, LOCK_EX);

    if ($ok !== false && $ok === $expected_len) {
        if (@rename($tmp_path, $path)) {
            @chmod($path, 0644);
            clearstatcache(true, $path);
            return true;
        }
        @unlink($tmp_path);
    } else {
        if ($ok !== false) @unlink($tmp_path);
    }

    // ── Method 2: Direct write with flock (Fallback) ──────────────────────────
    $fh = @fopen($path, 'c');
    if ($fh !== false) {
        if (@flock($fh, LOCK_EX)) {
            @ftruncate($fh, 0);
            @rewind($fh);
            $written = @fwrite($fh, $json);
            @fflush($fh);
            @flock($fh, LOCK_UN);
            @fclose($fh);
            clearstatcache(true, $path);
            if ($written === $expected_len) {
                return true;
            }
            log_error("Flock write size mismatch for $name.json: expected $expected_len, wrote $written");
        } else {
            @fclose($fh);
        }
    }

    // ── Method 3: plain file_put_contents (Last resort) ──────────────────────
    $ok = @file_put_contents($path, $json, LOCK_EX);
    if ($ok === $expected_len) {
        clearstatcache(true, $path);
        return true;
    }

    log_error("Failed to write $name.json — all methods failed or size mismatch");
    return false;
}

/** Provide default empty JSON for known files */
function _ensure_default_json($name, $overwrite = false) {
    $defaults = [
        'settings'     => ['institute_name' => 'MCQ EMS', 'negative_mark' => 0.25],
        'subjects'     => [],
        'chapters'     => [],
        'exams'        => [],
        'submissions'  => [],
        'questions'    => [],
        'admins'       => [],
        'cq_questions' => [],
        'notices'      => [],
        'seo_settings' => _default_seo_settings(),
    ];

    $path = STORAGE_PATH . '/' . ltrim($name, '/') . '.json';
    if (!file_exists($path) || $overwrite) {
        // Before overwriting, backup existing data to prevent data loss
        if ($overwrite && file_exists($path)) {
            $backup_path = $path . '.bak_' . date('YmdHis');
            @copy($path, $backup_path);
            log_error("Data recovery backup created: $backup_path for $name.json");
        }
        // Determine default
        $key = basename($name);
        $default = isset($defaults[$key]) ? $defaults[$key] : [];
        @file_put_contents($path, json_encode($default, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
}

function _default_seo_settings() {
    return [
        'global' => [
            'site_title'          => 'MCQ EMS',
            'meta_title'          => 'MCQ Exam Management System',
            'meta_description'    => 'Online MCQ exam system for Bangladesh',
            'meta_keywords'       => 'mcq, exam, bangladesh',
            'author'              => '',
            'canonical_url'       => '',
            'robots'              => 'index, follow',
            'google_verification' => '',
            'bing_verification'   => '',
            'custom_head_script'  => '',
            'custom_body_script'  => '',
            'favicon'             => '',
        ],
        'pages' => [
            'home'        => ['title' => 'হোম', 'description' => ''],
            'exam'        => ['title' => 'পরীক্ষা', 'description' => ''],
            'result'      => ['title' => 'ফলাফল', 'description' => ''],
            'admin_login' => ['title' => 'অ্যাডমিন লগইন', 'description' => ''],
            'subject'     => ['title' => 'বিষয়', 'description' => ''],
            'chapter'     => ['title' => 'অধ্যায়', 'description' => ''],
        ],
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// QUESTION HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function read_questions($subject_id) {
    if (empty($subject_id)) return [];
    return read_json('questions/' . $subject_id) ?: [];
}

function write_questions($subject_id, $questions) {
    if (empty($subject_id)) return false;
    return write_json('questions/' . $subject_id, $questions);
}

// ─────────────────────────────────────────────────────────────────────────────
// AUTH
// ─────────────────────────────────────────────────────────────────────────────

function is_admin() {
    if (session_status() === PHP_SESSION_NONE) @session_start();
    return !empty($_SESSION['admin_id']);
}

function require_admin() {
    if (!is_admin()) {
        redirect('/admin/login.php');
        exit;
    }
}

function redirect($url) {
    if (!preg_match('#^https?://#i', $url)) {
        $path = (string)$url;
        if ($path === '' || ($path[0] ?? '') !== '/') {
            $path = '/' . ltrim($path, '/');
        }
        $url = url_for($path);
    }
    if (!headers_sent()) {
        header('Location: ' . $url);
    } else {
        // Fallback JS redirect if headers already sent
        echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    }
    exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// INPUT / OUTPUT HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function clean_input($str) {
    if (is_array($str)) return array_map('clean_input', $str);
    return htmlspecialchars(trim((string)$str), ENT_QUOTES, 'UTF-8');
}

function esc($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function generate_id($prefix = '') {
    return $prefix . substr(md5(uniqid((string)mt_rand(), true)), 0, 10);
}

// ─────────────────────────────────────────────────────────────────────────────
// FORMAT HELPERS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Format question content - allow safe HTML for diagrams/formatting
 */
function format_question_content($content) {
    if (empty($content)) return '';
    $content = (string)$content;

    // Remove redundant static stimulus headers so they don't conflict with dynamic ones
    $content = strip_stimulus_header_text($content);

    // ── Step 1: Decode any stored HTML entities ───────────────────────────────
    $content = html_entity_decode($content, ENT_QUOTES, 'UTF-8');

    // ── Step 2: Escape all HTML ──────────────────────────────────────────────
    // We escape everything first to prevent XSS. 
    // Then we selectively add back safe HTML via shortcodes.
    $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');

    // ── Step 3: Process custom shortcodes ──────────────────────────────────
    // [b]bold[/b], [i]italic[/i]
    $content = preg_replace('/\[b\](.*?)\[\/b\]/isu', '<strong>$1</strong>', $content);
    $content = preg_replace('/\[i\](.*?)\[\/i\]/isu', '<em>$1</em>', $content);
    
    // [img]
    $content = preg_replace_callback('/\[img\](.*?)\[\/img\]/isu', function ($m) {
        $url = trim($m[1] ?? '');
        if ($url === '') return '';
        // If URL was escaped by htmlspecialchars, it might have &amp; instead of &
        $url = htmlspecialchars_decode($url);
        $safe_url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        return '<img src="' . $safe_url . '" alt="image" class="max-w-full h-auto rounded-lg my-2 block">';
    }, $content);

    $content = preg_replace('/\[code\](.*?)\[\/code\]/isu', '<pre class="bg-slate-100 p-2 rounded font-mono text-sm overflow-x-auto my-2"><code>$1</code></pre>', $content);
    $content = preg_replace('/\[binary\](.*?)\[\/binary\]/isu', '<sub>$1</sub>', $content);
    $content = preg_replace('/\[logic\](.*?)\[\/logic\]/isu', '<span class="px-1 font-mono text-purple-600 bg-purple-50 rounded border border-purple-200">$1</span>', $content);
    
    $content = preg_replace_callback('/\[table\](.*?)\[\/table\]/isu', function($m) {
        $table_text = trim($m[1]);
        $rows = explode("\n", $table_text);
        $html = '<div class="overflow-x-auto my-2"><table class="w-full text-sm text-left border-collapse border border-slate-200">';
        foreach ($rows as $r_idx => $row) {
            $row = trim($row);
            if ($row === '') continue;
            $cols = explode('|', $row);
            $html .= '<tr>';
            foreach ($cols as $col) {
                $cell = trim($col);
                if ($r_idx === 0) {
                    $html .= '<th class="border border-slate-200 px-3 py-2 bg-slate-50 font-bold text-slate-700">' . $cell . '</th>';
                } else {
                    $html .= '<td class="border border-slate-200 px-3 py-2">' . $cell . '</td>';
                }
            }
            $html .= '</tr>';
        }
        $html .= '</table></div>';
        return $html;
    }, $content);

    // ── Step 4: Normalise line breaks ─────────────────────────────────────────
    $content = str_replace(["\r\n", "\r"], "\n", $content);
    
    // Use nl2br but skip if we already have block-level HTML tags added by shortcodes
    // that already handle their own spacing.
    $has_block_tags = (bool) preg_match('/<(div|table|pre|blockquote|h[1-6]|ul|ol)[\s\/>]/i', $content);
    if ($has_block_tags) {
        // Still apply nl2br but more carefully? 
        // For now, if it has blocks, we assume it's formatted.
        return $content;
    }
    
    return nl2br($content, false);
}

// ─────────────────────────────────────────────────────────────────────────────
// DUPLICATE DETECTION  (Unicode-aware, strict)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Normalize text for comparison.
 * Works correctly with Bengali (Unicode) strings.
 */
function normalize_text($text) {
    $text = mb_strtolower(trim((string)$text), 'UTF-8');
    // Remove all punctuation / symbols, keep letters, digits, whitespace
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);
    // Collapse whitespace
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim($text);
}

/**
 * Unicode-aware character-level similarity (0-100).
 * Uses Levenshtein on mb_str_split arrays converted to codepoint strings,
 * with a fast exact-match short-circuit.
 */
function get_similarity($str1, $str2) {
    $s1 = normalize_text((string)$str1);
    $s2 = normalize_text((string)$str2);

    if ($s1 === '' || $s2 === '') return 0;
    if ($s1 === $s2) return 100;

    // For very short strings similarity is unreliable — skip
    if (mb_strlen($s1, 'UTF-8') < 5 || mb_strlen($s2, 'UTF-8') < 5) return 0;

    // Use mb_str_split (PHP 7.4+) or manual split for PHP 7.3
    if (function_exists('mb_str_split')) {
        $chars1 = mb_str_split($s1, 1, 'UTF-8');
        $chars2 = mb_str_split($s2, 1, 'UTF-8');
    } else {
        $chars1 = preg_split('//u', $s1, -1, PREG_SPLIT_NO_EMPTY);
        $chars2 = preg_split('//u', $s2, -1, PREG_SPLIT_NO_EMPTY);
    }

    $len1 = count($chars1);
    $len2 = count($chars2);

    // Length ratio guard: if lengths differ by >60%, treat as not duplicate
    $minLen = min($len1, $len2);
    $maxLen = max($len1, $len2);
    if ($maxLen > 0 && ($minLen / $maxLen) < 0.4) return 0;

    // Map characters to ASCII proxies for levenshtein()
    // Build a codepoint→single-byte map (max 255 unique chars)
    $map   = [];
    $next  = 1;
    $map_char = function($c) use (&$map, &$next) {
        if (!isset($map[$c])) {
            if ($next > 254) $next = 1; // wrap — rare edge case
            $map[$c] = chr($next++);
        }
        return $map[$c];
    };
    $a = implode('', array_map($map_char, $chars1));
    $b = implode('', array_map($map_char, $chars2));

    // Cap string length for performance (first 200 chars)
    if (strlen($a) > 200) $a = substr($a, 0, 200);
    if (strlen($b) > 200) $b = substr($b, 0, 200);

    $lev     = levenshtein($a, $b);
    $maxLen  = max(strlen($a), strlen($b));
    $pct     = (1 - $lev / $maxLen) * 100;
    return (int)round($pct);
}

/**
 * Build a fingerprint string for an MCQ question.
 * Combines question text + all option texts so that two questions
 * with the same stem but different options are NOT flagged as duplicates.
 */
function _mcq_fingerprint($q) {
    $parts = [normalize_text($q['question'] ?? '')];
    foreach (['a', 'b', 'c', 'd'] as $opt) {
        $parts[] = normalize_text($q['options'][$opt] ?? ($q['option_' . $opt] ?? ''));
    }
    return implode('|', $parts);
}

/**
 * Find duplicate MCQ questions.
 * Strategy:
 *  1. Exact fingerprint match  → definite duplicate (100%)
 *  2. Question-text similarity ≥ 92% AND at least 2 options match  → duplicate
 *  3. Question-text similarity = 100% (exact stem)                 → duplicate
 */
function find_duplicates($questions) {
    $groups    = [];
    $processed = [];

    // Pre-compute fingerprints & normalized questions
    $meta = [];
    foreach ($questions as $q) {
        $normQ = normalize_text($q['question'] ?? '');
        $meta[$q['id']] = [
            'normQ'       => $normQ,
            'fingerprint' => _mcq_fingerprint($q),
            'norm_opts'   => [
                normalize_text($q['options']['a'] ?? ($q['option_a'] ?? '')),
                normalize_text($q['options']['b'] ?? ($q['option_b'] ?? '')),
                normalize_text($q['options']['c'] ?? ($q['option_c'] ?? '')),
                normalize_text($q['options']['d'] ?? ($q['option_d'] ?? '')),
            ],
        ];
    }

    foreach ($questions as $i => $q1) {
        if (in_array($q1['id'], $processed)) continue;
        $group = [$q1];
        $m1    = $meta[$q1['id']];

        foreach ($questions as $j => $q2) {
            if ($i === $j || in_array($q2['id'], $processed)) continue;
            $m2 = $meta[$q2['id']];

            $isDuplicate = false;

            // Rule 1: Exact full fingerprint (question + all options identical)
            if ($m1['fingerprint'] !== '' && $m1['fingerprint'] === $m2['fingerprint']) {
                $isDuplicate = true;
            }

            if (!$isDuplicate) {
                // Rule 2: Exact question stem match
                if ($m1['normQ'] !== '' && $m1['normQ'] === $m2['normQ']) {
                    $isDuplicate = true;
                }
            }

            if (!$isDuplicate) {
                // Rule 3: High similarity on question text (≥92%)
                $simQ = get_similarity($m1['normQ'], $m2['normQ']);
                if ($simQ >= 92) {
                    // Also require ≥2 matching options to avoid false positives
                    $matchedOpts = 0;
                    foreach ($m1['norm_opts'] as $idx => $o1) {
                        if ($o1 !== '' && isset($m2['norm_opts'][$idx]) && $o1 === $m2['norm_opts'][$idx]) {
                            $matchedOpts++;
                        }
                    }
                    if ($matchedOpts >= 2) {
                        $isDuplicate = true;
                    }
                }
            }

            if ($isDuplicate) {
                $group[]       = $q2;
                $processed[]   = $q2['id'];
            }
        }

        if (count($group) > 1) {
            $groups[]      = $group;
            $processed[]   = $q1['id'];
        } else {
            // Still mark as processed so it isn't re-checked as q2
            $processed[] = $q1['id'];
        }
    }
    return $groups;
}

// ─────────────────────────────────────────────────────────────────────────────
// SHARED IMPORT PARSERS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Convert Bangla digit string to ASCII integer string.
 */
function bn_to_ascii_digits($str) {
    return str_replace(
        ['০','১','২','৩','৪','৫','৬','৭','৮','৯', '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],
        ['0','1','2','3','4','5','6','7','8','9', '0','1','2','3','4','5','6','7','8','9'],
        (string)$str
    );
}

/**
 * Parse an answer key block into a map: question_number => option_letter (A/B/C/D).
 *
 * Handles many formats:
 *  "১. ক"  "2. B"  "3) খ"  "৩. গ"  "4-D"  etc.
 * Also handles inline like: "১.ক ২.খ ৩.গ"
 */
function parse_answer_key($text) {
    $opt_map = ['ক'=>'A','খ'=>'B','গ'=>'C','ঘ'=>'D','a'=>'A','b'=>'B','c'=>'C','d'=>'D','A'=>'A','B'=>'B','C'=>'C','D'=>'D','১'=>'A','২'=>'B','৩'=>'C','৪'=>'D'];
    $map = [];
    // Match patterns like:  123.ক  or  ১২৩) খ  or  ১২৩-গ  or  123 A  or  ১ ক
    // Notice the optional separator [\.\)\-\:]? 
    preg_match_all('/([০-৯\d]+)\s*[\.\)\-\:]?\s*([কখগঘa-dA-D১২৩৪])/u', $text, $matches, PREG_SET_ORDER);
    foreach ($matches as $m) {
        $num = (int)bn_to_ascii_digits($m[1]);
        $opt = trim($m[2]);
        if ($num > 0 && isset($opt_map[$opt])) {
            $map[$num] = $opt_map[$opt];
        }
    }
    return $map;
}

/**
 * Detect if a line is a stimulus/uddibok header.
 * Returns true for lines like:
 *  "নিচের উদ্দীপকটি পড়ো এবং ১১-১৩ নং প্রশ্নের উত্তর দাও:"
 *  "উদ্দীপক:"   "উদ্দীপক-১"   "দৃশ্যকল্প"  etc.
 */
function is_stimulus_header($line) {
    return (bool)preg_match(
        '/(নিচের\s+(উদ্দীপক|অনুচ্ছেদ|অংশ|তথ্য|তথ্যাদি|ছক|টেবিল|চিত্র|গ্রাফ)|উদ্দীপকটি|উদ্দীপকের|অনুচ্ছেদটি|ছকটি|টেবিলটি|সারণিটি|দৃশ্যকল্প)/iu',
        $line
    ) || (bool)preg_match('/^(উদ্দীপক|অনুচ্ছেদ|তথ্য|ছক|টেবিল)[\s:\-ঃ]/iu', $line);
}

/**
 * Strip any stimulus/passage header text from content.
 * Removes lines like:
 *   "নিচের উদ্দীপকটি পড়ো এবং ১২-১৩ নং প্রশ্নের উত্তর দাও:"
 *   "১৩ নং প্রশ্নের উত্তর দাও:"
 * This is used both during import (to clean stimulus body) and during display.
 */
function strip_stimulus_header_text($text) {
    if (empty($text)) return '';
    $text = (string)$text;
    // Full header: "নিচের উদ্দীপকটি পড়ো এবং ১২-১৩ নং প্রশ্নের উত্তর দাও:"
    $text = preg_replace('/(?:নিচের\s+)?(?:উদ্দীপকটি|অনুচ্ছেদটি|অংশটি|তথ্যটি|ছকটি|টেবিলটি|চিত্রটি|গ্রাফটি|দৃশ্যকল্পটি|উদ্দীপক|অনুচ্ছেদ|অংশ|তথ্য|তথ্যাদি|ছক|টেবিল|চিত্র|গ্রাফ|দৃশ্যকল্প)\s*(?:পড়ো|পড়|পর|পরো)?\s*(?:এবং)?\s*[০-৯\d][০-৯\d\s\-ও,]*\s*নং\s+প্রশ্নের\s+উত্তর\s+দাও\s*[:।\-ঃ]?\s*/iu', '', $text);
    // Partial header at line start: "১৩ নং প্রশ্নের উত্তর দাও:"
    $text = preg_replace('/^[০-৯\d][০-৯\d\s\-ও,]*\s*নং\s+প্রশ্নের\s+উত্তর\s+দাও\s*[:।\-ঃ]?\s*/ium', '', $text);
    return trim($text);
}

/**
 * Extract the question-number range from a stimulus header line.
 * e.g. "১১-১৩ নং" → [11, 13]
 *      "১ ও ২ নং" → [1, 2]
 * Returns ['start'=>0,'end'=>0] if no range found (means apply to very next question only).
 */
function extract_stimulus_range($line) {
    $zero = ['start'=>0,'end'=>0];
    // Pattern: 11-13 নং or ১১-১৩ নং or ১ ও ২ নং
    if (preg_match('/([০-৯\d]+)\s*(?:-|ও|থেকে|to)\s*([০-৯\d]+)/u', $line, $m)) {
        $start = (int)bn_to_ascii_digits($m[1]);
        $end   = (int)bn_to_ascii_digits($m[2]);
        return ['start'=>$start, 'end'=>$end];
    }
    // Single number reference: "১ নং"
    if (preg_match('/([০-৯\d]+)\s*নং/u', $line, $m)) {
        $n = (int)bn_to_ascii_digits($m[1]);
        return ['start'=>$n, 'end'=>$n];
    }
    return $zero;
}

/**
 * Detect an MCQ option line and return [label_A-D, text] or null.
 *
 * Supports all common formats:
 *   ক. / ক) / ক।  / ক  (with space)
 *   খ. / খ) / etc.
 *   A. / A) / a. / a)
 *   1. / 1) / ১. / ২. (numeric option labels 1-4 → A-D)
 */
function detect_option_line($line) {
    $opt_map = [
        'ক'=>'A','খ'=>'B','গ'=>'C','ঘ'=>'D',
        'a'=>'A','b'=>'B','c'=>'C','d'=>'D',
        'A'=>'A','B'=>'B','C'=>'C','D'=>'D',
        '1'=>'A','2'=>'B','3'=>'C','4'=>'D',
        '১'=>'A','২'=>'B','৩'=>'C','৪'=>'D',
    ];
    // First, try with explicit separators (., ), ।, :, ঃ, -)
    if (preg_match('/^\s*([কখগঘa-zA-Z১-৪1-4])\s*[\.\)।:ঃ\-]\s*(.+)/su', $line, $m)) {
        $lbl = $m[1];
        if (isset($opt_map[$lbl])) {
            return [$opt_map[$lbl], trim($m[2])];
        }
    }
    
    // Second, try with just a space separator, BUT only for Bangla labels and uppercase A-D
    // to avoid matching English sentences like "A boy went to..." or "a beautiful..."
    if (preg_match('/^\s*([কখগঘA-D১-৪1-4])\s+(.+)/su', $line, $m)) {
        $lbl = $m[1];
        if (isset($opt_map[$lbl])) {
            return [$opt_map[$lbl], trim($m[2])];
        }
    }
    return null;
}

/**
 * Detect a Roman numeral item line (i, ii, iii, iv, v).
 * Returns item text or null.
 */
function detect_roman_item($line) {
    if (preg_match('/^(i{1,3}|iv|v|vi{0,3}|ix|x)\s*[\.\)।:\s]\s*(.+)/isu', $line, $m)) {
        return trim($m[2]);
    }
    return null;
}

/**
 * Detect a question number line.
 * Returns [question_number_int, rest_of_line_text] or null.
 */
function detect_question_line($line) {
    // 1. Standard pattern: "1. Question" or "১) প্রশ্ন"
    if (preg_match('/^\s*([০-৯\d]+)\s*[\.\)]\s*(.*)/su', $line, $m)) {
        $num = (int)bn_to_ascii_digits($m[1]);
        if ($num >= 1 && $num <= 9999) {
            return [$num, trim($m[2])];
        }
    }
    // 2. Loose pattern: "1 Question" (no dot, just space)
    if (preg_match('/^\s*([০-৯\d]+)\s+([^\s].*)/su', $line, $m)) {
        $num = (int)bn_to_ascii_digits($m[1]);
        // Only accept if number is small (likely a question index)
        if ($num >= 1 && $num <= 500) {
            return [$num, trim($m[2])];
        }
    }
    return null;
}

/**
 * Main MCQ bulk-text parser.
 *
 * Parses a raw text block containing MCQs (with optional stimulus passages,
 * Roman items, and an answer key section) into a structured array.
 *
 * Returns array of questions:
 * [
 *   'num'      => int,
 *   'question' => string,
 *   'stimulus' => string,
 *   'options'  => ['A'=>..., 'B'=>..., 'C'=>..., 'D'=>...],
 *   'answer'   => 'A'|'B'|'C'|'D'|'',
 *   'items'    => [],          // Roman numeral sub-items
 *   'is_duplicate' => false,
 *   'difficulty'   => 'medium',
 *   'explanation'  => '',
 * ]
 */
function parse_mcq_text($text, $pre_answer_map = []) {
    // ── 1. Split off answer key section ──────────────────────────────────
    $answer_map  = $pre_answer_map;
    $main_text   = $text;

    // Detect answer key headers (many variants)
    $ans_header_pattern = '/(উত্তরমালা|উত্তর\s*মালা|উত্তর\s*কী|answer\s*key|---\s*উত্তর|উত্তরপত্র)/iu';
    if (preg_match($ans_header_pattern, $text, $ah, PREG_OFFSET_CAPTURE)) {
        $ans_start = $ah[0][1];
        $main_text = substr($text, 0, $ans_start);
        $ans_block = substr($text, $ans_start);
        $answer_map = array_merge(parse_answer_key($ans_block), $answer_map);
    }

    // ── 2. Line-by-line parse ─────────────────────────────────────────────
    $lines        = preg_split('/\r?\n/', $main_text);
    $questions    = [];   // finished questions
    $cur          = null; // current question being built
    $cur_stimulus = '';   // accumulated stimulus text
    $stim_range   = ['start'=>0,'end'=>0]; // question range for current stimulus

    $flush = function() use (&$questions, &$cur) {
        if ($cur !== null) {
            // Clean up trailing whitespace in options
            foreach ($cur['options'] as &$v) $v = trim($v);
            $questions[] = $cur;
            $cur = null;
        }
    };

    foreach ($lines as $raw_line) {
        $line = trim($raw_line);

        // ── Skip empty lines (but they end option continuation) ───────────
        if ($line === '') continue;

        // ── Check for answer key inline (could appear mid-text too) ──────
        if (preg_match($ans_header_pattern, $line)) {
            $flush();
            // rest of this line might be "উত্তরমালা: ১.ক ২.খ ..."
            $inline = preg_replace($ans_header_pattern, '', $line);
            $extra  = parse_answer_key($inline);
            $answer_map = array_merge($extra, $answer_map);
            continue;
        }

        // ── Question number detection ─────────────────────────────────────
        $qdet = detect_question_line($line);
        if ($qdet !== null) {
            [$num, $qtext] = $qdet;
            $flush();

            // Determine if current stimulus applies to this question
            $stim_to_attach = '';
            if ($cur_stimulus !== '') {
                $sr = $stim_range;
                if ($sr['start'] === 0 && $sr['end'] === 0) {
                    // Single-use: apply and clear
                    $stim_to_attach = $cur_stimulus;
                    $cur_stimulus   = '';
                } elseif ($num >= $sr['start'] && $num <= $sr['end']) {
                    $stim_to_attach = $cur_stimulus;
                    if ($num >= $sr['end']) {
                        $cur_stimulus = '';
                        $stim_range   = ['start'=>0,'end'=>0];
                    }
                }
            }

            $cur = [
                'num'          => $num,
                'question'     => $qtext,
                'stimulus'     => strip_stimulus_header_text($stim_to_attach),
                'options'      => ['A'=>'','B'=>'','C'=>'','D'=>''],
                'answer'       => $answer_map[$num] ?? '',
                'items'        => [],
                'is_duplicate' => false,
                'difficulty'   => 'medium',
                'explanation'  => ''
            ];
            continue;
        }

        // ── Stimulus header detection ─────────────────────────────────────
        if (is_stimulus_header($line)) {
            $flush();
            $stim_range   = extract_stimulus_range($line);
            $cur_stimulus = ''; // reset; body will be appended below
            
            // If the header is a short label like "উদ্দীপক: ...text..." extract the inline content.
            // But do NOT extract from long headers like "নিচের উদ্দীপকটি পড়ো এবং ১২-১৩ নং প্রশ্নের উত্তর দাও:"
            // because those never contain actual stimulus content after the colon.
            $is_long_header = (bool)preg_match('/নং\s+প্রশ্নের\s+উত্তর\s+দাও/iu', $line);
            if (!$is_long_header && preg_match('/^\s*(?:উদ্দীপক|অনুচ্ছেদ|দৃশ্যকল্প|passage|stimulus)[\-\s\d]*[:।ঃ]\s*(.+)/iu', $line, $hm)) {
                $cur_stimulus = trim($hm[1]);
            }
            continue;
        }


        // ── Option line detection ─────────────────────────────────────────
        $odet = detect_option_line($line);
        if ($odet !== null && $cur !== null) {
            [$olabel, $otext] = $odet;
            $cur['options'][$olabel] = $otext;
            continue;
        }

        // ── Roman item detection ──────────────────────────────────────────
        $ritem = detect_roman_item($line);
        if ($ritem !== null && $cur !== null) {
            $cur['items'][] = $ritem;
            continue;
        }

        // ── Continuation / stimulus body ──────────────────────────────────
        if ($cur !== null) {
            $has_opts = array_filter($cur['options']);
            if (empty($has_opts)) {
                $cur['question'] .= "\n" . $line;
            } else {
                $last = null;
                foreach (['A','B','C','D'] as $lbl) {
                    if ($cur['options'][$lbl] !== '') $last = $lbl;
                }
                if ($last) $cur['options'][$last] .= "\n" . $line;
            }
        } else {
            $cur_stimulus .= ($cur_stimulus === '' ? '' : "\n") . $line;
        }
    }
    $flush();

    // ── 3. Post-process: fill answers if answer_map was loaded ────────────
    foreach ($questions as &$q) {
        if ($q['answer'] === '' && isset($answer_map[$q['num']])) {
            $q['answer'] = $answer_map[$q['num']];
        }
    }

    return $questions;
}

/**
 * Parse a raw TXT block for CQ (সৃজনশীল প্রশ্ন) using the
 * === CQ START === / === CQ END === delimiter format,
 * OR a free-form format that uses উদ্দীপক: / ক: / খ: / গ: / ঘ: labels.
 *
 * Returns array of CQ items:
 * [
 *   'title'    => string,
 *   'topic'    => string,
 *   'stimulus' => string,
 *   'q_ka'     => string,
 *   'q_kha'    => string,
 *   'q_ga'     => string,
 *   'q_gha'    => string,
 * ]
 */
function parse_cq_text($text) {
    $results = [];

    // ── Strategy 1: === CQ START === delimiters ───────────────────────────
    if (preg_match('/===\s*CQ\s*START\s*===/iu', $text)) {
        $blocks = preg_split('/===\s*CQ\s*START\s*===/iu', $text);
        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') continue;
            // Strip trailing CQ END marker
            $block = preg_replace('/===\s*CQ\s*END\s*===/iu', '', $block);

            $cq = _parse_cq_labeled_block($block);
            if (!empty($cq['stimulus']) || !empty($cq['q_ka'])) {
                $results[] = $cq;
            }
        }
        if (!empty($results)) return $results;
    }

    // ── Strategy 2: Numbered CQ blocks (১. / ২. as CQ separators) ────────
    // Pattern: starts with a number line that has NO options after it,
    // followed by উদ্দীপক / ক / খ / গ / ঘ labels.
    // Try splitting on double-newline + number pattern
    $blocks2 = preg_split('/\n\s*\n(?=[০-৯\d]+[\.\)])/u', $text);
    if (count($blocks2) > 1) {
        $any_valid = false;
        foreach ($blocks2 as $block) {
            $block = trim($block);
            if ($block === '') continue;
            // Remove leading question number if present
            $block = preg_replace('/^[০-৯\d]+[\.\)]\s*/u', '', $block);
            $cq = _parse_cq_labeled_block($block);
            if (!empty($cq['stimulus']) && !empty($cq['q_ka'])) {
                $results[] = $cq;
                $any_valid = true;
            }
        }
        if ($any_valid) return $results;
    }

    // ── Strategy 3: Treat entire text as one labeled CQ block ─────────────
    $cq = _parse_cq_labeled_block($text);
    if (!empty($cq['stimulus']) || !empty($cq['q_ka'])) {
        $results[] = $cq;
    }

    return $results;
}

/**
 * Internal helper: parse a single CQ block using labeled lines.
 * Recognises:
 *   শিরোনাম:  title
 *   টপিক:     topic
 *   উদ্দীপক: / উদ্দীপক-১: / দৃশ্যকল্প: etc.  → stimulus
 *   ক:  → q_ka
 *   খ:  → q_kha
 *   গ:  → q_ga
 *   ঘ:  → q_gha
 */
function _parse_cq_labeled_block($block) {
    $cq = ['title'=>'', 'topic'=>'', 'stimulus'=>'', 'q_ka'=>'', 'q_kha'=>'', 'q_ga'=>'', 'q_gha'=>''];
    $current_field = null;

    // Label patterns → field name
    $label_map = [
        '/^শিরোনাম\s*[:।ঃ\-]\s*/u'                                               => 'title',
        '/^টপিক\s*[:।ঃ\-]\s*/u'                                                   => 'topic',
        '/^(উদ্দীপক|অনুচ্ছেদ|দৃশ্যকল্প|passage|stimulus)[\-\s\d]*[:।ঃ\-]\s*/iu'  => 'stimulus',
        '/^ক\s*[:।ঃ\-]\s*/u'                                                       => 'q_ka',
        '/^খ\s*[:।ঃ\-]\s*/u'                                                       => 'q_kha',
        '/^গ\s*[:।ঃ\-]\s*/u'                                                       => 'q_ga',
        '/^ঘ\s*[:।ঃ\-]\s*/u'                                                       => 'q_gha',
    ];

    $lines = preg_split('/\r?\n/', $block);
    foreach ($lines as $raw) {
        $line = trim($raw);
        if ($line === '' || preg_match('/^#/', $line)) continue; // skip comments

        $matched = false;
        foreach ($label_map as $pat => $field) {
            if (preg_match($pat, $line)) {
                $current_field = $field;
                $rest = preg_replace($pat, '', $line);
                $cq[$field] = trim(($cq[$field] !== '' ? $cq[$field] . "\n" : '') . $rest);
                $matched = true;
                break;
            }
        }

        if (!$matched && $current_field !== null) {
            if (preg_match('/===\s*CQ\s*END\s*===/iu', $line)) {
                $current_field = null;
                continue;
            }
            $cq[$current_field] = trim($cq[$current_field] . "\n" . $line);
        }
    }

    // Auto-generate title if missing
    if ($cq['title'] === '' && $cq['q_ka'] !== '') {
        $cq['title'] = mb_substr(trim($cq['stimulus']), 0, 40, 'UTF-8') . '...';
    }

    return $cq;
}

// ─────────────────────────────────────────────────────────────────────────────
// QUESTION SELECTOR
// ─────────────────────────────────────────────────────────────────────────────

function select_random_questions($subject_id, $opts = []) {
    $chapter_ids   = $opts['chapter_ids']   ?? [];
    $difficulty    = $opts['difficulty']    ?? 'any';
    $question_type = $opts['question_type'] ?? 'any';
    $count         = (int)($opts['count']   ?? 10);

    $all = read_questions($subject_id);

    // Filter by chapter
    if (!empty($chapter_ids)) {
        $all = array_filter($all, function($q) use ($chapter_ids) {
            return in_array($q['chapter_id'] ?? '', $chapter_ids);
        });
    }
    // Filter by difficulty
    if ($difficulty !== 'any') {
        $all = array_filter($all, function($q) use ($difficulty) {
            return ($q['difficulty'] ?? 'medium') === $difficulty;
        });
    }
    // Filter by type
    if ($question_type !== 'any') {
        $all = array_filter($all, function($q) use ($question_type) {
            return ($q['type'] ?? 'mcq') === $question_type;
        });
    }

    $all = array_values($all);
    shuffle($all);
    return array_slice($all, 0, $count);
}

// ─────────────────────────────────────────────────────────────────────────────
// STATS
// ─────────────────────────────────────────────────────────────────────────────

function get_stats() {
    $subjects    = read_json('subjects')    ?: [];
    $exams       = read_json('exams')       ?: [];
    $submissions = read_json('submissions') ?: [];
    $cqs         = read_json('cq_questions') ?: [];

    $total_q = 0;
    foreach ($subjects as $s) {
        $qs = read_questions($s['id']);
        $total_q += count($qs);
    }

    return [
        'total_subjects'    => count($subjects),
        'total_questions'   => $total_q,
        'total_exams'       => count($exams),
        'total_submissions' => count($submissions),
        'total_cq'          => count($cqs),
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// SEO
// ─────────────────────────────────────────────────────────────────────────────

function get_seo_meta($page_type = 'home', $data = []) {
    $seo      = read_json('seo_settings') ?: _default_seo_settings();
    $settings = read_json('settings')     ?: [];

    $global    = $seo['global'] ?? [];
    $pages     = $seo['pages']  ?? [];
    $page_cfg  = $pages[$page_type] ?? [];

    $site_name = esc($settings['institute_name'] ?? ($global['site_title'] ?? 'MCQ EMS'));
    $page_title_tpl = $page_cfg['title'] ?? '';
    $page_desc  = $page_cfg['description'] ?? ($global['meta_description'] ?? '');

    // Dynamic replacements
    if (!empty($data['title'])) {
        $page_title_tpl = str_replace(array('{title}','[SUBJECT_NAME]','{subject_name}','[CHAPTER_NAME]','{chapter_name}','[EXAM_TITLE]','{exam_title}'), esc($data['title']), $page_title_tpl) ?: esc($data['title']);
        $page_desc = str_replace(array('{title}','[SUBJECT_NAME]','{subject_name}','[CHAPTER_NAME]','{chapter_name}','[EXAM_TITLE]','{exam_title}'), esc($data['title']), $page_desc);
    }

    $title = $page_title_tpl ? $page_title_tpl . ' | ' . $site_name : $site_name;

    return [
        'title'       => $title,
        'description' => $page_desc ?: ($global['meta_description'] ?? ''),
        'keywords'    => $global['meta_keywords'] ?? '',
        'robots'      => $global['robots'] ?? 'index, follow',
        'canonical'   => $global['canonical_url'] ?? '',
        'author'      => $global['author'] ?? '',
        'favicon'     => $global['favicon'] ?? '',
        'custom_head' => $global['custom_head_script'] ?? '',
        'custom_body' => $global['custom_body_script'] ?? '',
        'google_ver'  => $global['google_verification'] ?? '',
        'bing_ver'    => $global['bing_verification'] ?? '',
    ];
}

function csrf_token(){if(session_status()===PHP_SESSION_NONE)session_start();if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));return $_SESSION['csrf_token'];}
function csrf_field(){return '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(csrf_token(),ENT_QUOTES,'UTF-8').'">';}
function csrf_verify(){if(session_status()===PHP_SESSION_NONE)session_start();return isset($_POST['csrf_token'],$_SESSION['csrf_token'])&&hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']);}
function render_seo_tags($page_type = 'home', $data = [], $title_override = null) {
    $m        = get_seo_meta($page_type, $data);
    if ($title_override) $m['title'] = $title_override;
    $settings = read_json('settings') ?: [];

    // ── Dynamic canonical URL ─────────────────────────────────────────────
    $proto    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? '';
    $req_uri  = $_SERVER['REQUEST_URI'] ?? '/';
    // Use admin-set base if available, else auto-detect
    $base_url = !empty($m['canonical']) ? rtrim($m['canonical'], '/') : ($proto . '://' . $host);
    // Build clean canonical (strip utm_* and tracking params)
    $parsed   = parse_url($req_uri);
    $path     = $parsed['path'] ?? '/';
    parse_str($parsed['query'] ?? '', $q_params);
    // Keep only meaningful params for canonical
    $keep_params = [];
    foreach (['exam_id', 'subject', 'chapter'] as $kp) {
        if (isset($q_params[$kp])) $keep_params[$kp] = $q_params[$kp];
    }
    $canonical_url = $base_url . $path . (!empty($keep_params) ? '?' . http_build_query($keep_params) : '');

    $site_name  = esc($settings['institute_name'] ?? ($m['title'] ?? 'MCQ EMS'));
    $logo_url   = !empty($settings['institute_logo']) ? $settings['institute_logo'] : '';
    $full_logo  = !empty($logo_url) ? (str_starts_with($logo_url, 'http') ? $logo_url : $base_url . $logo_url) : '';

    // ── Basic meta ────────────────────────────────────────────────────────
    echo '<title>' . esc($m['title']) . '</title>' . PHP_EOL;
    echo '<meta name="description" content="' . esc($m['description']) . '">' . PHP_EOL;
    if (!empty($m['keywords'])) {
        echo '<meta name="keywords" content="' . esc($m['keywords']) . '">' . PHP_EOL;
    }
    echo '<meta name="robots" content="' . esc($m['robots']) . '">' . PHP_EOL;
    if (!empty($m['author'] ?? '')) {
        echo '<meta name="author" content="' . esc($m['author']) . '">' . PHP_EOL;
    }
    echo '<link rel="canonical" href="' . esc($canonical_url) . '">' . PHP_EOL;

    // ── Open Graph ────────────────────────────────────────────────────────
    echo '<meta property="og:type" content="website">' . PHP_EOL;
    echo '<meta property="og:title" content="' . esc($m['title']) . '">' . PHP_EOL;
    echo '<meta property="og:description" content="' . esc($m['description']) . '">' . PHP_EOL;
    echo '<meta property="og:url" content="' . esc($canonical_url) . '">' . PHP_EOL;
    echo '<meta property="og:site_name" content="' . $site_name . '">' . PHP_EOL;
    echo '<meta property="og:locale" content="bn_BD">' . PHP_EOL;
    if (!empty($full_logo)) {
        echo '<meta property="og:image" content="' . esc($full_logo) . '">' . PHP_EOL;
        echo '<meta property="og:image:alt" content="' . $site_name . ' Logo">' . PHP_EOL;
    }

    // ── Twitter Card ──────────────────────────────────────────────────────
    echo '<meta name="twitter:card" content="summary">' . PHP_EOL;
    echo '<meta name="twitter:title" content="' . esc($m['title']) . '">' . PHP_EOL;
    echo '<meta name="twitter:description" content="' . esc($m['description']) . '">' . PHP_EOL;
    if (!empty($full_logo)) {
        echo '<meta name="twitter:image" content="' . esc($full_logo) . '">' . PHP_EOL;
    }

    // ── Schema.org JSON-LD ────────────────────────────────────────────────
    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'WebSite',
        'name'        => $settings['institute_name'] ?? 'MCQ EMS',
        'url'         => $base_url . '/',
        'description' => $m['description'],
        'inLanguage'  => 'bn',
    ];
    if (!empty($full_logo)) {
        $schema['logo'] = $full_logo;
    }
    // Add SearchAction for home page
    if ($page_type === 'home') {
        $schema['potentialAction'] = [
            '@type'       => 'SearchAction',
            'target'      => $base_url . '/?exam_id={exam_id}',
            'query-input' => 'required name=exam_id',
        ];
    }
    echo '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . PHP_EOL;

    // ── Verification tags ─────────────────────────────────────────────────
    if (!empty($m['google_ver'])) {
        echo '<meta name="google-site-verification" content="' . esc($m['google_ver']) . '">' . PHP_EOL;
    }
    if (!empty($m['bing_ver'])) {
        echo '<meta name="msvalidate.01" content="' . esc($m['bing_ver']) . '">' . PHP_EOL;
    }
    if (!empty($m['custom_head'])) {
        echo $m['custom_head'] . PHP_EOL;
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// SEO TRIGGER
// ─────────────────────────────────────────────────────────────────────────────

function trigger_seo_update() {
    // Auto-regenerate sitemap when content changes
    $sitemap_file = BASE_PATH . '/api/generate_sitemap.php';
    if (file_exists($sitemap_file)) {
        try {
            // Only include if function not already defined
            if (!function_exists('generate_sitemap')) {
                include_once $sitemap_file;
            }
            if (function_exists('generate_sitemap')) {
                generate_sitemap();
            }
        } catch (Throwable $e) {
            log_error('trigger_seo_update failed: ' . $e->getMessage());
        }
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// ADMIN SETUP (first-run: create default admin if none exists)
// ─────────────────────────────────────────────────────────────────────────────

function ensure_default_admin() {
    $admins = read_json('admins') ?: [];
    if (empty($admins)) {
        $default = [
            'id'       => generate_id('adm_'),
            'name'     => 'Admin',
            'email'    => 'admin@ems.com',
            'username' => 'admin',
            'password' => password_hash('password', PASSWORD_DEFAULT),
            'mobile'   => '',
            'role'     => 'super_admin',
            'created_at' => date('Y-m-d H:i:s'),
            'last_login' => null,
            'login_activity' => [],
        ];
        write_json('admins', [$default]);
    }
}
ensure_default_admin();
