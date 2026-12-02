-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 07:28 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET FOREIGN_KEY_CHECKS = 0;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

START TRANSACTION;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */
;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */
;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */
;
/*!40101 SET NAMES utf8mb4 */
;

--
-- Database: `jelajah_tiket`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

DROP TABLE IF EXISTS `cart_items`;

CREATE TABLE `cart_items` (
    `id_keranjang` int(11) NOT NULL,
    `id_user` int(11) NOT NULL,
    `id_paket` int(11) NOT NULL,
    `tgl_kunjungan` date NOT NULL,
    `jumlah_tiket` int(11) NOT NULL DEFAULT 1,
    `jumlah_orang` int(11) NOT NULL DEFAULT 0,
    `tgl_ditambahkan` datetime DEFAULT current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `cart_items`
--

INSERT INTO
    `cart_items` (
        `id_keranjang`,
        `id_user`,
        `id_paket`,
        `tgl_kunjungan`,
        `jumlah_tiket`,
        `jumlah_orang`,
        `tgl_ditambahkan`
    )
VALUES (
        1,
        3,
        13,
        '2026-11-29',
        1,
        0,
        '2026-11-28 21:19:26'
    );

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;

CREATE TABLE `categories` (
    `id_kategori` int(11) NOT NULL,
    `nama_kategori` varchar(50) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO
    `categories` (
        `id_kategori`,
        `nama_kategori`
    )
VALUES (1, 'Curug'),
    (2, 'Camping'),
    (3, 'Hiking');

-- --------------------------------------------------------

--
-- Table structure for table `daily_quota`
--

DROP TABLE IF EXISTS `daily_quota`;

CREATE TABLE `daily_quota` (
    `id_kuota` int(11) NOT NULL,
    `id_venue` int(11) NOT NULL,
    `tanggal` date NOT NULL,
    `kuota_maks` int(11) NOT NULL,
    `kuota_terpakai` int(11) NOT NULL DEFAULT 0
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `daily_quota`
--

INSERT INTO
    `daily_quota` (
        `id_kuota`,
        `id_venue`,
        `tanggal`,
        `kuota_maks`,
        `kuota_terpakai`
    )
VALUES (29, 7, '2026-12-01', 100, 0),
    (30, 7, '2026-12-02', 100, 0),
    (31, 7, '2026-12-03', 100, 0),
    (32, 7, '2026-12-04', 100, 0),
    (33, 7, '2026-12-05', 100, 0),
    (34, 7, '2026-12-06', 100, 0),
    (35, 7, '2026-12-07', 100, 0),
    (36, 7, '2026-12-08', 100, 0),
    (37, 7, '2026-12-09', 100, 0),
    (38, 7, '2026-12-10', 100, 0),
    (39, 7, '2026-12-11', 100, 0),
    (40, 7, '2026-12-12', 100, 0),
    (41, 7, '2026-12-13', 100, 0),
    (42, 7, '2026-12-14', 100, 0),
    (43, 7, '2026-12-15', 100, 0),
    (44, 7, '2026-12-16', 100, 0),
    (45, 7, '2026-12-17', 100, 0),
    (46, 7, '2026-12-18', 100, 0),
    (47, 7, '2026-12-19', 100, 0),
    (48, 7, '2026-12-20', 100, 0),
    (49, 7, '2026-12-21', 100, 0),
    (50, 7, '2026-12-22', 100, 0),
    (51, 7, '2026-12-23', 100, 0),
    (52, 7, '2026-12-24', 100, 0),
    (53, 7, '2026-12-25', 100, 0),
    (54, 7, '2026-12-26', 100, 0),
    (55, 7, '2026-12-27', 100, 0),
    (56, 7, '2026-12-28', 100, 0),
    (57, 7, '2026-12-29', 100, 0),
    (58, 7, '2026-12-30', 100, 0),
    (59, 5, '2026-12-01', 100, 0),
    (60, 5, '2026-12-02', 100, 0),
    (61, 5, '2026-12-03', 100, 0),
    (62, 5, '2026-12-04', 100, 0),
    (63, 5, '2026-12-05', 100, 0),
    (64, 5, '2026-12-06', 100, 0),
    (65, 5, '2026-12-07', 100, 0),
    (66, 5, '2026-12-08', 100, 0),
    (67, 5, '2026-12-09', 100, 0),
    (68, 5, '2026-12-10', 100, 0),
    (69, 5, '2026-12-11', 100, 0),
    (70, 5, '2026-12-12', 100, 0),
    (71, 5, '2026-12-13', 100, 0),
    (72, 5, '2026-12-14', 100, 0),
    (73, 5, '2026-12-15', 100, 0),
    (74, 5, '2026-12-16', 100, 0),
    (75, 5, '2026-12-17', 100, 0),
    (76, 5, '2026-12-18', 100, 0),
    (77, 5, '2026-12-19', 100, 0),
    (78, 5, '2026-12-20', 100, 0),
    (79, 5, '2026-12-21', 100, 0),
    (80, 5, '2026-12-22', 100, 0),
    (81, 5, '2026-12-23', 100, 0),
    (82, 5, '2026-12-24', 100, 0),
    (83, 5, '2026-12-25', 100, 0),
    (84, 5, '2026-12-26', 100, 0),
    (85, 5, '2026-12-27', 100, 0),
    (86, 5, '2026-12-28', 100, 0),
    (87, 5, '2026-12-29', 100, 0),
    (88, 5, '2026-12-30', 100, 0),
    (89, 1, '2026-12-01', 100, 0),
    (90, 1, '2026-12-02', 100, 0),
    (91, 1, '2026-12-03', 100, 0),
    (92, 1, '2026-12-04', 100, 0),
    (93, 1, '2026-12-05', 100, 0),
    (94, 1, '2026-12-06', 100, 0),
    (95, 1, '2026-12-07', 100, 0),
    (96, 1, '2026-12-08', 100, 0),
    (97, 1, '2026-12-09', 100, 0),
    (98, 1, '2026-12-10', 100, 0),
    (99, 1, '2026-12-11', 100, 0),
    (100, 1, '2026-12-12', 100, 0),
    (101, 1, '2026-12-13', 100, 0),
    (102, 1, '2026-12-14', 100, 0),
    (103, 1, '2026-12-15', 100, 0),
    (104, 1, '2026-12-16', 100, 0),
    (105, 1, '2026-12-17', 100, 0),
    (106, 1, '2026-12-18', 100, 0),
    (107, 1, '2026-12-19', 100, 0),
    (108, 1, '2026-12-20', 100, 0),
    (109, 1, '2026-12-21', 100, 0),
    (110, 1, '2026-12-22', 100, 0),
    (111, 1, '2026-12-23', 100, 0),
    (112, 1, '2026-12-24', 100, 0),
    (113, 1, '2026-12-25', 100, 0),
    (114, 1, '2026-12-26', 100, 0),
    (115, 1, '2026-12-27', 100, 0),
    (116, 1, '2026-12-28', 100, 0),
    (117, 1, '2026-12-29', 100, 0),
    (118, 1, '2026-12-30', 100, 0),
    (119, 6, '2026-12-01', 100, 0),
    (120, 6, '2026-12-02', 100, 0),
    (121, 6, '2026-12-03', 100, 0),
    (122, 6, '2026-12-04', 100, 0),
    (123, 6, '2026-12-05', 100, 0),
    (124, 6, '2026-12-06', 100, 0),
    (125, 6, '2026-12-07', 100, 0),
    (126, 6, '2026-12-08', 100, 0),
    (127, 6, '2026-12-09', 100, 0),
    (128, 6, '2026-12-10', 100, 0),
    (129, 6, '2026-12-11', 100, 0),
    (130, 6, '2026-12-12', 100, 0),
    (131, 6, '2026-12-13', 100, 0),
    (132, 6, '2026-12-14', 100, 0),
    (133, 6, '2026-12-15', 100, 0),
    (134, 6, '2026-12-16', 100, 0),
    (135, 6, '2026-12-17', 100, 0),
    (136, 6, '2026-12-18', 100, 0),
    (137, 6, '2026-12-19', 100, 0),
    (138, 6, '2026-12-20', 100, 0),
    (139, 6, '2026-12-21', 100, 0),
    (140, 6, '2026-12-22', 100, 0),
    (141, 6, '2026-12-23', 100, 0),
    (142, 6, '2026-12-24', 100, 0),
    (143, 6, '2026-12-25', 100, 0),
    (144, 6, '2026-12-26', 100, 0),
    (145, 6, '2026-12-27', 100, 0),
    (146, 6, '2026-12-28', 100, 0),
    (147, 6, '2026-12-29', 100, 0),
    (148, 6, '2026-12-30', 100, 0),
    (149, 3, '2026-12-01', 100, 0),
    (150, 3, '2026-12-02', 100, 0),
    (151, 3, '2026-12-03', 100, 0),
    (152, 3, '2026-12-04', 100, 0),
    (153, 3, '2026-12-05', 100, 0),
    (154, 3, '2026-12-06', 100, 0),
    (155, 3, '2026-12-07', 100, 0),
    (156, 3, '2026-12-08', 100, 0),
    (157, 3, '2026-12-09', 100, 0),
    (158, 3, '2026-12-10', 100, 0),
    (159, 3, '2026-12-11', 100, 0),
    (160, 3, '2026-12-12', 100, 0),
    (161, 3, '2026-12-13', 100, 0),
    (162, 3, '2026-12-14', 100, 0),
    (163, 3, '2026-12-15', 100, 0),
    (164, 3, '2026-12-16', 100, 0),
    (165, 3, '2026-12-17', 100, 0),
    (166, 3, '2026-12-18', 100, 0),
    (167, 3, '2026-12-19', 100, 0),
    (168, 3, '2026-12-20', 100, 0),
    (169, 3, '2026-12-21', 100, 0),
    (170, 3, '2026-12-22', 100, 0),
    (171, 3, '2026-12-23', 100, 0),
    (172, 3, '2026-12-24', 100, 0),
    (173, 3, '2026-12-25', 100, 0),
    (174, 3, '2026-12-26', 100, 0),
    (175, 3, '2026-12-27', 100, 0),
    (176, 3, '2026-12-28', 100, 0),
    (177, 3, '2026-12-29', 100, 0),
    (178, 3, '2026-12-30', 100, 0),
    (179, 10, '2026-12-01', 100, 0),
    (180, 10, '2026-12-02', 100, 0),
    (181, 10, '2026-12-03', 100, 0),
    (182, 10, '2026-12-04', 100, 0),
    (183, 10, '2026-12-05', 100, 0),
    (184, 10, '2026-12-06', 100, 0),
    (185, 10, '2026-12-07', 100, 0),
    (186, 10, '2026-12-08', 100, 0),
    (187, 10, '2026-12-09', 100, 0),
    (188, 10, '2026-12-10', 100, 0),
    (189, 10, '2026-12-11', 100, 0),
    (190, 10, '2026-12-12', 100, 0),
    (191, 10, '2026-12-13', 100, 0),
    (192, 10, '2026-12-14', 100, 0),
    (193, 10, '2026-12-15', 100, 0),
    (194, 10, '2026-12-16', 100, 0),
    (195, 10, '2026-12-17', 100, 0),
    (196, 10, '2026-12-18', 100, 0),
    (197, 10, '2026-12-19', 100, 0),
    (198, 10, '2026-12-20', 100, 0),
    (199, 10, '2026-12-21', 100, 0),
    (200, 10, '2026-12-22', 100, 0),
    (201, 10, '2026-12-23', 100, 0),
    (202, 10, '2026-12-24', 100, 0),
    (203, 10, '2026-12-25', 100, 0),
    (204, 10, '2026-12-26', 100, 0),
    (205, 10, '2026-12-27', 100, 0),
    (206, 10, '2026-12-28', 100, 0),
    (207, 10, '2026-12-29', 100, 0),
    (208, 10, '2026-12-30', 100, 0),
    (209, 4, '2026-12-01', 100, 0),
    (210, 4, '2026-12-02', 100, 0),
    (211, 4, '2026-12-03', 100, 0),
    (212, 4, '2026-12-04', 100, 0),
    (213, 4, '2026-12-05', 100, 0),
    (214, 4, '2026-12-06', 100, 0),
    (215, 4, '2026-12-07', 100, 0),
    (216, 4, '2026-12-08', 100, 0),
    (217, 4, '2026-12-09', 100, 0),
    (218, 4, '2026-12-10', 100, 0),
    (219, 4, '2026-12-11', 100, 0),
    (220, 4, '2026-12-12', 100, 0),
    (221, 4, '2026-12-13', 100, 0),
    (222, 4, '2026-12-14', 100, 0),
    (223, 4, '2026-12-15', 100, 0),
    (224, 4, '2026-12-16', 100, 0),
    (225, 4, '2026-12-17', 100, 0),
    (226, 4, '2026-12-18', 100, 0),
    (227, 4, '2026-12-19', 100, 0),
    (228, 4, '2026-12-20', 100, 0),
    (229, 4, '2026-12-21', 100, 0),
    (230, 4, '2026-12-22', 100, 0),
    (231, 4, '2026-12-23', 100, 0),
    (232, 4, '2026-12-24', 100, 0),
    (233, 4, '2026-12-25', 100, 0),
    (234, 4, '2026-12-26', 100, 0),
    (235, 4, '2026-12-27', 100, 0),
    (236, 4, '2026-12-28', 100, 0),
    (237, 4, '2026-12-29', 100, 0),
    (238, 4, '2026-12-30', 100, 0);

-- --------------------------------------------------------

--
-- Table structure for table `high_season`
--

DROP TABLE IF EXISTS `high_season`;

CREATE TABLE `high_season` (
    `id_high_season` int(11) NOT NULL,
    `tgl_mulai` date NOT NULL,
    `tgl_selesai` date NOT NULL,
    `keterangan` varchar(100) DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

DROP TABLE IF EXISTS `tickets`;

CREATE TABLE `tickets` (
    `id_paket` int(11) NOT NULL,
    `id_venue` int(11) NOT NULL,
    `nama_paket` varchar(100) NOT NULL,
    `tipe_hari` enum(
        'weekday',
        'weekend',
        'highseason'
    ) NOT NULL,
    `harga` decimal(10, 2) NOT NULL,
    `kapasitas_standar` int(11) DEFAULT NULL,
    `kapasitas_maks` int(11) DEFAULT NULL,
    `biaya_tamu_tambahan` decimal(10, 2) NOT NULL DEFAULT 0.00,
    `keterangan` varchar(255) DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO
    `tickets` (
        `id_paket`,
        `id_venue`,
        `nama_paket`,
        `tipe_hari`,
        `harga`,
        `kapasitas_standar`,
        `kapasitas_maks`,
        `biaya_tamu_tambahan`,
        `keterangan`
    )
VALUES (
        1,
        1,
        'Tiket Masuk',
        'weekday',
        20000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        2,
        1,
        'Tiket Masuk',
        'weekend',
        25000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        3,
        2,
        'Paket Camping',
        'weekday',
        200000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        4,
        2,
        'Paket Camping',
        'weekend',
        250000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        5,
        3,
        'Tiket Pendakian',
        'weekday',
        30000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        6,
        3,
        'Tiket Pendakian',
        'weekend',
        35000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        7,
        4,
        'Paket Camping',
        'weekday',
        300000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        8,
        4,
        'Paket Camping',
        'weekend',
        350000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        9,
        5,
        'Tiket Masuk',
        'weekday',
        20000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        10,
        5,
        'Tiket Masuk',
        'weekend',
        25000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        11,
        6,
        'Tiket Pendakian',
        'weekday',
        40000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        12,
        6,
        'Tiket Pendakian',
        'weekend',
        45000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        13,
        7,
        'Tiket Masuk',
        'weekday',
        25000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        14,
        7,
        'Tiket Masuk',
        'weekend',
        35000.00,
        NULL,
        NULL,
        0.00,
        NULL
    ),
    (
        15,
        2,
        'Pineus Tilu 1',
        'weekday',
        650000.00,
        4,
        6,
        100000.00,
        'Tenda 4.0 & 4.2'
    ),
    (
        16,
        2,
        'Pineus Tilu 1',
        'weekend',
        900000.00,
        4,
        6,
        100000.00,
        'Tenda 4.0 & 4.2'
    ),
    (
        17,
        2,
        'Pineus Tilu 1',
        'highseason',
        1100000.00,
        4,
        6,
        100000.00,
        'Tenda 4.0 & 4.2'
    ),
    (
        18,
        2,
        'Pineus Tilu 3 VIP',
        'weekday',
        1500000.00,
        5,
        9,
        150000.00,
        'Tenda 5.2 / 6.3 / Kabin'
    ),
    (
        19,
        2,
        'Pineus Tilu 3 VIP',
        'weekend',
        1900000.00,
        5,
        9,
        150000.00,
        'Tenda 5.2 / 6.3 / Kabin'
    ),
    (
        20,
        2,
        'Pineus Tilu 3 VIP',
        'highseason',
        2200000.00,
        5,
        9,
        150000.00,
        'Tenda 5.2 / 6.3 / Kabin'
    ),
    (
        21,
        10,
        'Rumah Krucut',
        'weekday',
        650000.00,
        2,
        2,
        0.00,
        'Spring bed, toilet, kulkas, TV (tanpa sarapan)'
    ),
    (
        22,
        10,
        'Rumah Krucut',
        'weekend',
        650000.00,
        2,
        2,
        0.00,
        'Spring bed, toilet, kulkas, TV (tanpa sarapan)'
    ),
    (
        23,
        10,
        'Tenda Safari / Glamping',
        'weekday',
        565000.00,
        4,
        4,
        0.00,
        'Tenda keluarga dengan kasur'
    ),
    (
        24,
        10,
        'Tenda Safari / Glamping',
        'weekend',
        850000.00,
        4,
        4,
        0.00,
        'Tenda keluarga dengan kasur'
    ),
    (
        28,
        4,
        'Pineus Tilu 1 (Tenda 4.0)',
        'weekday',
        650000.00,
        4,
        6,
        100000.00,
        'Tenda 4.0'
    ),
    (
        29,
        4,
        'Pineus Tilu 1 (Tenda 4.0)',
        'weekend',
        900000.00,
        4,
        6,
        100000.00,
        'Tenda 4.0'
    ),
    (
        30,
        4,
        'Pineus Tilu 1 (Tenda 4.0)',
        'highseason',
        1100000.00,
        4,
        6,
        100000.00,
        'Tenda 4.0'
    ),
    (
        31,
        4,
        'Pineus Tilu 1 (Tenda 4.2)',
        'weekday',
        750000.00,
        4,
        6,
        100000.00,
        'Tenda 4.2'
    ),
    (
        32,
        4,
        'Pineus Tilu 1 (Tenda 4.2)',
        'weekend',
        950000.00,
        4,
        6,
        100000.00,
        'Tenda 4.2'
    ),
    (
        33,
        4,
        'Pineus Tilu 1 (Tenda 4.2)',
        'highseason',
        1100000.00,
        4,
        6,
        100000.00,
        'Tenda 4.2'
    ),
    (
        34,
        4,
        'Pineus Tilu 4 (Tenda 4.2)',
        'weekday',
        650000.00,
        4,
        6,
        100000.00,
        'Tenda 4.2'
    ),
    (
        35,
        4,
        'Pineus Tilu 4 (Tenda 4.2)',
        'weekend',
        900000.00,
        4,
        6,
        100000.00,
        'Tenda 4.2'
    ),
    (
        36,
        4,
        'Pineus Tilu 4 (Tenda 4.2)',
        'highseason',
        1100000.00,
        4,
        6,
        100000.00,
        'Tenda 4.2'
    ),
    (
        37,
        4,
        'Pineus Tilu 3 VIP (Tenda 5.2)',
        'weekday',
        1500000.00,
        5,
        9,
        150000.00,
        'Tenda 5.2'
    ),
    (
        38,
        4,
        'Pineus Tilu 3 VIP (Tenda 5.2)',
        'weekend',
        1900000.00,
        5,
        9,
        150000.00,
        'Tenda 5.2'
    ),
    (
        39,
        4,
        'Pineus Tilu 3 VIP (Tenda 5.2)',
        'highseason',
        2200000.00,
        5,
        9,
        150000.00,
        'Tenda 5.2'
    ),
    (
        40,
        4,
        'Pineus Tilu 3 VIP (Tenda 6.3)',
        'weekday',
        1600000.00,
        6,
        10,
        150000.00,
        'Tenda 6.3'
    ),
    (
        41,
        4,
        'Pineus Tilu 3 VIP (Tenda 6.3)',
        'weekend',
        2000000.00,
        6,
        10,
        150000.00,
        'Tenda 6.3'
    ),
    (
        42,
        4,
        'Pineus Tilu 3 VIP (Tenda 6.3)',
        'highseason',
        2300000.00,
        6,
        10,
        150000.00,
        'Tenda 6.3'
    );

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;

CREATE TABLE `transactions` (
    `kode_pesanan` varchar(15) NOT NULL,
    `id_user` int(11) NOT NULL,
    `id_paket` int(11) DEFAULT NULL,
    `tgl_kunjungan` date DEFAULT NULL,
    `jumlah_tiket` int(11) NOT NULL,
    `total_harga` decimal(10, 2) NOT NULL,
    `nama_pengunjung` varchar(100) NOT NULL,
    `email` varchar(100) NOT NULL,
    `no_hp` varchar(15) NOT NULL,
    `status` enum(
        'Menunggu Pembayaran',
        'Menunggu Validasi',
        'Dikonfirmasi',
        'Ditolak',
        'Kedaluwarsa',
        'Dibatalkan'
    ) NOT NULL DEFAULT 'Menunggu Pembayaran',
    `tgl_pesan` datetime NOT NULL DEFAULT current_timestamp(),
    `bukti_pembayaran` varchar(255) DEFAULT NULL,
    `tgl_pembayaran` datetime DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO
    `transactions` (
        `kode_pesanan`,
        `id_user`,
        `id_paket`,
        `tgl_kunjungan`,
        `jumlah_tiket`,
        `total_harga`,
        `nama_pengunjung`,
        `email`,
        `no_hp`,
        `status`,
        `tgl_pesan`,
        `bukti_pembayaran`,
        `tgl_pembayaran`
    )
VALUES (
        'JT2611305EBDA3',
        4,
        7,
        '2026-11-30',
        1,
        300000.00,
        'fellshxavanaa',
        'luthfikhairon18@gmail.com',
        '0895345523939',
        'Dibatalkan',
        '2026-11-30 21:57:18',
        NULL,
        NULL
    ),
    (
        'JT26113074DE1C',
        4,
        NULL,
        NULL,
        1,
        300000.00,
        'fellshxavanaa',
        'luthfikhairon18@gmail.com',
        '08124567',
        'Dikonfirmasi',
        '2026-11-30 22:24:22',
        'uploads/bukti/00e81283a4108eedb5487a64e80b6e86.png',
        '2026-11-30 22:26:21'
    ),
    (
        'JT2611309C223E',
        4,
        7,
        '2026-11-30',
        1,
        300000.00,
        'fellshxavanaa',
        'fellinzaslwa@gmail.com',
        '08124567',
        'Dikonfirmasi',
        '2026-11-30 22:02:45',
        'uploads/bukti/ecfbf8efbac9e81ceb79adc6d3b23075.jpg',
        '2026-12-01 19:29:26'
    );

-- --------------------------------------------------------

--
-- Table structure for table `transaction_items`
--

DROP TABLE IF EXISTS `transaction_items`;

CREATE TABLE `transaction_items` (
    `id_item` int(11) NOT NULL,
    `kode_pesanan` varchar(15) NOT NULL,
    `id_paket` int(11) NOT NULL,
    `tgl_kunjungan` date NOT NULL,
    `jumlah_tiket` int(11) NOT NULL DEFAULT 1,
    `harga_satuan` decimal(10, 2) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `transaction_items`
--

INSERT INTO
    `transaction_items` (
        `id_item`,
        `kode_pesanan`,
        `id_paket`,
        `tgl_kunjungan`,
        `jumlah_tiket`,
        `harga_satuan`
    )
VALUES (
        1,
        'JT26113074DE1C',
        7,
        '2026-12-02',
        1,
        300000.00
    );

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id_user` int(11) NOT NULL,
    `nama` varchar(100) NOT NULL,
    `email` varchar(100) NOT NULL,
    `no_hp` varchar(15) NOT NULL,
    `password_hash` varchar(255) NOT NULL,
    `role` enum('user', 'admin') NOT NULL DEFAULT 'user'
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO
    `users` (
        `id_user`,
        `nama`,
        `email`,
        `no_hp`,
        `password_hash`,
        `role`
    )
VALUES (
        3,
        'fellinza salwa',
        'fellinzaslwa@gmail.com',
        '0895345523939',
        '$2y$12$CcPuBmzbKYU4oqZStvz6DObor/V6EuXMa/foMvpzcSTrR9SneBhra',
        'user'
    ),
    (
        4,
        'fellshxavanaa',
        'fellshxavanaaa@gmail.com',
        '08123456789',
        '$2y$12$a104e0I1oPAG1e09ruWDjOQJVmvReOzFqJYq5A7SoKROxZrH.jNQC',
        'admin'
    );

-- --------------------------------------------------------

--
-- Table structure for table `venues`
--

DROP TABLE IF EXISTS `venues`;

CREATE TABLE `venues` (
    `id_venue` int(11) NOT NULL,
    `id_kategori` int(11) NOT NULL,
    `nama_venue` varchar(100) NOT NULL,
    `lokasi` varchar(150) NOT NULL,
    `deskripsi` text NOT NULL,
    `fasilitas` text NOT NULL,
    `foto` varchar(255) DEFAULT NULL,
    `aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Dumping data for table `venues`
--

INSERT INTO
    `venues` (
        `id_venue`,
        `id_kategori`,
        `nama_venue`,
        `lokasi`,
        `deskripsi`,
        `fasilitas`,
        `foto`,
        `aktif`
    )
VALUES (
        1,
        1,
        'Curug Naga',
        'Bogor, Jawa Barat',
        'Air terjun bertingkat di tengah hutan pinus dengan kolam alami yang jernih.',
        'Parkir, Warung, Toilet, Mushola',
        'img/venues/42d63fa6403a25106a792a034a250fd0.jpg',
        1
    ),
    (
        2,
        2,
        'Pineus Tilu Camp',
        'Pangalengan, Bandung, Jawa Barat',
        'Area camping di tepi sungai, dikelilingi hutan pinus. Tenda siap pakai dan area barbeque.',
        'Tenda siap pakai, Area barbeque, Toilet, Mushola',
        'img/venues/5e8d9274f043c3390cdfca491fd487a1.jpg',
        0
    ),
    (
        3,
        3,
        'Gunung Salak',
        'Kabupaten Bogor dan Kabupaten Sukabumi, Provinsi Jawa Barat',
        'Gunung Salak adalah kompleks gunung berapi strato tipe A yang terletak di perbatasan Kabupaten Bogor dan Kabupaten Sukabumi, Jawa Barat, dengan puncak tertingginya Puncak Salak I setinggi sekitar 2.211–2.215 mdpl. Kawasan ini dikelola sebagai bagian dari Taman Nasional Gunung Halimun-Salak (TNGHS).',
        'Area parkir: Tersedia di sejumlah titik masuk dan spot wisata dengan petugas parkir.\r\nToilet dan mushola: Mudah ditemukan di beberapa titik kawasan wisata.\r\nKantin dan warung makan: Menyediakan aneka makanan, minuman, serta kuliner khas seperti Asinan Bogor dan Doclang.',
        'img/venues/ca4f0c8b4bb4e252fd1f3ed8febd2290.webp',
        1
    ),
    (
        4,
        2,
        'Pineus Tilu Camp',
        'Pulosari, Kec. Pangalengan, Kabupaten Bandung, Jawa Barat 40378',
        'Area camping di tepi Sungai Palayangan, di tengah Hutan Pinus Rahong, Pangalengan, Bandung. Udaranya sejuk, dengan pilihan tenda sampai cabin VIP. Ada peralatan barbeque di tiap tenda dan arung jeram di sungai.',
        'Di Pineus Tilu Camp Ground (Pangalengan, Bandung), fasilitas yang tersedia mencakup perlengkapan tenda/kabin, sanitasi, listrik, serta area santai dan pendukung di tepi sungai dan hutan pinus',
        'img/venues/7d113134ece334105916f005ca557c73.webp',
        1
    ),
    (
        5,
        1,
        'Curug Citambur',
        'Desa Karangjaya, Kecamatan Pasirkuda, Kabupaten Cianjur, Jawa Barat',
        'Curug Citambur adalah air terjun setinggi sekitar 130 meter yang terletak di Desa Karangjaya, Kecamatan Pasirkuda, Kabupaten Cianjur Selatan, Jawa Barat. Air terjun bertingkat tiga ini berada di ketinggian sekitar 1.400 mdpl dengan udara yang sejuk hingga dingin, debit air yang deras, serta kabut tipis yang sering menyelimuti area sekitarnya.',
        'Area parkir: Tersedia untuk kendaraan roda dua maupun roda empat.\r\nToilet dan musala: Berada di sekitar area wisata/pintu masuk untuk kebutuhan ibadah dan sanitasi.\r\nWarung & kuliner: Kedai/warung lokal menjual aneka makanan ringan, hidangan hangat, kopi, hingga kelapa muda.\r\nGazebo / saung & tikar: Tempat bersantai di sekitar area wisata, termasuk penyewaan tikar atau saung/gazebo di titik tertentu.',
        'img/venues/08430e42ab5e25409975ad96b8a76f29.jpg',
        1
    ),
    (
        6,
        3,
        'Gunung Ciremai',
        'Provinsi Jawa Barat, terutama di wilayah Kabupaten Kuningan dan Kabupaten Majalengka',
        'Gunung Ciremai adalah gunung api kerucut (stratovolcano) aktif setinggi 3.078 mdpl dan merupakan gunung tertinggi di Jawa Barat. Kawasan ini berada di wilayah Kabupaten Kuningan dan Kabupaten Majalengka (dengan keterkaitan wilayah sekitar hingga Cirebon) dan dilindungi sebagai Taman Nasional Gunung Ciremai.',
        'Basecamp & Pos Pendakian: Area registrasi ulang, cek kesehatan, cek perlengkapan, safety talk, dan shelter di pos tertentu (misalnya Pos 1 Cigowong di jalur Palutungan).\r\nKebutuhan Dasar: Toilet/MCK, musala, warung makanan/minuman, serta area parkir kendaraan di basecamp (seperti di Palutungan, Cisantana, Kuningan).\r\nPeralatan & Pendampingan: Tempat penyewaan alat mendaki serta layanan guide dan porter lokal.\r\nKetentuan Pendakian: Pemesanan daring umumnya mensyaratkan minimal 4 orang, retribusi/tiket masuk (sekitar Rp25.000 per orang untuk jalur wisata/hiking tertentu), serta larangan membawa speaker portabel atau membuat api unggun di kawasan konservasi.',
        'img/venues/a55935592cbd73b7c67c6aeb7e8b2332.webp',
        1
    ),
    (
        7,
        1,
        'Curug Ciampea',
        'Desa Tapos I, Kecamatan Tenjolaya, Kabupaten Bogor, Jawa Barat',
        'Curug Ciampea adalah destinasi wisata air terjun di kaki Gunung Salak, tepatnya di Desa Tapos I, Kecamatan Tenjolaya, Kabupaten Bogor, Jawa Barat (sekitar 970–1.000 mdpl). Air terjun ini memiliki ketinggian sekitar 25 meter dan terkenal dengan kolam alami berwarna kehijauan yang jernih bernama Green Lagoon.',
        'Area Parkir: Tersedia untuk motor (sekitar Rp3.000–Rp6.000) dan mobil (sekitar Rp5.000–Rp10.000).\r\nToilet & Tempat Bilas: Tersedia di beberapa titik area wisata dan camping ground (bisa antre saat pagi hari atau ramai).\r\nMushola: Tersedia untuk keperluan ibadah pengunjung.\r\nWarung / Kantin & Saung: Menyediakan makanan, minuman hangat/dingin, serta tempat bersantai di sepanjang jalur atau area wisata.',
        'img/venues/9c1d6ee7f3923e821826007611340821.jpg',
        1
    ),
    (
        10,
        2,
        'Gunung Geulis Camp Area',
        'Jl. Bukit Pelangi No. 2, Gn. Geulis, Kec. Sukaraja, Kabupaten Bogor, Jawa Barat 16710',
        'Gunung Geulis Camp Area (GGCA) adalah kawasan wisata alam seluas sekitar 10 hektar di lereng Gunung Geulis, Sukaraja, Bogor. Udaranya sejuk, dengan hamparan rumput luas, pepohonan rindang, dan pemandangan perbukitan serta kota Bogor dari ketinggian. Cocok untuk liburan keluarga, staycation, gathering, sampai outbound rombongan. Pilihan menginapnya mulai dari camping ground, tenda glamping, dan rumah kerucut.',
        'Kolam renang, Kafe dan restoran, Pendopo / aula terbuka, Wi-Fi gratis, Area parkir luas, Area api unggun, Outbound dan paintball',
        'img/venues/geulis.jpg',
        1
    );

-- --------------------------------------------------------

--
-- Table structure for table `venue_photos`
--

DROP TABLE IF EXISTS `venue_photos`;

CREATE TABLE `venue_photos` (
    `id_foto` int(11) NOT NULL,
    `id_venue` int(11) NOT NULL,
    `nama_file` varchar(255) NOT NULL,
    `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
ADD PRIMARY KEY (`id_keranjang`),
ADD UNIQUE KEY `keranjang_unik` (
    `id_user`,
    `id_paket`,
    `tgl_kunjungan`
);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories` ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `daily_quota`
--
ALTER TABLE `daily_quota`
ADD PRIMARY KEY (`id_kuota`),
ADD UNIQUE KEY `id_venue` (`id_venue`, `tanggal`);

--
-- Indexes for table `high_season`
--
ALTER TABLE `high_season` ADD PRIMARY KEY (`id_high_season`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
ADD PRIMARY KEY (`id_paket`),
ADD KEY `id_venue` (`id_venue`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
ADD PRIMARY KEY (`kode_pesanan`),
ADD KEY `idx_trx_user` (`id_user`, `tgl_pesan`),
ADD KEY `idx_trx_status` (`status`),
ADD KEY `id_paket` (`id_paket`);

--
-- Indexes for table `transaction_items`
--
ALTER TABLE `transaction_items`
ADD PRIMARY KEY (`id_item`),
ADD KEY `kode_pesanan` (`kode_pesanan`),
ADD KEY `id_paket` (`id_paket`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
ADD PRIMARY KEY (`id_user`),
ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `venues`
--
ALTER TABLE `venues`
ADD PRIMARY KEY (`id_venue`),
ADD KEY `idx_venue_nama` (`nama_venue`),
ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `venue_photos`
--
ALTER TABLE `venue_photos`
ADD PRIMARY KEY (`id_foto`),
ADD KEY `id_venue` (`id_venue`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
MODIFY `id_keranjang` int(11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 6;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 5;

--
-- AUTO_INCREMENT for table `daily_quota`
--
ALTER TABLE `daily_quota`
MODIFY `id_kuota` int(11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 239;

--
-- AUTO_INCREMENT for table `high_season`
--
ALTER TABLE `high_season`
MODIFY `id_high_season` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
MODIFY `id_paket` int(11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 43;

--
-- AUTO_INCREMENT for table `transaction_items`
--
ALTER TABLE `transaction_items`
MODIFY `id_item` int(11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 5;

--
-- AUTO_INCREMENT for table `venues`
--
ALTER TABLE `venues`
MODIFY `id_venue` int(11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 11;

--
-- AUTO_INCREMENT for table `venue_photos`
--
ALTER TABLE `venue_photos`
MODIFY `id_foto` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `daily_quota`
--
ALTER TABLE `daily_quota`
ADD CONSTRAINT `daily_quota_ibfk_1` FOREIGN KEY (`id_venue`) REFERENCES `venues` (`id_venue`) ON DELETE CASCADE;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`id_venue`) REFERENCES `venues` (`id_venue`);

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`id_paket`) REFERENCES `tickets` (`id_paket`);

--
-- Constraints for table `venues`
--
ALTER TABLE `venues`
ADD CONSTRAINT `venues_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `categories` (`id_kategori`);

--
-- Constraints for table `venue_photos`
--
ALTER TABLE `venue_photos`
ADD CONSTRAINT `venue_photos_ibfk_1` FOREIGN KEY (`id_venue`) REFERENCES `venues` (`id_venue`) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */
;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */
;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */
;