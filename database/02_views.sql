DROP VIEW IF EXISTS v_best_sellers CASCADE;
DROP VIEW IF EXISTS v_sales_report CASCADE;
DROP VIEW IF EXISTS v_transaction_history CASCADE;
DROP VIEW IF EXISTS v_order_summary CASCADE;
DROP VIEW IF EXISTS v_low_stock CASCADE;
DROP VIEW IF EXISTS v_inventory_status CASCADE;
DROP VIEW IF EXISTS v_book_catalog CASCADE;

CREATE OR REPLACE VIEW v_book_catalog
WITH (security_invoker = true) AS
SELECT
    b.book_id,
    b.category_id,
    c.category_name,
    b.title,
    b.author,
    b.isbn,
    b.description,
    b.price,
    b.quantity,
    b.minimum_stock,
    b.cover_image,
    b.is_active,
    CASE
        WHEN b.quantity <= 0 THEN 'Out of stock'
        WHEN b.quantity <= b.minimum_stock THEN 'Few left'
        ELSE 'In stock'
    END AS stock_label,
    b.created_at,
    b.updated_at
FROM books b
JOIN categories c ON b.category_id = c.category_id
WHERE b.is_active = TRUE;

CREATE OR REPLACE VIEW v_inventory_status
WITH (security_invoker = true) AS -- naguupdate ng view gamit ang permissions ng tumatawag
SELECT
    b.book_id,
    c.category_name,
    b.title,
    b.isbn,
    b.price,
    b.quantity, 
    b.minimum_stock,
    b.is_active -- active o naka-hide na book
FROM books b 
JOIN categories c ON b.category_id = c.category_id; -- nagcconnect ng categories table sa category_name

CREATE OR REPLACE VIEW v_low_stock
WITH (security_invoker = true) AS 
SELECT
    book_id,
    title,
    author,
    quantity, 
    minimum_stock
FROM books
WHERE quantity <= minimum_stock; -- books na equal or less than sa minimum stock

CREATE OR REPLACE VIEW v_order_summary
WITH (security_invoker = true) AS
SELECT
    o.order_id,
    o.user_id,
    u.full_name AS customer_name,
    o.order_date,
    o.status,
    o.payment_method,
    o.total_amount,
    COALESCE(SUM(oi.quantity), 0) AS total_items -- total qty ng items, 0 kung wala
FROM orders o -- Mula sa orders table
JOIN users u ON o.user_id = u.user_id -- nagcconnect yung users table para sa customer info
LEFT JOIN order_items oi ON o.order_id = oi.order_id -- LEFT JOIN para lumabas pa rin kahit walang order_items
GROUP BY o.order_id, o.user_id, u.full_name, o.order_date, o.status, o.payment_method, o.total_amount;

CREATE OR REPLACE VIEW v_transaction_history
WITH (security_invoker = true) AS 
SELECT
    st.transaction_id,
    b.title AS book_title,
    u.full_name AS performed_by, -- sino ang gumawa ng transaction
    st.transaction_type,
    st.quantity,
    st.unit_price,
    st.remarks,
    st.transaction_date
FROM stock_transactions st 
JOIN books b ON st.book_id = b.book_id -- nagcconnect yung books table para sa title
JOIN users u ON st.user_id = u.user_id; -- nagcconnect yung users table para sa process

CREATE OR REPLACE VIEW v_sales_report
WITH (security_invoker = true) AS 
SELECT
    DATE(order_date) AS sale_date, -- kinukuha lang yung date part ng order_date
    COUNT(*) AS total_orders,
    COALESCE(SUM(total_amount), 0) AS total_sales -- 0 kung walang sales
FROM orders
WHERE status <> 'cancelled' -- hindi kasama yung cancelled orders
GROUP BY DATE(order_date);

CREATE OR REPLACE VIEW v_best_sellers
WITH (security_invoker = true) AS 
SELECT
    b.book_id,
    b.title,
    b.author,
    COALESCE(SUM(
        CASE
            WHEN o.status IS NOT NULL AND o.status <> 'cancelled' THEN oi.quantity
            ELSE 0
        END
    ), 0) AS total_sold -- total nabenta na copies
FROM books b 
LEFT JOIN order_items oi ON b.book_id = oi.book_id -- LEFT JOIN para kasama pa rin ang books na wala pang benta
LEFT JOIN orders o ON oi.order_id = o.order_id
GROUP BY b.book_id, b.title, b.author;