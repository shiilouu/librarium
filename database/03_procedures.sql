DROP PROCEDURE IF EXISTS sp_place_order(INT, TEXT, VARCHAR, VARCHAR, INT);
DROP PROCEDURE IF EXISTS sp_cancel_order(INT, INT);
DROP PROCEDURE IF EXISTS sp_stock_in(INT, INT, INT, NUMERIC, VARCHAR);

-- procedure kapag magche-check out si customer
CREATE OR REPLACE PROCEDURE sp_place_order(
    IN p_user_id INT,
    IN p_shipping_address TEXT,
    IN p_contact_number VARCHAR(20),
    IN p_payment_method VARCHAR(10),
    INOUT p_order_id INT DEFAULT NULL
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_total_amount NUMERIC(10,2) := 0;
    v_item RECORD;
BEGIN
    IF p_payment_method NOT IN ('cod', 'pickup') THEN
        RAISE EXCEPTION 'Invalid payment method.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM cart_items WHERE user_id = p_user_id) THEN
        RAISE EXCEPTION 'Your cart is empty.';
    END IF;

    -- llock ang mga affeted books row para iwas race condition kapag sabay nag checkout si customer
    FOR v_item IN
        SELECT
            ci.book_id,
            ci.quantity AS cart_qty,
            b.title,
            b.price,
            b.quantity AS book_qty
        FROM cart_items ci
        JOIN books b ON ci.book_id = b.book_id
        WHERE ci.user_id = p_user_id
        FOR UPDATE OF b
    LOOP
        IF v_item.cart_qty > v_item.book_qty THEN
            RAISE EXCEPTION 'Not enough stock for "%".', v_item.title;
        END IF;

        v_total_amount := v_total_amount + (v_item.price * v_item.cart_qty);
    END LOOP;

    -- Gumagawa ng bagong order
    INSERT INTO orders (
        user_id,
        status,
        payment_method,
        shipping_address,
        contact_number,
        total_amount
    )
    VALUES (
        p_user_id,
        'pending',
        p_payment_method,
        p_shipping_address,
        p_contact_number,
        v_total_amount
    )
    RETURNING order_id INTO p_order_id;

    -- nililipat yung items, binabawasan yung stock, tapos nirerecord yung sale
    FOR v_item IN
        SELECT
            ci.book_id,
            ci.quantity AS cart_qty,
            b.price
        FROM cart_items ci
        JOIN books b ON ci.book_id = b.book_id
        WHERE ci.user_id = p_user_id
    LOOP
        INSERT INTO order_items (order_id, book_id, quantity, unit_price)
        VALUES (p_order_id, v_item.book_id, v_item.cart_qty, v_item.price);

        UPDATE books
        SET quantity = quantity - v_item.cart_qty
        WHERE book_id = v_item.book_id;

        INSERT INTO stock_transactions (
            book_id,
            user_id,
            order_id,
            transaction_type,
            quantity,
            unit_price,
            remarks
        )
        VALUES (
            v_item.book_id,
            p_user_id,
            p_order_id,
            'sale',
            v_item.cart_qty,
            v_item.price,
            'Order #' || p_order_id
        );
    END LOOP;

    -- nililinis yung cart ni user
    DELETE FROM cart_items WHERE user_id = p_user_id;

EXCEPTION
    WHEN raise_exception THEN
        RAISE;
    WHEN check_violation THEN
        RAISE EXCEPTION 'Invalid data or stock constraint error.';
    WHEN foreign_key_violation THEN
        RAISE EXCEPTION 'Referenced user or book not found.';
    WHEN OTHERS THEN
        RAISE EXCEPTION 'Could not place order: %', SQLERRM;
END;
$$;


-- procedure para sa cancel order
CREATE OR REPLACE PROCEDURE sp_cancel_order(
    IN p_order_id INT,
    IN p_user_id INT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_status VARCHAR(20);
    v_item RECORD;
BEGIN
    SELECT status INTO v_status
    FROM orders
    WHERE order_id = p_order_id AND user_id = p_user_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Order not found.';
    END IF;

    IF v_status <> 'pending' THEN
        RAISE EXCEPTION 'Only pending orders can be cancelled.';
    END IF;

    UPDATE orders
    SET status = 'cancelled',
        updated_at = NOW()
    WHERE order_id = p_order_id;

    -- ibabalik ang stock tapos irerecord as return
    FOR v_item IN
        SELECT book_id, quantity, unit_price
        FROM order_items
        WHERE order_id = p_order_id
    LOOP
        UPDATE books
        SET quantity = quantity + v_item.quantity
        WHERE book_id = v_item.book_id;

        INSERT INTO stock_transactions (
            book_id,
            user_id,
            order_id,
            transaction_type,
            quantity,
            unit_price,
            remarks
        )
        VALUES (
            v_item.book_id,
            p_user_id,
            p_order_id,
            'return',
            v_item.quantity,
            v_item.unit_price,
            'Cancelled Order #' || p_order_id
        );
    END LOOP;

EXCEPTION
    WHEN raise_exception THEN
        RAISE;
    WHEN check_violation THEN
        RAISE EXCEPTION 'Invalid order update.';
    WHEN foreign_key_violation THEN
        RAISE EXCEPTION 'Related record not found.';
    WHEN OTHERS THEN
        RAISE EXCEPTION 'Could not cancel order: %', SQLERRM;
END;
$$;


-- procedure para sa admin stock in
CREATE OR REPLACE PROCEDURE sp_stock_in(
    IN p_book_id INT,
    IN p_user_id INT,
    IN p_quantity INT,
    IN p_unit_price NUMERIC(10,2),
    IN p_remarks VARCHAR(255)
)
LANGUAGE plpgsql
AS $$
BEGIN
    IF p_quantity <= 0 THEN
        RAISE EXCEPTION 'Quantity must be greater than 0.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM books WHERE book_id = p_book_id) THEN
        RAISE EXCEPTION 'Book not found.';
    END IF;

    UPDATE books
    SET quantity = quantity + p_quantity
    WHERE book_id = p_book_id;

    INSERT INTO stock_transactions (
        book_id,
        user_id,
        order_id,
        transaction_type,
        quantity,
        unit_price,
        remarks
    )
    VALUES (
        p_book_id,
        p_user_id,
        NULL,
        'stock_in',
        p_quantity,
        p_unit_price,
        COALESCE(NULLIF(TRIM(p_remarks), ''), 'Stock-in')
    );

EXCEPTION
    WHEN raise_exception THEN
        RAISE;
    WHEN check_violation THEN
        RAISE EXCEPTION 'Invalid stock-in values.';
    WHEN foreign_key_violation THEN
        RAISE EXCEPTION 'Book not found.';
    WHEN OTHERS THEN
        RAISE EXCEPTION 'Could not complete stock-in: %', SQLERRM;
END;
$$;