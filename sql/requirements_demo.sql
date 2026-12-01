USE lunar_lumy;

-- IS NULL
SELECT product_id, product_name FROM products WHERE image_url IS NULL;

-- GROUP BY + HAVING
SELECT c.category_name, COUNT(*) AS products, ROUND(AVG(p.price),2) AS avg_price
FROM categories c INNER JOIN products p ON p.category_id = c.category_id
GROUP BY c.category_id, c.category_name HAVING COUNT(*) > 1;

-- JOINS
SELECT o.order_id, u.full_name, o.total_amount, o.status
FROM orders o INNER JOIN users u ON u.user_id = o.user_id;
SELECT p.product_name, COALESCE(SUM(oi.quantity),0) AS units_sold
FROM products p LEFT JOIN order_items oi ON oi.product_id = p.product_id
GROUP BY p.product_id, p.product_name;
SELECT c.category_name, p.product_name
FROM products p RIGHT JOIN categories c ON c.category_id = p.category_id;
SELECT o.order_id, u.full_name, p.product_name, oi.quantity, oi.subtotal, pay.payment_method
FROM orders o
JOIN users u ON u.user_id = o.user_id
JOIN order_items oi ON oi.order_id = o.order_id
JOIN products p ON p.product_id = oi.product_id
LEFT JOIN payments pay ON pay.order_id = o.order_id;

-- SUBQUERIES
SELECT product_name, price FROM products WHERE price > (SELECT AVG(price) FROM products);
SELECT full_name FROM users
WHERE role_id = (SELECT role_id FROM roles WHERE role_name = 'Customer')
  AND user_id NOT IN (SELECT user_id FROM orders);
SELECT p.product_name, SUM(oi.quantity) AS units
FROM order_items oi JOIN products p ON p.product_id = oi.product_id
GROUP BY p.product_id, p.product_name
HAVING SUM(oi.quantity) = (SELECT MAX(t.u) FROM (SELECT SUM(quantity) AS u FROM order_items GROUP BY product_id) t);

-- STORED PROCEDURES AND FUNCTION
DROP PROCEDURE IF EXISTS sp_sales_report;
DROP PROCEDURE IF EXISTS sp_set_order_status;
DROP FUNCTION IF EXISTS fn_customer_total;
DELIMITER //
CREATE PROCEDURE sp_sales_report(IN p_from DATE, IN p_to DATE)
BEGIN
    SELECT status, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS amount
    FROM orders WHERE DATE(order_date) BETWEEN p_from AND p_to GROUP BY status;
END//

CREATE PROCEDURE sp_set_order_status(IN p_order_id INT, IN p_status VARCHAR(50))
BEGIN
    IF p_status NOT IN ('Pending','Processing','Shipped','Delivered','Cancelled') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid order status';
    END IF;
    UPDATE orders SET status = p_status WHERE order_id = p_order_id;
    IF p_status = 'Delivered' THEN
        UPDATE payments SET status = 'Paid' WHERE order_id = p_order_id AND status = 'Pending';
    END IF;
END//

CREATE FUNCTION fn_customer_total(p_user_id INT) RETURNS DECIMAL(10,2) READS SQL DATA
BEGIN
    DECLARE v DECIMAL(10,2);
    SELECT COALESCE(SUM(total_amount),0) INTO v FROM orders WHERE user_id = p_user_id AND status <> 'Cancelled';
    RETURN v;
END//
DELIMITER ;

CALL sp_sales_report('2026-11-01', '2026-12-31');
CALL sp_set_order_status(2, 'Processing');
SELECT user_id, full_name, fn_customer_total(user_id) AS total_spent FROM users WHERE role_id = 2;
