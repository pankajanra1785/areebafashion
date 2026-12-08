-- Sample seed data (prefix {{PREFIX}})

INSERT INTO `{{PREFIX}}categories` (`parent_id`,`name`,`slug`,`description`,`sort_order`,`status`) VALUES
(NULL,'Women Kurtis','women-kurtis','Premium kurtis for every occasion',1,1),
(NULL,'Jackets And Coats','jackets-and-coats','Stylish outerwear',2,1),
(NULL,'Women Sweatshirts Hoodies','sweatshirts-hoodies','Trendy layers',3,1),
(NULL,'Trousers Pants','trousers-pants','Comfort everyday fashion',4,1),
(NULL,'Women Dresses','women-dresses','Elegant dresses',5,1),
(NULL,'Tops And Bottom Sets','tops-and-bottom-sets','Coordinated sets',6,1),
(NULL,'Men Polo T-Shirts','men-polo-tshirts','Smart polo styles',7,1),
(NULL,'Kids','kids','Kids collection',8,1);

INSERT INTO `{{PREFIX}}products` (`category_id`,`name`,`slug`,`sku`,`short_description`,`description`,`price`,`compare_price`,`stock`,`image`,`sizes`,`colors`,`brand`,`is_featured`,`is_sale`,`status`,`meta_title`,`meta_description`) VALUES
(1,'Women Purple Printed Sleeveless Tunic Kurti','women-purple-printed-sleeveless-tunic-kurti','AF-KUR-001','Elegant purple printed tunic kurti','Premium printed tunic kurti crafted for everyday elegance. Soft fabric, flattering fit.',499.00,1499.00,50,NULL,'XS,S,M,L,XL','Purple','Areeba Fashion',1,1,1,'Purple Printed Tunic Kurti','Shop Women Purple Printed Sleeveless Tunic Kurti online.'),
(1,'Women Blue Floral Printed Kurta with Palazzo Set','women-blue-floral-printed-kurta-palazzo','AF-KUR-002','Blue floral kurta with palazzo','Complete set with floral print kurta and matching palazzo. Perfect for festive & casual wear.',499.00,1499.00,40,NULL,'S,M,L,XL','Blue','Areeba Fashion',1,1,1,NULL,NULL),
(1,'Navy Blue Printed A-Line Kurti','navy-blue-printed-a-line-kurti','AF-KUR-003','Navy A-line kurti with pink contrast','A-line silhouette with contrast detailing for a refined look.',499.00,1499.00,35,NULL,'S,M,L,XL,XXL','Navy','Areeba Fashion',1,1,1,NULL,NULL),
(1,'Green Printed A-Line Kurti','green-printed-a-line-kurti','AF-KUR-004','Green printed A-line with 3/4 sleeves','Comfortable three-quarter sleeve A-line kurti in fresh green print.',499.00,1499.00,30,NULL,'S,M,L,XL','Green','Areeba Fashion',0,1,1,NULL,NULL),
(2,'Women Solid Black Faux Leather Biker Jacket','black-faux-leather-biker-jacket','AF-JKT-001','Classic black biker jacket','Edgy faux leather biker jacket for a bold street look.',999.00,1999.00,25,NULL,'S,M,L,XL','Black','Areeba Fashion',1,1,1,NULL,NULL),
(2,'Women Brown Sleeveless Puffer Jacket','brown-sleeveless-puffer-jacket','AF-JKT-002','Brown sleeveless puffer','Lightweight sleeveless puffer for layered winter style.',1299.00,NULL,20,NULL,'S,M,L','Brown','Areeba Fashion',1,0,1,NULL,NULL),
(2,'Women Blush Pink Faux Leather Biker Jacket','blush-pink-biker-jacket','AF-JKT-003','Blush pink biker jacket','Soft blush pink faux leather with classic biker details.',1499.00,NULL,18,NULL,'S,M,L,XL','Pink','Areeba Fashion',0,0,1,NULL,NULL),
(3,'Lavender & White Colorblock Hoodie','lavender-white-colorblock-hoodie','AF-HOD-001','Lavender colorblock hoodie','Soft fleece hoodie with modern colorblock design.',549.00,NULL,40,NULL,'S,M,L,XL','Lavender','Areeba Fashion',1,0,1,NULL,NULL),
(3,'Sage Green & White Colorblock Hoodie','sage-green-colorblock-hoodie','AF-HOD-002','Sage green hoodie on sale','Trendy sage colorblock sweatshirt hoodie.',549.00,1549.00,35,NULL,'S,M,L,XL','Sage','Areeba Fashion',1,1,1,NULL,NULL),
(3,'Black & White Colorblock Hoodie','black-white-colorblock-hoodie','AF-HOD-003','Black white colorblock hoodie','Everyday essential colorblock hoodie.',549.00,1549.00,40,NULL,'S,M,L,XL','Black','Areeba Fashion',0,1,1,NULL,NULL),
(4,'Solid Ankle-Length Casual Trousers Pack of 2','ankle-length-casual-trousers-pack','AF-TR-001','Pack of 2 ankle-length trousers','Comfortable ankle-length casual trousers — pack of 2.',549.00,1549.00,60,NULL,'S,M,L,XL','Multi','Areeba Fashion',1,1,1,NULL,NULL),
(4,'Ankle-Length Lounge Pants Pack of 2','lounge-pants-pack-of-2','AF-TR-002','Lounge pants pack of 2','Soft lounge pants for all-day comfort.',549.00,1549.00,45,NULL,'S,M,L,XL','Multi','Areeba Fashion',0,1,1,NULL,NULL),
(5,'Women Animal Print Shirt Dress','animal-print-shirt-dress','AF-DRS-001','Animal print shirt dress','Statement animal print shirt dress for day-to-night looks.',1499.00,2199.00,22,NULL,'S,M,L','Brown','Areeba Fashion',1,1,1,NULL,NULL),
(6,'Maroon Star Print Night Suit Set','maroon-star-night-suit','AF-SET-001','Maroon star print night suit','Soft cotton night suit set with star print.',1299.00,2099.00,30,NULL,'S,M,L,XL','Maroon','Areeba Fashion',1,1,1,NULL,NULL),
(6,'Sky Blue Butterfly Print Night Suit','sky-blue-butterfly-night-suit','AF-SET-002','Butterfly print night suit','Cute butterfly print cotton night suit set.',1299.00,2099.00,28,NULL,'S,M,L,XL','Sky Blue','Areeba Fashion',1,1,1,NULL,NULL),
(6,'Rust Floral Print Peplum Co-Ord Set','rust-floral-peplum-coord','AF-SET-003','Rust floral peplum co-ord','Stylish peplum co-ord set in rust floral print.',1299.00,2099.00,20,NULL,'S,M,L','Rust','Areeba Fashion',1,1,1,NULL,NULL),
(7,'Men Black & White Striped Polo','men-black-white-striped-polo','AF-POL-001','Classic striped polo','Smart casual striped polo t-shirt for men.',639.00,NULL,50,NULL,'M,L,XL,XXL','Black','Areeba Fashion',1,0,1,NULL,NULL),
(7,'Men Navy Blue & White Striped Polo','men-navy-striped-polo','AF-POL-002','Navy striped polo','Navy and white striped polo — office to weekend.',638.00,NULL,45,NULL,'M,L,XL,XXL','Navy','Areeba Fashion',1,0,1,NULL,NULL),
(7,'Men Rust Orange Zip Polo','men-rust-orange-zip-polo','AF-POL-003','Rust orange zip polo','Modern zip polo in rust orange.',649.00,NULL,30,NULL,'M,L,XL','Orange','Areeba Fashion',0,0,1,NULL,NULL);

INSERT INTO `{{PREFIX}}banners` (`title`,`subtitle`,`button_text`,`button_link`,`image`,`sort_order`,`status`) VALUES
('Elegance in Every Thread','Discover premium kurtas, sarees & lehengas crafted for the modern Indian woman.','Shop Collection','shop',NULL,1,1),
('Timeless Bridal Couture','Exquisite lehengas and sarees for your special day.','Shop Bridal','shop',NULL,2,1),
('Up to 40% Off','Limited time offers on bestsellers. Free shipping over ₹5,000.','Shop Sale','shop?sale=1',NULL,3,1);

INSERT INTO `{{PREFIX}}pages` (`title`,`slug`,`content`,`meta_title`,`meta_description`,`status`) VALUES
('About Us','about','<p>Born from a passion for Indian craftsmanship and contemporary design, Areeba Fashion brings together the finest fabrics, intricate embellishments, and modern silhouettes. Every piece tells a story of elegance, empowering women to express their unique style with confidence.</p>','About Areeba Fashion','Our story — premium Indian fashion.',1),
('Shipping Policy','shipping-policy','<p>We offer free shipping on orders over ₹5,000 across India. Standard delivery takes 5–7 business days. You will receive tracking details once your order is shipped.</p>','Shipping Policy',NULL,1),
('Returns & Exchanges','returns','<p>Easy returns within 7 days of delivery for unused items with tags intact. Refunds are processed to the original payment method within 5–7 business days after we receive the return.</p>','Returns Policy',NULL,1),
('Privacy Policy','privacy','<p>We respect your privacy. Your personal data is used only to process orders and improve your shopping experience. We do not sell your information to third parties.</p>','Privacy Policy',NULL,1),
('Terms & Conditions','terms','<p>By shopping on this website you agree to our terms of sale, shipping, and return policies. Prices and availability are subject to change without notice.</p>','Terms',NULL,1),
('Size Guide','size-guide','<p>All measurements are in inches.</p><table border=\"1\" cellpadding=\"8\"><tr><th>Size</th><th>Bust</th><th>Waist</th><th>Hip</th></tr><tr><td>XS</td><td>32</td><td>24</td><td>34</td></tr><tr><td>S</td><td>34</td><td>26</td><td>36</td></tr><tr><td>M</td><td>36</td><td>28</td><td>38</td></tr><tr><td>L</td><td>38</td><td>30</td><td>40</td></tr><tr><td>XL</td><td>40</td><td>32</td><td>42</td></tr><tr><td>XXL</td><td>42</td><td>34</td><td>44</td></tr></table>','Size Guide',NULL,1),
('Contact Us','contact','<p>Email: support@areebafashion.com<br>Phone: +91 7210566451<br>Address: i-6 Ground floor Abul Fazal enclave part -1 near thokar no -4 Jamia nagar New Delhi -110025</p><p>Mon–Sat: 10AM – 8PM</p>','Contact',NULL,1);

INSERT INTO `{{PREFIX}}coupons` (`code`,`type`,`value`,`min_order`,`usage_limit`,`status`) VALUES
('WELCOME10','percent',10,999,1000,1),
('FLAT200','fixed',200,1999,500,1);
