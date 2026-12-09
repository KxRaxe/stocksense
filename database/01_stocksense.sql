-- StockSense AI database schema (MariaDB 10.4 / MySQL 8)
-- Single-tenant: one installation and one database per SME, so no table has a tenant or business column.
-- Import into an empty database named `stocksense`, then import 02_demo_data.sql if you want sample data.

SET NAMES utf8mb4;

CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('Owner','Manager','Inventory Staff') NOT NULL,
  status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  category_id   INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL UNIQUE,
  description   VARCHAR(255) NOT NULL DEFAULT '',
  is_default    TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  supplier_id    INT AUTO_INCREMENT PRIMARY KEY,
  supplier_name  VARCHAR(100) NOT NULL,
  contact_person VARCHAR(100) NOT NULL DEFAULT '',
  phone          VARCHAR(30)  NOT NULL DEFAULT '',
  email          VARCHAR(100) NOT NULL DEFAULT '',
  address        VARCHAR(255) NOT NULL DEFAULT '',
  lead_time_days INT NOT NULL DEFAULT 7,
  status         ENUM('Active','Inactive') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB;

CREATE TABLE products (
  product_id    INT AUTO_INCREMENT PRIMARY KEY,
  sku           VARCHAR(30)  NOT NULL UNIQUE,
  product_name  VARCHAR(150) NOT NULL,
  category_id   INT NOT NULL,
  supplier_id   INT NULL,
  unit          VARCHAR(20)  NOT NULL DEFAULT 'pc',
  unit_cost     DECIMAL(10,2) NOT NULL DEFAULT 0,
  unit_price    DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock_on_hand INT NOT NULL DEFAULT 0,
  reorder_level INT NOT NULL DEFAULT 0,
  status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  FOREIGN KEY (category_id) REFERENCES categories(category_id),
  FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id)
) ENGINE=InnoDB;

CREATE TABLE sales (
  sale_id      INT AUTO_INCREMENT PRIMARY KEY,
  product_id   INT NOT NULL,
  quantity     INT NOT NULL,
  unit_price   DECIMAL(10,2) NOT NULL,
  total_amount DECIMAL(12,2) NOT NULL,
  sale_date    DATE NOT NULL,
  source       ENUM('Manual','Import') NOT NULL DEFAULT 'Manual',
  recorded_by  INT NOT NULL,
  FOREIGN KEY (product_id)  REFERENCES products(product_id),
  FOREIGN KEY (recorded_by) REFERENCES users(user_id),
  INDEX idx_sales_product_date (product_id, sale_date)
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  movement_id   INT AUTO_INCREMENT PRIMARY KEY,
  product_id    INT NOT NULL,
  movement_type ENUM('Initial','Sale','Receiving','Adjustment') NOT NULL,
  quantity      INT NOT NULL COMMENT 'positive adds stock, negative removes it',
  reference_no  VARCHAR(50)  NOT NULL DEFAULT '',
  remarks       VARCHAR(255) NOT NULL DEFAULT '',
  user_id       INT NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(product_id),
  FOREIGN KEY (user_id)    REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE forecasts (
  forecast_id  INT AUTO_INCREMENT PRIMARY KEY,
  product_id   INT NOT NULL,
  week_start   DATE NOT NULL,
  forecast_qty INT NOT NULL,
  method       ENUM('Linear Regression','Moving Average') NOT NULL,
  generated_by INT NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id)   REFERENCES products(product_id),
  FOREIGN KEY (generated_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE purchase_orders (
  po_id             INT AUTO_INCREMENT PRIMARY KEY,
  po_number         VARCHAR(20) NOT NULL UNIQUE,
  supplier_id       INT NOT NULL,
  status            ENUM('Draft','Pending Approval','Approved','Sent to Supplier','Confirmed',
                         'Partially Received','Fully Received','Closed','Rejected','Cancelled') NOT NULL DEFAULT 'Draft',
  order_date        DATE NOT NULL,
  expected_date     DATE NULL,
  total_amount      DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_by        INT NOT NULL,
  approved_by       INT NULL,
  approved_at       DATETIME NULL,
  fully_received_at DATETIME NULL,
  closed_at         DATETIME NULL,
  remarks           VARCHAR(255) NOT NULL DEFAULT '',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
  FOREIGN KEY (created_by)  REFERENCES users(user_id),
  FOREIGN KEY (approved_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE purchase_order_items (
  po_item_id    INT AUTO_INCREMENT PRIMARY KEY,
  po_id         INT NOT NULL,
  product_id    INT NOT NULL,
  qty_ordered   INT NOT NULL,
  unit_cost     DECIMAL(10,2) NOT NULL,
  qty_received  INT NOT NULL DEFAULT 0,
  qty_defective INT NOT NULL DEFAULT 0,
  FOREIGN KEY (po_id)      REFERENCES purchase_orders(po_id),
  FOREIGN KEY (product_id) REFERENCES products(product_id)
) ENGINE=InnoDB;

CREATE TABLE po_status_history (
  history_id INT AUTO_INCREMENT PRIMARY KEY,
  po_id      INT NOT NULL,
  old_status VARCHAR(30) NULL,
  new_status VARCHAR(30) NOT NULL,
  changed_by INT NOT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  remarks    VARCHAR(255) NOT NULL DEFAULT '',
  FOREIGN KEY (po_id)      REFERENCES purchase_orders(po_id),
  FOREIGN KEY (changed_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE receivings (
  receiving_id  INT AUTO_INCREMENT PRIMARY KEY,
  po_id         INT NOT NULL,
  received_date DATE NOT NULL,
  received_by   INT NOT NULL,
  remarks       VARCHAR(255) NOT NULL DEFAULT '',
  FOREIGN KEY (po_id)       REFERENCES purchase_orders(po_id),
  FOREIGN KEY (received_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE receiving_items (
  receiving_item_id INT AUTO_INCREMENT PRIMARY KEY,
  receiving_id      INT NOT NULL,
  po_item_id        INT NOT NULL,
  qty_received      INT NOT NULL,
  qty_defective     INT NOT NULL DEFAULT 0,
  defect_reason     ENUM('Damaged','Wrong Item','Expired','Other') NULL,
  FOREIGN KEY (receiving_id) REFERENCES receivings(receiving_id),
  FOREIGN KEY (po_item_id)   REFERENCES purchase_order_items(po_item_id)
) ENGINE=InnoDB;

CREATE TABLE supplier_invoices (
  invoice_id      INT AUTO_INCREMENT PRIMARY KEY,
  po_id           INT NOT NULL UNIQUE,
  invoice_number  VARCHAR(50) NOT NULL,
  invoice_date    DATE NOT NULL,
  invoice_amount  DECIMAL(12,2) NOT NULL,
  expected_amount DECIMAL(12,2) NOT NULL,
  is_compliant    TINYINT(1) NOT NULL,
  remarks         VARCHAR(255) NOT NULL DEFAULT '',
  recorded_by     INT NOT NULL,
  FOREIGN KEY (po_id)       REFERENCES purchase_orders(po_id),
  FOREIGN KEY (recorded_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- The five default categories. SMEs can add their own in Category Management.
INSERT INTO categories (category_id, category_name, description, is_default) VALUES
(1, 'Food and Beverages',         'Packaged food, drinks, and condiments', 1),
(2, 'Personal Care',              'Soap, shampoo, toothpaste, and toiletries', 1),
(3, 'Household and Cleaning',     'Detergent, dishwashing liquid, and cleaning tools', 1),
(4, 'School and Office Supplies', 'Paper, pens, notebooks, and folders', 1),
(5, 'Hardware and Construction',  'Nails, tape, paint, and small tools', 1);

-- First Owner account. Username: owner  Password: password  (change it after the first login)
INSERT INTO users (user_id, full_name, username, password_hash, role) VALUES
(1, 'Store Owner', 'owner', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Owner');
