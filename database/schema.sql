CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','agent','admin') NOT NULL DEFAULT 'customer',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE routes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  origin VARCHAR(60) NOT NULL,
  destination VARCHAR(60) NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  fare INT UNSIGNED NOT NULL COMMENT 'default fare in naira',
  active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY route_pair (origin, destination)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE buses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  plate VARCHAR(20) NOT NULL UNIQUE,
  capacity TINYINT UNSIGNED NOT NULL,
  seats_left TINYINT UNSIGNED NOT NULL DEFAULT 2,
  seats_right TINYINT UNSIGNED NOT NULL DEFAULT 2,
  amenities VARCHAR(150) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE trips (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_id INT UNSIGNED NOT NULL,
  bus_id INT UNSIGNED NOT NULL,
  departs_at DATETIME NOT NULL,
  arrives_at DATETIME NOT NULL,
  fare INT UNSIGNED NOT NULL,
  status ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled',
  KEY departures (departs_at, status),
  FOREIGN KEY (route_id) REFERENCES routes(id),
  FOREIGN KEY (bus_id) REFERENCES buses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference CHAR(8) CHARACTER SET ascii NOT NULL UNIQUE,
  user_id INT UNSIGNED NULL,
  sold_by INT UNSIGNED NULL COMMENT 'staff member, for counter sales',
  trip_id INT UNSIGNED NOT NULL,
  contact_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  amount INT UNSIGNED NOT NULL COMMENT 'naira, fixed when booked',
  status ENUM('pending','paid','expired','cancelled') NOT NULL DEFAULT 'pending',
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY holds (status, expires_at),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (sold_by) REFERENCES users(id),
  FOREIGN KEY (trip_id) REFERENCES trips(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- `active` is 1 while the seat is taken and NULL once released. MySQL allows many
-- NULLs in a unique key, so one_sale_per_seat makes double booking impossible while
-- still keeping the history of released seats.
CREATE TABLE booking_seats (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  trip_id INT UNSIGNED NOT NULL,
  seat_no TINYINT UNSIGNED NOT NULL,
  passenger_name VARCHAR(100) NOT NULL,
  kin_name VARCHAR(100) NOT NULL,
  kin_phone VARCHAR(20) NOT NULL,
  checked_in_at DATETIME NULL,
  active TINYINT NULL DEFAULT 1,
  UNIQUE KEY one_sale_per_seat (trip_id, seat_no, active),
  FOREIGN KEY (booking_id) REFERENCES bookings(id),
  FOREIGN KEY (trip_id) REFERENCES trips(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  reference VARCHAR(40) CHARACTER SET ascii NOT NULL UNIQUE,
  provider ENUM('paystack','cash','demo') NOT NULL,
  amount INT UNSIGNED NOT NULL,
  status ENUM('started','success') NOT NULL DEFAULT 'started',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  KEY paid (status, paid_at),
  FOREIGN KEY (booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE refunds (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  amount INT UNSIGNED NOT NULL,
  reason VARCHAR(150) NOT NULL,
  status ENUM('due','done') NOT NULL DEFAULT 'due',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  done_at DATETIME NULL,
  done_by INT UNSIGNED NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id),
  FOREIGN KEY (done_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  message TEXT NOT NULL,
  handled TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket CHAR(64) CHARACTER SET ascii NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY recent (bucket, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
