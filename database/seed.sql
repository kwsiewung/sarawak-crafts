INSERT INTO categories
(category_name, description)
VALUES
('Pua Kumbu', 'Traditional Iban woven textiles'),
('Beadwork', 'Handmade Sarawak bead crafts'),
('Wood Carvings', 'Traditional carved craft products'),
('Pottery', 'Sarawak pottery and ceramic products');

INSERT INTO users
(
full_name,
email,
contact_number,
address_line,
postcode,
city,
state,
password_hash,
role
)
VALUES
(
'System Admin',
'admin@gmail.com',
'0123456789',
'Admin Office',
'93000',
'Kuching',
'Sarawak',
'$2y$10$o8VqIGTjJX8lgGaLB.GeqOD1OliePdS5C1wOOjENEFeiHQPQG1ITW',
'admin'
);

INSERT INTO users
(
full_name,
email,
contact_number,
address_line,
postcode,
city,
state,
password_hash,
role
)
VALUES
(
'Test Member',
'member@gmail.com',
'0131111111',
'Member Address',
'97000',
'Bintulu',
'Sarawak',
'$2y$10$examplehashedpassword',
'member'
);

INSERT INTO products
(category_id, product_name, description, price, stock_quantity, image_path)
VALUES

(1,'Pua Kumbu Heritage','Traditional Iban woven textile.',199.00,10,'uploads/products/pua1.png'),
(1,'Pua Kumbu Sunrise Pattern','Handwoven textile with sunrise motif.',210.00,8,'uploads/products/pua2.png'),
(1,'Pua Kumbu River Motif','Inspired by Sarawak rivers.',205.00,12,'uploads/products/pua3.png'),
(1,'Pua Kumbu Traditional Red','Classic red pua kumbu design.',220.00,5,'uploads/products/pua4.png'),
(1,'Pua Kumbu Festival Edition','Special festival pattern.',250.00,4,'uploads/products/pua5.png'),

(2,'Traditional Beaded Necklace','Handmade bead necklace.',45.00,20,'uploads/products/bead1.png'),
(2,'Dayak Beaded Bracelet','Traditional Dayak bracelet.',30.00,25,'uploads/products/bead2.png'),
(2,'Handmade Bead Earrings','Colorful handmade earrings.',25.00,30,'uploads/products/bead3.png'),
(2,'Sarawak Bead Keychain','Decorative keychain.',15.00,40,'uploads/products/bead4.png'),
(2,'Traditional Bead Brooch','Traditional bead brooch.',28.00,18,'uploads/products/bead5.png'),

(3,'Wooden Hornbill Sculpture','Hornbill wood carving.',120.00,7,'uploads/products/wood1.png'),
(3,'Traditional Wooden Shield','Decorative tribal shield.',180.00,5,'uploads/products/wood2.png'),
(3,'Engraved Bamboo Ornament','Handcrafted bamboo decor.',40.00,15,'uploads/products/wood3.png'),
(3,'Wood Carved Tribal Mask','Traditional decorative mask.',95.00,8,'uploads/products/wood4.png'),
(3,'Handcrafted Wooden Keyholder','Wooden key holder.',35.00,20,'uploads/products/wood5.png'),

(4,'Traditional Clay Pot','Handmade clay pot.',55.00,12,'uploads/products/pot1.png'),
(4,'Decorative Pottery Vase','Traditional vase.',65.00,9,'uploads/products/pot2.png'),
(4,'Ceramic Serving Bowl','Craft ceramic bowl.',38.00,15,'uploads/products/pot3.png'),
(4,'Handcrafted Flower Pot','Pottery flower pot.',42.00,18,'uploads/products/pot4.png'),
(4,'Traditional Water Jug','Ceramic water jug.',75.00,10,'uploads/products/pot5.png');
