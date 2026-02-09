INSERT INTO `global_settings` (`id`, `institute_name`, `institution_code`, `reg_prefix`, `institute_email`, `address`, `mobileno`, `currency`, `currency_symbol`, `currency_formats`, `symbol_position`, `sms_service_provider`, `session_id`, `translation`, `footer_text`, `animations`, `timezone`, `date_format`, `facebook_url`, `twitter_url`, `linkedin_url`, `youtube_url`, `instagram_url`, `google_plus_url`, `cron_secret_key`, `preloader_backend`, `footer_branch_switcher`, `cms_default_branch`, `cache_store`, `image_extension`, `image_size`, `file_extension`, `pid`, `file_size`, `created_at`, `updated_at`) VALUES
(1, 'GenEduServe', 'RSM-', 'on', 'genskytech@gmail.com', 'Ecotech III, Greater Noida, U.P-201306', '+91-7739136208', 'INR', '₹', 2, 1, 'disabled', 4, 'english', '© 2025 Gen SkyTech School Management - Developed by Gen SkyTech', 'fadeInUp', 'Asia/Kolkata', 'd.M.Y', '', '', '', '', '', '', '6cd2b318c65a375852af9e518e735f21', 1, 1, 0, 0, 'jpeg, jpg, bmp, png', 2048, 'txt, pdf, doc, xls, docx, xlsx, jpg, jpeg, png, gif, bmp, zip, mp4, 7z, wmv, rar', 'MDkyMDAxOWItNWZkNi00NWU5LThjODEtNThmNDBlOGRhMWJm', 2048, '2025-06-16 18:13:46', '0000-00-00 00:00:00');

INSERT INTO `roles` (`id`, `name`, `prefix`, `is_system`) VALUES
(1, 'Super Admin', 'superadmin', '1'),
(2, 'Admin', 'admin', '1'),
(3, 'Teacher', 'teacher', '1'),
(4, 'Accountant', 'accountant', '1'),
(5, 'Librarian', 'librarian', '1'),
(6, 'Parent', 'parent', '1'),
(7, 'Student', 'student', '1'),
(8, 'Receptionist', 'receptionist', '1'),
(9, 'ID Card', 'idcard', '0');

INSERT INTO `staff` (`id`, `staff_id`, `name`, `department`, `qualification`, `experience_details`, `total_experience`, `designation`, `joining_date`, `birthday`, `sex`, `religion`, `blood_group`, `present_address`, `permanent_address`, `mobileno`, `email`, `salary_template_id`, `branch_id`, `photo`, `facebook_url`, `linkedin_url`, `youtube_url`, `twitter_url`, `created_at`, `updated_at`) VALUES
(1, '1043475', 'Rishu Rai', 0, '', NULL, NULL, 0, '2025-06-16', '', '', '', '', '', '', '', 'superadmin@gmail.com', 0, NULL, NULL, NULL, NULL, NULL, '2025-06-16 18:13:48', NULL);

INSERT INTO `login_credential` (`id`, `user_id`, `username`, `password`, `role`, `active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 1, 'superadmin@gmail.com', '$2y$12$1KGZsRTJQjlkk3oKqCUDteS4zd8qFfk.jsfbEUgCiIt6j03DTvfkO', 1, 1, '2026-01-22 03:03:30', '2025-06-16 18:13:48', NULL);
