-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Feb 17, 2026 at 11:49 AM
-- Server version: 10.6.16-MariaDB-cll-lve
-- PHP Version: 8.1.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `unlimited_capitalchainhub`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `admin_username` varchar(100) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Logs for admin activities and actions';

--
-- Dumping data for table `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `admin_id`, `admin_username`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, NULL, 'Updated deposit #7 status to approved', '', '77.111.246.19', NULL, '2026-01-18 15:51:38'),
(2, 1, NULL, 'Updated deposit #6 status to approved', '', '77.111.246.19', NULL, '2026-01-18 15:51:59'),
(3, 1, NULL, 'Updated deposit #5 status to approved', '', '77.111.246.19', NULL, '2026-01-18 16:10:22'),
(4, 1, NULL, 'Updated deposit #4 status from pending to approved', '', '77.111.246.19', NULL, '2026-01-18 17:13:25'),
(5, 1, NULL, 'Updated deposit #9 status from approved to approved', '', '105.112.139.118', NULL, '2026-01-20 05:37:49'),
(6, 1, NULL, 'Updated deposit #11 status from pending to approved', '', '105.112.139.118', NULL, '2026-01-20 06:07:50'),
(7, 1, NULL, 'Updated withdrawal #2 status from approved to completed', '', '77.111.246.46', NULL, '2026-01-20 16:42:54'),
(8, 1, NULL, 'Updated withdrawal #1 status from approved to approved', 'Congratulations on your successful withdrawal thanks for choosing CapitalChainHub platform.', '77.111.246.46', NULL, '2026-01-20 16:46:05'),
(9, 1, NULL, 'Updated deposit #15 status from pending to approved', '', '77.111.246.48', NULL, '2026-01-22 17:35:01'),
(10, 1, NULL, 'Updated deposit #16 status from pending to approved', '', '102.89.23.189', NULL, '2026-01-22 23:54:33'),
(11, 1, NULL, 'Updated deposit #14 status from pending to approved', '', '102.90.99.87', NULL, '2026-01-24 23:13:28'),
(12, 1, NULL, 'Updated deposit #13 status from pending to approved', '', '77.111.246.49', NULL, '2026-01-25 14:35:19'),
(13, 1, NULL, 'Bulk deleted 1 deposits', '12', '77.111.246.49', NULL, '2026-01-25 14:44:05'),
(14, 1, NULL, 'Updated deposit #3 status from pending to approved', '', '77.111.246.49', NULL, '2026-01-25 14:44:25'),
(15, 1, NULL, 'Updated deposit #2 status from pending to approved', '', '77.111.246.49', NULL, '2026-01-25 14:45:52'),
(16, 1, NULL, 'Updated deposit #17 status from pending to approved', '', '102.90.115.115', NULL, '2026-01-25 15:21:37'),
(17, 1, NULL, 'Updated deposit #17 status from approved to approved', '', '77.111.246.49', NULL, '2026-01-25 15:28:09'),
(18, 1, NULL, 'Updated withdrawal #3 status from pending to approved', '<br />\r\n<b>Deprecated</b>:  htmlspecialchars(): Passing null to parameter #1 ($string) of type string is deprecated in <b>/home/unlimited/domains/capitalchainhub.pro/public_html/admin/withdrawals.php</b> on line <b>1969</b><br />', '105.113.35.31', NULL, '2026-02-17 05:17:44'),
(19, 1, NULL, 'Updated withdrawal #3 status from approved to approved', 'Congratulations ðŸŽ‰ on your successful withdrawal thanks for choosing CapitalChainHub platform.', '105.113.35.31', NULL, '2026-02-17 05:20:47'),
(20, 1, NULL, 'Updated withdrawal #4 status from pending to approved', '', '197.211.63.59', NULL, '2026-02-17 10:33:42'),
(21, 1, NULL, 'Updated withdrawal #4 status from approved to completed', '', '197.211.63.59', NULL, '2026-02-17 10:34:05'),
(22, 1, NULL, 'Updated withdrawal #3 status from approved to completed', 'Congratulations ðŸŽ‰ on your successful withdrawal thanks for choosing CapitalChainHub platform.', '197.211.63.59', NULL, '2026-02-17 10:34:30');

-- --------------------------------------------------------

--
-- Table structure for table `admin_sessions`
--

CREATE TABLE `admin_sessions` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_sessions`
--

INSERT INTO `admin_sessions` (`id`, `admin_id`, `session_token`, `ip_address`, `user_agent`, `created_at`, `expires_at`) VALUES
(1, 1, '39e57ec1c39075e40e5dffc1d7c2ceeb198cb45dee663d81962bb19cdc4414de', '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-08 12:10:45', '2026-01-09 12:10:45'),
(2, 1, '4e0ffa9bfedbba2b9bee5054f018b729ccdcbdafbabd451dbb66d351712943aa', '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-08 12:40:36', '2026-01-09 12:40:36'),
(3, 1, 'ea329f4763dcc0591488821095feabce890e14ce8a29a87f5f34360b9b6607af', '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-08 12:40:46', '2026-01-09 12:40:46'),
(4, 1, 'f78ccbfb936e8b9ebbe2cf9bbe62858582f92b0e652bcd37293b9a290ff62f39', '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-08 13:03:12', '2026-01-09 13:03:12'),
(5, 1, 'b7218b494580aa7bd608bc1bf7e2659bfb29f28b10e3509ad7b3308c2d48ddef', '105.112.124.27', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-09 10:52:10', '2026-01-10 10:52:10'),
(6, 1, '90f8cbe3c5de881706536136e02f0ab25f4f1acf2f9183262e83ff98a975c97c', '102.90.96.212', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-09 12:50:07', '2026-01-10 12:50:07'),
(7, 1, '580ffd44f49c3a5fc907a8cac0410a3cfaa78e2c11ee0c78d409feecf6605841', '102.89.34.250', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.1 Mobile/15E148 Safari/604.1', '2026-01-09 18:41:40', '2026-01-10 18:41:40'),
(8, 1, '9a4c5944724ceda8b0e630a22c759e6823978deab5814b7d9cb0421f57fa6f12', '102.90.103.226', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.1 Mobile/15E148 Safari/604.1', '2026-01-10 06:01:00', '2026-01-11 06:01:00'),
(9, 1, 'a544d71f0c3aa82234026228a00620304400a643307e5c7619de8535d5e0c445', '102.90.103.226', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.1 Mobile/15E148 Safari/604.1', '2026-01-10 06:05:13', '2026-01-11 06:05:13'),
(10, 1, '6e172435963e4f8ab8d9c99dfff23e35b67f60faa6af28512fc9a6414cdb012b', '102.90.102.147', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-11 09:43:46', '2026-01-12 09:43:46'),
(11, 1, 'ac6f9ffafc94192825f1487fa64e2f141ef9effd508d4309f78a876f6223bcb7', '105.120.129.78', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.2 Mobile/15E148 Safari/604.1', '2026-01-11 13:16:04', '2026-01-12 13:16:04'),
(12, 1, '47b6e213f97fac53176dfd1fcb95fbf28887a094687a3ff50db84b3b02fd6163', '102.90.100.177', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.2 Mobile/15E148 Safari/604.1', '2026-01-14 10:59:33', '2026-01-15 10:59:33'),
(13, 1, 'd1b78347ada8b390fefa2441d759f97b7899dffea0e39a22e678969879823669', '105.120.132.206', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-16 23:47:36', '2026-01-17 23:47:36'),
(14, 1, '13e5b061cea198610237d4e4586bbaa60f7ce6845e58801d8013ff447899d7e3', '102.90.103.124', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Mobile Safari/537.36', '2026-01-17 06:46:48', '2026-01-18 06:46:48'),
(15, 1, '82802b046151e42d8cf2fa4ecf93ef56a9090ef7a241057804a75dde5f131df7', '102.90.103.124', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Mobile Safari/537.36', '2026-01-17 09:46:44', '2026-01-18 09:46:44'),
(16, 1, 'c668adbb30a5dce3be6e186674aad76094fe856be8cbbad7f684b903958ac35a', '105.117.6.144', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-17 15:23:17', '2026-01-18 15:23:17'),
(17, 1, '1789fea9f6156bd0faae46b250ef67b7534252bb12c443fee51f113e64ad8f04', '105.120.129.183', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-17 16:56:41', '2026-01-18 16:56:41'),
(18, 1, '8f91c88b9a5bbd68ccc1718ac8a1138ea22de2cd432c7104132ea5a6bf50fb63', '105.117.5.31', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-17 17:05:11', '2026-01-18 17:05:11'),
(19, 1, '1ea808922d2cfa60dba5e10cd911cc259d9068abb99f5a7b5ca1b55b780d690e', '102.90.98.176', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-17 19:56:46', '2026-01-18 19:56:46'),
(20, 1, 'dc0e82cb9e14c4db462ca36894dbafaa4fecc3ce1eb263152e2c402e5bfd1893', '102.90.98.176', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-17 20:04:45', '2026-01-18 20:04:45'),
(21, 1, '4000c3b551f75b6bd0f11a4b138b49cbecd294434d5c168f42b4a4cf05b75a12', '105.120.133.232', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.2 Mobile/15E148 Safari/604.1', '2026-01-18 05:31:19', '2026-01-19 05:31:19'),
(22, 1, '930c67bb5853f006249703238fd6af56a3d43e8b5aeb100fa9e172653b0b0391', '105.117.3.162', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-18 14:41:33', '2026-01-19 14:41:33'),
(23, 1, 'a62ddd0745e0261de9c80e6ecd9ee6b06745b94cc6bad10be3cf69a354dc988f', '77.111.246.19', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 OPR/126.0.0.0', '2026-01-18 15:46:53', '2026-01-19 15:46:53'),
(24, 1, 'dc8ac7deaa2340c8b4ec4c4e1564142d4a9320ca2d91d06ea85aebbd11315592', '102.90.82.63', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-18 22:11:30', '2026-01-19 22:11:30'),
(25, 1, '5bf724475dbc8b127588f0827cf2474a887b77712968e2c14ed282106f9dcae2', '105.120.130.66', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-19 15:21:09', '2026-01-20 15:21:09'),
(26, 1, '2d276db825438af27d719f739ab252121ce7147e954189bbaaf2b01403610b6e', '77.111.246.22', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 OPR/126.0.0.0', '2026-01-19 17:08:17', '2026-01-20 17:08:17'),
(27, 1, '9f981955aeac3a045b442acef145060424ed57cc626b0e6b6b65e81a651ccbff', '105.113.36.83', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-19 17:55:09', '2026-01-20 17:55:09'),
(28, 1, 'a3124a3ec042fc77295e5b215ea820d4346ead25ce41c3abd79b6f373440afcc', '105.112.139.118', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.2 Mobile/15E148 Safari/604.1', '2026-01-20 05:35:43', '2026-01-21 05:35:43'),
(29, 1, '004c753419cf47ad26773ccef7c3f7fe03442328e87e2171abae97033072eaa3', '105.112.139.118', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.2 Mobile/15E148 Safari/604.1', '2026-01-20 06:31:14', '2026-01-21 06:31:14'),
(30, 1, 'e348306c0695d402d5db0aa4a1c03793a5e8179903571b3c6b9740cf78a692b9', '105.112.212.19', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.2 Mobile/15E148 Safari/604.1', '2026-01-20 06:52:44', '2026-01-21 06:52:44'),
(31, 1, '399385f4f7fc951f39a05a216756290f5ba6f6b4d0c32cd85887050154f72e5b', '105.112.221.189', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.2 Mobile/15E148 Safari/604.1', '2026-01-20 10:36:18', '2026-01-21 10:36:18'),
(32, 1, '033213bbda6cff2dc56d9c1ee28aa57b70b1a777c3dd048f10dd36b59d069441', '77.111.246.46', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 OPR/126.0.0.0', '2026-01-20 16:42:28', '2026-01-21 16:42:28'),
(33, 1, '0771c088cdd8a9aa7acfb1187ac02d35f1a7bc0ac422a5e52e49848397bd836b', '77.111.246.48', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 OPR/126.0.0.0', '2026-01-22 17:33:57', '2026-01-23 17:33:57'),
(34, 1, '8423b69a3a661ec93b441a1dc0084dfba95336951ca5f8dee8bfb4c42ff5edde', '102.90.79.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-22 17:42:04', '2026-01-23 17:42:04'),
(35, 1, '186bccbe36cc8ec8cd4a1e7961efbb622ad435b9776cf9f4df96ebc6e63bd163', '105.112.176.44', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.2 Mobile/15E148 Safari/604.1', '2026-01-22 22:32:54', '2026-01-23 22:32:54'),
(36, 1, '3a5b4ef50893d67b2c5a719dbfdc97a0114ffdb6feba9f5e87e8cecd60f9abcd', '102.90.99.87', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-24 23:05:31', '2026-01-25 23:05:31'),
(37, 1, '4dd87873db6d7c88c0f8cf11c923e03811198fd74343aae552087c579802676a', '77.111.246.49', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 OPR/126.0.0.0', '2026-01-25 14:33:44', '2026-01-26 14:33:44'),
(38, 1, '7dc806e51518ea9c102938bfd7bb16a0fa4b12f17fa00605a3f66cea62373557', '102.90.115.115', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-25 15:21:00', '2026-01-26 15:21:00'),
(39, 1, '3ee738df194ea4830ab257f0c06f1ea04b07f06f34b68940fbe1c2ed2e03f27d', '77.111.246.49', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 OPR/126.0.0.0', '2026-01-25 16:32:30', '2026-01-26 16:32:30'),
(40, 1, 'c57c4da0eca1beef97ebb83580caf73d7e852b2f11666566097dde77b5043461', '98.97.79.2', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-12 15:01:42', '2026-02-13 15:01:42'),
(41, 1, 'ef9aedbe07d1d6880cf8efba2a0778fbea531be9d105c618d90fc0f0a4d3e851', '98.97.79.2', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-12 15:16:40', '2026-02-13 15:16:40'),
(42, 1, 'ecfc3cb84ffe2c0a3c5ba011e8a6bf59f56685d4e82e69cf00322ec6250f97b7', '102.90.102.6', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-13 12:17:47', '2026-02-14 12:17:47'),
(43, 1, 'd3ad5e29f99d42026f6f7a1f785f7b0bb75b95e2e2357af08c3ee88168c2606f', '105.119.34.33', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-15 18:52:19', '2026-02-16 18:52:19'),
(44, 1, '8e673ab01d79fec313f1dc360a1957dd8dce4436302564cba45ed15219ec6821', '105.119.31.71', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-16 19:15:36', '2026-02-17 19:15:36'),
(45, 1, '6cf20a16f18c15cbf60f68ae929dc7dc42b804745ffda02b3550c37401d5a41a', '102.90.96.137', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-16 22:42:09', '2026-02-17 22:42:09'),
(46, 1, '5f756eff660bb7a914e5b7dfbe91e8cd129a8f30225a3fd884afe3e0b27d72ab', '102.90.96.137', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-16 23:13:36', '2026-02-17 23:13:36'),
(47, 1, '3f6606162fa42fe78dace8c32c3a0261a970440b4e9fa2827fffe78efcd910c5', '105.113.35.31', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-17 05:06:08', '2026-02-18 05:06:08'),
(48, 1, '4ae53dba41739fdef6659c2533c2abfdf8d4a38d72ef98adb9becfa69ec5aa21', '105.113.35.31', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-17 05:31:03', '2026-02-18 05:31:03'),
(49, 1, '836f5242330abea6d54fbd8d2b540b4d11593052db1c97c7dd01a20e850b5349', '197.211.63.59', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Mobile Safari/537.36', '2026-02-17 10:32:56', '2026-02-18 10:32:56'),
(50, 1, 'b050533b8a0f8e1c8044bd3402a649b77f29230cf02bd771b39138afe82b68a1', '197.211.63.59', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Mobile Safari/537.36', '2026-02-17 10:36:40', '2026-02-18 10:36:40'),
(51, 1, 'e64dda8049ba2c4046a97c267c8cfec681dc9b41f1452585b45bd3c72c4c0165', '197.211.63.59', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-17 10:44:52', '2026-02-18 10:44:52');

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('super_admin','admin','editor') DEFAULT 'admin',
  `last_login` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `email`, `password_hash`, `full_name`, `role`, `last_login`, `status`, `created_at`, `updated_at`) VALUES
(1, 'info@capitalchainhub.pro', '$2y$10$uQNWL4UFiGS3BPmR8B5fRuREL9OmoAH09fP39d1A55UW/PL6zCVPG', 'System Administrator', 'super_admin', '2026-02-17 10:44:52', 'active', '2026-01-08 12:06:32', '2026-02-17 10:44:52');

-- --------------------------------------------------------

--
-- Table structure for table `balance_transactions`
--

CREATE TABLE `balance_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('deposit','withdrawal','refund','bonus','penalty') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'USD',
  `reference_id` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `balance_transactions`
--

INSERT INTO `balance_transactions` (`id`, `user_id`, `type`, `amount`, `currency`, `reference_id`, `description`, `admin_id`, `created_at`) VALUES
(1, 1, 'deposit', 100.00, 'USD', '5', 'Deposit #5 approved', 1, '2026-01-18 16:10:22'),
(2, 1, 'deposit', 100.00, 'USD', '4', 'Deposit #4 approved', 1, '2026-01-18 17:13:25'),
(3, 5, 'deposit', 7600.00, 'USD', '11', 'Deposit #11 approved', 1, '2026-01-20 06:07:50'),
(4, 1, 'deposit', 340.00, 'USD', '15', 'Deposit #15 approved', 1, '2026-01-22 17:34:59'),
(5, 5, 'deposit', 9900.00, 'ZAR', '16', 'Deposit #16 approved', 1, '2026-01-22 23:54:30'),
(6, 1, 'deposit', 107.00, 'USD', '14', 'Deposit #14 approved', 1, '2026-01-24 23:13:24'),
(7, 1, 'deposit', 100.00, 'USD', '13', 'Deposit #13 approved', 1, '2026-01-25 14:35:16'),
(8, 1, 'deposit', 4850.00, 'USD', '3', 'Deposit #3 approved', 1, '2026-01-25 14:44:23'),
(9, 1, 'deposit', 20.00, 'USD', '2', 'Deposit #2 approved', 1, '2026-01-25 14:45:49'),
(10, 7, 'deposit', 200.00, 'ETH', '17', 'Deposit #17 approved', 1, '2026-01-25 15:21:34'),
(11, 5, 'withdrawal', 2000.00, 'USD', 'WTH68E9E7891EE35A9B', 'Withdrawal #3 approved - Balance deducted', 1, '2026-02-17 05:17:41'),
(12, 1, 'withdrawal', 10.00, 'USD', 'WTH4B5621F78CB13F99', 'Withdrawal #4 approved - Balance deducted', 1, '2026-02-17 10:33:39');

-- --------------------------------------------------------

--
-- Table structure for table `bank_details`
--

CREATE TABLE `bank_details` (
  `id` int(11) NOT NULL,
  `bank_name` varchar(255) NOT NULL,
  `account_details` text NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bank_details`
--

INSERT INTO `bank_details` (`id`, `bank_name`, `account_details`, `status`, `created_at`, `updated_at`) VALUES
(6, 'OVEX', 'RECIPIENT NAME: OVEX \\r\\nBANK NAME: STANDARD BANK\\r\\nACCOUNT NUMBER: 003273865\\r\\nBRANCH: 051001\\r\\nTYPE: CURRENT/CHEQUE\\r\\nREFERENCE: SN29E8946344', 'active', '2026-01-20 05:43:47', '2026-01-20 05:43:47');

-- --------------------------------------------------------

--
-- Table structure for table `cards`
--

CREATE TABLE `cards` (
  `id` int(11) NOT NULL,
  `card_application_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_type_id` int(11) NOT NULL,
  `card_number` varchar(19) NOT NULL,
  `masked_number` varchar(19) NOT NULL,
  `cvv` varchar(3) NOT NULL,
  `pin_hash` varchar(255) NOT NULL,
  `expiry_date` date NOT NULL,
  `linked_wallet` enum('profit','deposit','both') NOT NULL,
  `daily_spending_limit` decimal(15,2) NOT NULL,
  `monthly_spending_limit` decimal(15,2) NOT NULL,
  `atm_withdrawal_limit` decimal(15,2) NOT NULL,
  `current_daily_spent` decimal(15,2) DEFAULT 0.00,
  `current_monthly_spent` decimal(15,2) DEFAULT 0.00,
  `current_daily_atm` decimal(15,2) DEFAULT 0.00,
  `card_design` varchar(50) NOT NULL,
  `status` enum('active','suspended','blocked','expired','lost','stolen') DEFAULT 'active',
  `online_transactions` tinyint(1) DEFAULT 1,
  `international_transactions` tinyint(1) DEFAULT 0,
  `atm_withdrawals` tinyint(1) DEFAULT 1,
  `transaction_notifications` tinyint(1) DEFAULT 1,
  `last_used` timestamp NULL DEFAULT NULL,
  `issued_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `activated_date` timestamp NULL DEFAULT NULL,
  `suspended_date` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `card_applications`
--

CREATE TABLE `card_applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_type_id` int(11) NOT NULL,
  `application_number` varchar(20) DEFAULT NULL,
  `linked_wallet` enum('profit','deposit','both') DEFAULT 'profit',
  `daily_spending_limit` decimal(15,2) DEFAULT 1000.00,
  `monthly_spending_limit` decimal(15,2) DEFAULT 10000.00,
  `atm_withdrawal_limit` decimal(15,2) DEFAULT 500.00,
  `delivery_address` text DEFAULT NULL,
  `card_design` varchar(50) DEFAULT 'standard',
  `status` enum('draft','pending','under_review','approved','rejected','issued','active','suspended','expired','cancelled') DEFAULT 'draft',
  `admin_notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `kyc_verified` tinyint(1) DEFAULT 0,
  `credit_score` int(11) DEFAULT 0,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_date` timestamp NULL DEFAULT NULL,
  `rejected_date` timestamp NULL DEFAULT NULL,
  `issued_date` timestamp NULL DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `card_number` varchar(19) DEFAULT NULL,
  `cvv` varchar(3) DEFAULT NULL,
  `pin_hash` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `card_applications`
--

INSERT INTO `card_applications` (`id`, `user_id`, `card_type_id`, `application_number`, `linked_wallet`, `daily_spending_limit`, `monthly_spending_limit`, `atm_withdrawal_limit`, `delivery_address`, `card_design`, `status`, `admin_notes`, `rejection_reason`, `kyc_verified`, `credit_score`, `application_date`, `approved_date`, `rejected_date`, `issued_date`, `expiry_date`, `card_number`, `cvv`, `pin_hash`, `created_at`, `updated_at`) VALUES
(2, 1, 1, 'CARD-20260105-001184', 'deposit', 398.00, 1990.00, 1000.00, '', 'standard', 'pending', NULL, NULL, 0, 0, '2026-01-05 04:40:23', NULL, NULL, NULL, '2029-01-05', NULL, NULL, NULL, '2026-01-05 04:40:23', '2026-01-05 04:40:23');

-- --------------------------------------------------------

--
-- Table structure for table `card_limits`
--

CREATE TABLE `card_limits` (
  `id` int(11) NOT NULL,
  `card_id` int(11) NOT NULL,
  `limit_type` enum('daily_spending','monthly_spending','daily_atm','monthly_atm') NOT NULL,
  `limit_amount` decimal(15,2) NOT NULL,
  `used_amount` decimal(15,2) DEFAULT 0.00,
  `reset_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `card_settings`
--

CREATE TABLE `card_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `card_settings`
--

INSERT INTO `card_settings` (`id`, `setting_key`, `setting_value`, `description`, `created_at`) VALUES
(1, 'min_credit_score', '600', 'Minimum credit score required for card', '2026-01-04 17:58:16'),
(2, 'max_cards_per_user', '5', 'Maximum number of active cards per user', '2026-01-04 17:58:16'),
(3, 'virtual_card_instant', '1', 'Virtual cards are issued instantly (1=true, 0=false)', '2026-01-04 17:58:16'),
(4, 'physical_card_fee', '50', 'Default physical card issuance fee', '2026-01-04 17:58:16'),
(5, 'daily_limit_default', '2500', 'Default daily spending limit', '2026-01-04 17:58:16'),
(6, 'monthly_limit_default', '25000', 'Default monthly spending limit', '2026-01-04 17:58:16'),
(7, 'atm_limit_default', '1000', 'Default ATM withdrawal limit', '2026-01-04 17:58:16'),
(8, 'card_expiry_years', '3', 'Card validity in years', '2026-01-04 17:58:16'),
(9, 'daily_spending_limit_default', '1000.00', NULL, '2026-01-08 15:53:02'),
(10, 'monthly_spending_limit_default', '10000.00', NULL, '2026-01-08 15:53:02'),
(11, 'atm_withdrawal_limit_default', '500.00', NULL, '2026-01-08 15:53:02'),
(12, 'card_activation_fee', '10.00', NULL, '2026-01-08 15:53:02'),
(13, 'card_replacement_fee', '25.00', NULL, '2026-01-08 15:53:02'),
(14, 'international_transaction_fee', '3.00', NULL, '2026-01-08 15:53:02'),
(15, 'atm_withdrawal_fee', '2.50', NULL, '2026-01-08 15:53:02'),
(16, 'inactive_card_days', '180', NULL, '2026-01-08 15:53:03'),
(17, 'auto_suspend_on_fraud', '1', NULL, '2026-01-08 15:53:03'),
(18, 'require_pin_for_transactions', '1', NULL, '2026-01-08 15:53:03'),
(19, 'enable_3d_secure', '1', NULL, '2026-01-08 15:53:03'),
(20, 'transaction_timeout_minutes', '30', NULL, '2026-01-08 15:53:03'),
(21, 'max_daily_transactions', '10', NULL, '2026-01-08 15:53:03'),
(22, 'max_monthly_transactions', '100', NULL, '2026-01-08 15:53:03');

-- --------------------------------------------------------

--
-- Table structure for table `card_status_logs`
--

CREATE TABLE `card_status_logs` (
  `id` int(11) NOT NULL,
  `card_id` int(11) NOT NULL,
  `old_status` varchar(20) NOT NULL,
  `new_status` varchar(20) NOT NULL,
  `reason` text DEFAULT NULL,
  `admin_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `card_transactions`
--

CREATE TABLE `card_transactions` (
  `id` int(11) NOT NULL,
  `card_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `transaction_id` varchar(50) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'USD',
  `merchant_name` varchar(255) DEFAULT NULL,
  `merchant_category` varchar(100) DEFAULT NULL,
  `transaction_type` enum('purchase','atm_withdrawal','online_purchase','refund','fee','reversal') NOT NULL,
  `status` enum('pending','completed','declined','refunded','reversed') DEFAULT 'completed',
  `location` varchar(255) DEFAULT NULL,
  `country` varchar(2) DEFAULT NULL,
  `is_international` tinyint(1) DEFAULT 0,
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `posted_date` timestamp NULL DEFAULT NULL,
  `refund_for` varchar(500) DEFAULT NULL,
  `reversal_for` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `card_types`
--

CREATE TABLE `card_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('virtual','physical','business') NOT NULL,
  `card_network` enum('visa','mastercard','amex') DEFAULT 'visa',
  `issuance_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `annual_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `daily_limit` decimal(15,2) NOT NULL DEFAULT 2500.00,
  `monthly_limit` decimal(15,2) NOT NULL DEFAULT 50000.00,
  `atl_limit` decimal(15,2) NOT NULL DEFAULT 20000.00,
  `max_balance` decimal(15,2) NOT NULL DEFAULT 100000.00,
  `delivery_days` int(11) DEFAULT 7,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `card_types`
--

INSERT INTO `card_types` (`id`, `name`, `description`, `type`, `card_network`, `issuance_fee`, `annual_fee`, `daily_limit`, `monthly_limit`, `atl_limit`, `max_balance`, `delivery_days`, `is_active`, `created_at`) VALUES
(1, 'Virtual Debit Card', 'Instant digital card for online purchases', 'virtual', 'visa', 0.00, 0.00, 2500.00, 25000.00, 1000.00, 50000.00, 0, 1, '2026-01-04 17:58:14'),
(2, 'Platinum Physical Card', 'Premium metal card for worldwide use', 'physical', 'mastercard', 50.00, 99.00, 5000.00, 50000.00, 2000.00, 100000.00, 20, 1, '2026-01-04 17:58:14'),
(3, 'Business Card', 'For business expenses and team management', 'business', 'visa', 100.00, 199.00, 10000.00, 100000.00, 5000.00, 250000.00, 10, 1, '2026-01-04 17:58:14');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `status` enum('new','read','replied','resolved') DEFAULT 'new',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `deposits`
--

CREATE TABLE `deposits` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `usd_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(10) NOT NULL DEFAULT 'USD',
  `payment_method` varchar(50) NOT NULL,
  `receipt_file` varchar(255) DEFAULT NULL,
  `crypto_address` varchar(255) DEFAULT NULL,
  `bank_data` text DEFAULT NULL,
  `transaction_ref` varchar(100) DEFAULT NULL,
  `reference_id` varchar(50) NOT NULL,
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deposits`
--

INSERT INTO `deposits` (`id`, `user_id`, `amount`, `usd_amount`, `currency`, `payment_method`, `receipt_file`, `crypto_address`, `bank_data`, `transaction_ref`, `reference_id`, `status`, `admin_notes`, `created_at`, `updated_at`) VALUES
(1, 1, 10.00, 0.00, 'USD', 'bank_transfer', 'receipt_1767364341_608c2aba8fafcddc.jpg', NULL, NULL, 'testing', 'DEP75D36CB11451FEC6', 'approved', NULL, '2026-01-02 14:32:21', '2026-01-02 14:33:34'),
(2, 1, 20.00, 0.00, 'USD', 'bank_transfer', 'receipt_1767367750_154d68761b0bc5a6.jpg', NULL, NULL, 'testing', 'DEP980D9A7046DD6B00', 'approved', '', '2026-01-02 15:29:10', '2026-01-25 14:45:49'),
(3, 1, 4850.00, 0.00, 'USD', 'Crypto_payments', 'receipt_1767368428_d2ac3e9a5af4d5cd.jpg', NULL, NULL, 'testing', 'DEP9A4DFE6E97E4113A', 'approved', '', '2026-01-02 15:40:28', '2026-01-25 14:44:23'),
(4, 1, 100.00, 0.00, 'USD', 'Crypto_payments', 'receipt_1767368662_be684b829143d37a.jpg', NULL, NULL, 'tesitng', 'DEP43C1E1EF0DE9630E', 'approved', '', '2026-01-02 15:44:22', '2026-01-18 17:13:25'),
(5, 1, 100.00, 0.00, 'USD', 'Crypto_payments', 'receipt_1767369000_5ee4353aac0a4e0c.jpg', NULL, NULL, 'testing', 'DEPA7B7D6368758627E', 'approved', '', '2026-01-02 15:50:00', '2026-01-18 16:10:22'),
(6, 1, 4850.00, 0.00, 'USD', 'bank_transfer', 'receipt_1767371861_5b1aeb40d5d46402.jpg', NULL, NULL, 'Testing', 'DEPC1FEE00F6B73F16F', 'approved', '', '2026-01-02 16:37:41', '2026-01-18 15:51:59'),
(7, 1, 20.00, 0.00, 'USD', 'bank_transfer', 'receipt_1767373082_297539bdd9bb144b.png', NULL, NULL, 'Testing', 'DEP68DE486205E4A9EA', 'approved', '', '2026-01-02 16:58:02', '2026-01-18 15:51:38'),
(8, 1, 20.00, 0.00, 'USD', 'bank_transfer', 'receipt_1767586413_97187b537761fe88.jpg', NULL, NULL, 'Testing', 'DEP6E3878C3A6C2F619', 'approved', '', '2026-01-05 04:13:33', '2026-01-18 06:43:55'),
(9, 5, 3500.00, 0.00, 'USD', 'bank_transfer', 'receipt_1768025421_4f31b3b4d1c1a9b5.jpeg', NULL, NULL, 'Xfrkkkdsghjj', 'DEP24554D8ADA702F14', 'approved', '', '2026-01-10 06:10:21', '2026-01-20 05:37:49'),
(10, 1, 100.00, 100.00, 'USD', 'bank_transfer', 'bank_receipt_1768750406_4b12d4134899c103.png', NULL, '{\"bank_id\":\"4\",\"bank_name\":\"United back for africa (UBA\",\"sender_name\":\"Yahaya Ibrahim\"}', '123465', 'DEPC8AFC9FC12460CE7', 'approved', '', '2026-01-18 15:33:26', '2026-01-18 15:50:07'),
(11, 5, 7600.00, 7600.00, 'USD', 'bank_transfer', 'bank_receipt_1768889110_5e428f31c1819797.jpeg', NULL, '{\"bank_id\":\"6\",\"bank_name\":\"OVEX\",\"sender_name\":\"916008853\"}', 'Kate', 'DEPEBC1AE29C968A035', 'approved', '', '2026-01-20 06:05:10', '2026-01-20 06:07:50'),
(13, 1, 100.00, 100.00, 'USD', 'crypto_payments', 'crypto_proof_1769102078_ca357f6025060547.png', NULL, '{\"crypto_address\":\"bc1qem34d4me8rmvda3mp0w002x559hesp28x9lven\",\"transaction_hash\":\"12345457\"}', '12345457', 'DEP72BE5F08409FBCAA', 'approved', '', '2026-01-22 17:14:38', '2026-01-25 14:35:16'),
(14, 1, 107.00, 107.00, 'USD', 'bank_transfer', 'bank_receipt_1769102189_eedf5d2ef4f60049.jpg', NULL, '{\"bank_id\":\"6\",\"bank_name\":\"OVEX\",\"sender_name\":\"\"}', '123465', 'DEP601C5FDF7D922CF4', 'approved', '', '2026-01-22 17:16:29', '2026-01-24 23:13:24'),
(15, 1, 340.00, 340.00, 'USD', 'bank_transfer', 'bank_receipt_1769102389_e04db65a08e8e5b0.jpg', NULL, '{\"bank_id\":\"6\",\"bank_name\":\"OVEX\",\"sender_name\":\"\"}', '123465', 'DEPE2EA08BF2913BAB7', 'approved', '', '2026-01-22 17:19:49', '2026-01-22 17:34:59'),
(16, 5, 9900.00, 162459.01, 'ZAR', 'crypto_payments', 'crypto_proof_1769125541_a85a3fc01e0ee836.jpg', NULL, '{\"crypto_address\":\"0xD021c81f265B780babcB76cA67BF9C1D78d6902E\",\"transaction_hash\":\"Wweeweeeeeeee\"}', 'Wweeweeeeeeee', 'DEP908A2A8D83975225', 'approved', '', '2026-01-22 23:45:41', '2026-01-22 23:54:30'),
(17, 7, 200.00, 200.00, 'ETH', 'crypto_payments', 'crypto_proof_1769354382_c3f19ccb10153cb1.jpg', NULL, '{\"crypto_address\":\"0xD021c81f265B780babcB76cA67BF9C1D78d6902E\",\"transaction_hash\":\"Hhgdfghhh\"}', 'Hhgdfghhh', 'DEPF63D1DEB04759AB1', 'approved', '', '2026-01-25 15:19:42', '2026-01-25 15:28:06');

-- --------------------------------------------------------

--
-- Table structure for table `exchange_rates`
--

CREATE TABLE `exchange_rates` (
  `id` int(11) NOT NULL,
  `from_currency` varchar(10) NOT NULL,
  `to_currency` varchar(10) NOT NULL,
  `rate` decimal(20,8) NOT NULL,
  `fee_percentage` decimal(5,2) DEFAULT 0.00,
  `min_amount` decimal(20,8) DEFAULT 0.00000000,
  `max_amount` decimal(20,8) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exchange_rates`
--

INSERT INTO `exchange_rates` (`id`, `from_currency`, `to_currency`, `rate`, `fee_percentage`, `min_amount`, `max_amount`, `status`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(9, 'USD', 'ZAR', 16.41000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 06:35:20', '2026-01-20 06:35:20', 1, NULL),
(10, 'ZAR', 'USD', 0.06093845, 0.00, 0.00000000, NULL, 'active', '2026-01-20 06:35:20', '2026-01-20 06:35:20', 1, NULL),
(11, 'USD', 'GBP', 0.74000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 06:54:10', '2026-01-20 06:54:10', 1, NULL),
(12, 'GBP', 'USD', 1.35135135, 0.00, 0.00000000, NULL, 'active', '2026-01-20 06:54:10', '2026-01-20 06:54:10', 1, NULL),
(13, 'USD', 'MXN', 17.60000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 06:56:17', '2026-01-20 06:56:17', 1, NULL),
(14, 'MXN', 'USD', 0.05681818, 0.00, 0.00000000, NULL, 'active', '2026-01-20 06:56:17', '2026-01-20 06:56:17', 1, NULL),
(15, 'USD', 'BWP', 13.38000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 06:57:28', '2026-01-20 06:57:28', 1, NULL),
(16, 'BWP', 'USD', 0.07473842, 0.00, 0.00000000, NULL, 'active', '2026-01-20 06:57:28', '2026-01-20 06:57:28', 1, NULL),
(17, 'USD', 'ZiG', 361.90000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:02:29', '2026-01-20 07:02:29', 1, NULL),
(18, 'ZiG', 'USD', 0.00276319, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:02:29', '2026-01-20 07:02:29', 1, NULL),
(19, 'USD', 'INR', 91.01000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:03:45', '2026-01-20 07:03:45', 1, NULL),
(20, 'INR', 'USD', 0.01098780, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:03:45', '2026-01-20 07:03:45', 1, NULL),
(21, 'USD', 'AUD', 1.49000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:04:59', '2026-01-20 07:04:59', 1, NULL),
(22, 'AUD', 'USD', 0.67114094, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:04:59', '2026-01-20 07:04:59', 1, NULL),
(23, 'USD', 'CNY', 6.97000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:05:50', '2026-01-20 07:05:50', 1, NULL),
(24, 'CNY', 'USD', 0.14347202, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:05:50', '2026-01-20 07:05:50', 1, NULL),
(25, 'USD', 'ZMW', 20.00000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:06:46', '2026-01-20 07:06:46', 1, NULL),
(26, 'ZMW', 'USD', 0.05000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:06:46', '2026-01-20 07:06:46', 1, NULL),
(27, 'USD', 'CAD', 1.39000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:08:09', '2026-01-20 07:08:09', 1, NULL),
(28, 'CAD', 'USD', 0.71942446, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:08:09', '2026-01-20 07:08:09', 1, NULL),
(29, 'USD', 'PEN', 3.35000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:09:35', '2026-01-20 07:09:35', 1, NULL),
(30, 'PEN', 'USD', 0.29850746, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:09:35', '2026-01-20 07:09:35', 1, NULL),
(31, 'USD', 'HNL', 26.34000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:10:21', '2026-01-20 07:10:21', 1, NULL),
(32, 'HNL', 'USD', 0.03796507, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:10:21', '2026-01-20 07:10:21', 1, NULL),
(33, 'USD', 'VED', 344.07600000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:11:25', '2026-01-20 07:11:25', 1, NULL),
(34, 'VED', 'USD', 0.00290633, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:11:25', '2026-01-20 07:11:25', 1, NULL),
(35, 'USD', 'PKR', 279.43000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:12:12', '2026-01-20 07:12:12', 1, NULL),
(36, 'PKR', 'USD', 0.00357871, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:12:12', '2026-01-20 07:12:12', 1, NULL),
(37, 'USD', 'IRR', 107250000.00000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:13:32', '2026-01-20 07:13:32', 1, NULL),
(38, 'IRR', 'USD', 0.00000001, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:13:32', '2026-01-20 07:13:32', 1, NULL),
(39, 'USD', 'BRL', 5.37000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:14:55', '2026-01-20 07:14:55', 1, NULL),
(40, 'BRL', 'USD', 0.18621974, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:14:55', '2026-01-20 07:14:55', 1, NULL),
(41, 'USD', 'ILS', 3.16000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:15:49', '2026-01-20 07:15:49', 1, NULL),
(42, 'ILS', 'USD', 0.31645570, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:15:49', '2026-01-20 07:15:49', 1, NULL),
(43, 'USD', 'BDT', 122.15000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:16:48', '2026-01-20 07:16:48', 1, NULL),
(44, 'BDT', 'USD', 0.00818666, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:16:48', '2026-01-20 07:16:48', 1, NULL),
(45, 'USD', 'LSL', 16.45000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:17:41', '2026-01-20 07:17:41', 1, NULL),
(46, 'LSL', 'USD', 0.06079027, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:17:41', '2026-01-20 07:17:41', 1, NULL),
(47, 'USD', 'BTC', 0.00001100, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:19:49', '2026-01-20 07:19:49', 1, NULL),
(48, 'BTC', 'USD', 90909.09090909, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:19:49', '2026-01-20 07:19:49', 1, NULL),
(49, 'USD', 'USDC', 0.99980000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:21:02', '2026-01-20 07:21:02', 1, NULL),
(50, 'USDC', 'USD', 1.00020004, 0.00, 0.00000000, NULL, 'active', '2026-01-20 07:21:02', '2026-01-20 07:21:02', 1, NULL),
(51, 'USD', 'USDT', 1.00000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 10:38:16', '2026-01-20 10:38:16', 1, NULL),
(52, 'USDT', 'USD', 1.00000000, 0.00, 0.00000000, NULL, 'active', '2026-01-20 10:38:16', '2026-01-20 10:38:16', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `failed_login_attempts`
--

CREATE TABLE `failed_login_attempts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `attempt_time` datetime DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `investments`
--

CREATE TABLE `investments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `plan_name` varchar(100) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `duration_days` int(11) NOT NULL,
  `days_completed` int(11) DEFAULT 0,
  `profit_percentage` decimal(5,2) NOT NULL,
  `daily_profit` decimal(15,2) NOT NULL,
  `total_profit` decimal(15,2) NOT NULL,
  `reference_id` varchar(50) NOT NULL,
  `status` enum('active','completed','cancelled','pending') DEFAULT 'active',
  `start_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `end_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_profit_date` date DEFAULT NULL,
  `claimed_profit` decimal(15,2) DEFAULT 0.00,
  `next_profit_date` date DEFAULT NULL,
  `compound_option` varchar(520) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `investments`
--

INSERT INTO `investments` (`id`, `user_id`, `plan_id`, `plan_name`, `amount`, `duration_days`, `days_completed`, `profit_percentage`, `daily_profit`, `total_profit`, `reference_id`, `status`, `start_date`, `end_date`, `created_at`, `updated_at`, `last_profit_date`, `claimed_profit`, `next_profit_date`, `compound_option`) VALUES
(1, 1, 0, 'Starter Plan', 10.00, 30, 30, 10.00, 0.03, 10.00, 'INVE6F6BDC61767365922', 'completed', '2026-01-02 14:58:42', '2026-01-14 12:09:08', '2026-01-02 14:58:42', '2026-02-15 18:31:56', NULL, 0.00, '2026-01-03', NULL),
(2, 1, 0, 'Starter Plan', 10.00, 30, 30, 10.00, 0.03, 2.00, 'INV584783191767373203', 'completed', '2026-01-02 17:00:03', '2026-02-01 18:00:03', '2026-01-02 17:00:03', '2026-02-15 18:20:08', '2026-02-15', 30.00, '2026-02-16', NULL),
(3, 1, 0, 'Starter Plan', 10.00, 30, 30, 10.00, 0.03, 1.00, 'INVB7D72E1A1767586523', 'completed', '2026-01-05 04:15:23', '2026-01-08 15:43:54', '2026-01-05 04:15:23', '2026-02-15 18:06:25', NULL, 0.00, '2026-01-06', NULL),
(4, 1, 1, 'Starter Plan', 50.00, 3, 3, 3.00, 0.50, 1.50, '', 'completed', '2026-01-17 23:00:00', '2026-01-21 00:00:00', '2026-01-18 16:44:11', '2026-02-01 17:46:09', NULL, 0.00, '2026-02-02', 'none'),
(17, 1, 1, 'Starter Plan', 50.00, 3, 3, 3.00, 0.50, 1.50, 'INV202601251543208242', 'completed', '2026-01-25 14:43:20', '2026-01-28 15:43:20', '2026-01-25 14:43:20', '2026-02-15 18:34:13', NULL, 0.00, '2026-02-02', 'none'),
(18, 7, 1, 'Starter Plan', 50.00, 3, 3, 3.00, 0.50, 1.50, 'INV202601251627169066', 'completed', '2026-01-25 15:27:16', '2026-01-28 16:27:16', '2026-01-25 15:27:16', '2026-02-01 17:46:09', NULL, 0.00, '2026-02-02', 'none'),
(19, 5, 9, 'Real Estate Plan', 10000.00, 20, 20, 15.00, 75.00, 1500.00, 'INV202601260649005211', 'completed', '2026-01-26 05:49:00', '2026-02-15 06:49:00', '2026-01-26 05:49:00', '2026-02-14 23:00:05', NULL, 0.00, '2026-02-16', 'weekly'),
(20, 5, 3, 'VIP Plan', 5000.00, 10, 6, 6.00, 30.00, 300.00, 'INV202602111440245440', 'active', '2026-02-11 13:40:24', '2026-02-21 14:40:24', '2026-02-11 13:40:24', '2026-02-16 23:00:03', NULL, 0.00, '2026-02-16', 'none'),
(21, 1, 1, 'Starter Plan', 50.00, 3, 2, 3.00, 0.50, 1.50, 'INV202602151933519773', 'active', '2026-02-15 18:33:51', '2026-02-18 19:33:51', '2026-02-15 18:33:51', '2026-02-16 23:00:03', NULL, 0.00, '2026-02-16', 'none'),
(22, 1, 1, 'Starter Plan', 50.00, 3, 2, 3.00, 0.50, 1.50, 'INV202602151948029468', 'active', '2026-02-15 18:48:02', '2026-02-18 19:48:02', '2026-02-15 18:48:02', '2026-02-16 23:00:03', NULL, 0.00, '2026-02-16', 'none'),
(23, 7, 1, 'Starter Plan', 50.00, 3, 1, 3.00, 0.50, 1.50, 'INV202602162352571872', 'active', '2026-02-16 22:52:57', '2026-02-19 23:52:57', '2026-02-16 22:52:57', '2026-02-16 23:00:03', NULL, 0.00, '2026-02-17', 'none');

-- --------------------------------------------------------

--
-- Table structure for table `investment_logs`
--

CREATE TABLE `investment_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `investment_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `investment_logs`
--

INSERT INTO `investment_logs` (`id`, `user_id`, `investment_id`, `action`, `amount`, `details`, `created_at`) VALUES
(1, 1, 4, 'investment_created', 50.00, 'Created investment in plan: Starter Plan for $50', '2026-01-18 16:44:11'),
(2, 1, 17, 'investment_created', 50.00, 'Created investment in plan: Starter Plan for $50.00 (Ref: INV202601251543208242)', '2026-01-25 14:43:20'),
(3, 7, 18, 'investment_created', 50.00, 'Created investment in plan: Starter Plan for $50.00 (Ref: INV202601251627169066)', '2026-01-25 15:27:16'),
(4, 5, 19, 'investment_created', 10000.00, 'Created investment in plan: Real Estate Plan for $10,000.00 (Ref: INV202601260649005211)', '2026-01-26 05:49:00'),
(5, 5, 20, 'investment_created', 5000.00, 'Created investment in plan: VIP Plan for $5,000.00 (Ref: INV202602111440245440)', '2026-02-11 13:40:24'),
(6, 1, 2, 'profit_claimed', 30.00, 'Claimed profit from investment #2 - Amount: $30.00', '2026-02-15 18:12:48'),
(7, 1, 21, 'investment_created', 50.00, 'Created investment in plan: Starter Plan for $50.00 (Ref: INV202602151933519773)', '2026-02-15 18:33:51'),
(8, 1, 22, 'investment_created', 50.00, 'Created investment in plan: Starter Plan for $50.00 (Ref: INV202602151948029468)', '2026-02-15 18:48:02'),
(9, 7, 23, 'investment_created', 50.00, 'Created investment in plan: Starter Plan for $50.00 (Ref: INV202602162352571872)', '2026-02-16 22:52:57');

-- --------------------------------------------------------

--
-- Table structure for table `investment_plans`
--

CREATE TABLE `investment_plans` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `min_amount` decimal(15,2) NOT NULL,
  `max_amount` decimal(15,2) NOT NULL,
  `roi_percentage` decimal(5,2) NOT NULL,
  `duration_days` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `investment_type` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `investment_plans`
--

INSERT INTO `investment_plans` (`id`, `name`, `min_amount`, `max_amount`, `roi_percentage`, `duration_days`, `description`, `investment_type`, `is_active`, `created_at`) VALUES
(1, 'Starter Plan', 50.00, 999.00, 3.00, 3, 'Perfect for beginners - 3% ROI in 3 days', 'crypto', 1, '2026-01-02 13:58:51'),
(2, 'Premium Plan', 1000.00, 4999.00, 4.00, 4, 'For serious investors - 4% ROI in 4 days', 'crypto', 1, '2026-01-02 13:58:51'),
(3, 'VIP Plan', 5000.00, 9999.00, 6.00, 10, 'Exclusive VIP plan - 6% ROI in 10 days', 'crypto', 1, '2026-01-02 13:58:51'),
(9, 'Real Estate Plan', 10000.00, 19999.00, 15.00, 20, '', 'estate', 1, '2026-01-22 22:42:44'),
(10, 'Estate Gold Plan', 20000.00, 29900.00, 30.00, 35, '', 'estate', 1, '2026-01-22 22:45:46');

-- --------------------------------------------------------

--
-- Table structure for table `loan_applications`
--

CREATE TABLE `loan_applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `loan_type_id` int(11) NOT NULL,
  `application_number` varchar(500) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `term_months` int(11) NOT NULL,
  `interest_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `purpose` varchar(100) DEFAULT NULL,
  `collateral_type` enum('crypto','realestate','investment','other') NOT NULL,
  `collateral_value` decimal(15,2) NOT NULL,
  `collateral_description` text DEFAULT NULL,
  `status` enum('draft','pending','under_review','approved','rejected','disbursed','defaulted','paid','cancelled') DEFAULT 'draft',
  `admin_notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `credit_score` int(11) DEFAULT 0,
  `monthly_income` decimal(15,2) DEFAULT 0.00,
  `employment_status` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_date` timestamp NULL DEFAULT NULL,
  `rejected_date` timestamp NULL DEFAULT NULL,
  `disbursed_date` timestamp NULL DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_applications`
--

INSERT INTO `loan_applications` (`id`, `user_id`, `loan_type_id`, `application_number`, `amount`, `term_months`, `interest_rate`, `purpose`, `collateral_type`, `collateral_value`, `collateral_description`, `status`, `admin_notes`, `rejection_reason`, `credit_score`, `monthly_income`, `employment_status`, `notes`, `application_date`, `approved_date`, `rejected_date`, `disbursed_date`, `due_date`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'LN-20260108121525-001677', 1000.00, 12, 0.00, '0', 'crypto', 500.00, 'testing', 'pending', NULL, NULL, 600, 200.00, 'employed', '0', '2026-01-08 11:15:25', NULL, NULL, NULL, NULL, '2026-01-08 11:15:25', '2026-01-08 11:15:25'),
(2, 5, 1, 'LN-20260112161959-005281', 10000.00, 6, 0.00, '0', 'investment', 78000.00, '74', 'pending', NULL, NULL, 600, 50000.00, 'business_owner', '0', '2026-01-12 15:19:59', NULL, NULL, NULL, NULL, '2026-01-12 15:19:59', '2026-01-12 15:19:59');

-- --------------------------------------------------------

--
-- Table structure for table `loan_collateral`
--

CREATE TABLE `loan_collateral` (
  `id` int(11) NOT NULL,
  `loan_application_id` int(11) NOT NULL,
  `collateral_type` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `estimated_value` decimal(15,2) NOT NULL,
  `document_path` varchar(500) DEFAULT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_repayments`
--

CREATE TABLE `loan_repayments` (
  `id` int(11) NOT NULL,
  `loan_application_id` int(11) NOT NULL,
  `installment_number` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `principal` decimal(15,2) NOT NULL,
  `interest` decimal(15,2) NOT NULL,
  `status` enum('pending','paid','overdue','waived') DEFAULT 'pending',
  `paid_date` date DEFAULT NULL,
  `late_fee` decimal(15,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_settings`
--

CREATE TABLE `loan_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_settings`
--

INSERT INTO `loan_settings` (`id`, `setting_key`, `setting_value`, `description`, `created_at`) VALUES
(1, 'max_loan_limit', '100', 'Maximum loan amount per user', '2026-01-04 17:34:32'),
(2, 'min_credit_score', '600', 'Minimum credit score required', '2026-01-04 17:34:32'),
(3, 'processing_days', '3', 'Loan processing time in business days', '2026-01-04 17:34:32'),
(4, 'late_payment_fee', '50', 'Late payment fee in dollars', '2026-01-04 17:34:32'),
(5, 'max_active_loans', '3', 'Maximum number of active loans per user', '2026-01-04 17:34:32'),
(6, 'auto_approval_limit', '100', 'Auto-approval limit for loans below this amount', '2026-01-04 17:34:32');

-- --------------------------------------------------------

--
-- Table structure for table `loan_transactions`
--

CREATE TABLE `loan_transactions` (
  `id` int(11) NOT NULL,
  `loan_application_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `transaction_type` enum('disbursement','repayment','fee','refund') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `method` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','completed','failed','cancelled') DEFAULT 'pending',
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_types`
--

CREATE TABLE `loan_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `min_amount` decimal(15,2) NOT NULL DEFAULT 1000.00,
  `max_amount` decimal(15,2) NOT NULL DEFAULT 50000.00,
  `min_term` int(11) DEFAULT 6,
  `max_term` int(11) DEFAULT 36,
  `interest_rate` decimal(5,2) NOT NULL DEFAULT 10.00,
  `ltv_ratio` decimal(5,2) NOT NULL DEFAULT 150.00,
  `processing_fee` decimal(10,2) DEFAULT 0.00,
  `requirements` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_types`
--

INSERT INTO `loan_types` (`id`, `name`, `description`, `min_amount`, `max_amount`, `min_term`, `max_term`, `interest_rate`, `ltv_ratio`, `processing_fee`, `requirements`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Crypto-Backed Personal Loan', 'Use your crypto assets as collateral for a personal loan', 1000.00, 50000.00, 6, 36, 10.00, 50.00, 50.00, NULL, 1, '2026-01-04 17:34:31', '2026-01-08'),
(2, 'Real Estate Equity Loan', 'Borrow against your real estate investment equity', 5000.00, 200000.00, 12, 60, 8.00, 125.00, 100.00, '<br />\r\n<b>Warning</b>:  Undefined array key \"requirements\" in <b>/opt/lampp/htdocs/capitalchainhub/admin/loans.php</b> on line <b>2304</b><br />', 1, '2026-01-04 17:34:31', '2026-01-08'),
(3, 'Investment Portfolio Loan', 'Use your investment portfolio as collateral', 2000.00, 100000.00, 6, 24, 9.00, 140.00, 75.00, NULL, 1, '2026-01-04 17:34:31', '2026-01-08');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `success` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `ip_address`, `attempt_time`, `success`) VALUES
(1, 'admin@capitalchainhub.com', '::1', '2026-01-08 12:10:45', 1),
(2, 'admin@capitalchainhub.com', '::1', '2026-01-08 12:40:36', 1),
(3, 'admin@capitalchainhub.com', '::1', '2026-01-08 12:40:46', 1),
(4, 'admin@capitalchainhub.com', '::1', '2026-01-08 13:03:12', 1),
(5, 'admin@capitalchainhub.com', '105.112.124.27', '2026-01-09 10:52:02', 0),
(6, 'admin@capitalchainhub.com', '105.112.124.27', '2026-01-09 10:52:10', 1),
(7, 'admin@capitalchainhub.com', '77.111.246.36', '2026-01-09 11:11:21', 0),
(8, 'admin@capitalchainhub.com', '102.90.96.212', '2026-01-09 12:50:07', 1),
(9, 'admin@capitalchainhub.com', '102.89.34.250', '2026-01-09 18:39:51', 0),
(10, 'info@capitalchainhub.pro', '102.89.34.250', '2026-01-09 18:41:40', 1),
(11, 'info@capitalchainhub.pro', '102.90.103.226', '2026-01-10 06:01:00', 1),
(12, 'info@capitalchainhub.pro', '102.90.103.226', '2026-01-10 06:05:13', 1),
(13, 'admin@capitalchainhub.com', '102.90.102.147', '2026-01-11 09:42:01', 0),
(14, 'admin@capitalchainhub.com', '102.90.102.147', '2026-01-11 09:42:09', 0),
(15, 'info@capitalchainhub.pro', '102.90.102.147', '2026-01-11 09:43:46', 1),
(16, 'info@capitalchainhub.pro', '105.120.129.78', '2026-01-11 13:16:04', 1),
(17, 'info@capitalchainhub.pro', '102.90.100.177', '2026-01-14 10:59:33', 1),
(18, 'info@capitalchainhub.pro', '105.120.132.206', '2026-01-16 23:47:36', 1),
(19, 'info@capitalchainhub.pro', '102.90.103.124', '2026-01-17 06:46:48', 1),
(20, 'info@capitalchainhub.pro', '102.90.103.124', '2026-01-17 09:46:44', 1),
(21, 'admin@capitalchainhub.com', '105.117.4.231', '2026-01-17 11:35:32', 0),
(22, 'info@capitalchainhub.pro', '105.117.6.144', '2026-01-17 15:23:17', 1),
(23, 'info@capitalchainhub.pro', '105.120.129.183', '2026-01-17 16:56:41', 1),
(24, 'info@capitalchainhub.pro', '105.117.5.31', '2026-01-17 17:05:11', 1),
(25, 'info@capitalchainhub.pro', '102.90.98.176', '2026-01-17 19:56:46', 1),
(26, 'info@capitalchainhub.pro', '102.90.98.176', '2026-01-17 20:04:45', 1),
(27, 'info@capitalchainhub.pro', '105.120.133.232', '2026-01-18 05:31:19', 1),
(28, 'info@capitalchainhub.pro', '105.117.3.162', '2026-01-18 14:40:24', 0),
(29, 'info@capitalchainhub.pro', '105.117.3.162', '2026-01-18 14:41:04', 0),
(30, 'nfo@capitalchainhub.pro', '105.117.3.162', '2026-01-18 14:41:14', 0),
(31, 'info@capitalchainhub.pro', '105.117.3.162', '2026-01-18 14:41:16', 0),
(32, 'info@capitalchainhub.pro', '105.117.3.162', '2026-01-18 14:41:33', 1),
(33, 'info@capitalchainhub.pro', '77.111.246.19', '2026-01-18 15:46:53', 1),
(34, 'info@capitalchainhub.pro', '102.90.82.63', '2026-01-18 22:11:30', 1),
(35, 'info@capitalchainhub.pro', '105.120.130.66', '2026-01-19 15:21:09', 1),
(36, 'info@capitalchainhub.pro', '77.111.246.22', '2026-01-19 17:08:17', 1),
(37, 'info@capitalchainhub.pro', '105.113.36.83', '2026-01-19 17:55:09', 1),
(38, 'info@capitalchainhub.pro', '105.112.139.118', '2026-01-20 05:35:43', 1),
(39, 'info@capitalchainhub.pro', '105.112.139.118', '2026-01-20 06:31:14', 1),
(40, 'info@capitalchainhub.pro', '105.112.212.19', '2026-01-20 06:52:44', 1),
(41, 'info@capitalchainhub.pro', '105.112.221.189', '2026-01-20 10:36:18', 1),
(42, 'info@capitalchainhub.pro', '77.111.246.46', '2026-01-20 16:42:28', 1),
(43, 'info@capitalchainhub.pro', '77.111.246.48', '2026-01-22 17:33:57', 1),
(44, 'info@capitalchainhub.pro', '102.90.79.73', '2026-01-22 17:42:04', 1),
(45, 'info@capitalchainhub.pro', '105.112.176.44', '2026-01-22 22:32:54', 1),
(46, 'info@capitalchainhub.pro', '102.90.99.87', '2026-01-24 23:05:31', 1),
(47, 'yahayaibraheem808@gmail.com', '77.111.246.49', '2026-01-25 14:33:39', 0),
(48, 'info@capitalchainhub.pro', '77.111.246.49', '2026-01-25 14:33:44', 1),
(49, 'info@capitalchainhub.pro', '102.90.115.115', '2026-01-25 15:21:00', 1),
(50, 'info@capitalchainhub.pro', '77.111.246.49', '2026-01-25 16:32:30', 1),
(51, 'info@capitalchainhub.pro', '98.97.79.2', '2026-02-12 15:01:42', 1),
(52, 'info@capitalchainhub.pro', '98.97.79.2', '2026-02-12 15:16:40', 1),
(53, 'info@capitalchainhub.pro', '102.90.102.6', '2026-02-13 12:17:47', 1),
(54, 'admin@capitalchainhub.com', '105.119.34.33', '2026-02-15 18:48:35', 0),
(66, 'info@capitalchainhub.pro', '102.90.96.137', '2026-02-16 22:40:29', 0),
(67, 'info@capitalchainhub.pro', '102.90.96.137', '2026-02-16 22:42:09', 1),
(68, 'info@capitalchainhub.pro', '102.90.96.137', '2026-02-16 23:13:36', 1),
(69, 'info@capitalchainhub.pro', '105.113.35.31', '2026-02-17 05:06:08', 1),
(70, 'info@capitalchainhub.pro', '105.113.35.31', '2026-02-17 05:31:03', 1),
(71, 'info@capitalchainhub.pro', '197.211.63.59', '2026-02-17 10:32:56', 1),
(72, 'info@capitalchainhub.pro', '197.211.63.59', '2026-02-17 10:36:40', 1),
(73, 'info@capitalchainhub.pro', '197.211.63.59', '2026-02-17 10:44:52', 1);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_logs`
--

CREATE TABLE `password_reset_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `is_resend` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_reset_logs`
--

INSERT INTO `password_reset_logs` (`id`, `user_id`, `ip_address`, `user_agent`, `is_resend`, `created_at`) VALUES
(1, 1, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', 0, '2026-01-02 12:02:29');

-- --------------------------------------------------------

--
-- Table structure for table `promotion_banners`
--

CREATE TABLE `promotion_banners` (
  `id` int(11) NOT NULL,
  `banner_name` varchar(100) NOT NULL,
  `banner_size` varchar(20) DEFAULT NULL,
  `embed_code` text DEFAULT NULL,
  `preview_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `promotion_banners`
--

INSERT INTO `promotion_banners` (`id`, `banner_name`, `banner_size`, `embed_code`, `preview_image`, `is_active`, `created_at`) VALUES
(1, 'Leaderboard Banner', '728x90', '<div class=\"banner-ad\" style=\"width:728px;height:90px;background:linear-gradient(135deg, #00d4ff, #7700ff);color:white;padding:10px;border-radius:8px;\"><h4 style=\"margin:0;\">Invest with CapitalChainHub</h4><p style=\"margin:5px 0 0 0;\">Earn up to 30% ROI</p></div>', 'banner1.jpg', 1, '2026-01-04 16:39:12'),
(2, 'Medium Rectangle', '300x250', '<div class=\"banner-ad\" style=\"width:300px;height:250px;background:linear-gradient(135deg, #7700ff, #ff00cc);color:white;padding:15px;border-radius:8px;text-align:center;\"><h3 style=\"margin:0;\">CapitalChainHub</h3><p style=\"margin:5px 0 0 0;\">Crypto & Real Estate Investments</p></div>', 'banner2.jpg', 1, '2026-01-04 16:39:12'),
(3, 'Standard Banner', '468x60', '<div class=\"banner-ad\" style=\"width:468px;height:60px;background:linear-gradient(90deg, #00d4ff, #7700ff);color:white;display:flex;align-items:center;justify-content:center;border-radius:8px;\"><h3 style=\"margin:0;\">Earn 5% Commission</h3><p style=\"margin:0 0 0 10px;\">Refer friends to CapitalChainHub</p></div>', 'banner3.jpg', 1, '2026-01-04 16:39:12');

-- --------------------------------------------------------

--
-- Table structure for table `referral_bonuses`
--

CREATE TABLE `referral_bonuses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `bonus_type` varchar(50) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `milestone` int(11) DEFAULT 0,
  `status` enum('pending','paid','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `paid_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_commissions`
--

CREATE TABLE `referral_commissions` (
  `id` int(11) NOT NULL,
  `referrer_id` int(11) NOT NULL,
  `referral_id` int(11) NOT NULL,
  `investment_id` int(11) DEFAULT NULL,
  `level` int(11) NOT NULL DEFAULT 1,
  `amount` decimal(15,2) NOT NULL,
  `commission_rate` decimal(5,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` enum('pending','paid','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `paid_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_leaderboard`
--

CREATE TABLE `referral_leaderboard` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `month_year` varchar(7) NOT NULL,
  `referral_count` int(11) DEFAULT 0,
  `total_commission` decimal(15,2) DEFAULT 0.00,
  `total_investments` decimal(15,2) DEFAULT 0.00,
  `rank_position` int(11) DEFAULT 0,
  `tier` enum('member','bronze','silver','gold','platinum') DEFAULT 'member',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_settings`
--

CREATE TABLE `referral_settings` (
  `id` int(11) NOT NULL,
  `level` int(11) NOT NULL,
  `commission_rate` decimal(5,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `referral_settings`
--

INSERT INTO `referral_settings` (`id`, `level`, `commission_rate`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 5.00, 'Level 1 - Direct Referrals', 1, '2026-01-04 16:39:11', '2026-01-09'),
(2, 2, 2.00, 'Level 2 - Indirect Referrals', 1, '2026-01-04 16:39:11', '2026-01-09'),
(3, 3, 1.00, 'Level 3 - Third Level Referrals', 1, '2026-01-04 16:39:11', '2026-01-09'),
(4, 5, 5.00, 'testing', 1, '2026-01-09 05:11:20', '2026-01-09');

-- --------------------------------------------------------

--
-- Table structure for table `support_contacts`
--

CREATE TABLE `support_contacts` (
  `id` int(11) NOT NULL,
  `contact_type` enum('whatsapp','phone','email','address','telegram','skype') NOT NULL,
  `contact_value` varchar(255) NOT NULL,
  `display_name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `working_hours` varchar(100) DEFAULT NULL,
  `response_time` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `support_contacts`
--

INSERT INTO `support_contacts` (`id`, `contact_type`, `contact_value`, `display_name`, `description`, `working_hours`, `response_time`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'whatsapp', '+14706973151', 'WhatsApp Support', 'Instant messaging support via WhatsApp', '24/7', 'Instant', 1, 1, '2026-01-05 04:09:24', '2026-01-14 11:20:53'),
(2, 'phone', '+14706973151', 'Phone Support', 'Call our support line for immediate assistance', 'Mon-Fri: 9AM-6PM EST', 'Immediate', 1, 2, '2026-01-05 04:09:24', '2026-01-14 11:21:20'),
(3, 'email', 'info@capitalchainhub.pro', 'Email Support', 'Send us an email and we\'ll respond within 24 hours', '24/7', 'Within 24 hours', 1, 3, '2026-01-05 04:09:24', '2026-01-17 00:14:35'),
(4, 'email', 'info@capitalchainhub.pro', 'Investment Support', 'Email for investment-related queries', 'Mon-Fri: 9AM-6PM EST', 'Within 12 hours', 1, 4, '2026-01-05 04:09:24', '2026-01-17 00:14:43'),
(5, 'address', '1007 N Orange St, Wilmington, DE 19801', 'Head Office', 'Our main office address', 'Mon-Fri: 9AM-5PM EST', 'N/A', 1, 5, '2026-01-05 04:09:24', '2026-01-17 00:15:09'),
(6, 'telegram', '@CapitalChainHub', 'Telegram Support', 'Join our Telegram channel for updates', '24/7', 'Within 1 hour', 1, 6, '2026-01-05 04:09:24', '2026-01-05 04:09:24'),
(7, 'skype', 'capitalchainhub.support', 'Skype Support', 'Video call support for complex issues', 'Mon-Fri: 10AM-4PM EST', 'By appointment', 1, 7, '2026-01-05 04:09:24', '2026-01-05 04:09:24');

-- --------------------------------------------------------

--
-- Table structure for table `support_departments`
--

CREATE TABLE `support_departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon_class` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `support_departments`
--

INSERT INTO `support_departments` (`id`, `name`, `description`, `icon_class`, `is_active`, `created_at`) VALUES
(1, 'Account Support', 'Issues related to your account, login, verification', 'fas fa-user', 1, '2026-01-05 04:09:24'),
(2, 'Investment Support', 'Questions about investment plans, returns, strategies', 'fas fa-chart-line', 1, '2026-01-05 04:09:24'),
(3, 'Wallet & Funds', 'Deposits, withdrawals, wallet transfers, balances', 'fas fa-wallet', 1, '2026-01-05 04:09:24'),
(4, 'Cards & Loans', 'Card applications, loan inquiries, repayment', 'fas fa-credit-card', 1, '2026-01-05 04:09:24'),
(5, 'Technical Support', 'Website issues, bugs, technical problems', 'fas fa-cogs', 1, '2026-01-05 04:09:24'),
(6, 'Security Support', 'Security concerns, suspicious activity, 2FA', 'fas fa-shield-alt', 1, '2026-01-05 04:09:24'),
(7, 'Referral Program', 'Referral commissions, sharing links, bonuses', 'fas fa-users', 1, '2026-01-05 04:09:24');

-- --------------------------------------------------------

--
-- Table structure for table `support_team`
--

CREATE TABLE `support_team` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `position` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `photo_url` varchar(500) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `support_team`
--

INSERT INTO `support_team` (`id`, `name`, `position`, `department`, `email`, `phone`, `photo_url`, `bio`, `is_active`, `created_at`) VALUES
(1, 'Sarah Johnson', 'Head of Customer Support', 'Account Support', 'sarah@capitalchainhub.pro', '+1-800-123-4567', NULL, 'With 10+ years in financial services, Sarah leads our support team.', 1, '2026-01-05 04:09:25'),
(2, 'Michael Chen', 'Investment Specialist', 'Investment Support', 'michael@capitalchainhub.pro', '+1-800-123-4568', NULL, 'Michael has 8 years of investment advisory experience.', 1, '2026-01-05 04:09:25'),
(3, 'Emily Rodriguez', 'Technical Support Lead', 'Technical Support', 'emily@capitalchainhub.pro', '+1-800-123-4569', NULL, 'Emily manages all technical aspects of our platform.', 1, '2026-01-05 04:09:25'),
(4, 'David Wilson', 'Security Specialist', 'Security Support', 'david@capitalchainhub.pro', '+1-800-123-4570', NULL, 'David ensures the highest security standards for our users.', 1, '2026-01-05 04:09:25');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('deposit','withdrawal','investment','profit','transfer','bonus') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` text DEFAULT NULL,
  `balance_after` decimal(15,2) NOT NULL,
  `status` enum('pending','approve','completed') DEFAULT 'pending',
  `reference_id` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `user_id`, `type`, `amount`, `description`, `balance_after`, `status`, `reference_id`, `created_at`) VALUES
(1, 1, 'deposit', 10.00, 'Bank deposit - Pending approval', 0.00, 'pending', 'DEP75D36CB11451FEC6', '2026-01-02 14:32:21'),
(2, 1, 'investment', 10.00, 'Investment in Starter Plan (Ref: INVE6F6BDC61767365922)', 0.00, 'pending', 'INVE6F6BDC61767365922', '2026-01-02 14:58:42'),
(3, 1, 'deposit', 20.00, 'Bank deposit - Pending approval', 0.00, 'pending', 'DEP980D9A7046DD6B00', '2026-01-02 15:29:10'),
(4, 1, 'deposit', 4850.00, 'Bank deposit - Pending approval', 0.00, 'pending', 'DEP9A4DFE6E97E4113A', '2026-01-02 15:40:28'),
(5, 1, 'deposit', 100.00, 'Bank deposit - Pending approval', 0.00, 'pending', 'DEP43C1E1EF0DE9630E', '2026-01-02 15:44:22'),
(6, 1, 'deposit', 100.00, 'Bank deposit - Pending approval', 0.00, 'pending', 'DEPA7B7D6368758627E', '2026-01-02 15:50:00'),
(7, 1, 'deposit', 4850.00, 'Bank transfer deposit - Pending approval', 10.00, 'pending', 'DEPC1FEE00F6B73F16F', '2026-01-02 16:37:41'),
(8, 1, 'withdrawal', 10.00, 'Withdrawal request via Bank - Pending approval', 10.00, 'pending', 'WTHF898521C85AF5B6A', '2026-01-02 16:56:05'),
(9, 1, 'deposit', 20.00, 'Bank transfer deposit - Pending approval', 10.00, 'pending', 'DEP68DE486205E4A9EA', '2026-01-02 16:58:02'),
(10, 1, 'withdrawal', 10.00, 'Withdrawal request via Bank - Pending approval', 0.00, 'pending', 'WTH8816371BFF532AE9', '2026-01-02 16:58:58'),
(11, 1, 'investment', 10.00, 'Investment in Starter Plan (Ref: INV584783191767373203)', 0.00, 'pending', 'INV584783191767373203', '2026-01-02 17:00:03'),
(13, 1, 'investment', 10.00, 'Investment in Starter Plan (Ref: INVB7D72E1A1767586523)', 1990.00, 'pending', 'INVB7D72E1A1767586523', '2026-01-05 04:15:23'),
(14, 1, 'profit', 1.00, 'Investment completed - Profit added to wallet', 1.00, 'pending', 'INV-1767883434-8722', '2026-01-08 14:43:54'),
(15, 5, 'deposit', 3500.00, 'Bank transfer deposit - Pending approval', 0.00, 'pending', 'DEP24554D8ADA702F14', '2026-01-10 06:10:21'),
(16, 1, 'profit', 10.00, 'Investment completed - Profit added to wallet', 10.00, 'pending', 'INV-1768388948-7589', '2026-01-14 11:09:08'),
(17, 1, 'deposit', 100.00, 'Bank transfer deposit - Pending approval', 1990.00, 'pending', 'DEPC8AFC9FC12460CE7', '2026-01-18 15:33:26'),
(18, 5, 'deposit', 7600.00, 'Bank transfer deposit - Pending approval', 0.00, 'pending', 'DEPEBC1AE29C968A035', '2026-01-20 06:05:11'),
(19, 1, 'deposit', 100.00, 'Crypto payments deposit - Pending approval', 150.00, 'pending', 'DEP72BE5F08409FBCAA', '2026-01-22 17:14:38'),
(20, 1, 'deposit', 107.00, 'Bank transfer deposit - Pending approval', 150.00, 'pending', 'DEP601C5FDF7D922CF4', '2026-01-22 17:16:29'),
(21, 1, 'deposit', 340.00, 'Bank transfer deposit - Pending approval', 150.00, 'pending', 'DEPE2EA08BF2913BAB7', '2026-01-22 17:19:49'),
(22, 5, 'deposit', 162459.01, 'Crypto payments deposit - Pending approval', 7600.00, 'pending', 'DEP908A2A8D83975225', '2026-01-22 23:45:41'),
(23, 1, 'investment', 50.00, 'Investment in Starter Plan', 0.00, 'pending', 'INV202601251543208242', '2026-01-25 14:43:20'),
(24, 7, 'deposit', 200.00, 'Crypto payments deposit - Pending approval', 0.00, 'pending', 'DEPF63D1DEB04759AB1', '2026-01-25 15:19:42'),
(25, 7, 'investment', 50.00, 'Investment in Starter Plan', 0.00, 'pending', 'INV202601251627169066', '2026-01-25 15:27:16'),
(26, 5, 'investment', 10000.00, 'Investment in Real Estate Plan', 0.00, 'pending', 'INV202601260649005211', '2026-01-26 05:49:00'),
(27, 5, 'investment', 5000.00, 'Investment in VIP Plan', 0.00, 'pending', 'INV202602111440245440', '2026-02-11 13:40:24'),
(28, 1, 'profit', 30.00, 'Profit claim from investment #2', 0.00, 'pending', 'INV584783191767373203', '2026-02-15 18:12:48'),
(29, 1, 'investment', 50.00, 'Investment in Starter Plan', 0.00, 'pending', 'INV202602151933519773', '2026-02-15 18:33:51'),
(30, 1, 'investment', 50.00, 'Investment in Starter Plan', 0.00, 'pending', 'INV202602151948029468', '2026-02-15 18:48:02'),
(31, 7, 'investment', 50.00, 'Investment in Starter Plan', 0.00, 'pending', 'INV202602162352571872', '2026-02-16 22:52:57'),
(32, 5, 'withdrawal', 2000.00, 'Withdrawal request via Crypto - Pending approval', 2000.00, 'pending', 'WTH68E9E7891EE35A9B', '2026-02-17 05:10:43'),
(33, 1, 'withdrawal', 10.00, 'Withdrawal request via Bank - Pending approval', 130.00, 'pending', 'WTH4B5621F78CB13F99', '2026-02-17 10:30:55');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `country` varchar(100) NOT NULL,
  `currency` varchar(10) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `referral_code` varchar(20) DEFAULT NULL,
  `referred_by` int(11) DEFAULT NULL,
  `status` enum('active','pending','suspended') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `remember_token` varchar(64) DEFAULT NULL,
  `remember_expires` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_code` varchar(10) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `referral_level` int(11) DEFAULT 1,
  `referral_count` int(11) DEFAULT 0,
  `level` int(11) NOT NULL DEFAULT 1,
  `credit_score` int(11) DEFAULT 0,
  `total_loans` int(11) DEFAULT 0,
  `active_loans` int(11) DEFAULT 0,
  `loan_limit` decimal(15,2) DEFAULT 0.00,
  `total_cards` int(11) DEFAULT 0,
  `active_cards` int(11) DEFAULT 0,
  `card_limit` decimal(15,2) DEFAULT 50000.00,
  `user_balance` decimal(15,2) DEFAULT 0.00,
  `profit_balance` decimal(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `phone`, `country`, `currency`, `username`, `password`, `referral_code`, `referred_by`, `status`, `created_at`, `updated_at`, `remember_token`, `remember_expires`, `last_login`, `reset_token`, `reset_code`, `reset_expires`, `referral_level`, `referral_count`, `level`, `credit_score`, `total_loans`, `active_loans`, `loan_limit`, `total_cards`, `active_cards`, `card_limit`, `user_balance`, `profit_balance`) VALUES
(1, 'Yahaya', 'Ibrahim', 'yahayaibraheem808@gmail.com', '07084343765', 'NG', 'USD', 'Yahaya Ibrahim', '$2y$10$xmEWPrhZ5JF0qa30XblELu1e/XBAot1Bg9TjgZRBi0cWD.XBAdQBS', 'YAH33171', NULL, 'active', '2026-01-02 10:31:24', '2026-02-17 10:35:36', NULL, NULL, '2026-02-17 11:35:36', NULL, NULL, NULL, 1, 0, 3, 2000, 1, 0, 0.00, 0, 0, 50000.00, 6000.00, 120.00),
(5, 'Kate', 'Nkosi', 'ofokepascal71@gmail.com', '27767070761', 'ZA', 'USD', 'Kate Nkosi', '$2y$10$021877hgPpB893E6bg/dwOxl6OAHgdDOAJsJLp/Vl/7iJOJ/7qX8O', 'KAT6F715', NULL, 'active', '2026-01-09 15:17:36', '2026-02-17 05:50:53', '5747a56b0938fd57ab8508a25a4b92749cc73b1595e631251728ea5f48aac270', '2026-03-03 10:44:32', '2026-02-17 06:50:53', NULL, NULL, NULL, 1, 0, 1, 600, 1, 0, 0.00, 0, 0, 50000.00, 2500.00, 0.00),
(6, 'Yahaya', 'Ibrahim', 'yi66130@gmail.com', '0704455666', 'US', 'USD', 'Yackson', '$2y$10$7qZRKLsoNZHXmJG8pGBQs.tTRdRLTnoapeEGzLPQ5nJTY9Vo97JTa', 'CCH-837287', NULL, 'pending', '2026-01-11 11:31:28', '2026-01-11 14:21:08', NULL, NULL, '2026-01-11 15:21:08', NULL, NULL, NULL, 1, 0, 1, 0, 0, 0, 0.00, 0, 0, 50000.00, 0.00, 0.00),
(7, 'Vawulence', 'Pikin', 'vawulencepikin@gmail.com', '+236528899', 'NG', 'ETH', 'Vawulence', '$2y$10$BgjoaG9y0nbstZh/URJi4uc/K7cuJE4iK0B9oB1Or1gsXt/jV5R/y', 'CCH-334416', NULL, 'pending', '2026-01-11 11:49:06', '2026-02-16 22:52:57', NULL, NULL, '2026-02-16 23:31:14', NULL, NULL, NULL, 1, 0, 1, 600, 0, 0, 0.00, 0, 0, 50000.00, 100.00, 0.00),
(8, 'Evelyn', 'Pahi', 'evelynpahi740@gmail.com', '0220402088', 'NZ', 'USDT', 'Evelyn', '$2y$10$yT6RsC3opVu1I3FFwDqmiuTqzQ9DWTb7FdFc.Rt4FXR.nwEX8ahNW', 'CCH-475169', NULL, 'pending', '2026-01-17 08:23:28', '2026-01-17 08:46:07', NULL, NULL, '2026-01-17 09:46:07', NULL, NULL, NULL, 1, 0, 1, 0, 0, 0, 0.00, 0, 0, 50000.00, 0.00, 0.00),
(9, 'Dennis', 'Evans', 'dennisevans252@gmail.com', '07047999417', 'US', 'USD', 'dennisevans252', '$2y$10$ykCHvLQRGQP1A6OqsZMBJOBbAQ5wp1EMrlq1f9lDayxlS6VAPTTDe', 'CCH-004280', NULL, 'pending', '2026-01-18 07:19:39', '2026-01-20 17:40:37', 'f33d62f35983f1f46bfa25ac3e4a6a24687a4882388723258ac2bbc2ea3edd3f', '2026-02-19 18:40:37', '2026-01-20 18:40:37', NULL, NULL, NULL, 1, 0, 1, 0, 0, 0, 0.00, 0, 0, 50000.00, 0.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `user_kyc`
--

CREATE TABLE `user_kyc` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `kyc_status` enum('not_submitted','pending','approved','rejected','requires_update') DEFAULT 'not_submitted',
  `document_type` enum('passport','national_id','driver_license','residence_permit') DEFAULT NULL,
  `document_number` varchar(100) DEFAULT NULL,
  `document_country` varchar(100) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `annual_income` decimal(15,2) DEFAULT NULL,
  `source_of_funds` enum('employment','business','investments','inheritance','other') DEFAULT NULL,
  `address_line1` varchar(255) DEFAULT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `document_front_image` varchar(255) DEFAULT NULL,
  `document_back_image` varchar(255) DEFAULT NULL,
  `selfie_image` varchar(255) DEFAULT NULL,
  `proof_of_address_image` varchar(255) DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewer_id` int(11) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_kyc`
--

INSERT INTO `user_kyc` (`id`, `user_id`, `kyc_status`, `document_type`, `document_number`, `document_country`, `date_of_birth`, `gender`, `occupation`, `annual_income`, `source_of_funds`, `address_line1`, `address_line2`, `city`, `state`, `postal_code`, `document_front_image`, `document_back_image`, `selfie_image`, `proof_of_address_image`, `submitted_at`, `reviewed_at`, `reviewer_id`, `rejection_reason`, `created_at`, `updated_at`) VALUES
(1, 1, 'approved', 'national_id', '123456', 'NG', '2006-01-25', 'male', 'Business man', 0.00, 'employment', '21 421 Mokwa-bida Road NI Mokwa, Ng', 'Building', 'Mokwa', 'Niger', '190391', 'user_1_front_1768662680_1660eb32.jpeg', '', NULL, NULL, '2026-01-17 15:11:20', '2026-01-17 15:56:45', 1, NULL, '2026-01-17 14:31:09', '2026-01-17 15:56:45'),
(2, 7, 'not_submitted', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-17 20:27:20', '2026-01-17 20:27:20'),
(3, 5, 'approved', 'national_id', '555556732577', 'ZA', '2002-09-11', 'female', 'Business ', 0.00, 'inheritance', 'Chiboy ', 'Chris ', 'Pretoria', 'Durban', '443332', 'user_5_front_1768718497_468091fa.png', 'user_5_back_1768718497_47e85191.jpg', NULL, NULL, '2026-01-18 06:41:37', '2026-01-18 06:43:00', 1, NULL, '2026-01-17 22:05:09', '2026-01-18 06:43:00');

-- --------------------------------------------------------

--
-- Table structure for table `verification_attempts`
--

CREATE TABLE `verification_attempts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `attempt_count` int(11) DEFAULT 0,
  `last_attempt` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `wallets`
--

CREATE TABLE `wallets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `wallet_type` enum('profit','deposit') NOT NULL DEFAULT 'deposit',
  `deposit_balance` decimal(15,2) DEFAULT 0.00,
  `profit_balance` decimal(15,2) DEFAULT 0.00,
  `total_balance` decimal(15,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallets`
--

INSERT INTO `wallets` (`id`, `user_id`, `wallet_type`, `deposit_balance`, `profit_balance`, `total_balance`, `created_at`, `updated_at`) VALUES
(1, 1, 'deposit', 1990.00, 0.00, 1990.00, '2026-01-02 13:59:12', '2026-01-08 14:34:15'),
(3, 5, 'deposit', 0.00, 0.00, 0.00, '2026-01-09 15:20:14', '2026-01-09 15:20:14'),
(4, 7, 'deposit', 0.00, 0.00, 0.00, '2026-01-11 12:00:02', '2026-01-11 12:00:02'),
(5, 6, 'deposit', 0.00, 0.00, 0.00, '2026-01-11 14:26:05', '2026-01-17 07:08:54'),
(6, 9, 'deposit', 0.00, 0.00, 0.00, '2026-01-18 07:22:59', '2026-01-18 07:22:59');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_addresses`
--

CREATE TABLE `wallet_addresses` (
  `id` int(11) NOT NULL,
  `address` varchar(255) NOT NULL,
  `network` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_addresses`
--

INSERT INTO `wallet_addresses` (`id`, `address`, `network`, `name`, `qr_code`, `status`, `created_at`, `updated_at`) VALUES
(4, '0xD021c81f265B780babcB76cA67BF9C1D78d6902E', 'Ethereum (ETH)', 'Ethereum', 'qr_1768724848_c17444a0e987fd53.jpeg', 'active', '2026-01-18 08:27:28', '2026-02-16 19:29:08'),
(5, 'bc1qem34d4me8rmvda3mp0w002x559hesp28x9lven', 'Bitcoin (BTC)', 'Bitcoin', 'qr_1768730548_d6ed219203ccefc5.jpeg', 'active', '2026-01-18 10:02:28', '2026-02-16 19:28:54'),
(6, 'ltc1q2vlgkya2e468wwx4yfzlvyzvwtpwvrxx0s2prf', 'Litecoin (LTC)', 'Litecoin', 'qr_1768735633_be13a2e3b23cb396.jpeg', 'active', '2026-01-18 11:27:13', '2026-02-16 19:28:32');

-- --------------------------------------------------------

--
-- Table structure for table `withdrawals`
--

CREATE TABLE `withdrawals` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `usd_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(10) DEFAULT 'USD',
  `method` varchar(50) NOT NULL COMMENT 'bank, crypto',
  `withdrawal_data` text DEFAULT NULL COMMENT 'JSON data for withdrawal details',
  `notes` text DEFAULT NULL,
  `reference_id` varchar(50) NOT NULL,
  `status` varchar(20) DEFAULT 'pending' COMMENT 'pending, approved, rejected, completed',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `withdrawals`
--

INSERT INTO `withdrawals` (`id`, `user_id`, `amount`, `usd_amount`, `currency`, `method`, `withdrawal_data`, `notes`, `reference_id`, `status`, `admin_notes`, `created_at`, `updated_at`) VALUES
(1, 1, 10.00, 0.00, 'USD', 'bank', '{\"bank_name\":\"United back for africa\",\"account_number\":\"2140692309\",\"account_name\":\"Ibrahim Yahaya\",\"swift_code\":\"sdssd\"}', '', 'WTHF898521C85AF5B6A', 'approved', 'Congratulations on your successful withdrawal thanks for choosing CapitalChainHub platform.', '2026-01-02 16:56:05', '2026-01-20 16:46:05'),
(2, 1, 10.00, 0.00, 'USD', 'bank', '{\"bank_name\":\"United back for africa\",\"account_number\":\"2140692309\",\"account_name\":\"Ibrahim Yahaya\",\"swift_code\":\"sdssd\"}', '', 'WTH8816371BFF532AE9', 'completed', '', '2026-01-02 16:58:58', '2026-01-20 16:42:54'),
(3, 5, 2000.00, 2000.00, 'USD', 'crypto', '{\"crypto_currency\":\"USDT\",\"crypto_address\":\"TKuRYDhVqNa5q4CFANqs9qQpPeATEJXQ1p\",\"crypto_network\":\"TRC20 \"}', 'My investment ', 'WTH68E9E7891EE35A9B', 'completed', 'Congratulations ðŸŽ‰ on your successful withdrawal thanks for choosing CapitalChainHub platform.', '2026-02-17 05:10:43', '2026-02-17 10:34:27'),
(4, 1, 10.00, 10.00, 'USD', 'bank', '{\"bank_name\":\"UBA\",\"account_number\":\"7084343765\",\"account_name\":\"Yahaya Ibrahim \",\"swift_code\":\"Fghj\",\"branch_name\":\"\"}', '', 'WTH4B5621F78CB13F99', 'completed', '', '2026-02-17 10:30:55', '2026-02-17 10:34:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `action` (`action`(191)),
  ADD KEY `ip_address` (`ip_address`);

--
-- Indexes for table `admin_sessions`
--
ALTER TABLE `admin_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`session_token`),
  ADD KEY `idx_admin` (`admin_id`);

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `balance_transactions`
--
ALTER TABLE `balance_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `bank_details`
--
ALTER TABLE `bank_details`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cards`
--
ALTER TABLE `cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `card_number` (`card_number`),
  ADD KEY `card_application_id` (`card_application_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `card_type_id` (`card_type_id`);

--
-- Indexes for table `card_applications`
--
ALTER TABLE `card_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `application_number` (`application_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `card_type_id` (`card_type_id`);

--
-- Indexes for table `card_limits`
--
ALTER TABLE `card_limits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_card_limit` (`card_id`,`limit_type`,`reset_date`);

--
-- Indexes for table `card_settings`
--
ALTER TABLE `card_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `card_status_logs`
--
ALTER TABLE `card_status_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `card_transactions`
--
ALTER TABLE `card_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`),
  ADD KEY `card_id` (`card_id`),
  ADD KEY `idx_transaction_date` (`transaction_date`),
  ADD KEY `idx_user_card` (`user_id`,`card_id`);

--
-- Indexes for table `card_types`
--
ALTER TABLE `card_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `deposits`
--
ALTER TABLE `deposits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_id` (`reference_id`),
  ADD KEY `idx_deposits_user_id` (`user_id`),
  ADD KEY `idx_deposits_status` (`status`);

--
-- Indexes for table `exchange_rates`
--
ALTER TABLE `exchange_rates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_currency_pair` (`from_currency`,`to_currency`),
  ADD KEY `idx_from_currency` (`from_currency`),
  ADD KEY `idx_to_currency` (`to_currency`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `failed_login_attempts`
--
ALTER TABLE `failed_login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `investments`
--
ALTER TABLE `investments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_id` (`reference_id`),
  ADD KEY `idx_investments_user_id` (`user_id`),
  ADD KEY `idx_investments_status` (`status`);

--
-- Indexes for table `investment_logs`
--
ALTER TABLE `investment_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `investment_id` (`investment_id`);

--
-- Indexes for table `investment_plans`
--
ALTER TABLE `investment_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_investment_type` (`investment_type`);

--
-- Indexes for table `loan_applications`
--
ALTER TABLE `loan_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `application_number` (`application_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `loan_type_id` (`loan_type_id`);

--
-- Indexes for table `loan_collateral`
--
ALTER TABLE `loan_collateral`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_application_id` (`loan_application_id`);

--
-- Indexes for table `loan_repayments`
--
ALTER TABLE `loan_repayments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_installment` (`loan_application_id`,`installment_number`);

--
-- Indexes for table `loan_settings`
--
ALTER TABLE `loan_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `loan_transactions`
--
ALTER TABLE `loan_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_application_id` (`loan_application_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `transaction_type` (`transaction_type`);

--
-- Indexes for table `loan_types`
--
ALTER TABLE `loan_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_time` (`email`,`attempt_time`),
  ADD KEY `idx_ip_time` (`ip_address`,`attempt_time`);

--
-- Indexes for table `password_reset_logs`
--
ALTER TABLE `password_reset_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_password_reset_logs` (`user_id`,`created_at`);

--
-- Indexes for table `promotion_banners`
--
ALTER TABLE `promotion_banners`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `referral_bonuses`
--
ALTER TABLE `referral_bonuses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `referral_commissions`
--
ALTER TABLE `referral_commissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `referrer_id` (`referrer_id`),
  ADD KEY `referral_id` (`referral_id`),
  ADD KEY `investment_id` (`investment_id`);

--
-- Indexes for table `referral_leaderboard`
--
ALTER TABLE `referral_leaderboard`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_month` (`user_id`,`month_year`);

--
-- Indexes for table `referral_settings`
--
ALTER TABLE `referral_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `level` (`level`);

--
-- Indexes for table `support_contacts`
--
ALTER TABLE `support_contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `support_departments`
--
ALTER TABLE `support_departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `support_team`
--
ALTER TABLE `support_team`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transactions_user_id` (`user_id`),
  ADD KEY `idx_transactions_type` (`type`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_reset_token` (`reset_token`),
  ADD KEY `idx_reset_expires` (`reset_expires`);

--
-- Indexes for table `user_kyc`
--
ALTER TABLE `user_kyc`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `verification_attempts`
--
ALTER TABLE `verification_attempts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `wallet_addresses`
--
ALTER TABLE `wallet_addresses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_network_address` (`network`,`address`),
  ADD KEY `idx_network` (`network`);

--
-- Indexes for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_id` (`reference_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_reference_id` (`reference_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `admin_sessions`
--
ALTER TABLE `admin_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `balance_transactions`
--
ALTER TABLE `balance_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `bank_details`
--
ALTER TABLE `bank_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `cards`
--
ALTER TABLE `cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `card_applications`
--
ALTER TABLE `card_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `card_limits`
--
ALTER TABLE `card_limits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `card_settings`
--
ALTER TABLE `card_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `card_status_logs`
--
ALTER TABLE `card_status_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `card_transactions`
--
ALTER TABLE `card_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `card_types`
--
ALTER TABLE `card_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deposits`
--
ALTER TABLE `deposits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `exchange_rates`
--
ALTER TABLE `exchange_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `failed_login_attempts`
--
ALTER TABLE `failed_login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `investments`
--
ALTER TABLE `investments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `investment_logs`
--
ALTER TABLE `investment_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `investment_plans`
--
ALTER TABLE `investment_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `loan_applications`
--
ALTER TABLE `loan_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `loan_collateral`
--
ALTER TABLE `loan_collateral`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_repayments`
--
ALTER TABLE `loan_repayments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_settings`
--
ALTER TABLE `loan_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `loan_transactions`
--
ALTER TABLE `loan_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_types`
--
ALTER TABLE `loan_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `password_reset_logs`
--
ALTER TABLE `password_reset_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `promotion_banners`
--
ALTER TABLE `promotion_banners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `referral_bonuses`
--
ALTER TABLE `referral_bonuses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referral_commissions`
--
ALTER TABLE `referral_commissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referral_leaderboard`
--
ALTER TABLE `referral_leaderboard`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referral_settings`
--
ALTER TABLE `referral_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `support_contacts`
--
ALTER TABLE `support_contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `support_departments`
--
ALTER TABLE `support_departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `support_team`
--
ALTER TABLE `support_team`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `user_kyc`
--
ALTER TABLE `user_kyc`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `verification_attempts`
--
ALTER TABLE `verification_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `wallet_addresses`
--
ALTER TABLE `wallet_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `withdrawals`
--
ALTER TABLE `withdrawals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_sessions`
--
ALTER TABLE `admin_sessions`
  ADD CONSTRAINT `admin_sessions_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cards`
--
ALTER TABLE `cards`
  ADD CONSTRAINT `cards_ibfk_1` FOREIGN KEY (`card_application_id`) REFERENCES `card_applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cards_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cards_ibfk_3` FOREIGN KEY (`card_type_id`) REFERENCES `card_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `card_applications`
--
ALTER TABLE `card_applications`
  ADD CONSTRAINT `card_applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `card_applications_ibfk_2` FOREIGN KEY (`card_type_id`) REFERENCES `card_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `card_limits`
--
ALTER TABLE `card_limits`
  ADD CONSTRAINT `card_limits_ibfk_1` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `card_transactions`
--
ALTER TABLE `card_transactions`
  ADD CONSTRAINT `card_transactions_ibfk_1` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `card_transactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD CONSTRAINT `contact_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `deposits`
--
ALTER TABLE `deposits`
  ADD CONSTRAINT `deposits_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `failed_login_attempts`
--
ALTER TABLE `failed_login_attempts`
  ADD CONSTRAINT `failed_login_attempts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loan_applications`
--
ALTER TABLE `loan_applications`
  ADD CONSTRAINT `loan_applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `loan_applications_ibfk_2` FOREIGN KEY (`loan_type_id`) REFERENCES `loan_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loan_collateral`
--
ALTER TABLE `loan_collateral`
  ADD CONSTRAINT `loan_collateral_ibfk_1` FOREIGN KEY (`loan_application_id`) REFERENCES `loan_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loan_repayments`
--
ALTER TABLE `loan_repayments`
  ADD CONSTRAINT `loan_repayments_ibfk_1` FOREIGN KEY (`loan_application_id`) REFERENCES `loan_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loan_transactions`
--
ALTER TABLE `loan_transactions`
  ADD CONSTRAINT `loan_transactions_ibfk_1` FOREIGN KEY (`loan_application_id`) REFERENCES `loan_applications` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `password_reset_logs`
--
ALTER TABLE `password_reset_logs`
  ADD CONSTRAINT `password_reset_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `referral_bonuses`
--
ALTER TABLE `referral_bonuses`
  ADD CONSTRAINT `referral_bonuses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `referral_commissions`
--
ALTER TABLE `referral_commissions`
  ADD CONSTRAINT `referral_commissions_ibfk_1` FOREIGN KEY (`referrer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `referral_commissions_ibfk_2` FOREIGN KEY (`referral_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `referral_commissions_ibfk_3` FOREIGN KEY (`investment_id`) REFERENCES `investments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `referral_leaderboard`
--
ALTER TABLE `referral_leaderboard`
  ADD CONSTRAINT `referral_leaderboard_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_kyc`
--
ALTER TABLE `user_kyc`
  ADD CONSTRAINT `user_kyc_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallets`
--
ALTER TABLE `wallets`
  ADD CONSTRAINT `wallets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
