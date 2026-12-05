-- MySQL 8 / InnoDB candidate migration; integrate with canonical users before production.
CREATE TABLE library_books (
 id BIGINT PRIMARY KEY, title VARCHAR(255) NOT NULL, format VARCHAR(4) NOT NULL,
 page_count INT NOT NULL CHECK(page_count > 0), price_minor BIGINT NOT NULL CHECK(price_minor >= 0),
 published BOOLEAN NOT NULL DEFAULT FALSE, license_until BIGINT NOT NULL,
 CHECK(format IN ('pdf','epub'))
);
CREATE TABLE library_orders (
 id VARCHAR(64) PRIMARY KEY, user_id BIGINT NOT NULL, book_id BIGINT NOT NULL,
 amount_minor BIGINT NOT NULL CHECK(amount_minor > 0), provider VARCHAR(32) NOT NULL,
 invoice_id VARCHAR(128) NOT NULL, currency CHAR(3) NOT NULL CHECK(currency='BDT'),
 state VARCHAR(16) NOT NULL CHECK(state IN ('pending','unknown','paid')),
 UNIQUE(provider,invoice_id), UNIQUE(user_id,book_id), FOREIGN KEY(book_id) REFERENCES library_books(id)
);
CREATE TABLE library_purchases (
 user_id BIGINT NOT NULL, book_id BIGINT NOT NULL, order_id VARCHAR(64) NOT NULL UNIQUE,
 PRIMARY KEY(user_id,book_id), FOREIGN KEY(book_id) REFERENCES library_books(id), FOREIGN KEY(order_id) REFERENCES library_orders(id)
);
CREATE TABLE library_progress (
 user_id BIGINT NOT NULL, book_id BIGINT NOT NULL, position INT NOT NULL CHECK(position >= 0),
 PRIMARY KEY(user_id,book_id), FOREIGN KEY(book_id) REFERENCES library_books(id)
);
CREATE TABLE library_bookmarks (
 user_id BIGINT NOT NULL, book_id BIGINT NOT NULL, position INT NOT NULL CHECK(position >= 0),
 PRIMARY KEY(user_id,book_id,position), FOREIGN KEY(book_id) REFERENCES library_books(id)
);
