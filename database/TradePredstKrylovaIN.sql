-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https:
--
-- Учебный дамп для локального запуска проекта
-- Версия сервера: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


;
;
;
;

--
-- База данных: `TradePredstKrylovaIN`
--

-- --------------------------------------------------------

--
-- Структура таблицы `clients`
--

CREATE TABLE `clients` (
  `id` int NOT NULL,
  `id_user` int NOT NULL,
  `fio_predst` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `client_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `bank_number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `inn` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `dolg` decimal(10,2) DEFAULT '0.00',
  `status` enum('Активный','Архив') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `clients`
--

INSERT INTO `clients` (`id`, `id_user`, `fio_predst`, `client_name`, `phone`, `address`, `bank_number`, `inn`, `dolg`, `status`) VALUES
(1, 1, 'Demo Representative 1', 'Demo Client 1', '+79990010001', 'г. Тестовый, ул. Учебная, 1', '00000000000000000001', '1000000001', '9300.00', 'Активный'),
(2, 5, 'Demo Representative 2', 'Demo Client 2', '+79990010002', 'г. Тестовый, ул. Учебная, 2', '00000000000000000002', '1000000002', '3300.00', 'Активный'),
(3, 3, 'Demo Representative 3', 'Demo Client 3', '+79990010003', 'г. Тестовый, ул. Учебная, 3', '00000000000000000003', '1000000003', '1900.00', 'Активный'),
(4, 2, 'Demo Representative 4', 'Demo Client 4', '+79990010004', 'г. Тестовый, ул. Учебная, 4', '00000000000000000004', '1000000004', '0.00', 'Активный'),
(5, 1, 'Demo Representative 5', 'Demo Client 5', '+79990010005', 'г. Тестовый, ул. Учебная, 5', '00000000000000000005', '1000000005', '3550.00', 'Активный'),
(6, 3, 'Demo Representative 6', 'Demo Client 6', '+79990010006', 'г. Тестовый, ул. Учебная, 6', '00000000000000000006', '1000000006', '19000.00', 'Активный'),
(7, 5, 'Demo Representative 7', 'Demo Client 7', '+79990010007', 'г. Тестовый, ул. Учебная, 7', '00000000000000000007', '1000000007', '16650.00', 'Активный'),
(8, 8, 'Demo Representative 8', 'Demo Client 8', '+79990010008', 'г. Тестовый, ул. Учебная, 8', '00000000000000000008', '1000000008', '680.00', 'Активный'),
(9, 9, 'Demo Representative 9', 'Demo Client 9', '+79990010009', 'г. Тестовый, ул. Учебная, 9', '00000000000000000009', '1000000009', '0.00', 'Активный'),
(15, 12, 'Demo Representative 15', 'Demo Client 15', '+79990010015', 'г. Тестовый, ул. Учебная, 15', '00000000000000000015', '1000000015', '850.00', 'Активный'),
(16, 12, 'Demo Representative 16', 'Demo Client 16', '+79990010016', 'г. Тестовый, ул. Учебная, 16', '00000000000000000016', '1000000016', '7960.00', 'Активный'),
(17, 13, 'Demo Representative 17', 'Demo Client 17', '+79990010017', 'г. Тестовый, ул. Учебная, 17', '00000000000000000017', '1000000017', '-1440.00', 'Активный'),
(18, 13, 'Demo Representative 18', 'Demo Client 18', '+79990010018', 'г. Тестовый, ул. Учебная, 18', '00000000000000000018', '1000000018', '-3580.00', 'Активный'),
(19, 14, 'Demo Representative 19', 'Demo Client 19', '+79990010019', 'г. Тестовый, ул. Учебная, 19', '00000000000000000019', '1000000019', '7980.00', 'Активный'),
(20, 1, 'Demo Representative 20', 'Demo Client 20', '+79990010020', 'г. Тестовый, ул. Учебная, 20', '00000000000000000020', '1000000020', '12320.00', 'Активный');

-- --------------------------------------------------------

--
-- Структура таблицы `deliveries`
--

CREATE TABLE `deliveries` (
  `id` int NOT NULL,
  `id_supplier` int NOT NULL,
  `delivery_date` date NOT NULL,
  `total_sum` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `deliveries`
--

INSERT INTO `deliveries` (`id`, `id_supplier`, `delivery_date`, `total_sum`) VALUES
(1, 2, '2026-05-09', '25575.00'),
(2, 4, '2026-05-25', '34000.00'),
(3, 5, '2026-05-26', '70000.00'),
(4, 6, '2026-05-28', '34365.00'),
(10, 8, '2026-05-28', '50000.00'),
(11, 9, '2026-05-30', '44300.00'),
(12, 4, '2026-05-25', '17900.00'),
(13, 4, '2026-06-04', '7450.00'),
(14, 1, '2026-06-06', '27200.00'),
(15, 7, '2026-06-08', '18000.00'),
(16, 9, '2026-06-10', '22250.00'),
(17, 5, '2026-06-12', '50000.00');

-- --------------------------------------------------------

--
-- Структура таблицы `delivery_items`
--

CREATE TABLE `delivery_items` (
  `id` int NOT NULL,
  `id_delivery` int DEFAULT NULL,
  `id_product` int DEFAULT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `delivery_items`
--

INSERT INTO `delivery_items` (`id`, `id_delivery`, `id_product`, `quantity`, `price`) VALUES
(3, 1, 4, 54, '250.00'),
(4, 1, 1, 50, '140.00'),
(5, 2, 7, 18, '1000.00'),
(6, 3, 10, 20, '1200.00'),
(7, 3, 11, 20, '1500.00'),
(8, 4, 8, 30, '350.00'),
(9, 4, 12, 101, '115.00'),
(20, 10, 20, 25, '580.00'),
(21, 10, 21, 25, '620.00'),
(25, 12, 7, 18, '600.00'),
(26, 13, 33, 1, '700.00'),
(27, 1, 12, 30, '90.00'),
(28, 1, 45, 25, '95.00'),
(29, 2, 14, 25, '250.00'),
(30, 2, 36, 15, '650.00'),
(31, 3, 30, 12, '700.00'),
(32, 3, 31, 10, '760.00'),
(33, 4, 9, 20, '300.00'),
(34, 4, 22, 25, '250.00'),
(35, 10, 36, 20, '650.00'),
(36, 10, 40, 20, '350.00'),
(37, 11, 14, 20, '250.00'),
(38, 11, 20, 20, '750.00'),
(39, 11, 33, 20, '700.00'),
(40, 11, 36, 15, '600.00'),
(41, 11, 45, 13, '100.00'),
(42, 12, 13, 10, '350.00'),
(43, 12, 15, 8, '450.00'),
(44, 13, 20, 5, '750.00'),
(45, 13, 36, 5, '600.00'),
(46, 14, 13, 20, '350.00'),
(47, 14, 14, 25, '250.00'),
(48, 14, 15, 15, '450.00'),
(49, 14, 36, 12, '600.00'),
(50, 15, 16, 30, '300.00'),
(51, 15, 17, 30, '300.00'),
(52, 16, 45, 40, '100.00'),
(53, 16, 46, 40, '105.00'),
(54, 16, 47, 40, '90.00'),
(55, 16, 52, 30, '140.00'),
(56, 16, 53, 25, '250.00'),
(57, 17, 7, 20, '600.00'),
(58, 17, 20, 20, '750.00'),
(59, 17, 33, 20, '700.00'),
(60, 17, 36, 15, '600.00');

-- --------------------------------------------------------

--
-- Структура таблицы `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `id_client` int DEFAULT NULL,
  `order_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `total_sum` decimal(10,2) NOT NULL,
  `status` enum('Ожидает подтверждения','Подтверждён','В работе','Выполнен','Отменен','Отклонен') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'Ожидает подтверждения',
  `comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `orders`
--

INSERT INTO `orders` (`id`, `id_user`, `id_client`, `order_date`, `total_sum`, `status`, `comment`) VALUES
(2, 1, 4, '2026-05-17 20:06:03', '8500.00', 'Отменен', NULL),
(3, 1, 4, '2026-05-17 20:12:00', '11150.00', 'Выполнен', NULL),
(4, 1, 4, '2026-05-21 19:28:32', '2800.00', 'Отменен', NULL),
(5, 1, 1, '2026-05-22 16:03:08', '4500.00', 'Подтверждён', NULL),
(9, 1, 2, '2026-05-22 18:35:49', '18450.00', 'Подтверждён', NULL),
(10, 1, 3, '2026-05-22 18:38:07', '4300.00', 'Отменен', NULL),
(11, 1, 3, '2026-05-22 21:53:52', '2000.00', 'Ожидает подтверждения', NULL),
(12, 3, 1, '2026-05-22 22:08:28', '4800.00', 'Ожидает подтверждения', NULL),
(13, 5, 2, '2026-05-25 04:31:14', '1600.00', 'В работе', NULL),
(14, 1, 5, '2026-05-26 10:00:00', '3500.00', 'Выполнен', 'Доставка в утреннее время'),
(15, 1, 5, '2026-05-27 11:30:00', '1150.00', 'Ожидает подтверждения', NULL),
(16, 3, 6, '2026-05-27 14:15:00', '12000.00', 'Подтверждён', 'Срочный заказ'),
(17, 5, 7, '2026-05-28 09:00:00', '15000.00', 'В работе', NULL),
(18, 8, 8, '2026-05-28 16:45:00', '575.00', 'Выполнен', NULL),
(19, 9, 9, '2026-05-29 12:00:00', '4500.00', 'Отменен', 'Клиент передумал'),
(20, 1, 5, '2026-05-29 15:30:00', '2400.00', 'Ожидает подтверждения', NULL),
(21, 3, 6, '2026-05-30 10:20:00', '7000.00', 'Подтверждён', NULL),
(22, 5, 7, '2026-05-30 11:00:00', '1650.00', 'В работе', 'Нужны документы на поставку'),
(40, 12, 15, '2026-05-28 11:20:00', '5800.00', 'Выполнен', 'Оплата при получении товара'),
(41, 12, 15, '2026-05-29 14:00:00', '3100.00', 'В работе', 'Довезти закрывающие документы'),
(42, 12, 16, '2026-05-29 16:30:00', '7960.00', 'Подтверждён', 'Нужна утренняя доставка'),
(43, 13, 17, '2026-05-29 10:15:00', '6000.00', 'Выполнен', NULL),
(44, 13, 17, '2026-05-30 09:00:00', '0.00', 'Ожидает подтверждения', 'Просьба согласовать скидку'),
(45, 13, 18, '2026-05-30 11:40:00', '3060.00', 'Подтверждён', NULL),
(46, 14, 19, '2026-05-30 13:00:00', '4640.00', 'В работе', 'Срочно на вечерний развоз'),
(47, 14, 19, '2026-05-30 15:20:00', '0.00', 'Отменен', 'Ошибочный дубликат заказа'),
(48, 1, 20, '2026-05-30 15:50:00', '12320.00', 'Ожидает подтверждения', NULL),
(49, 1, 2, '2026-06-04 06:09:31', '3700.00', 'В работе', NULL),
(50, 1, 19, '2026-06-04 06:12:09', '4450.00', 'В работе', NULL),
(51, 1, 7, '2026-06-04 09:52:27', '7000.00', 'Ожидает подтверждения', NULL),
(52, 1, 19, '2026-06-04 09:58:30', '890.00', 'Ожидает подтверждения', NULL),
(53, 1, 9, '2026-06-18 00:54:05', '750.00', 'Ожидает подтверждения', NULL),
(54, 1, 9, '2026-06-18 00:56:36', '450.00', 'Ожидает подтверждения', NULL),
(55, 8, 8, '2026-06-18 01:12:34', '3100.00', 'Ожидает подтверждения', NULL),
(56, 8, 8, '2026-06-18 01:13:16', '890.00', 'Ожидает подтверждения', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `order_items`
--

CREATE TABLE `order_items` (
  `id` int NOT NULL,
  `id_order` int DEFAULT NULL,
  `id_product` int DEFAULT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `order_items`
--

INSERT INTO `order_items` (`id`, `id_order`, `id_product`, `quantity`, `price`) VALUES
(1, 2, 1, 10, '450.00'),
(2, 2, 4, 10, '400.00'),
(31, 4, 4, 7, '400.00'),
(32, 3, 1, 7, '450.00'),
(33, 3, 4, 20, '400.00'),
(35, 5, 1, 10, '450.00'),
(54, 9, 1, 25, '450.00'),
(55, 9, 4, 18, '400.00'),
(56, 10, 1, 6, '450.00'),
(57, 10, 4, 4, '400.00'),
(58, 11, 4, 5, '400.00'),
(69, 12, 4, 12, '400.00'),
(71, 13, 4, 4, '400.00'),
(72, 14, 8, 10, '350.00'),
(73, 15, 12, 10, '115.00'),
(74, 16, 10, 10, '1200.00'),
(75, 17, 11, 10, '1500.00'),
(76, 18, 12, 5, '115.00'),
(77, 19, 13, 10, '450.00'),
(78, 20, 4, 6, '400.00'),
(79, 21, 15, 4, '950.00'),
(80, 21, 6, 10, '320.00'),
(81, 22, 14, 2, '520.00'),
(82, 22, 3, 5, '122.00'),
(100, 40, 20, 10, '580.00'),
(102, 41, 21, 5, '620.00'),
(104, 42, 20, 10, '580.00'),
(105, 42, 22, 18, '120.00'),
(106, 43, 20, 5, '580.00'),
(107, 43, 21, 5, '620.00'),
(112, 45, 21, 3, '620.00'),
(113, 45, 23, 5, '240.00'),
(114, 46, 20, 8, '580.00'),
(118, 48, 21, 10, '620.00'),
(119, 48, 22, 20, '120.00'),
(120, 48, 24, 12, '310.00'),
(125, 50, 33, 5, '890.00'),
(126, 49, 45, 10, '125.00'),
(127, 49, 46, 10, '130.00'),
(128, 49, 47, 10, '115.00'),
(129, 51, 13, 10, '450.00'),
(130, 51, 45, 20, '125.00'),
(131, 52, 33, 1, '890.00'),
(133, 53, 45, 6, '125.00'),
(134, 54, 13, 1, '450.00'),
(136, 56, 33, 1, '890.00'),
(140, 55, 53, 10, '310.00');

-- --------------------------------------------------------

--
-- Структура таблицы `payments`
--

CREATE TABLE `payments` (
  `id` int NOT NULL,
  `id_order` int DEFAULT NULL,
  `payment_type` enum('Наличные','Перевод') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sum` decimal(10,2) NOT NULL,
  `payment_date` date DEFAULT (curdate())
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `payments`
--

INSERT INTO `payments` (`id`, `id_order`, `payment_type`, `sum`, `payment_date`) VALUES
(2, 3, 'Наличные', '11150.00', '2026-05-22'),
(3, 10, 'Наличные', '100.00', '2026-05-22'),
(5, 13, 'Наличные', '1000.00', '2026-05-25'),
(6, 9, 'Наличные', '18450.00', '2026-05-25'),
(7, 14, 'Наличные', '3500.00', '2026-05-26'),
(8, 18, 'Перевод', '575.00', '2026-05-28'),
(9, 17, 'Перевод', '5000.00', '2026-05-29'),
(15, 40, 'Перевод', '8050.00', '2026-05-28'),
(16, 43, 'Наличные', '7440.00', '2026-05-29'),
(17, 45, 'Перевод', '6640.00', '2026-05-30'),
(18, 50, 'Наличные', '1000.00', '2026-06-04'),
(19, 49, 'Наличные', '1000.00', '2026-06-04'),
(20, 51, 'Наличные', '2000.00', '2026-06-04'),
(21, 52, 'Наличные', '1000.00', '2026-06-15'),
(22, 53, 'Наличные', '1000.00', '2026-06-18'),
(23, 53, 'Наличные', '-250.00', '2026-06-18'),
(24, 54, 'Наличные', '250.00', '2026-06-18'),
(25, 54, 'Наличные', '1000.00', '2026-06-18'),
(26, 55, 'Наличные', '3000.00', '2026-06-18'),
(27, 55, 'Наличные', '-520.00', '2026-06-18'),
(28, 56, 'Наличные', '520.00', '2026-06-18'),
(29, 55, 'Наличные', '620.00', '2026-06-18'),
(30, 55, 'Наличные', '-310.00', '2026-06-18');

-- --------------------------------------------------------

--
-- Структура таблицы `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `id_type` int DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `brand` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `weight` int DEFAULT NULL,
  `packaging` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `hranitsya` int NOT NULL DEFAULT '0',
  `status` enum('Продажа','Архив') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'Продажа',
  `photo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `characteristics` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `products`
--

INSERT INTO `products` (`id`, `id_type`, `name`, `brand`, `price`, `weight`, `packaging`, `hranitsya`, `status`, `photo`, `characteristics`) VALUES
(1, 3, 'Efendi Kurukahveci', 'Mehmet', '200.00', 100, 'Мягкая', 25, 'Продажа', 'classes/images/mehmet100.jpg', '{\"Сорт\": \"100% Арабика\", \"Помол\": \"Мелкий\", \"Регион\": \"Турция\", \"Обжарка\": \"Средняя\"}'),
(3, 1, 'Earl Grey 25п.', 'Tarlton', '122.00', 50, 'Картон', 0, 'Архив', 'classes/images/bushidoRedKatana227g.jpg', '{\"Вкус\": \"Бергамот\", \"Тип чая\": \"Черный\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"25\"}'),
(4, 1, 'Earl Grey 100п.', 'Tarlton', '400.00', 200, 'Картон', 15, 'Продажа', 'classes/images/zenzur25cherry.png', '{\"Вкус\": \"Бергамот\", \"Тип чая\": \"Черный\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"100\"}'),
(5, 1, 'Black 25п.', 'Sun Delmar', '70.00', 50, 'Картон', 0, 'Архив', 'classes/images/shipchern.png', '{\"Вкус\": \"Чистый черный\", \"Тип чая\": \"Черный\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"25\"}'),
(6, 1, 'Golden Ceylon 100п.', 'Tarlton', '320.00', 200, 'Картон', 0, 'Архив', 'classes/images/jacobsVelourSpenkoy95(1).jpg', '{\"Вкус\": \"Чисто черный\", \"Тип чая\": \"Черный\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"100\"}'),
(7, 2, 'Gold', 'Movenpick', '800.00', 200, 'Стекло', 56, 'Продажа', 'classes/images/m0ven.jpg', '{\"Обжарка\": \"Средняя\", \"Крепкость\": \"Средняя\"}'),
(8, 4, 'Flying Dragon', 'Greenfield', '320.00', 200, 'Картон', 45, 'Продажа', 'classes/images/Greenfield_FLYING_DRAGON_200G_left.jpg', '{\"Вкус\": \"Классический зеленый\", \"Лист\": \"Средний лист\", \"Тип чая\": \"Зеленый\"}'),
(9, 4, 'Golden Ceylon', 'Greenfield', '380.00', 200, 'Картон', 50, 'Продажа', 'classes/images/greenfield-black-tea-leaf-golden-ceylon-200g_4.jpg', '{\"Вкус\": \"Черный\", \"Лист\": \"Средний лист\", \"Сорт\": \"Высший\", \"Тип чая\": \"Черный\"}'),
(10, 5, 'Crema e Aroma', 'Lavazza', '1200.00', 1000, 'Мягкая', 25, 'Продажа', NULL, '{\"Сорт\": \"Арабика/Робуста\", \"Регион\": \"Бразилия\", \"Обжарка\": \"Средняя\", \"Интенсивность\": \"7\"}'),
(11, 5, 'Qualita Oro', 'Lavazza', '1500.00', 1000, 'Мягкая', 15, 'Архив', NULL, '{\"Сорт\": \"100% Арабика\", \"Регион\": \"Центральная Америка\", \"Обжарка\": \"Средняя\", \"Интенсивность\": \"5\"}'),
(12, 1, 'Spring Melody 25п.', 'Greenfield', '115.00', 50, 'Картон', 180, 'Продажа', 'classes/images/Greenfield_25_pack_Spring_Melody.jpg', '{\"Вкус\": \"Чабрец и мята\", \"Тип чая\": \"Черный\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"25\"}'),
(13, 3, 'Red Katana Молотый', 'Bushido', '450.00', 227, 'Мягкая', 84, 'Продажа', 'classes/images/red227.jpg', '{\"Сорт\": \"100% Арабика\", \"Помол\": \"Мелкий\", \"Регион\": \"Америка\", \"Обжарка\": \"Светлая\"}'),
(14, 2, 'Monarch Original растворимый', 'Jacobs', '320.00', 95, 'Стекло', 110, 'Продажа', 'classes/images/mon95.jpg', '{\"Обжарка\": \"Средняя\", \"Крепкость\": \"Средняя\"}'),
(15, 3, 'Efendi Kurukahveci', 'Mehmet', '575.00', 250, 'Картон', 58, 'Продажа', 'classes/images/metmet250.jpg', '{\"Сорт\": \"100% Арабика\", \"Помол\": \"Мелкий\", \"Регион\": \"Турция\", \"Обжарка\": \"Темная\"}'),
(16, 6, 'Сироп Карамель', 'Barline', '410.00', 1000, 'Стекло', 50, 'Продажа', 'classes/images/barcaram.png', '{\"Вкус\": \"Карамель\", \"Объем\": \"1л\", \"Производитель\": \"Россия\"}'),
(17, 6, 'Сироп Ваниль', 'Barline', '410.00', 1000, 'Стекло', 48, 'Продажа', 'classes/images/barvanil.png', '{\"Вкус\": \"Ваниль\", \"Объем\": \"1л\", \"Производитель\": \"Россия\"}'),
(20, 2, 'Monarch Original растворимый', 'Jacobs', '980.00', 500, 'Мягкая', 85, 'Продажа', 'classes/images/monarch500.jpg', '{\"Обжарка\": \"Средняя\", \"Крепкость\": \"Средняя\"}'),
(21, 5, 'Gold сублимированный', 'Чёрная Карта', '620.00', 190, 'Стекло', 25, 'Архив', NULL, '{\"Сорт\": \"Смесь арабики\", \"Регион\": \"Южная Америка\", \"Обжарка\": \"Средняя\", \"Интенсивность\": \"6\"}'),
(22, 4, 'Earl Grey Fantasy', 'Greenfield', '320.00', 200, 'Картон', 225, 'Продажа', 'classes/images/Greenfield_EARL_GREY_FANTASY_200G_left.jpg', '{\"Вкус\": \"Бергамот\", \"Лист\": \"Средний лист\", \"Сорт\": \"Высший\", \"Тип чая\": \"Черный\"}'),
(23, 5, 'Ассам черный крупнолистовой', 'Master Team', '240.00', 100, 'Картон', 180, 'Архив', NULL, '{\"Вкус\": \"Насыщенный терпкий\", \"Сорт\": \"Высший\", \"Тип чая\": \"Черный\"}'),
(24, 4, 'Элитный Цейлонский OPA', 'Abbass', '315.00', 100, 'Картон', 85, 'Продажа', 'classes/images/abass.jpg', '{\"Вкус\": \"Чистый черный\", \"Лист\": \"Крупный лист\", \"Тип чая\": \"Черный\"}'),
(28, 5, 'Экстра Саусеп зеленый', 'Sundari', '280.00', 100, 'Мягкая упаковка', 40, 'Архив', NULL, '{\"Вкус\": \"Саусеп экзотик\", \"Сорт\": \"Высший\", \"Тип чая\": \"Зеленый байховый\"}'),
(30, 1, 'Espresso Bar в зернах', 'Jardin', '890.00', 1000, 'Пакет с клапаном', 132, 'Архив', NULL, '{\"Сорт\": \"Арабика/Робуста\", \"Обжарка\": \"Темная\"}'),
(31, 1, 'Qualita Oro в зернах', 'Lavazza', '950.00', 1000, 'Пакет с клапаном', 130, 'Архив', NULL, '{\"Сорт\": \"100% Арабика\", \"Обжарка\": \"Средняя\"}'),
(32, 1, 'Crema e Aroma в зернах', 'Lavazza', '920.00', 1000, 'Пакет с клапаном', 120, 'Архив', NULL, '{\"Сорт\": \"Арабика/Робуста\", \"Обжарка\": \"Средняя\"}'),
(33, 5, 'Espresso Di Milano в зернах', 'Jacobs', '890.00', 500, 'Мягкая', 154, 'Продажа', 'classes/images/ESPRESSO_DI_MILANO_BEAN_500_FRONT.jpg', '{\"Сорт\": \"Арабика с добавлением робуста\", \"Регион\": \"Америка\", \"Обжарка\": \"Темная\", \"Интенсивность\": \"Очень крепкий\"}'),
(34, 1, 'В зернах Насыщенный', 'Чёрная Карта', '680.00', 1000, 'Пакет с клапаном', 120, 'Архив', NULL, '{\"Сорт\": \"Смесь сортов\", \"Обжарка\": \"Темная\"}'),
(35, 2, 'Café Espresso молотый', 'Lavazza', '420.00', 250, 'Вакуумный пакет', 90, 'Архив', NULL, '{\"Сорт\": \"100% Арабика\", \"Обжарка\": \"Темная\"}'),
(36, 2, 'Monarch Gold растворимый', 'Jacobs', '810.00', 190, 'Стекло', 172, 'Продажа', 'classes/images/gold190.jpg', '{\"Обжарка\": \"Темная\", \"Крепкость\": \"Крепкий\"}'),
(37, 2, 'Continental молотый', 'Jardin', '290.00', 250, 'Вакуумный пакет', 90, 'Архив', NULL, '{\"Сорт\": \"Арабика\", \"Обжарка\": \"Средняя\"}'),
(38, 2, 'Молотый Экстра', 'Чёрная Карта', '230.00', 250, 'Вакуумный пакет', 90, 'Архив', NULL, '{\"Сорт\": \"Робуста/Арабика\", \"Обжарка\": \"Средняя\"}'),
(39, 2, 'Decaf молотый без кофеина', 'Lavazza', '490.00', 250, 'Жестяная банка', 180, 'Архив', NULL, '{\"Сорт\": \"Арабика\", \"Декофеинизация\": \"Водная\"}'),
(40, 2, 'Monarch растворимый', 'Jacobs', '450.00', 190, 'Стекло', 200, 'Продажа', 'classes/images/mon190.jpg', '{\"Обжарка\": \"Средняя\", \"Крепкость\": \"Средняя\"}'),
(41, 3, 'Platinium растворимый', 'Jardin', '360.00', 95, 'Стекло', 180, 'Архив', NULL, '{\"Тип\": \"Сублимированный\", \"Интенсивность\": \"4\"}'),
(42, 2, 'Monarch растворимый', 'Jacobs', '380.00', 800, 'Мягкая', 180, 'Продажа', 'classes/images/mon800.jpg', '{\"Обжарка\": \"Средняя\", \"Крепкость\": \"Средняя\"}'),
(43, 2, 'Monarch Gold растворимый', 'Jacobs', '390.00', 500, 'Мягкая', 180, 'Продажа', 'classes/images/gold500.jpg', '{\"Обжарка\": \"Светлая\", \"Крепкость\": \"Мягкий\"}'),
(44, 3, 'Gold сублимированный', 'Чёрная Карта', '290.00', 95, 'Стекло', 180, 'Архив', NULL, '{\"Тип\": \"Сублимированный\", \"Обжарка\": \"Средняя\"}'),
(45, 1, 'Green Melissa 25п', 'Greenfield', '125.00', 50, 'Картон', 242, 'Продажа', 'classes/images/Greenfield_Green_melissa_25pack.jpg', '{\"Вкус\": \"Мелисса\", \"Тип чая\": \"Зеленый\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"25\"}'),
(46, 1, 'Golden Ceylon черный 25п', 'Greenfield', '130.00', 50, 'Картон', 230, 'Продажа', 'classes/images/Greenfield_GOLDEN_CEYLON_25PAK_left.jpg', '{\"Вкус\": \"Чистый черный\", \"Тип чая\": \"Черный\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"25\"}'),
(47, 1, 'Earl Grey Fantasy 25п', 'Greenfield', '115.00', 50, 'Картон', 230, 'Продажа', 'classes/images/Greenfield_25_pack_earl.jpg', '{\"Вкус\": \"Бергамот\", \"Тип чая\": \"Черный\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"25\"}'),
(48, 4, 'Flirt зеленый с клубникой 25п', 'Tess', '115.00', 50, 'Картон', 180, 'Архив', NULL, '{\"Тип чая\": \"Зеленый с добавками\", \"Количество пакетиков\": \"25\"}'),
(49, 4, 'Pleasure черный с шиповником 25п', 'Tess', '115.00', 50, 'Картон', 180, 'Архив', NULL, '{\"Тип чая\": \"Черный с добавками\", \"Количество пакетиков\": \"25\"}'),
(50, 5, 'Кенийский черный листовой', 'Zenzur', '240.00', 100, 'Картон', 150, 'Архив', NULL, '{\"Сорт\": \"Высший\", \"Тип чая\": \"Черный листовой\"}'),
(51, 5, 'Молочный Оолунг листовой', 'Zenzur', '290.00', 100, 'Мягкая упаковка', 120, 'Архив', NULL, '{\"Вкус\": \"Молочный\", \"Тип чая\": \"Оолунг\"}'),
(52, 1, 'Lime-Mint-Melissa', 'Zenzur', '180.00', 50, 'Картон', 150, 'Продажа', 'classes/images/zenzurlmm25.jpg', '{\"Вкус\": \"Мелисса, лайм и мята\", \"Тип чая\": \"Зеленый\", \"Индивидуальность\": \"Нет\", \"Количество пакетиков\": \"25\"}'),
(53, 4, 'Jasmine Dream', 'Greenfield', '310.00', 200, 'Картон', 215, 'Продажа', 'classes/images/Greenfield_JASMINE_DREAM_200G_left.jpg', '{\"Вкус\": \"Жасмин\", \"Лист\": \"Мелкий лист\", \"Тип чая\": \"Зеленый\"}'),
(54, 5, 'Sunrise черный крупнолистовой', 'Tess', '190.00', 100, 'Картон', 200, 'Архив', NULL, '{\"Лист\": \"Крупный\", \"Тип чая\": \"Черный листовой\"}');

-- --------------------------------------------------------

--
-- Структура таблицы `product_types`
--

CREATE TABLE `product_types` (
  `id` int NOT NULL,
  `name_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `category` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `characteristics_template` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `product_types`
--

INSERT INTO `product_types` (`id`, `name_type`, `category`, `characteristics_template`) VALUES
(1, 'Чай в пакетиках', 'Чай', '[\"Тип чая\", \"Количество пакетиков\", \"Вкус\", \"Индивидуальность\"]'),
(2, 'Кофе растворимый', 'Кофе', '[\"Обжарка\", \"Крепкость\"]'),
(3, 'Кофе молотый', 'Кофе', '[\"Сорт\", \"Помол\", \"Обжарка\", \"Регион\"]'),
(4, 'Чай листовой', 'Чай', '[\"Тип чая\", \"Лист\", \"Вкус\"]'),
(5, 'Кофе в зернах', 'Кофе', '[\"Сорт\", \"Обжарка\", \"Регион\", \"Интенсивность\"]'),
(6, 'Сиропы для кофе', 'Сиропы', '[\"Вкус\", \"Объем\", \"Производитель\"]');

-- --------------------------------------------------------

--
-- Структура таблицы `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `contact_person` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `address`, `phone`, `contact_person`) VALUES
(1, 'ООО \"КофТорг\"', 'г. Ставрополь, ул. Ольговна 9/1', '89098762943', 'Константинов Игорь Николаевич'),
(2, 'ЗАО \"Чайный домик\"', 'г. Пятигорск, ул. Матросова 69А', '89283102581', 'Укропов Степан Бандикович'),
(3, 'ООО \"Чайко\"', 'г. Будденовск, ул. Пуля 18', '89283971581', 'Стволов Олег Сергеевич'),
(4, 'ИП КромТорг', 'г. Орёл, ул. Болотная 11', '89274327450', 'Пулин Булин Андреевич'),
(5, 'ООО \"ИмпортКофе\"', 'г. Москва, ул. Ленина 105', '+74951112233', 'Волков Артем Юрьевич'),
(6, 'ОАО \"Русский Чай\"', 'г. Санкт-Петербург, ул. Невского 42', '+78123334455', 'Птичкина Елена Алексеевна'),
(7, 'ТД \"СиропТрейд\"', 'г. Ростов-на-Дону, ул. Малиновского 15', '+78639998877', 'Краснов Илья Андреевич'),
(8, 'ООО \"Регион-Бакалея Снаб\"', 'г. Ставрополь, Старомарьевское шоссе, 9', '+78652223344', 'Степанов Никита Олегович'),
(9, 'ТД \"Южная Чайная Компания\"', 'г. Пятигорск, ул. Производственная, 4', '+78793334455', 'Антонова Любовь Игоревна');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `fio` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `login` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('0','1','100') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `fio`, `login`, `password`, `phone`, `status`) VALUES
(1, 'Demo User 1', 'demo_admin_1', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000001', '100'),
(2, 'Demo User 2', 'demo_admin_2', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000002', '100'),
(3, 'Demo User 3', 'demo_tp_3', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000003', '1'),
(5, 'Demo User 5', 'demo_tp_5', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000005', '1'),
(6, 'Demo User 6', 'demo_tp_6', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000006', '0'),
(8, 'Demo User 8', 'demo_tp_8', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000008', '1'),
(9, 'Demo User 9', 'demo_tp_9', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000009', '1'),
(10, 'Demo User 10', 'demo_tp_10', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000010', '1'),
(11, 'Demo User 11', 'demo_admin_11', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000011', '100'),
(12, 'Demo User 12', 'demo_tp_12', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000012', '1'),
(13, 'Demo User 13', 'demo_tp_13', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000013', '1'),
(14, 'Demo User 14', 'demo_tp_14', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000014', '1'),
(15, 'Demo User 15', 'demo_admin_15', '$2y$12$9z1r98rEFSHibvg55LYJ3uysgR2XiLTn48dFEMQAKQayzN5lzoPZe', '+79990000015', '100');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_user` (`id_user`);

--
-- Индексы таблицы `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_supplier` (`id_supplier`);

--
-- Индексы таблицы `delivery_items`
--
ALTER TABLE `delivery_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_delivery` (`id_delivery`),
  ADD KEY `id_product` (`id_product`);

--
-- Индексы таблицы `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_client` (`id_client`);

--
-- Индексы таблицы `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_order` (`id_order`),
  ADD KEY `id_product` (`id_product`);

--
-- Индексы таблицы `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_order` (`id_order`);

--
-- Индексы таблицы `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_type` (`id_type`);

--
-- Индексы таблицы `product_types`
--
ALTER TABLE `product_types`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `login` (`login`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT для таблицы `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT для таблицы `delivery_items`
--
ALTER TABLE `delivery_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT для таблицы `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT для таблицы `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=141;

--
-- AUTO_INCREMENT для таблицы `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT для таблицы `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT для таблицы `product_types`
--
ALTER TABLE `product_types`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `clients`
--
ALTER TABLE `clients`
  ADD CONSTRAINT `clients_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`);

--
-- Ограничения внешнего ключа таблицы `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`id_supplier`) REFERENCES `suppliers` (`id`);

--
-- Ограничения внешнего ключа таблицы `delivery_items`
--
ALTER TABLE `delivery_items`
  ADD CONSTRAINT `delivery_items_ibfk_1` FOREIGN KEY (`id_delivery`) REFERENCES `deliveries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `delivery_items_ibfk_2` FOREIGN KEY (`id_product`) REFERENCES `products` (`id`);

--
-- Ограничения внешнего ключа таблицы `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id`);

--
-- Ограничения внешнего ключа таблицы `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`id_order`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`id_product`) REFERENCES `products` (`id`);

--
-- Ограничения внешнего ключа таблицы `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`id_order`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`id_type`) REFERENCES `product_types` (`id`) ON DELETE SET NULL;
COMMIT;

;
;
;
