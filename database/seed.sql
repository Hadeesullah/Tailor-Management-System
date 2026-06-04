-- Tailor Management System - Sample Seed Data
USE tailor_db;

-- Default admin user (email: admin@tailor.test  password: admin123)
INSERT INTO users (name, email, password_hash, role) VALUES
('Administrator', 'admin@tailor.test', '$2y$10$HvfCdt8eG7W0HRyl6.9OO.HV4zut0bcGWeQRSe2E2tUgjZwv4zu4q', 'admin');

INSERT INTO customers (name, phone, email, gender, address, notes) VALUES
('Ahmed Khan', '0300-1112233', 'ahmed@example.com', 'male', '12 Mall Road, Lahore', 'Prefers slim fit'),
('Sara Ali', '0301-4455667', 'sara@example.com', 'female', '45 Clifton, Karachi', 'Bridal client'),
('John Smith', '0302-7788990', 'john@example.com', 'male', '7 Park Ave, Islamabad', NULL),
('Fatima Noor', '0303-2223344', 'fatima@example.com', 'female', '9 Gulberg, Lahore', 'Frequent customer');

INSERT INTO staff (name, phone, specialty, salary, status) VALUES
('Master Iqbal', '0311-1234567', 'Suits & Coats', 60000, 'active'),
('Rashid Tailor', '0312-2345678', 'Shirts & Kurtas', 45000, 'active'),
('Naila Begum', '0313-3456789', 'Womenswear & Bridal', 70000, 'active');

INSERT INTO fabrics (name, type, color, quantity_meters, price_per_meter, supplier) VALUES
('Premium Wool', 'Wool', 'Charcoal', 120.50, 1500, 'Lahore Textiles'),
('Cotton Lawn', 'Cotton', 'White', 300.00, 450, 'Karachi Fabrics'),
('Silk Chiffon', 'Silk', 'Maroon', 80.00, 2200, 'Royal Silks'),
('Linen Blend', 'Linen', 'Beige', 60.25, 1200, 'Lahore Textiles');

INSERT INTO measurements (customer_id, garment_type, chest, waist, hip, shoulder, sleeve_length, neck, inseam, length, notes) VALUES
(1, 'Suit', 40, 34, 40, 18, 25, 16, 32, 30, 'Two-piece suit'),
(2, 'Bridal Dress', 36, 28, 38, 15, 22, 13, NULL, 55, 'Full length gown'),
(3, 'Shirt', 42, 36, NULL, 18.5, 26, 16.5, NULL, 29, NULL);

INSERT INTO orders (order_no, customer_id, staff_id, fabric_id, garment_type, description, quantity, price, advance_paid, status, order_date, due_date) VALUES
('ORD-1001', 1, 1, 1, 'Suit', '3-piece charcoal suit', 1, 18000, 8000, 'in_progress', '2026-05-20', '2026-06-10'),
('ORD-1002', 2, 3, 3, 'Bridal Dress', 'Maroon bridal gown with embroidery', 1, 55000, 25000, 'pending', '2026-05-25', '2026-06-20'),
('ORD-1003', 3, 2, 2, 'Shirt', 'White formal shirts', 3, 4500, 4500, 'ready', '2026-05-28', '2026-06-05'),
('ORD-1004', 4, 3, 4, 'Kurta', 'Beige linen kurta', 2, 6000, 2000, 'delivered', '2026-05-10', '2026-05-22');
