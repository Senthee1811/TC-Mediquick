-- MediQuick Pharmacy - sample data
-- All data is fictional. Demo password for every seeded account: Password123!

SET NAMES utf8mb4;

-- Roles ---------------------------------------------------------------
INSERT INTO roles (id, name, description) VALUES
  (1, 'customer', 'Shops, uploads prescriptions, pays and tracks orders'),
  (2, 'staff',    'Manages products, stock, prescriptions, orders and inquiries'),
  (3, 'admin',    'Everything staff can do, plus users, roles and categories');

INSERT INTO role_permissions (role_id, permission) VALUES
  (2, 'manage_products'), (2, 'manage_stock'), (2, 'verify_prescriptions'),
  (2, 'manage_orders'),   (2, 'answer_inquiries'), (2, 'view_staff_area'),
  (3, 'manage_products'), (3, 'manage_stock'), (3, 'verify_prescriptions'),
  (3, 'manage_orders'),   (3, 'answer_inquiries'), (3, 'view_staff_area'),
  (3, 'manage_users'),    (3, 'manage_roles'),     (3, 'manage_categories');

-- Users ---------------------------------------------------------------
INSERT INTO users (id, role_id, name, email, password_hash, phone, address, is_active) VALUES
  (1, 3, 'Anoma Perera', 'admin@mediquick.lk',
      '$2y$10$32OgHlQVluzzDQdJs34CveO1.ger7oayi744gWSsUIUuAnchlR.sK',
      '0112345678', '14 Galle Road, Colombo 03', 1),
  (2, 2, 'Ruwan Silva', 'staff@mediquick.lk',
      '$2y$10$me5gX.450ur4fNend/ADO.4bgbvD4Ym9L3v7RqbtlV0aIQRt3/8fO',
      '0112345679', '14 Galle Road, Colombo 03', 1),
  (3, 1, 'Nimal Fernando', 'nimal@example.com',
      '$2y$10$LdEdjz3tID6bv51pEQ3pOut.0akFrU.nDK2oVKVsfat1Mau5NWb.W',
      '0771234567', '22/4 Temple Lane, Nugegoda', 1),
  (4, 1, 'Kamala Jayasuriya', 'kamala@example.com',
      '$2y$10$xsHtwxorQ5F4TNIX18/7R.gIDmkPUj2wcd4bGjDAeKiHdgx.s8rAu',
      '0719876543', '5 Lake Drive, Kandy', 1);

-- Categories ----------------------------------------------------------
INSERT INTO categories (id, name, description) VALUES
  (1, 'Pain relief',        'Analgesics and anti-inflammatory medicines'),
  (2, 'Cold and flu',       'Cough syrups, decongestants and lozenges'),
  (3, 'Antibiotics',        'Prescription-only antibacterial medicines'),
  (4, 'Vitamins',           'Supplements and multivitamins'),
  (5, 'Diabetes care',      'Glucose monitoring and diabetes medicines'),
  (6, 'First aid',          'Dressings, antiseptics and bandages'),
  (7, 'Baby and mother',    'Infant and maternal care products'),
  (8, 'Personal care',      'Everyday hygiene and skin products');

-- Products (30) --------------------------------------------------------
INSERT INTO products
 (category_id, name, description, dosage, safety_info, price, stock, reorder_level,
  requires_prescription, expiry_date, is_active) VALUES
 (1,'Paracetamol 500mg (20 tablets)','Everyday pain and fever relief.','1 to 2 tablets every 4 to 6 hours. Maximum 8 tablets in 24 hours.','Do not take with other paracetamol products. Seek advice if you have liver disease.',  120.00, 240, 40, 0, '2028-06-30', 1),
 (1,'Ibuprofen 400mg (20 tablets)','Anti-inflammatory for pain, fever and swelling.','1 tablet up to three times a day, after food.','Not for people with stomach ulcers or severe asthma. Take with food.',             260.00, 180, 30, 0, '2028-03-31', 1),
 (1,'Diclofenac Sodium 50mg (20 tablets)','Stronger anti-inflammatory for joint and back pain.','1 tablet twice a day after food, as prescribed.','Prescription only. Raises cardiovascular risk when used long term.', 410.00, 60, 15, 1, '2027-11-30', 1),
 (1,'Aspirin 75mg (28 tablets)','Low-dose aspirin used for heart protection.','1 tablet daily with food, or as prescribed.','Not for children under 16. Tell your doctor before surgery.',                 185.00, 120, 25, 0, '2028-01-31', 1),
 (1,'Muscle Rub Cream 30g','Topical warming cream for muscle aches.','Apply a thin layer up to three times a day.','External use only. Do not apply to broken skin.',                                   520.00,  75, 15, 0, '2027-09-30', 1),
 (2,'Cetirizine 10mg (10 tablets)','Antihistamine for allergy, sneezing and itchy eyes.','1 tablet at night.','May cause drowsiness. Avoid alcohol.',                                                   140.00, 200, 30, 0, '2028-05-31', 1),
 (2,'Cough Syrup 100ml','Soothing syrup for a dry, tickly cough.','10ml three times a day after meals.','Contains sugar. Not for children under 2 years.',                                            390.00,  95, 20, 0, '2027-12-31', 1),
 (2,'Nasal Decongestant Spray 15ml','Fast relief for a blocked nose.','1 spray in each nostril, twice a day. Maximum 5 days.','Do not use for more than 5 days; rebound congestion may follow.',      480.00,  70, 15, 0, '2027-10-31', 1),
 (2,'Throat Lozenges (16 pack)','Antiseptic lozenges for a sore throat.','Dissolve 1 lozenge every 3 hours.','Not for children under 6 years.',                                                       210.00, 150, 25, 0, '2028-02-28', 1),
 (2,'Vapour Rub 50g','Chest rub that eases night-time congestion.','Rub on chest and back at bedtime.','External use only. Not for children under 2 years.',                                          640.00,  60, 12, 0, '2028-04-30', 1),
 (3,'Amoxicillin 500mg (21 capsules)','Broad-spectrum antibiotic for bacterial infection.','1 capsule three times a day for 7 days, as prescribed.','Prescription only. Finish the full course. Tell staff about penicillin allergy.', 760.00, 48, 12, 1, '2027-08-31', 1),
 (3,'Azithromycin 500mg (3 tablets)','Short-course antibiotic for chest and throat infection.','1 tablet daily for 3 days, as prescribed.','Prescription only. May interact with heart medicines.',  890.00,  36, 10, 1, '2027-07-31', 1),
 (3,'Ciprofloxacin 500mg (10 tablets)','Antibiotic for urinary and gut infections.','1 tablet twice a day, as prescribed.','Prescription only. Avoid strong sunlight and dairy near each dose.',     940.00,  30, 10, 1, '2027-06-30', 1),
 (3,'Metronidazole 400mg (15 tablets)','Antibiotic for dental and gut infections.','1 tablet three times a day, as prescribed.','Prescription only. Do not drink alcohol during the course.',          520.00,  40, 10, 1, '2027-09-30', 1),
 (3,'Cephalexin 250mg Suspension 100ml','Antibiotic suspension for children.','As prescribed by the doctor, by body weight.','Prescription only. Keep refrigerated after mixing; discard after 7 days.', 710.00,  22,  8, 1, '2027-05-31', 1),
 (4,'Vitamin C 1000mg (30 tablets)','Supports immunity and iron absorption.','1 tablet daily with water.','Large doses may upset the stomach.',                                                       680.00, 160, 25, 0, '2028-08-31', 1),
 (4,'Multivitamin Complex (60 tablets)','Daily vitamins and minerals for adults.','1 tablet daily with breakfast.','Not a substitute for a varied diet.',                                            1450.00, 110, 20, 0, '2028-09-30', 1),
 (4,'Vitamin D3 1000IU (30 capsules)','Supports bone and muscle health.','1 capsule daily with food.','Do not exceed the stated dose.',                                                              890.00,  90, 20, 0, '2028-07-31', 1),
 (4,'Calcium + D3 (60 tablets)','Bone health supplement for adults.','1 tablet twice a day with meals.','Take 2 hours apart from antibiotics.',                                                      1180.00,  80, 15, 0, '2028-06-30', 1),
 (4,'Iron + Folic Acid (30 tablets)','Supports red blood cell production.','1 tablet daily after food.','May darken stools. Keep away from children; iron overdose is dangerous.',                     540.00, 100, 20, 0, '2028-03-31', 1),
 (5,'Blood Glucose Test Strips (50)','Test strips for home glucose monitoring.','Use one strip per reading, as directed by the meter.','Check the expiry date; damp strips give wrong readings.',    4200.00,  45, 10, 0, '2027-12-31', 1),
 (5,'Digital Glucose Meter','Home glucose meter with memory for 200 readings.','Follow the device manual.','Clean hands before testing. Not a replacement for lab tests.',                            8900.00,  18,  5, 0, NULL, 1),
 (5,'Metformin 500mg (30 tablets)','First-line medicine for type 2 diabetes.','1 tablet twice a day with meals, as prescribed.','Prescription only. Report persistent vomiting or muscle pain.',       330.00,  55, 15, 1, '2027-10-31', 1),
 (5,'Insulin Syringes 1ml (10 pack)','Single-use syringes for insulin.','One syringe per injection; dispose safely.','Never share syringes. Use a sharps container.',                                 620.00,  65, 15, 0, '2029-01-31', 1),
 (6,'Adhesive Bandages (40 pack)','Assorted plasters for small cuts.','Clean the wound, dry it, then apply.','Change daily or when wet.',                                                             290.00, 140, 25, 0, '2029-06-30', 1),
 (6,'Antiseptic Liquid 100ml','Cleans cuts, grazes and insect bites.','Dilute as printed on the label.','External use only. Avoid the eyes.',                                                         430.00,  85, 20, 0, '2028-11-30', 1),
 (6,'Sterile Gauze Pads (10 pack)','Absorbent dressings for larger wounds.','Apply with clean hands and secure with tape.','Single use. Do not reuse an opened pad.',                                 260.00, 110, 20, 0, '2029-03-31', 1),
 (7,'Infant Paracetamol Suspension 60ml','Fever and pain relief for infants.','By weight and age; read the label or ask the pharmacist.','Use the measuring spoon supplied. Not with other paracetamol products.', 450.00,  70, 15, 0, '2027-11-30', 1),
 (7,'Baby Barrier Cream 100g','Protects against nappy rash.','Apply at each nappy change.','External use only.',                                                                                      780.00,  60, 12, 0, '2028-10-31', 1),
 (8,'Hand Sanitiser 250ml','70% alcohol gel for hand hygiene.','Apply and rub until dry.','Flammable. Keep away from flame and from children.',                                                       390.00, 130, 25, 0, '2028-12-31', 1);

-- One low-stock item so the staff warning is visible in a demo
UPDATE products SET stock = 4 WHERE name LIKE 'Cephalexin%';

-- Sample inquiry -------------------------------------------------------
INSERT INTO inquiries (customer_id, subject, message, status) VALUES
  (3, 'Delivery to Nugegoda', 'How long does delivery usually take to Nugegoda?', 'open');
