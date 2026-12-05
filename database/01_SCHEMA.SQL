DROP TABLE IF EXISTS php_sessions CASCADE;
DROP TABLE IF EXISTS low_stock_alerts CASCADE;
DROP TABLE IF EXISTS stock_transactions CASCADE;
DROP TABLE IF EXISTS order_items CASCADE;
DROP TABLE IF EXISTS orders CASCADE;
DROP TABLE IF EXISTS cart_items CASCADE;
DROP TABLE IF EXISTS books CASCADE;
DROP TABLE IF EXISTS categories CASCADE;
DROP TABLE IF EXISTS users CASCADE;

CREATE TABLE users (
    user_id        SERIAL PRIMARY KEY,
    full_name      VARCHAR(100) NOT NULL,
    username       VARCHAR(50)  NOT NULL UNIQUE,
    email          VARCHAR(150) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    phone          VARCHAR(20),
    address        TEXT,
    role           VARCHAR(20)  NOT NULL DEFAULT 'customer'
                   CHECK (role IN ('admin', 'customer')),
    created_at     TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE TABLE categories (
    category_id    SERIAL PRIMARY KEY,
    category_name  VARCHAR(100) NOT NULL UNIQUE,
    description    TEXT,
    created_at     TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE TABLE books (
    book_id        SERIAL PRIMARY KEY,
    category_id    INT           NOT NULL REFERENCES categories(category_id),
    title          VARCHAR(200)  NOT NULL,
    author         VARCHAR(150)  NOT NULL,
    isbn           VARCHAR(20)   NOT NULL UNIQUE,
    description    TEXT,
    price          NUMERIC(10,2) NOT NULL CHECK (price >= 0),
    quantity       INT           NOT NULL DEFAULT 0 CHECK (quantity >= 0),
    minimum_stock  INT           NOT NULL DEFAULT 0 CHECK (minimum_stock >= 0),
    cover_image    TEXT,
    is_active      BOOLEAN       NOT NULL DEFAULT TRUE,
    created_at     TIMESTAMPTZ   NOT NULL DEFAULT NOW(),
    updated_at     TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

CREATE TABLE cart_items (
    cart_item_id   SERIAL PRIMARY KEY,
    user_id        INT         NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    book_id        INT         NOT NULL REFERENCES books(book_id) ON DELETE CASCADE,
    quantity       INT         NOT NULL CHECK (quantity > 0),
    added_at       TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_cart_items_user_book UNIQUE (user_id, book_id)
);

CREATE TABLE orders (
    order_id         SERIAL PRIMARY KEY,
    user_id          INT           NOT NULL REFERENCES users(user_id),
    order_date       TIMESTAMPTZ   NOT NULL DEFAULT NOW(),
    status           VARCHAR(20)   NOT NULL DEFAULT 'pending'
                     CHECK (status IN ('pending', 'processing', 'ready', 'completed', 'cancelled')),
    payment_method   VARCHAR(10)   NOT NULL
                     CHECK (payment_method IN ('cod', 'pickup')),
    shipping_address TEXT          NOT NULL,
    contact_number   VARCHAR(20)   NOT NULL,
    total_amount     NUMERIC(10,2) NOT NULL CHECK (total_amount >= 0),
    updated_at       TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

CREATE TABLE order_items (
    order_item_id  SERIAL PRIMARY KEY,
    order_id       INT           NOT NULL REFERENCES orders(order_id) ON DELETE CASCADE,
    book_id        INT           NOT NULL REFERENCES books(book_id),
    quantity       INT           NOT NULL CHECK (quantity > 0),
    unit_price     NUMERIC(10,2) NOT NULL CHECK (unit_price >= 0)
);

CREATE TABLE stock_transactions (
    transaction_id    SERIAL PRIMARY KEY,
    book_id           INT           NOT NULL REFERENCES books(book_id),
    user_id           INT           NOT NULL REFERENCES users(user_id),
    order_id          INT           REFERENCES orders(order_id),
    transaction_type  VARCHAR(20)   NOT NULL
                      CHECK (transaction_type IN ('stock_in', 'sale', 'return')),
    quantity          INT           NOT NULL CHECK (quantity > 0),
    unit_price        NUMERIC(10,2) NOT NULL CHECK (unit_price >= 0),
    remarks           VARCHAR(255),
    transaction_date  TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);
[12/5/2026 11:34 PM] N: CREATE TABLE low_stock_alerts (
    alert_id          SERIAL PRIMARY KEY,
    book_id           INT     NOT NULL REFERENCES books(book_id) ON DELETE CASCADE,
    quantity_at_alert INT     NOT NULL CHECK (quantity_at_alert >= 0),
    minimum_stock     INT     NOT NULL CHECK (minimum_stock >= 0),
    is_read           BOOLEAN NOT NULL DEFAULT FALSE,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE php_sessions (
    session_id     VARCHAR(128) PRIMARY KEY,
    data           TEXT        NOT NULL,
    last_activity  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

ALTER TABLE users              ENABLE ROW LEVEL SECURITY;
ALTER TABLE categories         ENABLE ROW LEVEL SECURITY;
ALTER TABLE books              ENABLE ROW LEVEL SECURITY;
ALTER TABLE cart_items         ENABLE ROW LEVEL SECURITY;
ALTER TABLE orders             ENABLE ROW LEVEL SECURITY;
ALTER TABLE order_items        ENABLE ROW LEVEL SECURITY;
ALTER TABLE stock_transactions ENABLE ROW LEVEL SECURITY;
ALTER TABLE low_stock_alerts   ENABLE ROW LEVEL SECURITY;
ALTER TABLE php_sessions       ENABLE ROW LEVEL SECURITY;