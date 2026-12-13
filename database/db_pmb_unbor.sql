-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 03:08 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_pmb_unbor`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_histories`
--

CREATE TABLE `academic_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `applicant_id` bigint(20) UNSIGNED NOT NULL,
  `school_name` varchar(200) NOT NULL,
  `school_type` varchar(50) DEFAULT NULL,
  `major` varchar(100) DEFAULT NULL,
  `graduation_year` year(4) DEFAULT NULL,
  `graduation_number` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_histories`
--

INSERT INTO `academic_histories` (`id`, `applicant_id`, `school_name`, `school_type`, `major`, `graduation_year`, `graduation_number`, `created_at`) VALUES
(1, 17, 'SMK Negeri 5 Kota Bekasi', 'SMK', 'Rekayasa Perangkat Lunak', '2024', '0123012301230123', '2026-12-04 00:08:26');

-- --------------------------------------------------------

--
-- Table structure for table `admission_periods`
--

CREATE TABLE `admission_periods` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `period_name` varchar(100) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` enum('Ganjil','Genap') NOT NULL,
  `registration_start` date NOT NULL,
  `registration_end` date NOT NULL,
  `announcement_date` date DEFAULT NULL,
  `status` enum('draft','open','closed') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admission_periods`
--

INSERT INTO `admission_periods` (`id`, `period_name`, `academic_year`, `semester`, `registration_start`, `registration_end`, `announcement_date`, `status`, `created_at`) VALUES
(1, 'Penerimaan Mahasiswa Baru', '2026/2027', 'Ganjil', '2026-12-01', '2027-05-03', '2026-12-05', 'closed', '2026-11-24 22:28:41'),
(5, 'Gelombang 2 PMB 2026/2027', '2026/2027', 'Ganjil', '2026-11-01', '2027-02-28', '2027-03-10', 'open', '2026-12-03 00:51:27');

-- --------------------------------------------------------

--
-- Table structure for table `applicants`
--

CREATE TABLE `applicants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `registration_number` varchar(40) DEFAULT NULL,
  `nik` varchar(20) DEFAULT NULL,
  `national_student_number` varchar(20) DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `birth_place` varchar(100) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` enum('L','P') DEFAULT NULL,
  `religion` varchar(30) DEFAULT NULL,
  `marital_status` varchar(30) DEFAULT NULL,
  `nationality` varchar(50) DEFAULT 'Indonesia',
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `village` varchar(100) DEFAULT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `applicants`
--

INSERT INTO `applicants` (`id`, `user_id`, `registration_number`, `nik`, `national_student_number`, `full_name`, `birth_place`, `birth_date`, `gender`, `religion`, `marital_status`, `nationality`, `phone`, `email`, `province`, `city`, `district`, `village`, `postal_code`, `address`, `photo_path`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, '3175011205040001', NULL, 'Andi Pratama', 'Jakarta', '2004-05-12', 'L', 'Islam', NULL, 'Indonesia', '081234567890', 'andi.pmb@example.com', NULL, NULL, NULL, NULL, NULL, 'Jl. Raya Kalimalang No. 45, Duren Sawit, Jakarta Timur', 'uploads/profil/88140a65408b162bd760138d0e7be249.jpg', '2026-11-22 22:33:09', '2026-12-03 23:13:16'),
(12, 19, NULL, '3175024808040002', NULL, 'Siti Nurhaliza Putri', 'Bekasi', '2004-08-08', 'P', 'Islam', NULL, 'Indonesia', '081298761101', 'siti.nurhaliza@example.com', NULL, NULL, NULL, NULL, NULL, 'Jl. Ahmad Yani No. 12, Bekasi Selatan', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(13, 20, NULL, '3275031503030003', NULL, 'Rizky Ramadhan Saputra', 'Bogor', '2003-03-15', 'L', 'Islam', NULL, 'Indonesia', '081298761102', 'rizky.ramadhan@example.com', NULL, NULL, NULL, NULL, NULL, 'Jl. Pajajaran No. 88, Bogor Tengah', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(14, 21, NULL, '3174046111040004', NULL, 'Nadia Kusuma Wardani', 'Depok', '2004-11-21', 'P', 'Kristen', NULL, 'Indonesia', '081298761103', 'nadia.kusuma@example.com', NULL, NULL, NULL, NULL, NULL, 'Jl. Margonda Raya No. 102, Depok', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(15, 22, NULL, '3175050401020005', NULL, 'Dimas Arya Pratama', 'Jakarta', '2002-01-04', 'L', 'Islam', NULL, 'Indonesia', '081298761104', 'dimas.arya@example.com', NULL, NULL, NULL, NULL, NULL, 'Jl. Pemuda No. 19, Rawamangun, Jakarta Timur', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(16, 23, NULL, '3216065909040006', NULL, 'Aulia Rahmawati', 'Tangerang', '2004-09-19', 'P', 'Islam', NULL, 'Indonesia', '081298761105', 'aulia.rahma@example.com', NULL, NULL, NULL, NULL, NULL, 'Jl. Jenderal Sudirman No. 7, Tangerang', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(17, 24, NULL, '1234123412341234', '1234512345', 'Rafi Akmal Fadhilah', 'Bekasi', '2006-06-16', 'L', 'Islam', 'Belum Menikah', 'Indonesia', '085711205597', 'kamaldhilah166@gmail.com', 'JAWA BARAT', 'KOTA BEKASI', 'Bekasi Utara', 'Kali Abang Tengah', '17125', 'Kp. Lokomotif No. 44 RT. 01/05', 'uploads/profil/d4b5b8ffe4067153d787c6c4f14e152a.jpg', '2026-12-04 00:05:01', '2026-12-12 01:27:44');

-- --------------------------------------------------------

--
-- Table structure for table `applicant_guardians`
--

CREATE TABLE `applicant_guardians` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `applicant_id` bigint(20) UNSIGNED NOT NULL,
  `guardian_type` enum('Ayah','Ibu','Wali') NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `nik` varchar(20) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `education` varchar(50) DEFAULT NULL,
  `income` decimal(15,2) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `applicant_guardians`
--

INSERT INTO `applicant_guardians` (`id`, `applicant_id`, `guardian_type`, `full_name`, `nik`, `phone`, `occupation`, `education`, `income`, `address`, `created_at`) VALUES
(1, 17, 'Ayah', 'Angga Siswanto', '1234123412341234', '0857123123123', 'Karyawan Swasta', 'D3', 10000000.00, 'Samain aja', '2026-12-04 00:08:26'),
(2, 17, 'Ibu', 'Ibu Ibu Komplek', '123412341234', '08123123123', 'Wirausaha', 'S1', 2100000.00, 'samaa coyy', '2026-12-04 00:08:26'),
(3, 17, 'Wali', 'Wali Band', '12341234124', '0857123123', 'ngonser', 'ponpes', 50000000.00, 'Bebas, cek google aja', '2026-12-04 00:08:26');

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `applicant_id` bigint(20) UNSIGNED NOT NULL,
  `admission_period_id` bigint(20) UNSIGNED NOT NULL,
  `registration_path_id` bigint(20) UNSIGNED NOT NULL,
  `registration_number` varchar(40) NOT NULL,
  `application_date` datetime DEFAULT current_timestamp(),
  `status` enum('draft','submitted','under_review','revision','approved','rejected') DEFAULT 'draft',
  `admin_notes` text DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `applicant_id`, `admission_period_id`, `registration_path_id`, `registration_number`, `application_date`, `status`, `admin_notes`, `submitted_at`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'PMB-2026-0001', '2026-12-03 07:51:27', 'approved', 'Seluruh berkas lengkap dan memenuhi syarat kelulusan.', '2026-12-03 07:51:27', '2026-12-03 07:51:27', '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(2, 12, 1, 1, 'PMB-2026-0002', '2026-12-03 07:51:27', 'approved', 'Lulus seleksi administrasi dan akademik.', '2026-12-03 07:51:27', '2026-12-03 07:51:27', '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(3, 13, 5, 2, 'PMB-2026-0003', '2026-12-01 07:51:27', 'under_review', 'Sedang dalam tahap verifikasi transkrip nilai.', '2026-12-01 07:51:27', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(4, 14, 5, 3, 'PMB-2026-0004', '2026-11-29 07:51:28', 'submitted', 'Menunggu pemeriksaan berkas oleh panitia.', '2026-11-29 07:51:28', NULL, '2026-12-03 00:51:28', '2026-12-03 00:51:28'),
(5, 15, 1, 2, 'PMB-2026-0005', '2026-11-23 07:51:28', 'revision', 'Mohon unggah ulang scan ijazah/SKL yang lebih jelas.', '2026-11-23 07:51:28', '2026-11-24 07:51:28', '2026-12-03 00:51:28', '2026-12-03 00:51:28'),
(6, 16, 5, 1, 'PMB-2026-0006', '2026-11-18 07:51:28', 'rejected', 'Persyaratan dokumen jalur tidak terpenuhi.', '2026-11-18 07:51:28', '2026-11-19 07:51:28', '2026-12-03 00:51:28', '2026-12-03 00:51:28'),
(10, 17, 1, 1, 'APP-20261212-0024-66', '2026-12-12 07:41:21', 'revision', 'Isi dulu itu data orangtuanya', '2026-12-12 07:44:54', '2026-12-12 08:03:16', '2026-12-12 00:41:21', '2026-12-12 01:03:16');

-- --------------------------------------------------------

--
-- Table structure for table `application_choices`
--

CREATE TABLE `application_choices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `application_id` bigint(20) UNSIGNED NOT NULL,
  `study_program_id` bigint(20) UNSIGNED NOT NULL,
  `choice_priority` tinyint(3) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `application_choices`
--

INSERT INTO `application_choices` (`id`, `application_id`, `study_program_id`, `choice_priority`, `created_at`) VALUES
(1, 1, 9, 1, '2026-12-03 00:51:28'),
(2, 1, 11, 2, '2026-12-03 00:51:28'),
(3, 2, 6, 1, '2026-12-03 00:51:28'),
(4, 2, 7, 2, '2026-12-03 00:51:28'),
(5, 3, 8, 1, '2026-12-03 00:51:28'),
(6, 4, 14, 1, '2026-12-03 00:51:28'),
(7, 5, 1, 1, '2026-12-03 00:51:28'),
(8, 6, 13, 1, '2026-12-03 00:51:28'),
(9, 10, 9, 1, '2026-12-12 00:41:21');

-- --------------------------------------------------------

--
-- Table structure for table `application_documents`
--

CREATE TABLE `application_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `application_id` bigint(20) UNSIGNED NOT NULL,
  `document_type_id` bigint(20) UNSIGNED NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_extension` varchar(10) DEFAULT NULL,
  `file_size` int(10) UNSIGNED DEFAULT NULL,
  `verification_status` enum('pending','verified','rejected') DEFAULT 'pending',
  `verification_notes` text DEFAULT NULL,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `application_documents`
--

INSERT INTO `application_documents` (`id`, `application_id`, `document_type_id`, `file_name`, `file_path`, `file_extension`, `file_size`, `verification_status`, `verification_notes`, `verified_by`, `verified_at`, `uploaded_at`) VALUES
(1, 1, 1, 'berkas_wajib_01.pdf', 'uploads/documents/sample_berkas_01.pdf', 'pdf', 245120, 'verified', 'Dokumen valid dan terbaca jelas', NULL, '2026-12-03 07:51:28', '2026-12-03 00:51:28'),
(2, 2, 1, 'berkas_wajib_01.pdf', 'uploads/documents/sample_berkas_01.pdf', 'pdf', 245120, 'verified', 'Dokumen valid dan terbaca jelas', NULL, '2026-12-03 07:51:28', '2026-12-03 00:51:28'),
(3, 3, 1, 'berkas_wajib_01.pdf', 'uploads/documents/sample_berkas_01.pdf', 'pdf', 245120, 'verified', 'Dokumen valid dan terbaca jelas', NULL, '2026-12-03 07:51:28', '2026-12-03 00:51:28'),
(4, 4, 1, 'berkas_wajib_01.pdf', 'uploads/documents/sample_berkas_01.pdf', 'pdf', 245120, 'pending', NULL, NULL, NULL, '2026-12-03 00:51:28'),
(5, 5, 1, 'berkas_wajib_01.pdf', 'uploads/documents/sample_berkas_01.pdf', 'pdf', 245120, 'pending', NULL, NULL, NULL, '2026-12-03 00:51:28'),
(6, 6, 1, 'berkas_wajib_01.pdf', 'uploads/documents/sample_berkas_01.pdf', 'pdf', 245120, 'pending', NULL, NULL, NULL, '2026-12-03 00:51:28'),
(7, 10, 4, 'Ideate & Wireframing_ MedTrack Mobile — Rafi Akmal Fadhilah.pdf', 'uploads/documents/doc_10_4_1797036262.pdf', 'pdf', 760651, 'verified', NULL, 2, '2026-12-12 08:10:17', '2026-12-12 00:44:22'),
(8, 10, 3, 'my bini.jpg', 'uploads/documents/doc_10_3_1797036281.jpg', 'jpg', 49705, 'rejected', NULL, 2, '2026-12-12 08:13:53', '2026-12-12 00:44:41'),
(9, 10, 2, 'Scan KTP (2).jpeg', 'uploads/documents/doc_10_2_1797036286.jpeg', 'jpeg', 269285, 'verified', NULL, 2, '2026-12-12 08:10:29', '2026-12-12 00:44:46'),
(10, 10, 1, 'pfp item.png', 'uploads/documents/doc_10_1_1797036292.png', 'png', 15490, 'verified', NULL, 2, '2026-12-12 08:10:26', '2026-12-12 00:44:52');

-- --------------------------------------------------------

--
-- Table structure for table `application_status_history`
--

CREATE TABLE `application_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `application_id` bigint(20) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `document_types`
--

CREATE TABLE `document_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `document_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_required` tinyint(1) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_types`
--

INSERT INTO `document_types` (`id`, `document_name`, `description`, `is_required`, `is_active`) VALUES
(1, 'Pas Foto', 'Pas foto terbaru calon mahasiswa', 1, 1),
(2, 'KTP', 'Kartu Tanda Penduduk', 1, 1),
(3, 'Kartu Keluarga', 'Kartu Keluarga calon mahasiswa', 1, 1),
(4, 'Ijazah', 'Ijazah pendidikan terakhir', 1, 1),
(5, 'Transkrip Nilai', 'Transkrip nilai pendidikan terakhir', 0, 1),
(6, 'Surat Keterangan Lulus', 'SKL jika ijazah belum diterbitkan', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `education_levels`
--

CREATE TABLE `education_levels` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `level_code` varchar(20) NOT NULL,
  `level_name` varchar(100) NOT NULL,
  `degree_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `education_levels`
--

INSERT INTO `education_levels` (`id`, `level_code`, `level_name`, `degree_name`, `is_active`) VALUES
(1, 'D3', 'Diploma III', 'Ahli Madya', 1),
(2, 'S1', 'Sarjana', 'Sarjana', 1),
(3, 'PROF', 'Profesi', 'Profesi', 1),
(4, 'S2', 'Magister', 'Magister', 1),
(5, 'S3', 'Doktor', 'Doktor', 1);

-- --------------------------------------------------------

--
-- Table structure for table `faculties`
--

CREATE TABLE `faculties` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `faculty_name` varchar(150) NOT NULL,
  `faculty_code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculties`
--

INSERT INTO `faculties` (`id`, `faculty_name`, `faculty_code`, `description`, `is_active`, `created_at`) VALUES
(1, 'Fakultas Teknik', 'FT', NULL, 1, '2026-11-20 23:09:09'),
(2, 'Fakultas Pertanian', 'FP', NULL, 1, '2026-11-20 23:09:09'),
(3, 'Fakultas Ekonomi', 'FE', NULL, 1, '2026-11-20 23:09:09'),
(4, 'Fakultas Hukum', 'FH', NULL, 1, '2026-11-20 23:09:09'),
(5, 'Fakultas Ilmu Komputer', 'FIK', NULL, 1, '2026-11-20 23:09:09'),
(6, 'Fakultas Psikologi', 'FPSI', NULL, 1, '2026-11-20 23:09:09'),
(7, 'Fakultas Ilmu Kesehatan', 'FIKES', NULL, 1, '2026-11-20 23:09:09'),
(8, 'Pascasarjana', 'PASCA', NULL, 1, '2026-11-20 23:09:09');

-- --------------------------------------------------------

--
-- Table structure for table `period_programs`
--

CREATE TABLE `period_programs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admission_period_id` bigint(20) UNSIGNED NOT NULL,
  `study_program_id` bigint(20) UNSIGNED NOT NULL,
  `quota` int(10) UNSIGNED DEFAULT NULL,
  `registration_fee` decimal(12,2) DEFAULT 0.00,
  `is_open` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `period_programs`
--

INSERT INTO `period_programs` (`id`, `admission_period_id`, `study_program_id`, `quota`, `registration_fee`, `is_open`) VALUES
(2, 1, 12, NULL, 250000.00, 1),
(3, 1, 14, NULL, 250000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pmb_contents`
--

CREATE TABLE `pmb_contents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `content_type` enum('news','profile','announcement','guide') NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `featured_image` varchar(500) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `audience` enum('public','student','both') NOT NULL DEFAULT 'public',
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pmb_contents`
--

INSERT INTO `pmb_contents` (`id`, `content_type`, `title`, `slug`, `excerpt`, `body`, `featured_image`, `category`, `audience`, `status`, `is_featured`, `published_at`, `created_by`, `created_at`, `updated_at`) VALUES
(3, 'guide', 'Langkah 1 — Registrasi Akun & Pengisian Biodata Calon Mahasiswa', 'langkah-1-registrasi-akun-pengisian-biodata-calon-mahasiswa', 'Pembuatan akun pendaftar online serta melengkapi identitas diri, data orang tua/wali, dan riwayat sekolah asal.', '1. Klik tombol \"Daftar Sekarang\" pada halaman utama portal PMB Universitas Borobudur.\r\n2. Isi nama lengkap sesuai ijazah/KTP, alamat email aktif, nomor WhatsApp, dan buat kata sandi akun.\r\n3. Masuk (Login) ke Dashboard Pendaftar menggunakan email dan kata sandi yang telah didaftarkan.\r\n4. Lengkapi formulir Biodata Diri (NIK, NISN, alamat domisili), data Orang Tua/Wali, serta Riwayat Pendidikan terakhir.\r\n5. Pastikan seluruh data sudah benar sebelum melanjutkan ke tahap pemilihan program studi dan pengunggahan berkas.', NULL, 'Alur Pendaftaran', 'both', 'published', 1, '2026-12-03 00:08:06', 2, '2026-12-02 23:08:06', '2026-12-02 23:08:06'),
(4, 'guide', 'Daftar Dokumen Persyaratan Administrasi Pendaftaran', 'daftar-dokumen-persyaratan-administrasi-pendaftaran', 'Berkas digital (PDF/JPG/PNG) yang wajib diunggah calon mahasiswa pada menu Dokumen di dashboard pendaftar.', 'Calon mahasiswa wajib menyiapkan hasil pindai (scan) atau foto dokumen asli yang jelas dan terbaca:\r\n\r\nDokumen Wajib:\r\n1. Pas Foto terbaru berlatar belakang merah/biru (format JPG/PNG).\r\n2. Kartu Tanda Penduduk (KTP) atau surat keterangan domisili yang masih berlaku.\r\n3. Kartu Keluarga (KK) terbaru.\r\n4. Ijazah pendidikan terakhir (SMA/SMK/MA/Sederajat atau Ijazah D3/S1 untuk jalur Pindahan/RPL/Pascasarjana).\r\n\r\nDokumen Pendukung (Opsional / Sesuai Kondisi):\r\n5. Transkrip Nilai pendidikan terakhir.\r\n6. Surat Keterangan Lulus (SKL) resmi dari sekolah apabila ijazah asli belum diterbitkan.', NULL, 'Syarat Dokumen', 'both', 'published', 1, '2026-12-03 00:18:36', 2, '2026-12-02 23:18:36', '2026-12-02 23:18:36'),
(5, 'announcement', 'Pembukaan Pendaftaran Mahasiswa Baru Tahun Akademik 2026/2027 Semester Ganjil', 'pembukaan-pendaftaran-mahasiswa-baru-tahun-akademik-2026-2027-semester-ganjil', NULL, 'Penerimaan Mahasiswa Baru (PMB) Universitas Borobudur Tahun Akademik 2026/2027 Semester Ganjil resmi dibuka mulai 01 Desember 2026 hingga 03 Mei 2027.\r\n\r\n  Calon mahasiswa dapat memilih jalur pendaftaran Reguler, Pindahan, maupun Rekognisi Pembelajaran Lampau (RPL) untuk jenjang D3, S1, Profesi, S2, dan S3. Segera lengkapi biodata dan unggah dokumen persyaratan melalui portal pendaftaran sebelum batas waktu berakhir.', NULL, 'Jadwal Seleksi', 'both', 'published', 1, '2026-12-03 00:25:49', 2, '2026-12-02 23:25:49', '2026-12-02 23:25:49'),
(6, 'announcement', 'Ketentuan Verifikasi Dokumen Administrasi & Jadwal Pengumuman Seleksi', 'ketentuan-verifikasi-dokumen-administrasi-jadwal-pengumuman-seleksi', NULL, 'Diinformasikan kepada seluruh calon mahasiswa baru yang telah menyelesaikan pengisian formulir pendaftaran agar memastikan seluruh berkas wajib (Pas Foto, KTP, Kartu Keluarga, dan Ijazah/SKL) sudah diunggah dalam format PDF/JPG yang jelas.\r\n\r\n  Hasil seleksi berkas akan diumumkan sesuai jadwal periode pada halaman Informasi PMB serta dapat dipantau secara berkala melalui Dashboard Pendaftar masing-masing.', NULL, 'Daftar Ulang', 'both', 'published', 1, '2026-12-03 00:26:40', 2, '2026-12-02 23:26:40', '2026-12-02 23:26:40');

-- --------------------------------------------------------

--
-- Table structure for table `pmb_mitra`
--

CREATE TABLE `pmb_mitra` (
  `id` int(11) NOT NULL,
  `nama` varchar(180) NOT NULL,
  `domain` varchar(180) NOT NULL,
  `logo_url` varchar(500) DEFAULT NULL,
  `tautan` varchar(500) DEFAULT NULL,
  `urutan` int(11) DEFAULT 0,
  `aktif` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pmb_mitra`
--

INSERT INTO `pmb_mitra` (`id`, `nama`, `domain`, `logo_url`, `tautan`, `urutan`, `aktif`) VALUES
(1, 'BPDP', 'bpdp.or.id', NULL, 'https://www.bpdp.or.id/', 1, 1),
(2, 'ARS University', 'ars.ac.id', NULL, 'https://ars.ac.id/', 2, 1),
(3, 'President University', 'president.ac.id', NULL, 'https://president.ac.id/', 3, 1),
(4, 'MILA University', 'mila.edu.my', NULL, 'https://mila.edu.my/', 4, 1),
(5, 'Kepolisian Negara Republik Indonesia (Polri)', 'polri.go.id', NULL, 'https://polri.go.id/', 5, 1),
(6, 'Polres Metro Jakarta Timur', 'metro.polri.go.id', NULL, 'https://tribratanews.metro.polri.go.id/', 6, 1),
(7, 'Kementerian Pendidikan Tinggi, Sains, dan Teknologi', 'kemdiktisaintek.go.id', NULL, 'https://kemdiktisaintek.go.id/', 7, 1),
(8, 'Kementerian Pendidikan Tinggi, Ilmu Pengetahuan, dan Budaya Timor Leste', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/landmark.svg', NULL, 8, 1),
(9, 'Fakultas Hukum Universitas Airlangga', 'fh.unair.ac.id', NULL, 'https://fh.unair.ac.id/', 9, 1),
(10, 'Universiti Teknologi MARA (UiTM) - Melaka', 'uitm.edu.my', NULL, 'https://www.uitm.edu.my/', 10, 1),
(11, 'Perdana University', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/graduation-cap.svg', NULL, 11, 1),
(12, 'Rajamangala University of Technology Krungthep (RMUTK)', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/graduation-cap.svg', NULL, 12, 1),
(13, 'Guangzhou Health Science College', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/hospital.svg', NULL, 13, 1),
(14, 'Zhejiang Industry Polytechnic College', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/graduation-cap.svg', NULL, 14, 1),
(15, 'Indonesia-China Technology Institute (ICTI)', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/microchip.svg', NULL, 15, 1),
(16, 'Shandong Polytechnic', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/graduation-cap.svg', NULL, 16, 1),
(17, 'Shanghai Urban Construction Vocational College', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/building.svg', NULL, 17, 1),
(18, 'Angel International Limited', 'angelgroup.com', NULL, 'https://www.angelgroup.com/', 18, 1),
(19, 'PT Inter Agro Indonesia', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/leaf.svg', NULL, 19, 1),
(20, 'AMAN JAYA', '', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/svgs/solid/handshake.svg', NULL, 20, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pmb_sliders`
--

CREATE TABLE `pmb_sliders` (
  `id` int(11) NOT NULL,
  `judul` varchar(180) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `gambar` varchar(500) NOT NULL,
  `tombol_teks` varchar(80) DEFAULT 'Daftar Sekarang',
  `tombol_link` varchar(255) DEFAULT 'register.php',
  `urutan` int(11) DEFAULT 0,
  `aktif` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pmb_sliders`
--

INSERT INTO `pmb_sliders` (`id`, `judul`, `deskripsi`, `gambar`, `tombol_teks`, `tombol_link`, `urutan`, `aktif`, `created_at`) VALUES
(1, 'Wujudkan Masa Depan Gemilang Bersama Kami', 'Bergabunglah dengan Universitas Borobudur dan kembangkan potensi dirimu melalui pendidikan berkualitas.', 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=1600&q=85', 'Daftar Sekarang', 'register.php', 1, 1, '2026-11-21 00:22:21'),
(2, 'Temukan Potensi dan Prestasimu', 'Pilih program studi yang sesuai dengan minat dan cita-citamu. Mulai perjalanan akademikmu bersama kami.', 'https://images.unsplash.com/photo-1523580846011-d3a5bc25702b?auto=format&fit=crop&w=1600&q=85', 'Lihat Program Studi', 'public/program-studi.php', 2, 1, '2026-11-21 00:22:21'),
(3, 'Saatnya Menjadi Bagian dari UNBOR', 'Persiapkan dirimu menjadi lulusan yang unggul, berintegritas, dan siap menghadapi tantangan masa depan.', 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1600&q=85', 'Mulai Pendaftaran', 'register.php', 3, 1, '2026-11-21 00:22:21');

-- --------------------------------------------------------

--
-- Table structure for table `registration_paths`
--

CREATE TABLE `registration_paths` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `path_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `registration_paths`
--

INSERT INTO `registration_paths` (`id`, `path_name`, `description`, `is_active`, `created_at`) VALUES
(1, 'Reguler', 'Jalur pendaftaran reguler', 1, '2026-11-20 23:09:33'),
(2, 'Pindahan', 'Jalur mahasiswa pindahan', 1, '2026-11-20 23:09:33'),
(3, 'RPL', 'Rekognisi Pembelajaran Lampau', 1, '2026-11-20 23:09:33');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `description`, `created_at`) VALUES
(1, 'admin', 'Administrator PMB', '2026-11-20 23:08:08'),
(2, 'applicant', 'Calon mahasiswa baru', '2026-11-20 23:08:08');

-- --------------------------------------------------------

--
-- Table structure for table `study_programs`
--

CREATE TABLE `study_programs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `faculty_id` bigint(20) UNSIGNED NOT NULL,
  `education_level_id` bigint(20) UNSIGNED NOT NULL,
  `program_code` varchar(20) DEFAULT NULL,
  `program_name` varchar(150) NOT NULL,
  `accreditation` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_programs`
--

INSERT INTO `study_programs` (`id`, `faculty_id`, `education_level_id`, `program_code`, `program_name`, `accreditation`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 2, NULL, 'Teknik Sipil', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(2, 1, 2, NULL, 'Arsitektur', 'Baik Sekali', NULL, 1, '2026-11-20 23:09:23', '2026-11-22 06:21:39'),
(3, 1, 2, NULL, 'Teknik Industri', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(4, 2, 2, NULL, 'Agribisnis', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(5, 2, 2, NULL, 'Agroteknologi', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(6, 3, 2, NULL, 'Manajemen', 'Unggul', NULL, 1, '2026-11-20 23:09:23', '2026-11-22 06:21:39'),
(7, 3, 2, NULL, 'Akuntansi', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(8, 4, 2, NULL, 'Ilmu Hukum', 'Unggul', NULL, 1, '2026-11-20 23:09:23', '2026-11-22 06:21:39'),
(9, 5, 2, NULL, 'Teknik Informatika', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(10, 5, 2, NULL, 'Sistem Komputer', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(11, 5, 2, NULL, 'Sistem Informasi', 'Baik', NULL, 1, '2026-11-20 23:09:23', '2026-11-22 06:21:39'),
(12, 5, 1, NULL, 'Manajemen Informatika', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(13, 6, 2, NULL, 'Psikologi', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(14, 7, 2, NULL, 'Ilmu Keperawatan', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(15, 7, 3, NULL, 'Profesi Ners', NULL, NULL, 1, '2026-11-20 23:09:23', '2026-11-20 23:09:23'),
(16, 8, 4, NULL, 'Manajemen', 'Unggul', NULL, 1, '2026-11-20 23:09:23', '2026-11-22 06:21:39'),
(17, 8, 4, NULL, 'Ilmu Hukum', 'Unggul', NULL, 1, '2026-11-20 23:09:23', '2026-11-22 06:21:39'),
(18, 8, 5, NULL, 'Ilmu Ekonomi', 'Baik Sekali', NULL, 1, '2026-11-20 23:09:23', '2026-11-22 06:21:39'),
(19, 8, 5, NULL, 'Ilmu Hukum', 'Unggul', NULL, 1, '2026-11-20 23:09:23', '2026-11-22 06:21:39');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `email_verified_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role_id`, `full_name`, `email`, `phone`, `password_hash`, `is_active`, `email_verified_at`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'Andi Pratama', 'andi.pmb@example.com', '081234567890', '$2y$10$xK6mubeXqc0sU6d/BJtLiOO6o5UDecujjnS6zcQR3ozKjz0lCXXxK', 1, NULL, '2026-12-04 05:58:59', '2026-11-22 22:33:09', '2026-12-03 22:58:59'),
(2, 1, 'Admin PMB Universitas Borobudur', 'admin@unbor.ac.id', NULL, '$2y$10$8lTJGx5puXg6B30axm/wOeArVN5Fi6K2clA2HoZzL6rX8I4RPp7bi', 1, '2026-11-23 19:25:36', '2026-12-12 08:00:27', '2026-11-23 12:25:36', '2026-12-12 01:00:27'),
(3, 1, 'Indry Selan', 'indry123@gmail.com', '0857123123', '$2y$10$WLlP7iPzSfd6GSIqLGqZD.k0M2tasZiPJyzV5jgNxNZ59G1TyW9K6', 1, '2026-12-03 07:04:49', NULL, '2026-12-03 00:04:49', '2026-12-03 00:04:49'),
(19, 2, 'Siti Nurhaliza Putri', 'siti.nurhaliza@example.com', '081298761101', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2026-12-03 07:51:27', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(20, 2, 'Rizky Ramadhan Saputra', 'rizky.ramadhan@example.com', '081298761102', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2026-12-03 07:51:27', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(21, 2, 'Nadia Kusuma Wardani', 'nadia.kusuma@example.com', '081298761103', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2026-12-03 07:51:27', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(22, 2, 'Dimas Arya Pratama', 'dimas.arya@example.com', '081298761104', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2026-12-03 07:51:27', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(23, 2, 'Aulia Rahmawati', 'aulia.rahma@example.com', '081298761105', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2026-12-03 07:51:27', NULL, '2026-12-03 00:51:27', '2026-12-03 00:51:27'),
(24, 2, 'Rafi Akmal Fadhilah', 'kamaldhilah166@gmail.com', '085711205597', '$2y$10$yXYEBTQkG3f6q3L5jc2HHOFtbO..ZlmYjseQPA73KJsohwrkl0JmG', 1, NULL, '2026-12-12 08:16:37', '2026-12-04 00:05:01', '2026-12-12 01:27:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_histories`
--
ALTER TABLE `academic_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `applicant_id` (`applicant_id`);

--
-- Indexes for table `admission_periods`
--
ALTER TABLE `admission_periods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `applicants`
--
ALTER TABLE `applicants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `registration_number` (`registration_number`),
  ADD UNIQUE KEY `nik` (`nik`);

--
-- Indexes for table `applicant_guardians`
--
ALTER TABLE `applicant_guardians`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `applicant_id` (`applicant_id`,`guardian_type`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `registration_number` (`registration_number`),
  ADD UNIQUE KEY `applicant_id` (`applicant_id`,`admission_period_id`),
  ADD KEY `admission_period_id` (`admission_period_id`),
  ADD KEY `registration_path_id` (`registration_path_id`);

--
-- Indexes for table `application_choices`
--
ALTER TABLE `application_choices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `application_id` (`application_id`,`choice_priority`),
  ADD UNIQUE KEY `application_id_2` (`application_id`,`study_program_id`),
  ADD KEY `study_program_id` (`study_program_id`);

--
-- Indexes for table `application_documents`
--
ALTER TABLE `application_documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `application_id` (`application_id`,`document_type_id`),
  ADD KEY `document_type_id` (`document_type_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `application_status_history`
--
ALTER TABLE `application_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `document_types`
--
ALTER TABLE `document_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `education_levels`
--
ALTER TABLE `education_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `level_code` (`level_code`);

--
-- Indexes for table `faculties`
--
ALTER TABLE `faculties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `faculty_name` (`faculty_name`),
  ADD UNIQUE KEY `faculty_code` (`faculty_code`);

--
-- Indexes for table `period_programs`
--
ALTER TABLE `period_programs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admission_period_id` (`admission_period_id`,`study_program_id`),
  ADD KEY `study_program_id` (`study_program_id`);

--
-- Indexes for table `pmb_contents`
--
ALTER TABLE `pmb_contents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_pmb_contents_slug` (`slug`),
  ADD KEY `idx_content_type` (`content_type`),
  ADD KEY `idx_content_audience` (`audience`),
  ADD KEY `idx_content_status` (`status`),
  ADD KEY `idx_content_published` (`published_at`);

--
-- Indexes for table `pmb_mitra`
--
ALTER TABLE `pmb_mitra`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pmb_sliders`
--
ALTER TABLE `pmb_sliders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `registration_paths`
--
ALTER TABLE `registration_paths`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `study_programs`
--
ALTER TABLE `study_programs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `program_code` (`program_code`),
  ADD KEY `fk_program_faculty` (`faculty_id`),
  ADD KEY `fk_program_level` (`education_level_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_roles` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_histories`
--
ALTER TABLE `academic_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admission_periods`
--
ALTER TABLE `admission_periods`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `applicants`
--
ALTER TABLE `applicants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `applicant_guardians`
--
ALTER TABLE `applicant_guardians`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `application_choices`
--
ALTER TABLE `application_choices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `application_documents`
--
ALTER TABLE `application_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `application_status_history`
--
ALTER TABLE `application_status_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `document_types`
--
ALTER TABLE `document_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `education_levels`
--
ALTER TABLE `education_levels`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `faculties`
--
ALTER TABLE `faculties`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `period_programs`
--
ALTER TABLE `period_programs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pmb_contents`
--
ALTER TABLE `pmb_contents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pmb_mitra`
--
ALTER TABLE `pmb_mitra`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `pmb_sliders`
--
ALTER TABLE `pmb_sliders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `registration_paths`
--
ALTER TABLE `registration_paths`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `study_programs`
--
ALTER TABLE `study_programs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_histories`
--
ALTER TABLE `academic_histories`
  ADD CONSTRAINT `academic_histories_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `applicants`
--
ALTER TABLE `applicants`
  ADD CONSTRAINT `applicants_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `applicant_guardians`
--
ALTER TABLE `applicant_guardians`
  ADD CONSTRAINT `applicant_guardians_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`),
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`admission_period_id`) REFERENCES `admission_periods` (`id`),
  ADD CONSTRAINT `applications_ibfk_3` FOREIGN KEY (`registration_path_id`) REFERENCES `registration_paths` (`id`);

--
-- Constraints for table `application_choices`
--
ALTER TABLE `application_choices`
  ADD CONSTRAINT `application_choices_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `application_choices_ibfk_2` FOREIGN KEY (`study_program_id`) REFERENCES `study_programs` (`id`);

--
-- Constraints for table `application_documents`
--
ALTER TABLE `application_documents`
  ADD CONSTRAINT `application_documents_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `application_documents_ibfk_2` FOREIGN KEY (`document_type_id`) REFERENCES `document_types` (`id`),
  ADD CONSTRAINT `application_documents_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `application_status_history`
--
ALTER TABLE `application_status_history`
  ADD CONSTRAINT `application_status_history_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `application_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `period_programs`
--
ALTER TABLE `period_programs`
  ADD CONSTRAINT `period_programs_ibfk_1` FOREIGN KEY (`admission_period_id`) REFERENCES `admission_periods` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `period_programs_ibfk_2` FOREIGN KEY (`study_program_id`) REFERENCES `study_programs` (`id`);

--
-- Constraints for table `study_programs`
--
ALTER TABLE `study_programs`
  ADD CONSTRAINT `fk_program_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_program_level` FOREIGN KEY (`education_level_id`) REFERENCES `education_levels` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_roles` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
