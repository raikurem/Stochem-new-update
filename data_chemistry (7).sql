-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 18, 2026 at 09:55 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `data_chemistry`
--

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `First_Name` varchar(200) NOT NULL,
  `Last_Name` varchar(200) NOT NULL,
  `Age` int(11) NOT NULL,
  `Section` text NOT NULL,
  `Teacher` varchar(200) NOT NULL,
  `Item_Borrowed` varchar(100) NOT NULL,
  `quantity` int(11) DEFAULT 0,
  `quantity_borrowed` int(11) NOT NULL,
  `functional_qty` int(11) NOT NULL,
  `damaged_qty` int(11) NOT NULL,
  `Date` date NOT NULL,
  `returnDate` date NOT NULL,
  `status` varchar(20) DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `First_Name`, `Last_Name`, `Age`, `Section`, `Teacher`, `Item_Borrowed`, `quantity`, `quantity_borrowed`, `functional_qty`, `damaged_qty`, `Date`, `returnDate`, `status`) VALUES
(71, 'dasd', 'Dela Cruz', 0, 'G9 Tirad Pass', 'Almodiente, Marie Ann E.', 'Electrolysis Apparatus', 0, 1, 1, 0, '2026-02-18', '2026-02-28', 'Returned'),
(72, 'dasd', 'fdfdf', 0, 'BSIS 203', 'Boado, Rosalyn M.', 'Electrolysis Apparatus', 0, 1, 1, 0, '2026-02-18', '2026-02-21', 'Returned'),
(73, 'dasd', 'fdfdf', 0, 'BSIS 203', 'Boado, Rosalyn M.', 'Sublevels Orbital of the Atom Models Tools', 0, 1, 0, 0, '2026-02-18', '2026-02-21', 'Pending'),
(74, 'dasd', 'fdfdf', 0, 'BSIS 203', 'Boado, Rosalyn M.', 'Student Type Glass Part of Hoffman for Electrolysis Apparatus', 0, 1, 0, 0, '2026-02-18', '2026-02-21', 'Pending'),
(75, 'Rayven Carl', 'Camancho', 0, 'BSCE 205', 'Almodiente, Marie Ann E.', 'Electrolysis Apparatus', 0, 1, 1, 0, '2026-02-18', '2026-02-21', 'Returned'),
(76, 'Rayven Carl', 'Camancho', 0, 'BSCE 205', 'Almodiente, Marie Ann E.', 'Electronic Balance', 0, 1, 1, 0, '2026-02-18', '2026-02-21', 'Returned'),
(77, 'Rayven Carl', 'Camancho', 0, 'BSCE 205', 'Almodiente, Marie Ann E.', 'Electronic Pocket Scale', 0, 1, 0, 0, '2026-02-18', '2026-02-21', 'Pending'),
(78, 'Rayven Carl', 'Camancho', 0, 'G9 Tirad Pass', 'Almodiente, Marie Ann E.', 'Electrolysis Apparatus', 0, 1, 0, 0, '2026-02-18', '2026-02-28', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `ID` int(11) NOT NULL,
  `item` varchar(200) NOT NULL,
  `quantity` int(11) NOT NULL,
  `condition` varchar(100) NOT NULL,
  `functional_qty` int(11) NOT NULL,
  `damaged_qty` int(11) NOT NULL,
  `status` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`ID`, `item`, `quantity`, `condition`, `functional_qty`, `damaged_qty`, `status`) VALUES
(1, 'Electrolysis Apparatus', 4, 'Functional', 0, 0, 'AVAILABLE'),
(2, 'Student Type Glass Part of Hoffman for Electrolysis Apparatus', 5, 'Functional', 0, 0, 'AVAILABLE'),
(3, 'Electronic Balance', 9, 'Functional', 0, 0, 'AVAILABLE'),
(4, 'Electronic Pocket Scale', 13, 'Functional', 0, 0, 'AVAILABLE'),
(5, 'Stopwatch (Digital)', 14, 'Functional', 0, 0, 'AVAILABLE'),
(6, 'Student Organic Chemistry Molecular Model Set', 4, 'Functional', 0, 0, 'AVAILABLE'),
(7, 'Sublevels Orbital of the Atom Models Tools', 9, 'Functional', 0, 0, 'AVAILABLE'),
(8, 'Cork Borers', 10, 'Functional', 0, 0, 'AVAILABLE'),
(9, 'Mortar and Pestle', 20, 'Functional', 0, 0, 'AVAILABLE'),
(10, 'Test Tube Brush', 25, 'Functional', 0, 0, 'AVAILABLE'),
(11, 'Beakers (25ml, 50ml, 100ml, 150ml)', 18, 'Functional', 0, 0, 'AVAILABLE'),
(12, 'Erlenmeyer Flask 250mL', 18, 'Functional', 0, 0, 'AVAILABLE'),
(13, 'Volumetric Flask 250ml', 18, 'Functional', 0, 0, 'AVAILABLE'),
(14, 'Test Tubes', 24, 'Functional', 0, 0, 'AVAILABLE'),
(15, 'Watch Glass', 20, 'Functional', 0, 0, 'AVAILABLE'),
(16, 'Petri Dish', 19, 'Functional', 0, 0, 'AVAILABLE'),
(17, 'Evaporating Dish 75mL', 20, 'Functional', 0, 0, 'AVAILABLE'),
(18, 'Vial (25mL, 50mL)', 20, 'Functional', 0, 0, 'AVAILABLE'),
(19, 'Reagent Bottle (Amber)', 29, 'Functional', 0, 0, 'AVAILABLE'),
(20, 'Reagent Bottle (Transparent Glass, 250 mL)', 35, 'Functional', 0, 0, 'AVAILABLE'),
(21, 'Glass Funnels', 25, 'Functional', 0, 0, 'AVAILABLE'),
(22, 'Wash Bottles', 40, 'Functional', 0, 0, 'AVAILABLE'),
(23, 'Alcohol Thermometer', 15, 'Functional', 0, 0, 'AVAILABLE'),
(24, 'Stirring Rod', 30, 'Functional', 0, 0, 'AVAILABLE'),
(25, 'Bunsen Burner (Glass Type)', 15, 'Functional', 0, 0, 'AVAILABLE'),
(26, 'Alcohol Burner (Glass, 150 mL)', 15, 'Functional', 0, 0, 'AVAILABLE'),
(27, 'Hexagonal Weigh Dishes Set (50 mL)', 20, 'Functional', 0, 0, 'AVAILABLE'),
(28, 'Safety Goggles', 40, 'Functional', 0, 0, 'AVAILABLE'),
(29, 'Hand Gloves for Solvent and Acid', 40, 'Functional', 0, 0, 'AVAILABLE');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
