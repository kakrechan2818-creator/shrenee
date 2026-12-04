-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 01, 2026 at 11:23 AM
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
-- Database: `shrenee_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE admins (
  id int(11) NOT NULL,
  username varchar(50) NOT NULL,
  full_name varchar(100) NOT NULL DEFAULT '',
  email varchar(150) NOT NULL DEFAULT '',
  phone varchar(30) NOT NULL DEFAULT '',
  avatar_path varchar(255) NOT NULL DEFAULT '',
  password varchar(255) NOT NULL,
  account_status enum('active','inactive','banned') NOT NULL DEFAULT 'active',
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY username (username),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO admins (id, username, full_name, email, phone, avatar_path, password, account_status, created_at) VALUES
(1, 'shrenee', 'shrenee', 'sn@gmail.com', '9327447083', '', '2628', 'active', '2026-09-22 10:04:42');

-- --------------------------------------------------------

--
-- Admin account activity history
CREATE TABLE admin_activity_logs (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  admin_id int(11) NOT NULL,
  activity varchar(120) NOT NULL,
  ip_address varchar(45) DEFAULT NULL,
  user_agent varchar(255) DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY idx_admin_activity_admin_created (admin_id, created_at),
  CONSTRAINT fk_admin_activity_admin FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- One expiring reset token per admin account
CREATE TABLE admin_password_resets (
  admin_id int(11) NOT NULL,
  token_hash char(64) NOT NULL,
  expires_at datetime NOT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (admin_id),
  CONSTRAINT fk_admin_reset_admin FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- Table structure for table bookings
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `room_type` varchar(50) NOT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `adults` int(11) NOT NULL DEFAULT 1,
  `children` int(11) NOT NULL DEFAULT 0,
  `total_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `promo_code` varchar(50) DEFAULT NULL,
  `special_request` text DEFAULT NULL,
  `status` enum('pending','confirmed','cancelled') DEFAULT 'pending',
  `cancel_reason` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `name`, `email`, `phone`, `room_type`, `check_in`, `check_out`, `adults`, `children`, `total_price`, `paid_amount`, `promo_code`, `special_request`, `status`, `cancel_reason`, `payment_method`, `created_at`) VALUES
(1, 1, 'Kakrecha Nensi', 'kakrechanensi@gmail.com', '8899554420', '8', '2026-09-23', '2026-09-26', 2, 0, 6000.00, 6000.00, 'EARLY25', '', 'confirmed', NULL, 'UPI', '2026-09-23 17:08:35'),
(2, 2, 'Shreya', 'sss@gmail.com', '4654765786', '5', '2026-09-24', '2026-09-30', 4, 2, 25200.00, 25200.00, '', '', 'confirmed', NULL, 'UPI', '2026-09-24 15:10:57'),
(3, 3, 'kakrecha rupa', 'rupa@gmail.com', '8347827384', '2', '2026-09-25', '2026-09-26', 2, 0, 1600.00, 1600.00, '', '', 'cancelled', NULL, 'UPI', '2026-09-25 18:48:54'),
(4, 3, 'kakrecha rupa', 'rupa@gmail.com', '8347827384', '2', '2026-09-25', '2026-09-26', 2, 0, 1600.00, 1600.00, '', '', 'confirmed', NULL, 'UPI', '2026-09-25 18:59:29'),
(5, 3, 'kakrecha rupa', 'rupa@gmail.com', '8347827384', '11', '2026-09-25', '2026-09-26', 2, 0, 3700.00, 3700.00, '', '', 'confirmed', NULL, 'UPI', '2026-09-25 19:04:11');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `subject`, `message`, `created_at`) VALUES
(1, 'Kakrecha Nensi', 'kakrechanensi@gmail.com', 'hotel related', 'please give me your many information in pdf', '2026-09-23 14:09:43');

-- --------------------------------------------------------

--
-- Table structure for table `feedbacks`
--

CREATE TABLE `feedbacks` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `rating` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedbacks`
--

INSERT INTO `feedbacks` (`id`, `name`, `email`, `rating`, `message`, `created_at`) VALUES
(1, 'Kakrecha Nensi', 'kakrechanensi@gmail.com', 5, 'good', '2026-09-23 14:07:06'),
(2, 'Kakrecha Nensi', 'kakrechanensi@gmail.com', 5, 'good', '2026-09-23 14:08:13'),
(3, 'Kakrecha Nensi', 'kakrechanensi@gmail.com', 5, 'good', '2026-09-23 14:08:17');

-- --------------------------------------------------------

--
-- Table structure for table `food_menu_items`
--

CREATE TABLE `food_menu_items` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `food_menu_items`
--

INSERT INTO `food_menu_items` (`id`, `name`, `category`, `description`, `price`, `image`, `created_at`) VALUES
(1, 'Royal Gujarati Thali', 'gujarati', 'Authentic Kathiyawadi & Gujarati dishes served with ghee rotis, farsan, Kadhi & sweet.', 450.00, 'img/guj.jpg', '2026-09-25 10:53:18'),
(2, 'Kathiyawadi Sev Tameta', 'gujarati', 'Spicy tomato curry topped with crispy ratlami sev, served with Bajra Rotla.', 220.00, 'img/sav-tametasak.jpg', '2026-09-25 10:53:18'),
(3, 'Special Ringan Bhartu', 'gujarati', 'Smoky roasted eggplant mash cooked with garlic, spring onions and served with butter.', 260.00, 'img/ringal.jpg', '2026-09-25 10:53:18'),
(4, 'Rajwadi Masala Khichdi & Kadhi', 'gujarati', 'Nutritious ghee-infused lentils khichdi served with sweet & sour Gujarati kadhi.', 210.00, 'img/khichdi.jpg', '2026-09-25 10:53:18'),
(5, 'Paneer Butter Masala', 'punjabi', 'Rich cottage cheese cubes cooked in creamy tomato, butter and cashew gravy.', 340.00, 'img/panjabi.jpg', '2026-09-25 10:53:18'),
(6, 'ShreNee Special Dal Makhani', 'punjabi', 'Slow-cooked black lentils simmered overnight with fresh cream, butter and spices.', 280.00, 'img/dal-makhni.jpg', '2026-09-25 10:53:18'),
(7, 'Paneer Tikka Lababdar', 'punjabi', 'Charcoal grilled cottage cheese chunks tossed in rich spicy onion-tomato gravy.', 360.00, 'img/panir-tikka.jpg', '2026-09-25 10:53:18'),
(8, 'Royal Kaju Curry Masala', 'punjabi', 'Roasted cashews cooked in rich, creamy golden gravy topped with shredded cheese.', 380.00, 'img/panir-kaju.png', '2026-09-25 10:53:18'),
(9, 'Butter Garlic Naan Basket', 'punjabi', 'Basket of clay-oven baked Naans topped with roasted garlic and melted Amul butter.', 150.00, 'img/nan.jpg', '2026-09-25 10:53:18'),
(10, 'Hakka Noodles & Manchurian', 'chinese', 'Stir-fried noodles tossed with fresh vegetables and spiced soy Manchurian gravy.', 290.00, 'img/hakka-nudels.jpg', '2026-09-25 10:53:18'),
(11, 'Triple Schezwan Fried Rice', 'chinese', 'Fried rice and noodles mix tossed with crispy dumplings & spicy Schezwan gravy.', 310.00, 'img/rice.jpg', '2026-09-25 10:53:18'),
(12, 'Crispy Chilli Paneer Dry', 'chinese', 'Fried cottage cheese cubes tossed with bell peppers, green chillies & spicy sauces.', 270.00, 'img/panir-dry.jpg', '2026-09-25 10:53:18'),
(13, 'Special Mysore Masala Dosa', 'south', 'Crispy crepe coated with red garlic paste & potato mash, served with sambar & chutney.', 220.00, 'img/dhosa.jpg', '2026-09-25 10:53:18'),
(14, 'Cheese Burst Masala Dosa', 'south', 'Golden roasted crepe loaded with melted Mozzarella cheese, butter and potato mash.', 250.00, 'img/chesee-dhosa.jpg', '2026-09-25 10:53:18'),
(15, 'Medu Vada Platter', 'south', 'Crispy deep-fried lentil donuts served with spicy piping hot sambar & coconut chutney.', 160.00, 'img/menduvala.jpg', '2026-09-25 10:53:18'),
(16, 'Royal Hara Bhara Kabab', 'starters', 'Pan-fried patties made with spinach, green peas, potatoes and aromatic Indian spices.', 210.00, 'img/harabhara-kabab.jpg', '2026-09-25 10:53:18'),
(17, 'Crispy Cheese Corn Balls', 'starters', 'Golden fried crunchy bite-sized snacks stuffed with sweetcorn and melted cheese.', 240.00, 'img/cheese-balls.jpg', '2026-09-25 10:53:18'),
(18, 'Tandoori Paneer Tikka Starter', 'starters', 'Marinated cottage cheese cubes baked in charcoal clay oven served with mint chutney.', 290.00, 'img/paneer-starter.jpg', '2026-09-25 10:53:18'),
(19, 'Royal Kesar Pista Shrikhand', 'dessert', 'Strained sweet yogurt dessert infused with saffron strands and roasted dry fruits.', 180.00, 'img/shrikhand.jpg', '2026-09-25 10:53:18'),
(20, 'Sizzling Gulab Jamun with Ice Cream', 'dessert', 'Warm golden fried dumplings served over cold vanilla bean ice cream scoop.', 190.00, 'img/gulab-jambu.jpg', '2026-09-25 10:53:18'),
(21, 'Royal Kulhad Masala Chai', 'dessert', 'Freshly brewed Indian spiced tea with cardamom, ginger and lemongrass in clay pot.', 80.00, 'img/tea.jpg', '2026-09-25 10:53:18');

-- --------------------------------------------------------

--
-- Table structure for table `food_orders`
--

CREATE TABLE `food_orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cart_items` text NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `deliver_to` varchar(255) NOT NULL,
  `instructions` text DEFAULT NULL,
  `payment_method` varchar(50) NOT NULL,
  `status` varchar(50) DEFAULT 'Confirmed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `previous_total_amount` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `food_orders`
--

INSERT INTO `food_orders` (`id`, `user_id`, `cart_items`, `total_amount`, `deliver_to`, `instructions`, `payment_method`, `status`, `created_at`, `paid_amount`, `previous_total_amount`) VALUES
(1, 1, '[{\"name\":\"Crispy Chilli Paneer Dry\",\"price\":270,\"qty\":1}]', 270.00, 'Room ST-104B (Standard)', '', 'UPI', 'Confirmed', '2026-09-23 11:47:52', 270.00, 270.00),
(4, 1, '[{\"name\":\"Crispy Chilli Paneer Dry\",\"price\":270,\"qty\":1}]', 270.00, 'Room ST-104B (Standard)', '', 'UPI', 'Confirmed', '2026-09-23 13:44:51', 270.00, 270.00),
(5, 3, '[{\"name\":\"Kathiyawadi Sev Tameta\",\"price\":220,\"qty\":1}]', 220.00, 'Room ST-101B (Standard)', '', 'UPI', 'Confirmed', '2026-09-25 13:19:28', 220.00, 220.00);

-- --------------------------------------------------------

--
-- --------------------------------------------------------


--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `room_name` varchar(150) NOT NULL,
  `room_no` varchar(50) NOT NULL,
  `floor` int(11) NOT NULL,
  `guests` int(11) NOT NULL,
  `bed_size` varchar(50) NOT NULL,
  `room_size` varchar(50) NOT NULL,
  `ac_type` varchar(20) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `status` varchar(50) DEFAULT 'Available',
  `image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `amenities` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `category`, `room_name`, `room_no`, `floor`, `guests`, `bed_size`, `room_size`, `ac_type`, `price`, `status`, `image`, `description`, `amenities`) VALUES
(1, 'Standard', 'Standard Single Room', 'ST-101A', 1, 1, 'Single', '220 sq ft', 'AC', 2100.00, 'Available', NULL, 'A beautifully designed room offering a peaceful atmosphere, comfortable interiors, and all the essential amenities for a relaxing stay.', 'Free WiFi, AC, TV, Breakfast'),
(2, 'Standard', 'Standard Single Room', 'ST-101B', 1, 1, 'Single', '220 sq ft', 'Non-AC', 1600.00, 'Available', NULL, 'Enjoy a refined stay in this elegant room featuring modern furnishings, comfortable bedding, and a calm environment for complete relaxation.', 'Free WiFi, Non-AC, TV, Breakfast'),
(3, 'Standard', 'Standard Double Room', 'ST-102A', 1, 2, 'Queen', '250 sq ft', 'AC', 2600.00, 'Available', NULL, 'A stylish accommodation created for guests who appreciate comfort and simplicity, with thoughtfully arranged interiors and modern facilities.', 'Free WiFi, AC, TV, Breakfast'),
(4, 'Standard', 'Standard Double Room', 'ST-102B', 1, 2, 'Queen', '250 sq ft', 'Non-AC', 2000.00, 'Available', NULL, 'Relax in a spacious and welcoming room featuring elegant d?cor, comfortable furniture, and convenient amenities for a pleasant stay.', 'Free WiFi, Non-AC, TV, Breakfast'),
(5, 'Standard', 'Standard Twin Room', 'ST-103A', 1, 2, 'Twin', '250 sq ft', 'AC', 2600.00, 'Booked', NULL, 'Experience a warm and inviting atmosphere with contemporary interiors, a comfortable bed, and carefully selected facilities for your stay.', 'Free WiFi, AC, TV, Breakfast'),
(6, 'Standard', 'Standard Twin Room', 'ST-103B', 1, 2, 'Twin', '250 sq ft', 'Non-AC', 2000.00, 'Available', NULL, 'Designed with comfort in mind, this room provides a peaceful retreat with stylish furnishings, modern amenities, and a relaxing ambiance.', 'Free WiFi, Non-AC, TV, Breakfast'),
(7, 'Standard', 'Standard Double Room', 'ST-104A', 1, 2, 'Queen', '250 sq ft', 'AC', 2600.00, 'Available', NULL, 'A sophisticated room combining elegant design and everyday comfort, perfect for guests looking for a memorable and relaxing hotel experience.', 'Free WiFi, AC, TV, Breakfast'),
(8, 'Standard', 'Standard Double Room', 'ST-104B', 1, 2, 'Queen', '250 sq ft', 'Non-AC', 2000.00, 'Available', NULL, 'Enjoy a comfortable escape in a beautifully furnished room featuring modern conveniences and a serene atmosphere.', 'Free WiFi, Non-AC, TV, Breakfast'),
(9, 'Deluxe', 'Deluxe King Room', 'DL-201A', 2, 2, 'King', '350 sq ft', 'AC', 4000.00, 'Available', NULL, 'An elegant accommodation offering a perfect balance of style, comfort, and functionality for both short and extended stays.', 'Free WiFi, AC, TV, Breakfast'),
(10, 'Deluxe', 'Deluxe King Room', 'DL-201B', 2, 2, 'King', '350 sq ft', 'Non-AC', 3200.00, 'Available', NULL, 'A premium-feel room designed with tasteful interiors, comfortable furnishings, and modern amenities for a relaxing experience.', 'Free WiFi, Non-AC, TV, Breakfast'),
(11, 'Deluxe', 'Deluxe Twin Room', 'DL-202A', 2, 2, 'Twin', '350 sq ft', 'AC', 3700.00, 'Available', NULL, 'Step into a calm and sophisticated space where elegant d?cor, comfortable bedding, and thoughtful amenities create a pleasant stay.', 'Free WiFi, AC, TV, Breakfast'),
(12, 'Deluxe', 'Deluxe Twin Room', 'DL-202B', 2, 2, 'Twin', '350 sq ft', 'Non-AC', 2900.00, 'Available', NULL, 'A spacious and comfortable room designed to provide guests with privacy, relaxation, and a touch of modern luxury.', 'Free WiFi, Non-AC, TV, Breakfast'),
(13, 'Deluxe', 'Deluxe City View Room', 'DL-203A', 2, 2, 'King', '380 sq ft', 'AC', 4400.00, 'Booked', NULL, 'Enjoy an upgraded stay with refined interiors, generous space, premium furnishings, and modern facilities designed for your comfort.', 'Free WiFi, AC, TV, Breakfast'),
(14, 'Deluxe', 'Deluxe City View Room', 'DL-203B', 2, 2, 'King', '380 sq ft', 'Non-AC', 3500.00, 'Available', NULL, 'A beautifully appointed room offering enhanced comfort, elegant styling, and a peaceful environment for a refreshing hotel experience.', 'Free WiFi, Non-AC, TV, Breakfast'),
(15, 'Deluxe', 'Deluxe King Room', 'DL-204A', 2, 2, 'King', '350 sq ft', 'AC', 4000.00, 'Available', NULL, 'Designed for guests who value sophistication, this room combines contemporary elegance with practical amenities and exceptional comfort.', 'Free WiFi, AC, TV, Breakfast'),
(16, 'Super Deluxe', 'Super Deluxe King', 'SD-301A', 3, 2, 'King', '400 sq ft', 'AC', 5200.00, 'Available', NULL, 'Experience an executive-style stay with spacious interiors, premium furnishings, and carefully selected amenities for business and leisure guests.', 'Free WiFi, AC, TV, Breakfast'),
(17, 'Super Deluxe', 'Super Deluxe King', 'SD-301B', 3, 2, 'King', '400 sq ft', 'Non-AC', 50000.00, 'Available', NULL, 'A luxurious accommodation featuring elegant design, comfortable living space, and premium facilities for an unforgettable stay.', 'Free WiFi, Non-AC, TV'),
(18, 'Super Deluxe', 'Super Deluxe Double', 'SD-302A', 3, 3, 'King', '420 sq ft', 'AC', 5500.00, 'Available', NULL, 'Enjoy a relaxing retreat with sophisticated interiors, comfortable furnishings, and modern conveniences in a peaceful setting.', 'Free WiFi, AC, TV, Breakfast'),
(19, 'Super Deluxe', 'Super Deluxe Balcony', 'SD-303A', 3, 3, 'King', '450 sq ft', 'AC', 6000.00, 'Booked', NULL, 'A refined room designed to provide a premium hospitality experience with stylish d?cor, generous comfort, and quality amenities.', 'Free WiFi, AC, TV, Breakfast'),
(20, 'Executive', 'Executive King Room', 'EX-401A', 4, 2, 'King', '420 sq ft', 'AC', 5800.00, 'Available', NULL, 'A welcoming and elegant space offering comfortable accommodation, contemporary design, and everything needed for a relaxing stay.', 'Free WiFi, AC, TV, Breakfast'),
(21, 'Executive', 'Executive Business Room', 'EX-402A', 4, 2, 'King', '400 sq ft', 'AC', 6000.00, 'Available', NULL, 'Relax in a thoughtfully designed room featuring stylish interiors, comfortable bedding, and convenient modern facilities.', 'Free WiFi, AC, TV, Breakfast'),
(22, 'Executive', 'Executive City View', 'EX-403A', 4, 2, 'King', '450 sq ft', 'AC', 6400.00, 'Available', NULL, 'A peaceful and beautifully furnished accommodation created for guests seeking comfort, privacy, and a pleasant stay.', 'Free WiFi, AC, TV, Breakfast'),
(23, 'Presidential', 'Presidential King Suite', 'PR-901A', 9, 4, 'King', '1,000 sq ft', 'AC', 18000.00, 'Available', NULL, 'Experience modern comfort in an elegant room featuring refined d?cor, quality furnishings, and a relaxing atmosphere.', 'Free WiFi, AC, TV, Breakfast'),
(24, 'Presidential', 'Presidential Luxury Suite', 'PR-902A', 9, 4, 'King', '1,200 sq ft', 'AC', 22000.00, 'Available', NULL, 'A sophisticated retreat offering comfortable interiors, modern amenities, and a peaceful environment for a memorable stay.', 'Free WiFi, AC, TV, Breakfast'),
(25, 'Presidential', 'Royal Presidential Suite', 'PR-903A', 9, 6, 'Multiple', '1,500 sq ft', 'AC', 30000.00, 'Available', NULL, 'Our exclusive room combines spacious comfort, elegant design, and premium hospitality to provide guests with a truly special experience.', 'Free WiFi, AC, TV, Breakfast'),
(28, 'Luxury', 'shreNee Special Room', 'PR-902A', 3, 2, 'King', '450sq ft', 'central', 15000.00, 'Available', 'uploads/rooms/room_bcc82a3e38a87bf3.jpg', 'A comfortable room with modern amenities, thoughtful details, and a relaxing atmosphere for your stay.', 'Free WiFi, central, TV, Breakfast'),
(29, 'Standard', 'shree Special Room', 'PR-902B', 3, 2, 'King', '450sq ft', 'AC', 5000.00, 'Available', 'uploads/rooms/room_34c175b414081e58.png', 'A comfortable room with modern amenities, thoughtful details, and a relaxing atmosphere for your stay.', 'Free WiFi, AC, TV, Breakfast');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `account_status` enum('active','inactive','banned') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `profile_pic`, `phone`, `password`, `created_at`) VALUES
(1, 'Kakrecha Nensi', 'kakrechanensi@gmail.com', 'uploads/profile_1_1790173619.png', '8899554420', '$2y$10$C9lt0wixJN3xS8cpe8R1zuNLblzh0AbMT8DFblSmtDmlxf/th61xi', '2026-09-23 11:35:27'),
(2, 'Shreya', 'sss@gmail.com', NULL, '4654765786', '$2y$10$8lbfb9YYnsnVtzacA.O0R.4Hh8NZkEGthoF1cBwfG/W6Rd1em3gnu', '2026-09-24 09:39:29'),
(3, 'kakrecha rupa', 'rupa@gmail.com', NULL, '8347827384', '$2y$10$u8iuSwkvN9pluzu.kxc5k.hq9OftgpmPRD.zSstWqaZV1vRzDq5gm', '2026-09-25 13:17:11'),
(4, 'parth', 'parth@gamil.com', NULL, '6326463289', '$2y$10$7DerqKtOc8XxhU4zTiADw.e4Ve8uFDq4TIyAxkSmLMCjMBkSeuIC6', '2026-09-29 10:29:51');

--
-- Indexes for dumped tables
--

--
-- Admin indexes are defined in the CREATE TABLE statement above.

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user_id` (`user_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `food_menu_items`
--
ALTER TABLE `food_menu_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `food_orders`
--
ALTER TABLE `food_orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `offers`
--
ALTER TABLE `offers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `feedbacks`
--
ALTER TABLE `feedbacks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `food_menu_items`
--
ALTER TABLE `food_menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `food_orders`
--
ALTER TABLE `food_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `offers`
--
ALTER TABLE `offers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
