USE lunar_lumy;
INSERT INTO roles (role_name, description) VALUES ('Staff', 'Processes orders and updates their status');
INSERT INTO users (role_id, username, email, password, full_name, phone, address)
SELECT role_id, 'staff1', 'staff1@lunarlumy.com', 'demo_staff', 'Store Staff', '01700000005', 'Dhaka' FROM roles WHERE role_name = 'Staff';

DELIMITER //
CREATE TRIGGER trg_restore_stock_on_cancel AFTER UPDATE ON orders
FOR EACH ROW
BEGIN
    IF NEW.status = 'Cancelled' AND OLD.status <> 'Cancelled' THEN
        UPDATE inventory i JOIN order_items oi ON oi.product_id = i.product_id
        SET i.quantity_available = i.quantity_available + oi.quantity
        WHERE oi.order_id = NEW.order_id;
    END IF;
END//
DELIMITER ;
