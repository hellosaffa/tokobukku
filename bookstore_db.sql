-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 06 Apr 2026 pada 20.44
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bookstore_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `author` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `books`
--

INSERT INTO `books` (`id`, `category_id`, `title`, `author`, `price`, `stock`, `description`, `cover_image`, `created_at`, `image`) VALUES
(1, 1, 'The Great Gatsby', 'F. Scott Fitzgerald', 150000.00, 7, 'A classic novel of the Jazz Age.', NULL, '2026-04-06 05:26:11', NULL),
(2, 1, 'To Kill a Mockingbird', 'Harper Lee', 175000.00, 9, 'A powerful story of racial injustice.', NULL, '2026-04-06 05:26:11', NULL),
(3, 1, '1984', 'George Orwell', 165000.00, 5, 'A dystopian social science fiction novel.', NULL, '2026-04-06 05:26:11', NULL),
(4, 5, 'Clean Code', 'Robert C. Martin', 250000.00, 14, 'A handbook of agile software craftsmanship.', NULL, '2026-04-06 05:26:11', NULL),
(5, 5, 'The Pragmatic Programmer', 'David Thomas', 280000.00, 6, 'Your journey to mastery.', NULL, '2026-04-06 05:26:11', NULL),
(6, 2, 'Sapiens', 'Yuval Noah Harari', 200000.00, 4, 'A brief history of humankind.', NULL, '2026-04-06 05:26:11', NULL),
(7, 1, 'Matahari', 'Tere Liye', 56000.00, 10, 'Petualangan ini dimulai ketika Ali menciptakan pesawat kapsul perak yang canggih. Berbekal alat tersebut, Raib, Seli, dan Ali terbang menuju klan Matahari, tempat yang belum pernah mereka kunjungi sebelumnya. Di sana, mereka tidak hanya sekadar bertualang, tetapi juga terlibat dalam kompetisi berbahaya dan berhadapan dengan penguasa lokal.', NULL, '2026-04-06 17:56:36', '1775500614_69d3fd46170ef.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `book_id`, `quantity`, `created_at`, `updated_at`) VALUES
(34, 6, 1, 1, '2026-04-06 16:41:27', '2026-04-06 16:41:27');

-- --------------------------------------------------------

--
-- Struktur dari tabel `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Fiksi', 'Buku cerita fiksi dan novel', '2026-04-06 05:26:11'),
(2, 'Non-Fiksi', 'Buku pengetahuan dan informasi', '2026-04-06 05:26:11'),
(3, 'Pendidikan', 'Buku pelajaran dan akademik', '2026-04-06 05:26:11'),
(4, 'Anak-anak', 'Buku untuk anak-anak', '2026-04-06 05:26:11'),
(5, 'Teknologi', 'Buku tentang teknologi dan programming', '2026-04-06 05:26:11');

-- --------------------------------------------------------

--
-- Struktur dari tabel `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('unread','read','replied') DEFAULT 'unread',
  `admin_reply` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_read` tinyint(4) DEFAULT 0,
  `replied_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_number` varchar(50) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT 'cash_on_delivery',
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `delivery_address` text DEFAULT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `last_status_update` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_verified_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_number`, `order_date`, `total_amount`, `payment_method`, `payment_status`, `delivery_address`, `status`, `notes`, `last_status_update`, `payment_proof`, `payment_verified_at`) VALUES
(2, 6, 'ORD-20260406-69D34AADC7146', '2026-04-06 05:54:53', 340000.00, 'cash_on_delivery', 'pending', 'jl. p no 40', 'delivered', 'taro di kotak paket', '2026-04-06 16:03:01', NULL, NULL),
(3, 6, 'ORD-20260406-69D35EC68FB9C', '2026-04-06 07:20:38', 1020000.00, 'cash_on_delivery', 'pending', 'jl. p no 40', 'delivered', '', '2026-04-06 16:03:01', NULL, NULL),
(4, 6, 'ORD-20260406-69D360F9568EB', '2026-04-06 07:30:01', 175000.00, 'cash_on_delivery', 'pending', 'jl. p no 40\r\n', 'delivered', '', '2026-04-06 16:03:01', NULL, NULL),
(5, 6, 'ORD-20260406-69D3D292EB7F2', '2026-04-06 15:34:42', 455000.00, 'cash_on_delivery', 'pending', 'jl. p no 40\r\n', 'delivered', '', '2026-04-06 16:03:01', NULL, NULL),
(6, 6, 'ORD-20260406-69D3D3090A64F', '2026-04-06 15:36:41', 340000.00, 'cash_on_delivery', 'pending', 'jl. p no 40\r\n', 'delivered', '', '2026-04-06 16:03:01', NULL, NULL),
(7, 6, 'ORD-20260406-69D3D34C6B4BA', '2026-04-06 15:37:48', 340000.00, 'cash_on_delivery', 'paid', 'jl. p no 40\r\n', 'delivered', '', '2026-04-06 16:03:01', NULL, NULL),
(8, 6, 'ORD-20260406-69D3DA59D715D', '2026-04-06 16:07:53', 415000.00, 'cash_on_delivery', 'paid', 'jl. p no 40\r\n', 'delivered', '', '2026-04-06 16:07:53', NULL, NULL),
(9, 6, 'ORD-20260406-69D3DAFA4BDF3', '2026-04-06 16:10:34', 150000.00, 'bank_transfer', 'pending', 'jl. p no 40\r\n', 'delivered', '', '2026-04-06 16:10:34', NULL, NULL),
(10, 6, 'ORD-20260406-69D3DEDA4E82B', '2026-04-06 16:27:06', 150000.00, 'qris', 'paid', 'jl. p no 40\r\n', 'delivered', '', '2026-04-06 16:27:06', '1775493396_ORD-20260406-69D3DEDA4E82B.jpg', '2026-04-06 16:36:36'),
(11, 6, 'ORD-20260406-69D3E1F394CA8', '2026-04-06 16:40:19', 175000.00, 'qris', 'paid', 'jl. p no 40\r\n', 'delivered', '', '2026-04-06 16:40:19', '1775493628_ORD-20260406-69D3E1F394CA8.jpeg', '2026-04-06 16:40:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `book_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `book_id`, `quantity`, `price`) VALUES
(3, 2, 2, 1, 175000.00),
(4, 2, 3, 1, 165000.00),
(5, 3, 2, 3, 175000.00),
(6, 3, 3, 3, 165000.00),
(7, 4, 2, 1, 175000.00),
(8, 5, 2, 1, 175000.00),
(9, 5, 5, 1, 280000.00),
(10, 6, 2, 1, 175000.00),
(11, 6, 3, 1, 165000.00),
(12, 7, 2, 1, 175000.00),
(13, 7, 3, 1, 165000.00),
(14, 8, 3, 1, 165000.00),
(15, 8, 4, 1, 250000.00),
(16, 9, 1, 1, 150000.00),
(17, 10, 1, 1, 150000.00),
(18, 11, 2, 1, 175000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('admin','customer') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `fullname` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `phone`, `address`, `role`, `created_at`, `fullname`) VALUES
(3, 'admin', 'admin@bookstore.com', '0192023a7bbd73250516f069df18b500', NULL, NULL, 'admin', '2026-04-06 05:33:54', NULL),
(6, 'noyi', 'noyi@gmail.com', '827ccb0eea8a706c4c34a16891f84e7b', '909384848', 'jl. p no 40\r\n', 'customer', '2026-04-06 05:53:35', 'noyi');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indeks untuk tabel `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart` (`user_id`,`book_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indeks untuk tabel `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT untuk tabel `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
