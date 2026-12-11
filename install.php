<?php require 'lib.php';
$m='';
try{
$ex=false;try{$ex=(int)q("SELECT COUNT(*) FROM admins")->fetchColumn()>0;}catch(Exception $e){}
if($ex){exit('Already installed. Delete install.php from the server.');}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 $n=trim($_POST['name']);$e=trim($_POST['email']);$p=$_POST['pass'];
 if(!filter_var($e,FILTER_VALIDATE_EMAIL)||strlen($p)<8||!$n)$m='Enter name, valid email and a password of 8+ characters.';
 else{
 $s=["CREATE TABLE IF NOT EXISTS admins(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100),email VARCHAR(150) UNIQUE,pass VARCHAR(255),role ENUM('super','manager','staff') DEFAULT 'staff')",
 "CREATE TABLE IF NOT EXISTS categories(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120),slug VARCHAR(140) UNIQUE)",
 "CREATE TABLE IF NOT EXISTS products(id INT AUTO_INCREMENT PRIMARY KEY,category_id INT NULL,name VARCHAR(200),slug VARCHAR(220) UNIQUE,description TEXT,price DECIMAL(12,2) DEFAULT 0,sale_price DECIMAL(12,2) DEFAULT 0,stock INT DEFAULT 0,active TINYINT DEFAULT 1,trending TINYINT DEFAULT 0,new_arrival TINYINT DEFAULT 0,hot_deal TINYINT DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL)",
 "CREATE TABLE IF NOT EXISTS product_images(id INT AUTO_INCREMENT PRIMARY KEY,product_id INT,file VARCHAR(100),FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE)",
 "CREATE TABLE IF NOT EXISTS orders(id INT AUTO_INCREMENT PRIMARY KEY,ref VARCHAR(20) UNIQUE,name VARCHAR(120),phone VARCHAR(30),email VARCHAR(150),method VARCHAR(20),address TEXT,notes TEXT,total DECIMAL(12,2),status VARCHAR(30) DEFAULT 'pending',pay_status VARCHAR(20) DEFAULT 'unpaid',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,customer_id INT NULL,INDEX(customer_id))",
 "CREATE TABLE IF NOT EXISTS order_items(id INT AUTO_INCREMENT PRIMARY KEY,order_id INT,product_id INT,name VARCHAR(200),price DECIMAL(12,2),qty INT,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE)",
 "CREATE TABLE IF NOT EXISTS enquiries(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120),email VARCHAR(150),phone VARCHAR(30),message TEXT,handled TINYINT DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
 "CREATE TABLE IF NOT EXISTS settings(k VARCHAR(80) PRIMARY KEY,v TEXT)",
 "CREATE TABLE IF NOT EXISTS customers(id INT AUTO_INCREMENT PRIMARY KEY,phone VARCHAR(20) NOT NULL UNIQUE,email VARCHAR(150) NULL UNIQUE,name VARCHAR(120) NULL,pass VARCHAR(255) NOT NULL,fails INT NOT NULL DEFAULT 0,locked_until DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,last_login DATETIME NULL)",
 "CREATE TABLE IF NOT EXISTS customer_wishlist(customer_id INT NOT NULL,product_id INT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(customer_id,product_id))",
 "CREATE TABLE IF NOT EXISTS customer_tokens(id INT AUTO_INCREMENT PRIMARY KEY,customer_id INT NOT NULL,selector CHAR(24) NOT NULL UNIQUE,token_hash CHAR(64) NOT NULL,expires_at DATETIME NOT NULL,INDEX(customer_id))",
 "CREATE TABLE IF NOT EXISTS banners(id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(160),subtitle VARCHAR(255),cta_text VARCHAR(60),cta_url VARCHAR(255),image VARCHAR(150),sort INT DEFAULT 0,active TINYINT DEFAULT 1)"];
 foreach($s as $x)db()->exec($x);
 q("INSERT INTO admins(name,email,pass,role) VALUES(?,?,?,'super')",[$n,$e,password_hash($p,PASSWORD_DEFAULT)]);
 foreach(['Televisions','Refrigerators & Freezers','Washing Machines','Kitchen Appliances','Home Care & Cleaning'] as $c)q("INSERT IGNORE INTO categories(name,slug) VALUES(?,?)",[$c,slug($c)]);
 q("INSERT INTO banners(title,subtitle,cta_text,cta_url,image,sort) VALUES('Black November Is Here','Big savings on TVs, fridges and washing machines all month.','Shop Deals','/shop.php?flag=hot_deal','assets/img/hero1.webp',1),('Everything For Your Home','Premium appliances, delivered or collected at Dynamic Mall.','Browse Shop','/shop.php','assets/img/hero2.webp',2)");
 exit('<h2>Installed.</h2><p>DELETE install.php now, then <a href="/admin/">log in to admin</a>.</p>');}}
}catch(Exception $x){$m='Error: '.$x->getMessage();}
?><!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="<?=asset('/assets/style.css')?>"><body class="login"><form method="post" class="box"><h2>Install Urban Source</h2><p class="er"><?=h($m)?></p><?=tk()?><label>Your name<input name="name" required></label><label>Admin email<input name="email" type="email" required></label><label>Password (8+)<input name="pass" type="password" required></label><button class="btn">Install</button></form>
