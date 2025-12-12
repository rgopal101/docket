-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2025 at 01:51 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `docket`
--

-- --------------------------------------------------------

--
-- Table structure for table `agen_on_sift`
--

CREATE TABLE `agen_on_sift` (
  `id` int(20) NOT NULL,
  `id_agent` int(10) NOT NULL DEFAULT 0,
  `form_count` int(10) NOT NULL DEFAULT 0,
  `added_by` int(10) NOT NULL DEFAULT 0,
  `added_on` datetime NOT NULL DEFAULT current_timestamp(),
  `del` tinyint(5) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `airports`
--

CREATE TABLE `airports` (
  `id` int(11) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  `cityCode` varchar(50) DEFAULT NULL,
  `cityName` varchar(200) DEFAULT NULL,
  `countryName` varchar(200) DEFAULT NULL,
  `countryCode` varchar(200) DEFAULT NULL,
  `timezone` varchar(8) DEFAULT NULL,
  `lat` varchar(32) DEFAULT NULL,
  `lon` varchar(32) DEFAULT NULL,
  `numAirports` int(11) DEFAULT NULL,
  `city` enum('true','false') DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_turkish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_data`
--

CREATE TABLE `audit_data` (
  `id` int(11) NOT NULL,
  `date_of_audit` varchar(100) DEFAULT NULL,
  `call_date` varchar(100) DEFAULT NULL,
  `qa_name` int(11) DEFAULT 0,
  `chat_id` varchar(100) DEFAULT NULL,
  `rep_name` int(11) DEFAULT 0,
  `call_duration` varchar(100) DEFAULT NULL,
  `team_leader` int(11) DEFAULT 0,
  `user_type` int(11) DEFAULT 0,
  `follow_up` varchar(100) DEFAULT NULL,
  `origin` varchar(10) DEFAULT NULL,
  `destination` varchar(10) DEFAULT NULL,
  `departure_date` varchar(100) DEFAULT NULL,
  `arrival_return` varchar(100) DEFAULT NULL,
  `opening` varchar(5) DEFAULT NULL,
  `opening_full` int(11) DEFAULT 0,
  `opening_value` int(11) DEFAULT 0,
  `mandate_probing` varchar(5) DEFAULT NULL,
  `mandate_probing_full` int(11) DEFAULT 0,
  `mandate_probing_value` int(11) DEFAULT 0,
  `probing_scenario_based` varchar(5) DEFAULT NULL,
  `probing_scenario_based_full` int(11) DEFAULT 0,
  `probing_scenario_based_value` int(11) DEFAULT 0,
  `hold` varchar(5) DEFAULT NULL,
  `hold_full` int(11) DEFAULT 0,
  `hold_value` int(11) DEFAULT 0,
  `listening` varchar(5) DEFAULT NULL,
  `listening_full` int(11) DEFAULT 0,
  `listening_value` int(11) DEFAULT 0,
  `rapport_building` varchar(5) DEFAULT NULL,
  `rapport_building_full` int(11) DEFAULT 0,
  `rapport_building_value` int(11) DEFAULT 0,
  `rate_of_speech` varchar(5) DEFAULT NULL,
  `rate_of_speech_full` int(11) DEFAULT 0,
  `rate_of_speech_value` int(11) DEFAULT 0,
  `email` varchar(5) DEFAULT NULL,
  `email_full` int(11) DEFAULT 0,
  `email_value` int(11) DEFAULT 0,
  `deal_presentation` varchar(5) DEFAULT NULL,
  `deal_presentation_full` int(11) DEFAULT 0,
  `deal_presentation_value` int(11) DEFAULT 0,
  `comparison` varchar(5) DEFAULT NULL,
  `comparison_full` int(11) DEFAULT 0,
  `comparison_value` int(11) DEFAULT 0,
  `not_booking` varchar(5) DEFAULT NULL,
  `not_booking_full` int(11) DEFAULT 0,
  `not_booking_value` int(11) DEFAULT 0,
  `urgency_creation` varchar(5) DEFAULT NULL,
  `urgency_creation_full` int(11) DEFAULT 0,
  `urgency_creation_value` int(11) DEFAULT 0,
  `minimum_two_rebuttals` varchar(5) DEFAULT NULL,
  `minimum_two_rebuttals_full` int(11) DEFAULT 0,
  `minimum_two_rebuttals_value` int(11) DEFAULT 0,
  `personal_information` varchar(5) DEFAULT NULL,
  `personal_information_full` int(11) DEFAULT 0,
  `personal_information_value` int(11) DEFAULT 0,
  `travel_information` varchar(5) DEFAULT NULL,
  `travel_information_full` int(11) DEFAULT 0,
  `travel_information_value` int(11) DEFAULT 0,
  `remarks` varchar(5) DEFAULT NULL,
  `remarks_full` int(11) DEFAULT 0,
  `remarks_value` int(11) DEFAULT 0,
  `crm_missed` varchar(5) DEFAULT NULL,
  `crm_missed_value` varchar(10) DEFAULT NULL,
  `rude_on_call` varchar(5) DEFAULT NULL,
  `rude_on_call_value` varchar(10) DEFAULT NULL,
  `no_follow_up` varchar(5) DEFAULT NULL,
  `no_follow_up_value` varchar(10) DEFAULT NULL,
  `free_cancellation` varchar(5) DEFAULT NULL,
  `free_cancellation_value` varchar(10) DEFAULT NULL,
  `check_in_out` varchar(5) DEFAULT NULL,
  `check_in_out_value` varchar(10) DEFAULT NULL,
  `avoiding_contact` varchar(5) DEFAULT NULL,
  `avoiding_contact_value` varchar(10) DEFAULT NULL,
  `miscalleneous` varchar(5) DEFAULT NULL,
  `miscalleneous_value` varchar(10) DEFAULT NULL,
  `total` varchar(10) DEFAULT NULL,
  `remarks_txt` text DEFAULT NULL,
  `mail_sent` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `fname` varchar(100) NOT NULL,
  `lname` varchar(100) NOT NULL,
  `email1` varchar(100) NOT NULL,
  `email2` varchar(100) NOT NULL,
  `phone1` varchar(100) NOT NULL,
  `phone2` varchar(100) NOT NULL,
  `del` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `concern`
--

CREATE TABLE `concern` (
  `id` int(11) NOT NULL,
  `concern` varchar(200) NOT NULL,
  `idparent` int(11) NOT NULL,
  `idsparent` int(11) NOT NULL,
  `idby` int(11) NOT NULL,
  `uf` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `currency`
--

CREATE TABLE `currency` (
  `id` int(11) NOT NULL,
  `date` datetime NOT NULL,
  `USD` decimal(20,2) NOT NULL,
  `CAD` decimal(20,2) NOT NULL,
  `INR` decimal(20,2) NOT NULL,
  `AUD` decimal(20,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `docket`
--

CREATE TABLE `docket` (
  `id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT 0,
  `title` int(11) DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email1` varchar(100) DEFAULT NULL,
  `email2` varchar(100) DEFAULT NULL,
  `phone1` varchar(100) DEFAULT NULL,
  `phone2` varchar(100) DEFAULT NULL,
  `phone3` varchar(20) DEFAULT NULL,
  `company` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `travel_type` int(11) DEFAULT NULL,
  `origin` varchar(100) DEFAULT NULL,
  `destination` varchar(100) DEFAULT NULL,
  `customer_type` int(11) DEFAULT NULL,
  `repeat_type` varchar(20) DEFAULT NULL,
  `departure_date` datetime DEFAULT NULL,
  `arrival_return` varchar(100) DEFAULT NULL,
  `booking_source` int(11) DEFAULT 0,
  `booking_status` int(11) DEFAULT 0,
  `lost_reason` varchar(10) DEFAULT NULL,
  `lost_other_reason` text DEFAULT NULL,
  `booking_gds` int(11) DEFAULT 0,
  `added_by` int(11) DEFAULT 0,
  `added_date` datetime DEFAULT NULL,
  `sale_date` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `v_status` int(11) DEFAULT 0,
  `nationality` int(11) DEFAULT 0,
  `follow_up` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `modified_by` int(11) DEFAULT 0,
  `modified_date` datetime DEFAULT NULL,
  `currency` int(11) DEFAULT 0,
  `topline` decimal(20,2) DEFAULT 0.00,
  `margin` float(20,2) DEFAULT 0.00,
  `other_cost` float(20,2) DEFAULT 0.00,
  `topline_usd` decimal(20,2) DEFAULT 0.00,
  `support_concern` varchar(200) DEFAULT NULL,
  `sub_concern` varchar(50) DEFAULT NULL,
  `support_status` varchar(200) DEFAULT NULL,
  `s_status` int(11) DEFAULT 0,
  `documents_dheck` varchar(100) DEFAULT NULL,
  `documents_check` varchar(200) DEFAULT NULL,
  `lock_1` tinyint(4) DEFAULT 0,
  `lock_2` tinyint(4) DEFAULT 0,
  `ps_lock_1` tinyint(4) DEFAULT 0,
  `ps_lock_2` tinyint(4) DEFAULT 0,
  `support_created_by` int(11) DEFAULT 0,
  `support_assigned_to` int(11) DEFAULT 0,
  `support_closed_by` int(11) DEFAULT 0,
  `support_start_on` varchar(100) DEFAULT NULL,
  `support_update_on` varchar(100) DEFAULT NULL,
  `support_closed_on` varchar(100) DEFAULT NULL,
  `support_end_by` int(11) DEFAULT 0,
  `support_end_on` datetime DEFAULT NULL,
  `del` int(11) DEFAULT 0,
  `ticket_id` int(11) DEFAULT 0,
  `reported` int(11) DEFAULT 0,
  `sale_update_on` datetime DEFAULT '1970-01-01 00:00:00',
  `psale_update_on` datetime DEFAULT '1970-01-01 00:00:00',
  `sale_update_by` int(10) NOT NULL DEFAULT 0,
  `psale_update_by` int(10) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `document_upload`
--

CREATE TABLE `document_upload` (
  `id` int(11) NOT NULL,
  `docket_id` int(11) DEFAULT NULL,
  `file_name` varchar(300) DEFAULT NULL,
  `file_type` varchar(200) DEFAULT NULL,
  `file_size` varchar(200) DEFAULT NULL,
  `checked` varchar(5) DEFAULT NULL,
  `doc_type` tinyint(4) DEFAULT 0,
  `dated` datetime DEFAULT current_timestamp(),
  `idby` int(11) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gpm_distribution`
--

CREATE TABLE `gpm_distribution` (
  `id` int(11) NOT NULL,
  `docket_id` int(11) NOT NULL,
  `agent_id` int(11) NOT NULL,
  `gpmper` double NOT NULL,
  `gpmval` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gpm_rebate`
--

CREATE TABLE `gpm_rebate` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `pnr` varchar(10) NOT NULL,
  `received` varchar(20) NOT NULL,
  `received_usd` varchar(50) NOT NULL,
  `received_cad` varchar(50) NOT NULL,
  `pnr_margin` varchar(50) NOT NULL,
  `pnr_margin_cad` varchar(50) NOT NULL,
  `pnr_supplier` int(11) NOT NULL,
  `added_date` datetime NOT NULL,
  `sale_date` datetime NOT NULL,
  `docket_id` int(11) NOT NULL,
  `upload_date` datetime NOT NULL,
  `start_date` datetime NOT NULL,
  `added_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `interakt_data`
--

CREATE TABLE `interakt_data` (
  `id` int(20) NOT NULL,
  `name` varchar(30) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `interakt_id` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL,
  `modified_at` datetime NOT NULL,
  `source_id` varchar(100) NOT NULL,
  `source_url` varchar(100) NOT NULL,
  `user_id` varchar(100) NOT NULL,
  `country_code` varchar(100) NOT NULL,
  `customer_source` varchar(100) NOT NULL,
  `channel_id` varchar(100) NOT NULL,
  `account_identifier` varchar(50) NOT NULL,
  `dated` datetime DEFAULT NULL,
  `assign_status` int(10) DEFAULT 1502,
  `docket_id` int(30) DEFAULT 0,
  `assign_to` int(30) DEFAULT 0,
  `assign_by` int(30) DEFAULT 0,
  `assign_on` varchar(50) DEFAULT '1970-01-01 00:00:00'
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ip_allocation`
--

CREATE TABLE `ip_allocation` (
  `id` int(11) NOT NULL,
  `ip` varchar(20) NOT NULL,
  `added_by` int(11) NOT NULL,
  `added_on` datetime NOT NULL,
  `del` tinyint(4) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kayak_price`
--

CREATE TABLE `kayak_price` (
  `id` int(11) NOT NULL,
  `price_range` varchar(50) NOT NULL,
  `ow_from` int(11) NOT NULL,
  `ow_to` int(11) NOT NULL,
  `rt_from` int(11) NOT NULL,
  `rt_to` int(11) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `knowledge`
--

CREATE TABLE `knowledge` (
  `id` int(11) NOT NULL,
  `knowledge_title` varchar(200) NOT NULL,
  `conditions` text NOT NULL,
  `knowledge_type` int(11) NOT NULL,
  `pdf_link` varchar(200) NOT NULL,
  `dated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated` datetime NOT NULL,
  `addby` int(11) DEFAULT 0,
  `del` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lead_form`
--

CREATE TABLE `lead_form` (
  `id` int(20) NOT NULL,
  `travel_type` varchar(30) DEFAULT NULL,
  `departure_city` varchar(100) DEFAULT NULL,
  `destination_city` varchar(100) DEFAULT NULL,
  `depart_date` varchar(50) DEFAULT '1970-01-01 00:00:00',
  `return_date` varchar(50) DEFAULT '1970-01-01 00:00:00',
  `adult` int(5) DEFAULT 0,
  `child` int(5) DEFAULT 0,
  `infant` int(5) DEFAULT 0,
  `class` varchar(30) DEFAULT NULL,
  `name` varchar(30) DEFAULT NULL,
  `email` varchar(30) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `url` text DEFAULT NULL,
  `website` text DEFAULT NULL,
  `dated` datetime DEFAULT NULL,
  `assign_status` tinyint(5) DEFAULT 0,
  `docket_id` int(30) DEFAULT 0,
  `assign_to` int(30) DEFAULT 0,
  `assign_by` int(30) DEFAULT 0,
  `assign_on` varchar(50) DEFAULT '1970-01-01 00:00:00',
  `utm_campaign` varchar(100) DEFAULT NULL,
  `fdf_source1` varchar(50) DEFAULT NULL,
  `fdf_ad1` varchar(50) DEFAULT NULL,
  `form_type` varchar(20) NOT NULL,
  `timezone` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `live_data`
--

CREATE TABLE `live_data` (
  `id` int(20) NOT NULL,
  `live_id` int(20) NOT NULL DEFAULT 0,
  `travel_type` varchar(30) DEFAULT NULL,
  `departure_city` varchar(30) DEFAULT NULL,
  `destination_city` varchar(30) DEFAULT NULL,
  `depart_date` varchar(50) DEFAULT '1970-01-01 00:00:00',
  `return_date` varchar(50) DEFAULT '1970-01-01 00:00:00',
  `adult` int(5) DEFAULT 0,
  `child` int(5) DEFAULT 0,
  `infant` int(5) DEFAULT 0,
  `class` varchar(30) DEFAULT NULL,
  `name` varchar(30) DEFAULT NULL,
  `email` varchar(30) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `url` text DEFAULT NULL,
  `website` text DEFAULT NULL,
  `dated` datetime DEFAULT NULL,
  `assign_status` int(10) DEFAULT 1502,
  `status_by` int(15) NOT NULL DEFAULT 0,
  `docket_id` int(30) DEFAULT 0,
  `assign_to` int(30) DEFAULT 0,
  `assign_by` int(30) DEFAULT 0,
  `assign_on` varchar(50) DEFAULT '1970-01-01 00:00:00',
  `fdf_source1` varchar(50) DEFAULT NULL,
  `fdf_ad1` varchar(50) DEFAULT NULL,
  `timezone` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `passenger_detail`
--

CREATE TABLE `passenger_detail` (
  `id` int(11) NOT NULL,
  `docket_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `type` varchar(15) DEFAULT NULL,
  `age` varchar(20) DEFAULT NULL,
  `pnr` varchar(20) DEFAULT NULL,
  `nationality` int(11) DEFAULT 0,
  `visa_status` int(11) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_form`
--

CREATE TABLE `payment_form` (
  `id` int(11) NOT NULL,
  `live_id` int(20) NOT NULL DEFAULT 0,
  `card_type` varchar(10) NOT NULL,
  `card` varchar(30) NOT NULL,
  `expire` varchar(20) NOT NULL,
  `name` varchar(30) NOT NULL,
  `cvv` varchar(5) NOT NULL,
  `address` text NOT NULL,
  `amount` varchar(20) NOT NULL,
  `reservation` varchar(20) NOT NULL,
  `assign_status` tinyint(5) NOT NULL DEFAULT 0,
  `assign_to` int(30) NOT NULL DEFAULT 0,
  `assign_by` int(30) NOT NULL DEFAULT 0,
  `assign_on` datetime NOT NULL DEFAULT '1900-01-01 00:00:00',
  `added_on` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_source`
--

CREATE TABLE `payment_source` (
  `id` int(11) NOT NULL,
  `docket_id` int(11) NOT NULL,
  `source` int(11) NOT NULL,
  `amount` float(20,2) NOT NULL,
  `amount_usd` float(20,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permission`
--

CREATE TABLE `permission` (
  `id` int(11) NOT NULL,
  `idmenu` int(11) NOT NULL,
  `iduf` int(11) NOT NULL,
  `uf` int(11) NOT NULL COMMENT '1=user,2 position'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pnrconvert_key`
--

CREATE TABLE `pnrconvert_key` (
  `id` int(11) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `account_email` varchar(20) NOT NULL,
  `renew_date` varchar(20) NOT NULL,
  `postman_token` text NOT NULL,
  `private_app_key` text NOT NULL,
  `public_app_key` text NOT NULL,
  `is_active` tinyint(5) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pnr_info`
--

CREATE TABLE `pnr_info` (
  `id` int(11) NOT NULL,
  `docket_id` int(11) DEFAULT NULL,
  `pnr` varchar(50) DEFAULT NULL,
  `airlines` varchar(50) DEFAULT NULL,
  `adult` int(11) DEFAULT NULL,
  `child` int(11) DEFAULT NULL,
  `infant` int(11) DEFAULT NULL,
  `gds` int(11) DEFAULT NULL,
  `topline` float(20,2) DEFAULT 0.00,
  `topline_usd` float(20,2) DEFAULT 0.00,
  `topline_cad` float(20,2) DEFAULT 0.00,
  `topline_inr` float(20,2) DEFAULT 0.00,
  `topline_aud` float(20,2) DEFAULT 0.00,
  `cost` float(20,2) DEFAULT 0.00,
  `pnr_cur` int(11) DEFAULT 0,
  `cost_usd` float(20,2) DEFAULT 0.00,
  `cost_cad` float(20,2) DEFAULT 0.00,
  `cost_inr` float(20,2) DEFAULT 0.00,
  `cost_aud` float(20,2) DEFAULT 0.00,
  `margin` float(20,2) DEFAULT 0.00,
  `margin_cad` float(20,2) DEFAULT 0.00,
  `margin_inr` float(20,2) DEFAULT 0.00,
  `margin_aud` float(20,2) DEFAULT 0.00,
  `supplier` int(11) DEFAULT 0,
  `mco` float(20,2) DEFAULT 0.00,
  `gst` float(20,2) DEFAULT 0.00,
  `isuance` float(20,2) DEFAULT 0.00,
  `dopnet` float(20,2) DEFAULT 0.00,
  `commi` float(20,2) DEFAULT 0.00,
  `insurance` float(20,2) DEFAULT 0.00,
  `bank_chrg` float(20,2) DEFAULT 0.00,
  `pnr_departure` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `pnr_return` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `pnr_st` int(11) DEFAULT 0,
  `st_open_by` varchar(10) DEFAULT NULL,
  `st_open_on` varchar(100) DEFAULT NULL,
  `st_close_by` varchar(10) DEFAULT NULL,
  `st_close_on` varchar(100) DEFAULT NULL,
  `rebate` float(10,2) DEFAULT 0.00,
  `rebate_date` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `loss_date` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `loss` float(10,2) DEFAULT 0.00,
  `loss_date_2` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `loss_2` float(10,2) DEFAULT 0.00,
  `loss_date_3` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `loss_3` float(10,2) DEFAULT 0.00,
  `sked_st` varchar(10) DEFAULT NULL,
  `sked_reason` varchar(10) DEFAULT NULL,
  `sked_open_by` varchar(10) DEFAULT NULL,
  `sked_open_on` varchar(100) DEFAULT NULL,
  `sked_close_by` varchar(10) DEFAULT NULL,
  `sked_close_on` varchar(100) DEFAULT NULL,
  `p_source` int(11) DEFAULT 0,
  `pnr_format` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ps_audit_data`
--

CREATE TABLE `ps_audit_data` (
  `id` int(11) NOT NULL,
  `date_of_audit` varchar(100) DEFAULT NULL,
  `call_date` varchar(100) DEFAULT NULL,
  `qa_name` int(11) DEFAULT 0,
  `chat_id` varchar(100) DEFAULT NULL,
  `rep_name` int(11) DEFAULT 0,
  `call_duration` varchar(100) DEFAULT NULL,
  `team_leader` int(11) DEFAULT 0,
  `user_type` int(11) DEFAULT 0,
  `follow_up` varchar(100) DEFAULT NULL,
  `origin` varchar(10) DEFAULT NULL,
  `destination` varchar(10) DEFAULT NULL,
  `departure_date` varchar(100) DEFAULT NULL,
  `arrival_return` varchar(100) DEFAULT NULL,
  `opening` varchar(5) DEFAULT NULL,
  `opening_full` int(11) DEFAULT 0,
  `opening_value` int(11) DEFAULT 0,
  `personalization` varchar(5) DEFAULT NULL,
  `personalization_full` int(11) NOT NULL,
  `personalization_value` int(11) NOT NULL,
  `parapharasing` varchar(5) DEFAULT NULL,
  `parapharasing_full` int(11) NOT NULL,
  `parapharasing_value` int(11) NOT NULL,
  `probing` varchar(5) DEFAULT NULL,
  `probing_full` int(11) NOT NULL,
  `probing_value` int(11) NOT NULL,
  `hold` varchar(5) DEFAULT NULL,
  `hold_full` int(11) NOT NULL,
  `hold_value` int(11) NOT NULL,
  `listening` varchar(5) NOT NULL,
  `listening_full` int(11) NOT NULL,
  `listening_value` int(11) NOT NULL,
  `rapport_building` varchar(5) NOT NULL,
  `rapport_building_full` int(11) NOT NULL,
  `rapport_building_value` int(11) NOT NULL,
  `rate_of_speech` varchar(5) NOT NULL,
  `rate_of_speech_full` int(11) NOT NULL,
  `rate_of_speech_value` int(11) NOT NULL,
  `email` varchar(5) NOT NULL,
  `email_full` int(11) NOT NULL,
  `email_value` int(11) NOT NULL,
  `assistance` varchar(5) NOT NULL,
  `assistance_full` int(11) NOT NULL,
  `assistance_value` int(11) NOT NULL,
  `closing` varchar(5) NOT NULL,
  `closing_full` int(11) NOT NULL,
  `closing_value` int(11) NOT NULL,
  `customer_query` varchar(5) NOT NULL,
  `customer_query_full` int(11) NOT NULL,
  `customer_query_value` int(11) NOT NULL,
  `not_booking` varchar(5) NOT NULL,
  `not_booking_full` int(11) NOT NULL,
  `not_booking_value` int(11) NOT NULL,
  `concern` varchar(5) NOT NULL,
  `concern_full` int(11) NOT NULL,
  `concern_value` int(11) NOT NULL,
  `sub_concern` varchar(5) NOT NULL,
  `sub_concern_full` int(11) NOT NULL,
  `sub_concern_value` int(11) NOT NULL,
  `status_oc` varchar(5) NOT NULL,
  `status_oc_full` int(11) NOT NULL,
  `status_oc_value` int(11) NOT NULL,
  `remarks` varchar(5) NOT NULL,
  `remarks_full` int(11) NOT NULL,
  `remarks_value` int(11) NOT NULL,
  `fcr_call` varchar(5) NOT NULL,
  `fcr_call_full` int(11) NOT NULL,
  `fcr_call_value` int(11) NOT NULL,
  `wow_call` varchar(5) NOT NULL,
  `wow_call_full` int(11) NOT NULL,
  `wow_call_value` int(11) NOT NULL,
  `crm_missed` varchar(5) DEFAULT NULL,
  `crm_missed_value` varchar(10) NOT NULL,
  `rude_on_call` varchar(5) NOT NULL,
  `rude_on_call_value` varchar(10) NOT NULL,
  `no_follow_up` varchar(5) NOT NULL,
  `no_follow_up_value` varchar(10) NOT NULL,
  `avoiding_contact` varchar(5) NOT NULL,
  `avoiding_contact_value` varchar(10) NOT NULL,
  `blind_transfer` varchar(5) NOT NULL,
  `blind_transfer_value` varchar(10) NOT NULL,
  `wrong_commitment` varchar(5) NOT NULL,
  `wrong_commitment_value` varchar(10) NOT NULL,
  `total` varchar(10) DEFAULT NULL,
  `remarks_txt` text DEFAULT NULL,
  `mail_sent` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci ROW_FORMAT=DYNAMIC;

-- --------------------------------------------------------

--
-- Table structure for table `ps_pnr_info`
--

CREATE TABLE `ps_pnr_info` (
  `id` int(11) NOT NULL,
  `docket_id` int(11) DEFAULT 0,
  `concern` int(11) DEFAULT 0,
  `agent` int(11) DEFAULT 0,
  `status` varchar(20) DEFAULT NULL,
  `pnr` varchar(50) DEFAULT NULL,
  `airlines` varchar(50) DEFAULT NULL,
  `adult` int(11) DEFAULT 0,
  `child` int(11) DEFAULT 0,
  `infant` int(11) DEFAULT 0,
  `gds` int(11) DEFAULT 0,
  `topline` float(20,2) DEFAULT 0.00,
  `topline_usd` float(20,2) DEFAULT 0.00,
  `topline_cad` float(20,2) DEFAULT 0.00,
  `topline_inr` float(20,2) DEFAULT 0.00,
  `cost` float(20,2) DEFAULT 0.00,
  `pnr_cur` int(11) DEFAULT 0,
  `cost_usd` float(20,2) DEFAULT 0.00,
  `cost_cad` float(20,2) DEFAULT 0.00,
  `cost_inr` float(20,2) DEFAULT 0.00,
  `margin` float(20,2) DEFAULT 0.00,
  `margin_cad` float(20,2) DEFAULT 0.00,
  `margin_inr` float(20,2) DEFAULT 0.00,
  `supplier` int(11) DEFAULT 0,
  `mco` float(20,2) DEFAULT 0.00,
  `gst` float(20,2) DEFAULT 0.00,
  `fare_diff` float(10,2) DEFAULT 0.00,
  `isuance` float(20,2) DEFAULT 0.00,
  `dopnet` float(20,2) DEFAULT 0.00,
  `commi` float(20,2) DEFAULT 0.00,
  `insurance` float(20,2) DEFAULT 0.00,
  `bank_chrg` float(20,2) DEFAULT 0.00,
  `pnr_departure` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `pnr_return` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `pnr_st` int(11) DEFAULT 0,
  `rebate` float(10,2) DEFAULT 0.00,
  `rebate_date` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `loss_date` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `loss` float(10,2) DEFAULT 0.00,
  `p_source` int(11) DEFAULT 0,
  `pnr_format` int(11) DEFAULT 0,
  `ps_date` varchar(100) DEFAULT '0000-00-00 00:00:00',
  `added_on` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ps_report`
--

CREATE TABLE `ps_report` (
  `id` int(11) NOT NULL,
  `docket_id` int(11) NOT NULL,
  `support_concern` varchar(20) NOT NULL,
  `sub_concern` varchar(20) NOT NULL,
  `support_status` varchar(10) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_on` datetime NOT NULL,
  `pnrs` varchar(200) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refund_policy`
--

CREATE TABLE `refund_policy` (
  `id` int(11) NOT NULL,
  `airline` varchar(10) NOT NULL,
  `conditions` text NOT NULL,
  `date_change` text NOT NULL,
  `refund` text NOT NULL,
  `ref_site` text NOT NULL,
  `pdf_link` varchar(200) NOT NULL,
  `dated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `remarks`
--

CREATE TABLE `remarks` (
  `id` int(11) NOT NULL,
  `docket_id` int(11) NOT NULL,
  `remark` text NOT NULL,
  `remark_date` datetime NOT NULL,
  `remark_by` int(11) NOT NULL,
  `uf` int(11) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_ip`
--

CREATE TABLE `tbl_ip` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `ip` varchar(100) NOT NULL,
  `dated` timestamp NOT NULL DEFAULT current_timestamp(),
  `del` int(11) NOT NULL,
  `idby` int(11) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_menu`
--

CREATE TABLE `tbl_menu` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `link` varchar(100) NOT NULL,
  `idmenu` int(11) NOT NULL,
  `dated` timestamp NOT NULL DEFAULT current_timestamp(),
  `ord` int(11) NOT NULL,
  `icon` varchar(50) NOT NULL,
  `del` int(11) NOT NULL,
  `idby` int(11) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tbl_menu`
--

INSERT INTO `tbl_menu` (`id`, `name`, `link`, `idmenu`, `dated`, `ord`, `icon`, `del`, `idby`) VALUES
(3, 'Manage User', '#', 0, '2019-02-20 08:07:55', 2, 'icon-users4', 0, 1),
(2, 'Dashboard', 'dashboard.php', 0, '2019-02-20 14:04:17', 0, 'icon-home2', 0, 1),
(4, 'Manage Menu', '#', 0, '2019-02-20 08:08:07', 3, 'icon-menu2', 0, 1),
(5, 'Add User', 'add_user.php', 3, '2019-02-20 08:08:35', 0, '', 0, 1),
(6, 'User List', 'user_list.php', 3, '2019-02-20 08:08:56', 0, '', 0, 1),
(8, 'Manage Docket', '#', 0, '2019-05-17 07:55:34', 8, 'icon-barcode2', 0, 1),
(9, 'Primary Menu', 'p_menu.php', 4, '2019-05-17 07:56:35', 0, '', 0, 1),
(10, 'Secondary Menu', 's_menu.php', 4, '2019-05-17 07:56:50', 0, '', 0, 1),
(12, 'Search Docket', 'search_docket.php', 8, '2019-05-17 07:58:28', 1, '', 0, 1),
(13, 'Add New Docket', 'new_docket.php', 8, '2019-05-17 07:58:56', 2, '', 0, 1),
(14, 'Active Docket List', 'docket_list.php', 8, '2019-05-17 07:59:42', 3, '', 0, 1),
(15, 'User Type', 'user_type.php', 3, '2019-05-17 08:02:49', 0, '', 0, 1),
(16, 'Manage Company', '#', 0, '2019-05-17 08:03:17', 5, 'icon-office', 0, 1),
(17, 'Add Company', 'add_company.php', 16, '2019-05-17 08:03:46', 0, '', 0, 1),
(18, 'Company List', 'company_list.php', 16, '2019-05-17 08:04:09', 0, '', 0, 1),
(21, 'Manage Tags', '#', 0, '2019-05-31 07:44:20', 4, 'icon-price-tags', 0, 1),
(22, 'Tag Type', 'tag_type.php', 21, '2019-05-31 07:47:18', 0, '', 0, 1),
(23, 'Manage Tags', 'manage_tags.php', 21, '2019-05-31 07:48:00', 0, '', 0, 1),
(24, 'My Hold Docket', 'hold_docket.php', 0, '2019-07-30 06:38:36', 21, 'icon-ticket', 0, 1),
(25, 'My Follow-Up Docket', 'follow_docket.php', 0, '2019-07-30 06:39:48', 20, 'icon-ticket', 0, 1),
(26, 'Menu Permission', 'menu_perm.php', 4, '2019-07-29 20:48:49', 0, '', 0, 1),
(27, 'Manage Agent Reports', '#', 0, '2019-08-01 02:14:32', 11, 'icon-graph', 0, 1),
(28, 'Agent Report', 'agent_report.php', 27, '2019-08-01 02:15:08', 0, '', 0, 1),
(29, 'Live Status', 'live_status.php', 27, '2019-08-10 14:50:33', 0, '', 0, 1),
(30, 'Manage Support Heading', '#', 0, '2019-08-10 18:10:16', 12, 'icon-help', 0, 1),
(31, 'Manage Primary Heading', 'primary_heading.php', 30, '2019-08-10 18:11:51', 1, '', 0, 1),
(32, 'Manage Secondary Heading', 'secondary_heading.php', 30, '2019-08-10 18:13:19', 2, '', 0, 1),
(33, 'Manage Tertiary Headings', 'tertiary_heading.php', 30, '2019-08-10 18:14:41', 3, '', 0, 1),
(34, 'Support Docket', 'support_docket.php', 8, '2019-08-14 15:34:06', 4, '', 0, 1),
(35, 'Download Reports', '#', 0, '2019-09-19 16:55:42', 13, 'icon-graph', 0, 1),
(36, 'Download Sale Master', 'sale_master.php', 35, '2019-09-19 16:56:14', 0, '', 0, 1),
(37, 'Download Attendance', 'attendance.php', 35, '2019-09-19 16:56:39', 0, '', 0, 1),
(38, 'E-ticket Status Report', 'e_ticket.php', 35, '2019-10-03 13:12:09', 0, '', 0, 1),
(39, 'Manage GPM Rebate', '#', 0, '2019-10-24 17:05:16', 14, 'icon-graph', 0, 1),
(40, 'Upload Supplier Data', 'upload_supplier_data.php', 39, '2019-10-24 17:06:17', 0, '', 0, 1),
(41, 'Compare GPM Data', 'compare_gpm.php', 39, '2019-10-24 17:07:45', 0, '', 0, 1),
(42, 'Download PNR Creation', 'pnr_creation.php', 35, '2019-11-05 19:36:03', 0, '', 0, 1),
(43, 'Download Document Status', 'document_status.php', 35, '2019-11-09 16:27:04', 0, '', 0, 1),
(44, 'Past / Upcoming  Follow-Up', '#', 0, '2019-11-15 17:33:25', 15, 'icon-users', 0, 1),
(45, 'Past Follow-Up', 'past_followup.php', 44, '2019-11-15 17:34:47', 0, '', 0, 1),
(46, 'Upcoming  Follow-Up', 'upcoming_followup.php', 44, '2019-11-15 17:35:15', 0, '', 0, 1),
(47, 'Manage Audit Sheet', '#', 0, '2019-11-18 13:05:02', 16, 'icon-graph', 0, 1),
(48, 'Create Audit Sheet', 'create_audit.php', 47, '2019-11-18 13:05:50', 1, '', 0, 1),
(49, 'Audit Sheet List', 'audit_list.php', 47, '2019-11-18 13:06:29', 2, '', 0, 1),
(50, 'IP Allocation', 'ip_allocation.php', 3, '2019-12-04 10:41:52', 0, '', 0, 1),
(52, 'My Lost Docket', 'lost_docket.php', 0, '2019-12-26 20:57:53', 23, 'icon-graph', 0, 1),
(51, 'My Sold Docket', 'sold_docket.php', 0, '2019-12-26 20:58:04', 22, 'icon-graph', 0, 1),
(523, 'Live Website Data', '#', 0, '2020-01-22 07:53:52', 24, 'icon-graph', 0, 1),
(524, 'All Live Data', 'all_live_data.php', 523, '2020-01-22 07:55:03', 0, '', 0, 1),
(525, 'Website  Customer Data', 'website_customer_data.php', 523, '2020-01-22 08:33:15', 0, '', 0, 1),
(526, 'Website Assigned Data', 'website_assigned_data.php', 523, '2020-01-22 08:34:12', 0, '', 0, 1),
(527, 'Post Sale Report', 'post_sale_report.php', 35, '2020-01-28 02:16:43', 0, '', 0, 1),
(528, 'Knowledge Bank', '#', 0, '2020-03-16 17:54:24', 1, 'icon-graph', 0, 1),
(529, 'Add Product', 'add_refund_policy.php', 528, '2020-03-16 17:55:31', 0, '', 0, 1),
(530, 'Product List', 'refund_policy_list.php', 528, '2020-03-16 17:58:48', 0, '', 0, 1),
(531, 'Search PS Docket', 'search_ps_docket.php', 8, '2020-03-23 21:47:33', 0, '', 0, 1),
(532, 'Upcoming Travels', '#', 0, '2020-09-03 12:41:09', 9, 'icon-menu2', 0, 9),
(533, 'Upcoming Departure ', 'upcoming_departure.php', 532, '2020-09-03 12:42:22', 0, '', 0, 9),
(534, 'Upcoming Arrival/Return', 'upcoming_return.php', 532, '2020-09-03 12:42:49', 0, '', 0, 9),
(535, 'Online User', 'user.php', 3, '2021-05-02 17:47:09', 0, '', 0, 1),
(536, 'Manage IP', 'manage_ip.php', 3, '2021-08-24 19:50:59', 0, '', 0, 1),
(537, 'PNR Converter', 'pnrconvert.php', 0, '2021-10-12 18:40:23', 1, 'icon-barcode2', 0, 1),
(539, 'Add  Knowledge', 'add_knowledge.php', 528, '2022-01-05 19:59:48', 0, '', 0, 1),
(540, ' Knowledge Bank', 'knowledge_bank.php', 528, '2022-01-05 20:00:12', 0, '', 0, 1),
(541, 'Support Report', 'support_report.php', 35, '2022-02-03 22:46:58', 0, '', 0, 1),
(542, 'Upload Bulk Rebate', 'upload_rebate.php', 39, '2022-03-04 20:38:12', 0, '', 0, 1),
(543, 'Download SKED Report', 'sked_report.php', 35, '2022-03-14 16:46:43', 0, '', 0, 1),
(544, 'Kayak Price', 'kayak_price.php', 523, '2022-05-10 14:56:07', 0, '', 0, 1),
(545, 'Live Data', 'live_data.php', 0, '2023-05-02 13:15:57', 17, 'icon-graph', 0, 9),
(546, 'Live Break', 'live_break_report.php', 27, '2023-05-12 07:59:21', 0, '', 0, 1),
(547, 'Assign Live Data', 'live_data_tl.php?assign=0&status=0', 523, '2024-05-31 07:15:41', 0, '', 0, 1),
(548, 'Manage Card Payment ', '#', 0, '2024-06-17 07:29:58', 25, 'icon-credit-card', 0, 1),
(549, 'All Card Payment ', 'all_card_payment.php', 548, '2024-06-17 07:29:58', 1, '', 0, 1),
(554, 'Live Data Report', 'live_data_report.php', 523, '2025-01-13 12:02:53', 0, '', 0, 1),
(551, 'My Card Payment ', 'my_card_payment.php', 548, '2024-06-17 07:29:58', 3, '', 0, 1),
(552, 'Agent On Shift', 'agent_on_shift.php', 27, '2024-07-02 05:20:21', 0, '', 0, 1),
(555, 'Create PS Audit Sheet', 'ps_create_audit.php', 47, '2025-01-24 06:13:47', 3, '', 0, 1),
(556, 'PS Audit Sheet List', 'ps_audit_list.php', 47, '2025-01-24 06:14:21', 4, '', 0, 1),
(557, 'PNR Converter Key', 'pnrconvert_key.php', 0, '2025-02-03 07:59:44', 30, 'icon-barcode2', 0, 1),
(558, 'My Pending Document', 'pending_document.php', 0, '2025-09-17 12:01:43', 17, 'icon-menu2', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_mobile`
--

CREATE TABLE `tbl_mobile` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbtags`
--

CREATE TABLE `tbtags` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `name1` varchar(100) NOT NULL,
  `idtp` int(11) NOT NULL,
  `idc` int(11) NOT NULL,
  `dated` timestamp NOT NULL DEFAULT current_timestamp(),
  `ord` int(11) NOT NULL,
  `del` int(11) NOT NULL,
  `idby` int(11) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tbtags`
--

INSERT INTO `tbtags` (`id`, `name`, `name1`, `idtp`, `idc`, `dated`, `ord`, `del`, `idby`) VALUES
(1, 'Process', 'Company', 0, 0, '2019-05-31 08:12:18', 0, 0, 1),
(2, 'Department', '', 0, 0, '2019-05-31 08:12:32', 0, 0, 1),
(3, 'Position', '', 0, 0, '2019-05-31 08:12:46', 0, 0, 1),
(4, 'Authority', '', 0, 0, '2019-05-31 08:13:31', 0, 0, 1),
(5, 'Supplier', '', 0, 0, '2019-05-31 08:14:47', 0, 0, 1),
(6, 'Source', '', 0, 0, '2019-05-31 08:14:56', 0, 0, 1),
(9, 'FDF', 'FDF', 1, 0, '2019-06-02 09:08:08', 0, 0, 1),
(10, 'Canada', 'Canada', 1, 0, '2019-06-03 07:43:17', 0, 0, 1),
(11, 'IQ', 'IQ', 1, 0, '2019-06-03 07:43:25', 0, 0, 1),
(12, 'Post Sale', 'Post Sale', 2, 0, '2019-06-03 07:43:56', 0, 0, 1),
(13, 'Sale', 'Sale', 2, 0, '2019-06-03 07:44:11', 0, 0, 1),
(14, 'Quality', 'Quality', 2, 0, '2019-06-03 07:44:29', 0, 0, 1),
(15, 'Super Admin', 'Super Admin', 3, 0, '2019-06-03 08:45:07', 0, 0, 1),
(16, 'Admin', 'Admin', 3, 0, '2019-06-03 08:46:01', 0, 0, 1),
(17, 'Opration Manager', 'Opration Manager', 3, 0, '2019-06-03 08:46:26', 0, 0, 1),
(18, 'Assit. Manager', 'Assit. Manager', 3, 0, '2019-06-03 08:46:53', 0, 0, 1),
(19, 'Floor Incharge', 'Floor Incharge', 3, 0, '2019-06-03 08:47:07', 0, 0, 1),
(20, 'Team Lead', 'Superwiser', 3, 0, '2019-06-03 08:47:22', 0, 0, 1),
(21, 'Agent', 'Agent', 3, 0, '2019-06-03 08:48:12', 0, 0, 1),
(22, 'Quality Analyst', 'QA', 3, 0, '2019-06-03 08:50:19', 0, 0, 1),
(23, 'WFM', 'WFM', 3, 0, '2019-06-03 08:52:57', 0, 0, 1),
(24, 'Query', '', 0, 0, '2019-07-13 08:27:57', 0, 0, 1),
(25, 'Request', '', 0, 0, '2019-07-13 08:28:20', 0, 0, 1),
(26, 'Complaint', '', 0, 0, '2019-07-13 08:28:29', 0, 0, 1),
(27, 'Online Checkin', 'Online Checkin', 24, 0, '2019-07-13 08:29:19', 0, 0, 1),
(28, 'Booking Status', '', 0, 0, '2019-07-19 01:27:45', 0, 0, 1),
(29, 'Booking GDS', '', 0, 0, '2019-07-19 01:28:04', 0, 0, 1),
(30, 'Booking Source', '', 0, 0, '2019-07-19 01:28:17', 0, 0, 1),
(31, 'Travel Type', '', 0, 0, '2019-07-19 01:28:42', 0, 0, 1),
(32, 'Title', '', 0, 0, '2019-07-19 01:31:00', 0, 0, 1),
(33, 'Mr', 'Mr', 32, 0, '2019-07-19 01:31:28', 0, 0, 1),
(34, 'Mrs', '', 32, 0, '2019-07-19 01:32:10', 0, 0, 1),
(35, 'Miss', '', 32, 0, '2019-07-19 01:32:30', 0, 0, 1),
(36, 'Dr', '', 32, 0, '2019-07-19 01:32:41', 0, 0, 1),
(37, 'Master', '', 32, 0, '2019-07-19 01:32:50', 0, 0, 1),
(38, 'Flights Domestic', '', 31, 0, '2019-07-19 01:33:03', 0, 0, 1),
(39, 'Flights International', '', 31, 0, '2019-07-19 01:35:08', 0, 0, 1),
(40, 'Hotel Domestic', '', 31, 0, '2019-07-19 01:35:17', 0, 0, 1),
(41, 'Hotel International', '', 31, 0, '2019-07-19 01:35:23', 0, 0, 1),
(42, 'Package Domestic', '', 31, 0, '2019-07-19 01:35:28', 0, 0, 1),
(43, 'Package International', '', 31, 0, '2019-07-19 01:35:34', 0, 0, 1),
(44, 'Customer Type', '', 0, 0, '2019-07-19 01:35:50', 0, 0, 1),
(45, 'New Customer', '', 44, 0, '2019-07-19 01:36:08', 0, 0, 1),
(46, 'Repeat Customer', '', 44, 0, '2019-07-19 01:36:18', 0, 0, 1),
(47, 'Sulekha', '', 30, 0, '2019-07-19 01:36:35', 0, 0, 1),
(48, 'Refferal', '', 30, 0, '2019-07-19 01:36:41', 0, 0, 1),
(49, 'Call', '', 30, 0, '2019-07-19 01:36:45', 0, 0, 1),
(50, 'Chat', '', 30, 0, '2019-07-19 01:36:50', 0, 0, 1),
(51, 'Email', '', 30, 0, '2019-07-19 01:36:54', 0, 0, 1),
(52, 'Web Form', '', 30, 0, '2019-07-19 01:37:00', 0, 0, 1),
(53, 'S', 'Sold', 28, 0, '2019-07-19 01:37:18', 0, 0, 1),
(54, 'H', 'Hold', 28, 0, '2019-07-19 01:37:22', 0, 0, 1),
(55, 'L', 'Lost', 28, 0, '2019-07-19 01:37:26', 0, 0, 1),
(56, 'F', 'Follow Up', 28, 0, '2019-07-19 01:37:32', 0, 0, 1),
(57, 'Worldspan', '', 29, 0, '2019-07-19 01:37:44', 0, 0, 1),
(58, 'Amadeus', '', 29, 0, '2019-07-19 01:37:48', 0, 0, 1),
(59, 'Sabre', '', 29, 0, '2019-07-19 01:37:53', 0, 0, 1),
(60, 'TTL INR', '', 5, 74, '2019-07-19 05:10:06', 0, 0, 1),
(61, 'India', '', 5, 0, '2019-07-19 05:10:14', 0, 1, 1),
(62, 'Riya', '', 5, 0, '2019-07-19 05:10:22', 0, 1, 1),
(63, 'SKB USA', '', 5, 75, '2019-07-19 05:10:31', 0, 0, 1),
(64, 'Akbar', '', 5, 0, '2019-07-19 05:10:39', 0, 1, 1),
(65, 'Harri', '', 5, 0, '2019-07-19 05:10:48', 0, 1, 1),
(66, 'Transam', '', 5, 0, '2019-07-19 05:10:56', 0, 1, 1),
(67, 'Refferal', '', 44, 0, '2019-07-25 20:08:24', 0, 0, 1),
(68, 'Personal', '', 44, 0, '2019-07-25 20:08:49', 0, 0, 1),
(69, 'Facebook', '', 30, 0, '2019-07-25 20:09:28', 0, 0, 1),
(70, 'Shift', '', 0, 0, '2019-07-26 00:40:29', 0, 0, 1),
(71, 'Morning', '', 70, 0, '2019-07-26 00:41:04', 0, 0, 1),
(72, 'Evening', '', 70, 0, '2019-07-26 00:41:15', 0, 0, 1),
(73, 'Currency', 'Currency', 0, 0, '2019-08-21 09:21:34', 0, 0, 1),
(74, 'INR', '', 73, 0, '2019-08-21 09:21:57', 0, 0, 1),
(75, 'USD', '', 73, 0, '2019-08-21 09:22:02', 0, 0, 1),
(76, 'CAD', '', 73, 0, '2019-08-21 09:22:08', 0, 0, 1),
(79, 'Payment Source', 'Payment Source', 0, 0, '2019-08-26 03:37:30', 0, 0, 1),
(80, 'Credit Card', '', 79, 0, '2019-08-26 03:38:34', 0, 0, 1),
(81, 'Bank Transfer', '', 79, 0, '2019-08-26 03:39:00', 0, 0, 1),
(82, 'Cash Diposit', '', 79, 0, '2019-08-26 03:39:15', 0, 0, 1),
(83, 'Bank Detail', '', 0, 0, '2019-08-26 04:20:43', 0, 0, 1),
(84, 'BOA', '', 83, 75, '2019-08-26 04:23:22', 0, 0, 1),
(85, 'PNB', '', 83, 74, '2019-08-26 04:23:27', 0, 0, 1),
(86, 'HDFC', '', 83, 74, '2019-08-26 04:23:32', 0, 0, 1),
(87, 'ICICI', '', 83, 74, '2019-08-26 04:23:38', 0, 0, 1),
(88, 'Payzaap', '', 83, 74, '2019-08-26 04:23:43', 0, 0, 1),
(89, 'SKB CAD', '', 5, 76, '2019-09-06 18:11:54', 0, 0, 1),
(90, 'Picasso USD', '', 5, 75, '2019-09-06 18:13:28', 0, 0, 1),
(91, 'CTS USA', '', 5, 75, '2019-09-06 18:13:40', 0, 0, 1),
(92, 'CTS CAD', '', 5, 76, '2019-09-06 18:13:48', 0, 0, 1),
(93, 'Others USD', '', 5, 75, '2019-09-06 18:14:58', 0, 0, 1),
(94, 'Others CAD', '', 5, 76, '2019-09-06 18:15:04', 0, 0, 1),
(95, 'Others INR', '', 5, 74, '2019-09-06 18:15:11', 0, 0, 1),
(96, 'Riya USA', '', 5, 75, '2019-09-06 18:15:30', 0, 0, 1),
(97, 'LCC', '', 29, 0, '2019-09-11 17:59:15', 0, 0, 1),
(98, 'CC US', '', 83, 75, '2019-09-28 18:21:58', 0, 0, 1),
(99, 'CC CA', '', 83, 76, '2019-09-28 18:22:05', 0, 0, 1),
(100, 'Check US', '', 83, 75, '2019-09-28 18:22:37', 0, 0, 1),
(101, 'Check CA', '', 83, 76, '2019-09-28 18:22:44', 0, 0, 1),
(102, 'RBC CA', '', 83, 76, '2019-10-03 18:40:22', 0, 0, 9),
(103, 'TD Canada', '', 83, 76, '2019-10-03 18:40:31', 0, 0, 9),
(104, 'Post Sale', '', 3, 0, '2019-10-03 18:42:00', 0, 0, 1),
(105, 'Check INR', '', 83, 74, '2019-11-02 18:24:30', 0, 0, 1),
(106, 'PNR Format', '', 0, 0, '2019-11-02 19:11:22', 0, 0, 1),
(107, 'HK', '', 106, 0, '2019-11-02 19:13:06', 0, 0, 9),
(108, 'Reverse', '', 106, 0, '2019-11-02 19:13:14', 0, 0, 9),
(109, 'SB', '', 106, 0, '2019-11-02 19:13:20', 0, 0, 9),
(110, 'DL FXL', '', 106, 0, '2019-11-02 23:14:28', 0, 0, 9),
(111, 'PE Confirmation', 'PE Confirmation', 106, 0, '2019-11-05 20:13:51', 0, 0, 9),
(112, 'UA FXL', 'UA FXL', 106, 0, '2019-11-05 20:14:42', 0, 0, 9),
(113, 'Visa Status', '', 0, 0, '2019-11-06 16:48:01', 0, 0, 1),
(122, 'Doc Check Type', '', 0, 0, '2019-11-12 16:45:41', 0, 0, 1),
(116, 'Valid & Stampped', '', 113, 0, '2019-11-06 23:56:05', 0, 0, 9),
(117, 'Expired Visa', '', 113, 0, '2019-11-06 23:56:11', 0, 0, 9),
(1462, 'Green Card', '', 113, 0, '2020-01-29 00:28:13', 0, 0, 16),
(119, 'Advance parole', '', 113, 0, '2019-11-06 23:56:32', 0, 0, 9),
(120, 'PNR Creation', '', 3, 0, '2019-11-08 19:46:25', 0, 0, 1),
(121, 'HR', '', 3, 0, '2019-11-08 19:46:32', 0, 0, 1),
(123, 'PP Ok', '', 122, 0, '2019-11-12 16:46:46', 1, 0, 1),
(1484, 'External Affairs', 'EA', 1483, 0, '2022-02-13 00:01:24', 0, 0, 1),
(125, 'ID OK', '', 122, 0, '2019-11-12 16:48:04', 3, 0, 1),
(126, 'LOA Ok', '', 122, 0, '2019-11-12 16:48:12', 7, 0, 1),
(128, 'Shift Type', '', 0, 0, '2019-11-29 13:08:14', 0, 0, 1),
(129, 'Morning Shift', '', 128, 0, '2019-11-29 13:09:03', 0, 0, 1),
(130, 'Evening Shift', '', 128, 0, '2019-11-29 13:09:22', 0, 0, 1),
(131, 'Cash INR', '', 83, 74, '2019-12-26 20:09:29', 0, 0, 1),
(132, 'Post Sale Concern', '', 0, 0, '2020-01-02 20:17:44', 0, 0, 1),
(133, 'Cancellation', '', 132, 0, '2020-01-02 20:18:08', 0, 0, 1),
(134, 'Cancellation Refund', '', 132, 0, '2020-01-02 20:18:15', 0, 1, 1),
(135, 'Cancellation Refund Waiver', '', 132, 0, '2020-01-02 20:18:21', 0, 0, 1),
(136, 'Date Change', '', 132, 0, '2020-01-02 20:18:26', 0, 0, 1),
(137, 'Name Correction', '', 132, 0, '2020-01-02 20:18:32', 0, 0, 1),
(138, 'Open Ticket', '', 132, 0, '2020-01-02 20:18:37', 0, 0, 1),
(139, 'Over Charge', '', 132, 0, '2020-01-02 20:18:47', 0, 0, 1),
(140, 'Refund', '', 132, 0, '2020-01-02 20:18:51', 0, 0, 1),
(141, 'SCD Change', '', 132, 0, '2020-01-02 20:18:56', 0, 0, 1),
(142, 'Call Back', '', 132, 0, '2020-01-02 20:19:05', 0, 0, 1),
(143, 'Others', '', 132, 0, '2020-01-02 20:19:12', 0, 0, 1),
(144, 'Reason Of Lost ', 'ROL', 0, 0, '2020-01-24 05:16:23', 0, 0, 1),
(146, 'Radio promotion - not okay with dates', '', 144, 0, '2020-01-24 05:17:24', 2, 0, 1),
(145, 'Other', '', 144, 0, '2020-01-24 05:17:35', 13, 0, 1),
(147, 'Nationality', '', 0, 0, '2020-01-25 05:47:09', 0, 0, 1),
(148, 'Indian', '', 147, 0, '2020-01-25 05:47:27', 0, 0, 1),
(149, 'U.S Citizen', '', 147, 0, '2020-01-25 05:47:34', 0, 0, 1),
(150, 'Canadian Citizen', '', 147, 0, '2020-01-25 05:47:41', 0, 0, 1),
(151, 'Nationality Not Required', '', 147, 0, '2020-01-25 05:47:56', 0, 0, 1),
(152, 'OCI', '', 113, 0, '2020-01-25 05:48:20', 0, 0, 1),
(153, 'PIO Card', '', 113, 0, '2020-01-25 05:48:28', 0, 0, 1),
(154, 'H4(Dependent)', '', 113, 0, '2020-01-25 05:48:36', 0, 0, 1),
(155, 'F1(Student)', '', 113, 0, '2020-01-25 05:48:43', 0, 0, 1),
(156, 'H1-B', '', 113, 0, '2020-01-25 05:48:49', 0, 0, 1),
(157, 'Pax will callback at a later date', '', 144, 0, '2020-01-27 01:53:59', 12, 0, 1),
(158, 'Pax just calling for Price', '', 144, 0, '2020-01-27 01:54:06', 11, 0, 1),
(159, 'Missed follow-up', '', 144, 0, '2020-01-27 01:54:18', 10, 0, 1),
(160, 'Booked with another seller from FDF', '', 144, 0, '2020-01-27 01:54:25', 9, 0, 1),
(161, 'Pax not responding to Call or Email', '', 144, 0, '2020-01-27 01:54:31', 8, 0, 1),
(162, 'Option not available for requested dates', '', 144, 0, '2020-01-27 01:54:37', 7, 0, 1),
(163, 'Fare not available', '', 144, 0, '2020-01-27 01:54:43', 6, 0, 1),
(164, 'Other agency offered same option at cheaper cost', '', 144, 0, '2020-01-27 01:54:48', 5, 0, 1),
(165, 'Cheaper price available online', '', 144, 0, '2020-01-27 01:54:54', 4, 0, 1),
(166, 'Not fine with fare', '', 144, 0, '2020-01-27 01:55:00', 3, 0, 1),
(167, 'Booked elsewhere', '', 144, 0, '2020-01-27 01:55:07', 1, 0, 1),
(1463, 'Onkar', '', 5, 76, '2020-02-07 21:01:08', 0, 0, 9),
(1464, 'CC Ok', '', 122, 0, '2020-02-14 14:14:16', 5, 0, 1),
(1465, 'Australia', 'Australia', 1, 0, '2020-02-14 15:57:22', 0, 0, 1),
(1466, 'DL Exta Leg', 'DL Exta Leg', 106, 0, '2020-02-19 19:41:23', 0, 0, 9),
(1467, 'AUD', '', 73, 0, '2020-02-23 12:21:20', 0, 0, 1),
(1468, 'AirLink', '', 5, 1467, '2020-02-23 14:22:32', 0, 0, 9),
(1469, 'CWA', 'CWA', 83, 1467, '2020-02-27 00:23:59', 0, 0, 9),
(1470, 'DMT', 'DMT', 5, 75, '2020-02-27 18:53:04', 0, 0, 9),
(1471, 'LH Via point', 'LH Via point', 106, 0, '2020-02-28 21:20:46', 0, 0, 9),
(1472, 'RP Change', 'RP Change', 106, 0, '2020-02-28 21:20:54', 0, 0, 9),
(1473, 'QJU ID Mix', '', 106, 0, '2020-02-28 21:21:08', 0, 0, 9),
(1474, 'UA Long Sell', 'UA Long Sell', 106, 0, '2020-02-29 00:57:10', 0, 0, 9),
(1475, 'Online Agent', '', 3, 0, '2020-03-22 23:21:29', 0, 0, 1),
(1476, 'Flight Status', '', 132, 0, '2020-04-04 16:55:24', 0, 0, 9),
(1477, 'New Booking', 'New Booking', 132, 0, '2021-03-24 01:03:44', 0, 0, 1),
(1478, 'INR Cash Pending', '', 83, 74, '2021-08-23 14:44:36', 0, 0, 9),
(1479, 'Login Anywhere', 'Login Anywhere', 3, 0, '2021-08-25 15:06:28', 0, 0, 1),
(1483, 'Knowledge  Type', 'Knowledge  Type', 0, 0, '2022-02-13 00:00:45', 0, 0, 1),
(1482, 'Delight Call', '', 132, 0, '2022-01-18 00:01:52', 0, 0, 9),
(1485, 'Internal Affairs', 'IA', 1483, 0, '2022-02-13 00:01:57', 0, 0, 1),
(1486, 'SKED Reason', 'SKED Reason', 0, 0, '2022-04-04 19:14:54', 0, 0, 1),
(1487, 'TK', 'TK', 1486, 0, '2022-04-04 19:15:27', 0, 0, 1),
(1488, 'UN', 'UN', 1486, 0, '2022-04-04 19:15:37', 0, 0, 1),
(1489, 'HL', 'HL', 1486, 0, '2022-04-04 19:15:44', 0, 0, 1),
(1490, 'RL', 'RL', 1486, 0, '2022-04-04 19:15:51', 0, 0, 1),
(1491, 'HN', 'HN', 1486, 0, '2022-04-04 19:15:58', 0, 0, 1),
(1492, 'NO', 'NO', 1486, 0, '2022-04-04 19:16:07', 0, 0, 1),
(1493, 'DMI', 'DMI', 1486, 0, '2022-04-04 19:16:13', 0, 0, 1),
(1494, 'Wells Fargo', 'Wells Fargo', 5, 75, '2022-05-21 07:10:12', 0, 0, 9),
(1495, 'P', 'Payment Pending', 28, 0, '2022-09-30 00:16:57', 0, 0, 12),
(1496, 'AXIS', '', 83, 74, '2022-12-14 22:52:09', 0, 0, 12),
(1497, 'Delight Status', 'Delight Status', 0, 0, '2022-12-16 10:46:54', 0, 0, 9),
(1498, 'Valid', 'Valid', 1497, 0, '2022-12-16 10:47:41', 0, 0, 9),
(1499, 'Not Valid', 'Not Valid', 1497, 0, '2022-12-16 10:47:53', 0, 0, 9),
(1500, 'GTT USA', '', 5, 75, '2023-01-09 21:48:24', 0, 0, 12),
(1501, 'Live Data Status', 'Live Data Status', 0, 0, '2023-04-25 10:58:19', 0, 0, 9),
(1502, 'New Form', 'New Form', 1501, 0, '2023-04-25 10:59:10', 0, 0, 9),
(1503, 'Whatsapp', 'Whatsapp', 6, 0, '2024-05-07 17:38:20', 0, 0, 12),
(1504, 'Whatsapp', 'Whatsapp', 30, 0, '2024-05-07 17:41:43', 0, 0, 12),
(1505, 'Duplicate', 'Duplicate', 1497, 0, '2024-05-15 08:15:24', 0, 0, 1),
(1506, 'Sold', 'Sold', 1497, 0, '2024-05-15 08:15:29', 0, 0, 1),
(1507, 'Follow Up', 'Follow Up', 1497, 0, '2024-05-15 08:15:36', 0, 0, 1),
(1508, 'Lost', 'Lost', 1497, 0, '2024-05-15 08:15:41', 0, 0, 1),
(1509, 'CRM Already Added', 'CRM Already Added', 1497, 0, '2024-05-15 08:15:47', 0, 0, 1),
(1510, 'Interakt', 'Interakt', 6, 0, '2024-06-11 14:13:42', 0, 0, 12),
(1511, 'Interakt', 'Interakt', 30, 0, '2024-06-11 14:15:05', 0, 0, 12),
(1512, 'Instagram', 'Instagram', 30, 0, '2024-06-11 14:16:46', 0, 0, 12),
(1513, 'Voyzant CA', 'Voyzant CA', 5, 76, '2024-06-14 15:33:02', 0, 0, 12),
(1514, 'No Answer', 'No Answer', 1497, 0, '2024-07-12 04:44:16', 0, 0, 198),
(1515, 'TTL HOLIDAYS', '', 5, 74, '2025-01-20 20:56:35', 0, 0, 12),
(1518, 'Volopay', 'Volopay', 83, 75, '2025-05-30 14:50:20', 0, 0, 1),
(1519, 'Hotel / Package', '', 29, 0, '2025-07-01 09:27:14', 0, 0, 1),
(1520, 'TBO US', 'TBO', 5, 75, '2025-08-07 14:28:18', 0, 0, 1),
(1521, 'Domestic', 'Domestic', 1497, 0, '2025-08-08 02:13:26', 0, 0, 1),
(1522, 'C', 'Confirmed', 28, 0, '2025-08-08 02:19:35', 0, 0, 1),
(1523, 'Hide From Break', '', 3, 0, '2025-08-12 10:14:14', 0, 0, 1),
(1524, 'VOYZANT USA', 'VOYZANT USA', 5, 75, '2025-08-17 19:23:56', 0, 0, 1),
(1525, 'Website', '', 5, 75, '2025-09-09 16:05:56', 0, 0, 1),
(1526, 'Airwallex', 'Airwallex', 5, 75, '2025-10-13 05:06:29', 0, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `tbuser`
--

CREATE TABLE `tbuser` (
  `id` int(11) NOT NULL,
  `fname` varchar(100) DEFAULT NULL,
  `lname` varchar(100) DEFAULT NULL,
  `mobile` varchar(100) DEFAULT NULL,
  `phone` varchar(100) DEFAULT NULL,
  `email1` varchar(100) DEFAULT NULL,
  `email2` varchar(100) DEFAULT NULL,
  `addr` varchar(200) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `pincode` varchar(100) DEFAULT NULL,
  `idtype` varchar(11) DEFAULT NULL,
  `uname` varchar(100) DEFAULT NULL,
  `pass` varchar(100) DEFAULT NULL,
  `pasvalue` varchar(100) DEFAULT NULL,
  `shift` varchar(20) DEFAULT NULL,
  `emp_code` varchar(20) DEFAULT NULL,
  `idby` int(11) DEFAULT 0,
  `del` tinyint(5) DEFAULT 0,
  `st` tinyint(4) DEFAULT 0,
  `dated` timestamp NOT NULL DEFAULT current_timestamp(),
  `otp` varchar(10) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbusertags`
--

CREATE TABLE `tbusertags` (
  `id` int(11) NOT NULL,
  `iduser` int(11) NOT NULL,
  `idtag` int(11) NOT NULL,
  `idparent` int(11) NOT NULL,
  `uf` tinyint(4) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_log`
--

CREATE TABLE `user_log` (
  `id` int(11) NOT NULL,
  `idlogin` int(11) NOT NULL,
  `s_start` datetime NOT NULL,
  `s_end` datetime NOT NULL,
  `total` time NOT NULL,
  `uf` int(11) NOT NULL,
  `end_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `agen_on_sift`
--
ALTER TABLE `agen_on_sift`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `airports`
--
ALTER TABLE `airports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `audit_data`
--
ALTER TABLE `audit_data`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `concern`
--
ALTER TABLE `concern`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `currency`
--
ALTER TABLE `currency`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `docket`
--
ALTER TABLE `docket`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `document_upload`
--
ALTER TABLE `document_upload`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `gpm_distribution`
--
ALTER TABLE `gpm_distribution`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `gpm_rebate`
--
ALTER TABLE `gpm_rebate`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `interakt_data`
--
ALTER TABLE `interakt_data`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ip_allocation`
--
ALTER TABLE `ip_allocation`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kayak_price`
--
ALTER TABLE `kayak_price`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `knowledge`
--
ALTER TABLE `knowledge`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lead_form`
--
ALTER TABLE `lead_form`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `live_data`
--
ALTER TABLE `live_data`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `live_id_3` (`live_id`),
  ADD KEY `live_id` (`live_id`),
  ADD KEY `live_id_2` (`live_id`);

--
-- Indexes for table `passenger_detail`
--
ALTER TABLE `passenger_detail`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_form`
--
ALTER TABLE `payment_form`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_source`
--
ALTER TABLE `payment_source`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pnrconvert_key`
--
ALTER TABLE `pnrconvert_key`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pnr_info`
--
ALTER TABLE `pnr_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ps_audit_data`
--
ALTER TABLE `ps_audit_data`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ps_pnr_info`
--
ALTER TABLE `ps_pnr_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ps_report`
--
ALTER TABLE `ps_report`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `refund_policy`
--
ALTER TABLE `refund_policy`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `remarks`
--
ALTER TABLE `remarks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbl_ip`
--
ALTER TABLE `tbl_ip`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbl_menu`
--
ALTER TABLE `tbl_menu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbl_mobile`
--
ALTER TABLE `tbl_mobile`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbtags`
--
ALTER TABLE `tbtags`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbuser`
--
ALTER TABLE `tbuser`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tbusertags`
--
ALTER TABLE `tbusertags`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_log`
--
ALTER TABLE `user_log`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `agen_on_sift`
--
ALTER TABLE `agen_on_sift`
  MODIFY `id` int(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `airports`
--
ALTER TABLE `airports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_data`
--
ALTER TABLE `audit_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `concern`
--
ALTER TABLE `concern`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `currency`
--
ALTER TABLE `currency`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `docket`
--
ALTER TABLE `docket`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `document_upload`
--
ALTER TABLE `document_upload`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gpm_distribution`
--
ALTER TABLE `gpm_distribution`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gpm_rebate`
--
ALTER TABLE `gpm_rebate`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `interakt_data`
--
ALTER TABLE `interakt_data`
  MODIFY `id` int(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ip_allocation`
--
ALTER TABLE `ip_allocation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kayak_price`
--
ALTER TABLE `kayak_price`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `knowledge`
--
ALTER TABLE `knowledge`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lead_form`
--
ALTER TABLE `lead_form`
  MODIFY `id` int(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `live_data`
--
ALTER TABLE `live_data`
  MODIFY `id` int(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `passenger_detail`
--
ALTER TABLE `passenger_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_form`
--
ALTER TABLE `payment_form`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_source`
--
ALTER TABLE `payment_source`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pnrconvert_key`
--
ALTER TABLE `pnrconvert_key`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pnr_info`
--
ALTER TABLE `pnr_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ps_audit_data`
--
ALTER TABLE `ps_audit_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ps_pnr_info`
--
ALTER TABLE `ps_pnr_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ps_report`
--
ALTER TABLE `ps_report`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refund_policy`
--
ALTER TABLE `refund_policy`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `remarks`
--
ALTER TABLE `remarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_ip`
--
ALTER TABLE `tbl_ip`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbl_menu`
--
ALTER TABLE `tbl_menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=559;

--
-- AUTO_INCREMENT for table `tbl_mobile`
--
ALTER TABLE `tbl_mobile`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbtags`
--
ALTER TABLE `tbtags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1527;

--
-- AUTO_INCREMENT for table `tbuser`
--
ALTER TABLE `tbuser`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tbusertags`
--
ALTER TABLE `tbusertags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_log`
--
ALTER TABLE `user_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
