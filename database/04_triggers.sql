DROP TRIGGER IF EXISTS trg_books_before_insert ON books;
DROP TRIGGER IF EXISTS trg_books_before_update ON books;
DROP TRIGGER IF EXISTS trg_books_low_stock ON books;
DROP TRIGGER IF EXISTS trg_orders_status_check ON orders;

DROP FUNCTION IF EXISTS fn_books_validate() CASCADE;
DROP FUNCTION IF EXISTS fn_books_low_stock() CASCADE;
DROP FUNCTION IF EXISTS fn_orders_status_check() CASCADE;

-- function para mag validate ng negative values at automatic mag update yung updated_at column
CREATE OR REPLACE FUNCTION fn_books_validate()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.price < 0 THEN
        RAISE EXCEPTION 'Price cannot be negative.';
    END IF;

    IF NEW.quantity < 0 THEN
        RAISE EXCEPTION 'Quantity cannot be negative.';
    END IF;

    IF NEW.minimum_stock < 0 THEN
        RAISE EXCEPTION 'Minimum stock cannot be negative.';
    END IF;

    IF TG_OP = 'UPDATE' THEN
        NEW.updated_at := NOW(); -- mag update yung timestamp sa current time
    END IF;

    RETURN NEW; -- ibabalik yung binagong row
END;
$$;

-- trigger para sa books table bago mag insert
CREATE TRIGGER trg_books_before_insert
BEFORE INSERT ON books
FOR EACH ROW
EXECUTE FUNCTION fn_books_validate();

-- trigger para sa books table bago mag update
CREATE TRIGGER trg_books_before_update
BEFORE UPDATE ON books
FOR EACH ROW
EXECUTE FUNCTION fn_books_validate(); -- mag run before mag save yung update sa books


-- function para ma record yung low stock alert kapag bumaba yung stock
CREATE OR REPLACE FUNCTION fn_books_low_stock()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    -- check kung bumaba ang stock tapos umabot o mas mababa na sa minimum_stock
    IF NEW.quantity < OLD.quantity AND NEW.quantity <= NEW.minimum_stock THEN
        -- mag insert lang ng alert kung wala pang unread alert para sa book
        IF NOT EXISTS (
            SELECT 1 FROM low_stock_alerts
            WHERE book_id = NEW.book_id AND is_read = FALSE
        ) THEN
            INSERT INTO low_stock_alerts (book_id, quantity_at_alert, minimum_stock)
            VALUES (NEW.book_id, NEW.quantity, NEW.minimum_stock);
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

-- trigger para mabantayan yung pagbabago ng quantity sa books table
CREATE TRIGGER trg_books_low_stock
AFTER UPDATE OF quantity ON books
FOR EACH ROW
EXECUTE FUNCTION fn_books_low_stock(); -- mag rrun pag katapos mabawasan yung quantity


-- function para i-block ang pagbabago sa completed o cancelled orders at i-update ang updated_at
CREATE OR REPLACE FUNCTION fn_orders_status_check()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF OLD.status IN ('completed', 'cancelled') THEN
        RAISE EXCEPTION 'Completed or cancelled orders cannot be modified.';
    END IF;

    NEW.updated_at := NOW(); -- mag update yung timestamp sa current time
    RETURN NEW; -- ibabalik yung binagong row
END;
$$;

-- trigger para sa orders table
CREATE TRIGGER trg_orders_status_check
BEFORE UPDATE ON orders
FOR EACH ROW
EXECUTE FUNCTION fn_orders_status_check(); -- mag run bago mag save yung update sa orders