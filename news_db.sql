-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 31 مايو 2026 الساعة 19:49
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `news_db`
--

-- --------------------------------------------------------

--
-- بنية الجدول `posts`
--

CREATE TABLE `posts` (
  `id` int(11) NOT NULL,
  `PostTitle` varchar(255) NOT NULL,
  `CategoryId` int(11) NOT NULL,
  `SubCategoryId` int(11) NOT NULL,
  `PostDetails` longtext NOT NULL,
  `Is_Active` tinyint(1) NOT NULL DEFAULT 1,
  `PostImage` varchar(255) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `posts`
--

INSERT INTO `posts` (`id`, `PostTitle`, `CategoryId`, `SubCategoryId`, `PostDetails`, `Is_Active`, `PostImage`, `user_id`, `created_at`, `updated_at`) VALUES
(33, 'اخبار  كأس العالم', 2, 3, 'كاس العالم في امريكا لسنة 2026', 0, 'post_125939bf3798822b.jpg', 9, '2026-05-31 20:35:30', '2026-05-31 20:39:59'),
(34, 'السعودية تعلن مبادرة جديدة لدعم الشركات الناشئة', 1, 1, 'أعلنت الحكومة السعودية عن إطلاق مبادرة وطنية لدعم وتمويل الشركات الناشئة، بهدف تعزيز الابتكار وخلق فرص عمل جديدة للشباب.', 1, 'post_9d9da50ed854f39e.jpg', 9, '2026-05-31 20:39:33', '2026-05-31 20:43:51'),
(35, 'ارتفاع مؤشر السوق  المصري مع بداية تداولات الأسبوع', 1, 1, 'سجل المؤشر العام للسوق المالية المصرية  ارتفاعًا طفيفًا بنسبة 0.8٪ مع تحسن في أداء أسهم البنوك والبتروكيماويات.', 1, 'post_8f34c4cb21a7729c.jpg', 9, '2026-05-31 20:42:30', '2026-05-31 20:42:30'),
(36, 'الهلال يواصل سلسلة الانتصارات في الدوري', 2, 3, 'حقق فريق الهلال فوزًا جديدًا بنتيجة 2-0، ليواصل صدارته لجدول الدوري بفارق ثلاث نقاط عن أقرب منافسيه.', 1, 'post_d57e12d11ff5f6d4.jpg', 9, '2026-05-31 20:45:51', '2026-05-31 20:45:51');

--
-- القوادح `posts`
--
DELIMITER $$
CREATE TRIGGER `trg_posts_bi_check_category` BEFORE INSERT ON `posts` FOR EACH ROW BEGIN
  DECLARE sc_cat_id INT;
  SELECT CategoryId INTO sc_cat_id
  FROM tblsubcategory WHERE SubCategoryId = NEW.SubCategoryId;
  IF sc_cat_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'SubCategoryId غير موجود';
  END IF;
  IF NEW.CategoryId <> sc_cat_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CategoryId لا يطابق CategoryId للـ SubCategory';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_posts_bu_check_category` BEFORE UPDATE ON `posts` FOR EACH ROW BEGIN
  DECLARE sc_cat_id INT;
  SELECT CategoryId INTO sc_cat_id
  FROM tblsubcategory WHERE SubCategoryId = NEW.SubCategoryId;
  IF sc_cat_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'SubCategoryId غير موجود';
  END IF;
  IF NEW.CategoryId <> sc_cat_id THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CategoryId لا يطابق CategoryId للـ SubCategory';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- بنية الجدول `tblcategory`
--

CREATE TABLE `tblcategory` (
  `id` int(11) NOT NULL,
  `CategoryName` varchar(100) NOT NULL,
  `Description` mediumtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `tblcategory`
--

INSERT INTO `tblcategory` (`id`, `CategoryName`, `Description`) VALUES
(1, 'سياسية', 'أخبار الدول'),
(2, 'رياضة', 'أخبار الرياضة'),
(3, 'اقتصادية', 'أخبار التجارة');

-- --------------------------------------------------------

--
-- بنية الجدول `tblsubcategory`
--

CREATE TABLE `tblsubcategory` (
  `SubCategoryId` int(11) NOT NULL,
  `CategoryId` int(11) NOT NULL,
  `Subcategory` varchar(100) NOT NULL,
  `SubCatDescription` mediumtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `tblsubcategory`
--

INSERT INTO `tblsubcategory` (`SubCategoryId`, `CategoryId`, `Subcategory`, `SubCatDescription`) VALUES
(1, 1, 'محلي', 'سياسة محلية'),
(2, 1, 'الطقس', 'الطقس الدولي'),
(3, 2, 'رياضة', 'أخبار رياضة');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `created_at`) VALUES
(9, 'samar', 'samar@gmail.com', '$2y$10$KPCVAy.CkPCKWpJivatZrej7/yaujUj3Q5ck6ZcVf6RIVnFv4vnjG', '2026-05-31 19:49:08');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_posttitle` (`PostTitle`),
  ADD KEY `idx_category` (`CategoryId`),
  ADD KEY `idx_subcategory` (`SubCategoryId`),
  ADD KEY `idx_posts_active_cat_sub` (`Is_Active`,`CategoryId`,`SubCategoryId`);

--
-- Indexes for table `tblcategory`
--
ALTER TABLE `tblcategory`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categoryname` (`CategoryName`);

--
-- Indexes for table `tblsubcategory`
--
ALTER TABLE `tblsubcategory`
  ADD PRIMARY KEY (`SubCategoryId`),
  ADD UNIQUE KEY `uq_category_subcategory` (`CategoryId`,`Subcategory`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `tblcategory`
--
ALTER TABLE `tblcategory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tblsubcategory`
--
ALTER TABLE `tblsubcategory`
  MODIFY `SubCategoryId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `posts`
--
ALTER TABLE `posts`
  ADD CONSTRAINT `fk_posts_category` FOREIGN KEY (`CategoryId`) REFERENCES `tblcategory` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_posts_subcategory` FOREIGN KEY (`SubCategoryId`) REFERENCES `tblsubcategory` (`SubCategoryId`) ON UPDATE CASCADE;

--
-- قيود الجداول `tblsubcategory`
--
ALTER TABLE `tblsubcategory`
  ADD CONSTRAINT `fk_subcat_category` FOREIGN KEY (`CategoryId`) REFERENCES `tblcategory` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
