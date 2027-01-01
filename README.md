# Redoan ICT Online Exam Portal - PHP MCQ and CQ Exam Management System

A lightweight PHP online exam system for HSC and college students: MCQ exams, creative questions (CQ), subject and chapter management, instant results, analytics, notices, SEO settings, and PDF question papers, results, and marksheets. Data is stored in JSON files, so it runs on shared hosting without MySQL.

## Features
- Student exam entry with live exam list, timer, negative marking, instant or delayed results
- Admin panel: MCQ bank, CQ bank, subjects/chapters, exams, results, analytics, notices, SEO, settings
- Smart bulk question import, duplicate check, export center (PDF/HTML/JSON), backup and restore
- Subject-wise exam filtering, server-side question search, duplicate-submission guard

## Install
1. Upload the files to your PHP hosting (PHP 7.3+; tested on PHP 8.4).
2. Copy `includes/config.example.php` to `includes/config.php`.
3. Make `storage/` writable by PHP.
4. Open `/admin/login.php`. First run creates a default admin (`admin@ems.com`); change the default password immediately after first login.

## Notes
- No student data, real passwords, or tokens are included in this package.
- Developer portfolio: https://redoanahammedweb.blogspot.com/

## License
MIT - see LICENSE.
