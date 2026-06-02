CREATE DATABASE IF NOT EXISTS nurse_inventory_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nurse_inventory_db;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','nurse') NOT NULL DEFAULT 'nurse',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(50) NOT NULL,
  table_name VARCHAR(100) NOT NULL,
  record_id INT NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_table_record (table_name, record_id),
  INDEX idx_audit_created_at (created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_no VARCHAR(50) NULL UNIQUE,
  surname VARCHAR(100) NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  gender VARCHAR(20) NULL,
  section VARCHAR(120) NULL,
  office_assignment VARCHAR(150) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_employee_name (surname, first_name),
  INDEX idx_employee_section (section)
);


INSERT INTO users (full_name, username, password, role)
SELECT 'System Administrator', 'admin', '$2y$10$/BhsfivCj4KwZARw4kvwduUbS7sZyky/2fKBUimymZD1UAB8qojcq', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username='admin');
-- Default login: admin / admin123

CREATE TABLE IF NOT EXISTS consultation_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS interventions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS diagnoses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  diagnosis_name VARCHAR(191) NOT NULL,
  diagnosis_code VARCHAR(50) NULL,
  UNIQUE KEY unique_diagnosis (diagnosis_name, diagnosis_code)
);

CREATE TABLE IF NOT EXISTS medicines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  medicine_name VARCHAR(191) NOT NULL UNIQUE,
  current_stock INT NOT NULL DEFAULT 0,
  reorder_level INT NOT NULL DEFAULT 10,
  unit VARCHAR(50) DEFAULT 'pcs',
  batch_number VARCHAR(100) NULL,
  supplier VARCHAR(191) NULL,
  expiration_date DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS medicine_stock_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  medicine_id INT NOT NULL,
  action_type ENUM('ADD','DEDUCT','RETURN','ADJUST') NOT NULL,
  quantity INT NOT NULL,
  previous_stock INT NULL,
  new_stock INT NULL,
  reference_type VARCHAR(50) NULL,
  reference_id INT NULL,
  remarks VARCHAR(255) NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS consultation_entries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  consultation_no VARCHAR(50) NULL,
  date_of_consultation DATE NOT NULL,
  consultation_time TIME NULL,
  nwr_wr VARCHAR(20) NULL,
  consultation_type VARCHAR(100) NULL,
  employee_no VARCHAR(50) NULL,
  surname VARCHAR(100) NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  section VARCHAR(120) NULL,
  gender VARCHAR(20) NULL,
  office_assignment VARCHAR(150) NULL,
  chief_complaint_1 VARCHAR(191) NULL,
  chief_complaint_2 VARCHAR(191) NULL,
  diagnosis_1 VARCHAR(191) NULL,
  diagnosis_2 VARCHAR(191) NULL,
  intervention_1 VARCHAR(150) NULL,
  intervention_2 VARCHAR(150) NULL,
  date_sl_from DATE NULL,
  date_sl_to DATE NULL,
  no_of_days_sl DECIMAL(5,2) DEFAULT 0,
  seen_by_doctor VARCHAR(100) NULL,
  remarks TEXT NULL,
  clinic_time_out TIME NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS consultation_medicines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  consultation_id INT NOT NULL,
  medicine_id INT NOT NULL,
  quantity_used INT NOT NULL,
  FOREIGN KEY (consultation_id) REFERENCES consultation_entries(id) ON DELETE CASCADE,
  FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE RESTRICT
);

INSERT IGNORE INTO consultation_types (name) VALUES ('In-Patient');
INSERT IGNORE INTO consultation_types (name) VALUES ('Tele-consult');
INSERT IGNORE INTO interventions (name) VALUES ('-');
INSERT IGNORE INTO interventions (name) VALUES ('Consultation');
INSERT IGNORE INTO interventions (name) VALUES ('Medicine');
INSERT IGNORE INTO interventions (name) VALUES ('Clinic Rest');
INSERT IGNORE INTO interventions (name) VALUES ('Sent Home');
INSERT IGNORE INTO interventions (name) VALUES ('Fit to work');
INSERT IGNORE INTO interventions (name) VALUES ('Referred to company doctor');
INSERT IGNORE INTO interventions (name) VALUES ('Follow-up consult');
INSERT IGNORE INTO interventions (name) VALUES ('NURSE DIANA');
INSERT IGNORE INTO interventions (name) VALUES ('PAGARA,MD');
INSERT IGNORE INTO interventions (name) VALUES ('BRION, MD');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('In-Patient', '');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Tele-consult', '');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Allergy', '100');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Dermatoses', '101');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Infection as folliculitis/ abscess/ paronychia', '102');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Cellulitis', '103');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Impetigo', '104');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Contact Dermatitis', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Eczema', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Tension headache', '200');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Migraine headache', '201');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Head injury', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Mental Health Problem', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Error of Refraction', '300');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Bacterial/Viral Conjunctivitis', '301');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Cataract', '302');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Eye irritation', '303');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Stye', '304');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Eye contusion', '305');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Dry eyes syndrome', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Eye Muscle Strain', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Gingivitis', '400');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Herpes Labiales/nasalis', '401');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Otitis Media/Externa', '402');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Deafness', '403');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Vertigo', '404');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Rhinitis/Colds', '405');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Nasal Polyps', '406');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Sinusitis', '407');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Tonsillopharyngitis', '408');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Laryngitis/Pharyngitis', '409');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Toothache', '410');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Dental Concern', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Temporomandibular Joint Disorder', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: TIA', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Epixtasis', '411');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Bronchitis', '500');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Bronchial Asthma', '501');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Pneumonia', '502');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Tuberculosis', '503');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Pneumoconiosos', '504');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: URTI', '505');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: SVI', '506');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Pneumothorax', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Covid 19', '507');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('HEART AND BLOOD VESSEL', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Hypertension', '600');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Hypotension', '601');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Angina Pectoris', '602');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Myocardial Infarction', '603');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Vascular disturbances in extremeties due to continuos vibration', '604');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Cardiac Dysrhytmia', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others:NCA', '605');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Gastroenteritis/Diarrhea', '700');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Amoebiasis', '701');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Gastritis/Hyperacidity/PUD', '702');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Appendicitis', '703');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Infectious Hepatitis', '704');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Liver Cirrhosis', '705');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Hepatic Absecess', '706');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Cancer (Hepatic/Gastric)', '707');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Ulcer', '708');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Gallbladder stone', '709');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Constipation / Hemmorrhoids', '710');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Acute Proctotitis', '711');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Anal Fistula / Fistulectomy', '712');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Fatty Liver', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Abdominal Pain', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Cholelithiasis', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Gastroesophageal Reflux', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Urinary Tract Infection', '800');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Stones', '801');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Cancer', '802');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Scrotal pain', '803');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('REPRODUCTIVE', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Dysmenorrhea', '900');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Infection (Cervicitis)', '901');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('(Vaginitis)', '902');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Abortion (Spontaneous)', '903');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('(Threatened)', '904');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Hyperemesis Gravidarum', '905');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Uterine Tumors/Abrnormal bleeding', '906');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Cervical Polyp/Cancer', '907');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Ovarian Cyst/Tumors/Mass', '908');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Sexually-Transmitted Diseases', '909');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Hernia (Inguinal)', '910');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('(Femoral)', '911');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Pregnancy related', '912');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Hypogastric pain, other', '913');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Neuromuscular/Skeletal/Joints', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Peripheral Neuritis', '1000');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Torticollis', '1001');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Arthritis/Uric acid/Gout', '1002');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Body pain/Musculoskeletal strain', '1003');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Cysts', '1004');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Slip disc', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Soft tissue Neoplasm', '1005');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Costocondritis', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Tendonitis', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Sciatica', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Cervicogenic Headache', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Lymphatics and Circulatory', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Anemia', '2000');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Leukemia', '2001');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Cerebrovascular Accidents', '2002');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Lymphadenitis', '2003');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Lymphoma', '2004');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Dyslipidemia', '2005');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Dengue Fever', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Hypercholesteronemia', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Diabetes Mellitus', '2006');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Other: Hypothyroidism', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Infectious Diseases', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Influenza', '3000');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Typhoid/Paratyphoid Fever', '3001');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Cholera', '3002');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Measles', '3003');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Mumps', '3004');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Tetanus', '3005');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Malaria', '3006');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Schistosmiasis', '3007');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Herpes Zoster', '3008');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Chicken Pox', '3009');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('German Measles', '3010');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Rabies/Bite', '3011');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Viral Exanthem', '3012');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Disease due to Physical Environment (Non work related)', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Superficial injuries and open wounds', '4000');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Fractures', '4001');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Dislocations, sprains and strains', '4002');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Traumatic amputations', '4003');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Concussions and internal injuries', '4004');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Burns, corrosions, scalds and frostbites', '4005');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Acute poisoning and infections', '4006');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Foreign body in the eye/ear/throat/hand', '4007');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Motorcycle/Vehicular accident injuries (Personal time)', '4008');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Soft tissue injury', '4009');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Others: Vaccine Side Effect', '4010');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Occupational injuries and diseases', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Occupational dermatitis (includes skin conditions due to chemical agents which are skin irritants and sensitizers', '5000');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Occupational asthma (due to exposure to allergenic particles in the working environment)', '5001');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Acute poisonings (due to exposure to toxic chemical substances)', '5002');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Heat strokes, cramps, exhaustion (due to exposure to excessive heat)', '5003');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Chilblain, frostbite, freezing (due to exposure to escessive cold)', '5004');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Deafness (loss of or decreased hearing due to excessive exopsure to noise)', '5005');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Tuberculosis (infections due to mycobacterium tuberculosis)', '5006');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Other infections (due to exposure to biologic hazards/agents e.g.,anthrax, brucellosis, leptospirosis, tetanus, ornithosis, rabies, viral encephalitis, viral hemorrhagic fevers, heapatitis ABCD, HIV, mycoses, protozoal and parasitic diseases)', '5007');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Cataract (due to exposure to glare of or rays from molten glass or red hot metal)', '5008');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Cardio vascular diseases (cardiac injury or acute attack precipitated bby unuasual strains of work)', '5009');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Essential hypertension (primary hypertension that causes impairment of function of kidneys, ears, and brain resulting in permanent disability)', '5010');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Peptic ulcer (due to prolonged emotional or physical stress at work)', '5011');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Work related musculoskeletal disorders (carpal tunnel syndrome, shoulder tendinitis, back pain, neck shoulder pain)', '5012');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Disease due to Physical Environment (work related)', '-');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Superficial injuries and open wounds', '6000');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Fractures', '6001');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Dislocations, sprains and strains', '6002');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Traumatic amputations', '6003');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Concussions and internal injuries', '6004');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Burns, corrosions, scalds and frostbites', '6005');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Acute poisoning and infections', '6006');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Foreign body in the eye', '6007');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Motorcycle/Vehicular accident injuries', '6008');
INSERT IGNORE INTO diagnoses (diagnosis_name, diagnosis_code) VALUES ('Chemical exposure (Eye)', '6009');
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('-', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Ambroxol HCl 30 mg', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Amoxicillin', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Ascorbic Acid 500mg (Ritemed) - 100 tabs/bottle', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Bactidol gargle 500 ml', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Band Aid (Plastic strips)', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Betahistine dihydrochloride 16mg/tablet', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Bioflu', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Caladryl onitment', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Calmoseptine', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Cefalexin', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Celecoxib', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Celestamine tablet', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Cetirizine', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Clobetasol propionate 500mcg/g (5g)', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Clonidine 75mcg', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Cloxacillin', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('D5LR 500 ml', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Decolgen (no-drowse) 25mg/500mg', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Difflam', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Diphenhydramine 50 mg/amp', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Diphenhydramine HCL', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Domperidone', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Elastic Bandage - 3 inches (Flesh)', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Elastic Bandage - 6 inches (Flesh)', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Erceflora', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Felodipine 5mg/tab', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Gauze 2x2 Sterile', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Gauze 4x4 Sterile', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Gaviscon', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Hidrasec', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Hydrite tablet', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Hyoscine N- Butylbromide 10 mg/tab', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Ibuprofen 200mg caplet', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Isordil 5mg/tab SL', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('kremil s advance', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Kremil-S chewable tablet', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Lidocaine (Xylocaine) 2%/5ml (10ml)', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Loperamide 2mg/tab', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Loratadine 10 mg', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Meclizine 25mg chewable tablet', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Mefenamic Acid 500mg', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Metoclopramide 10mg/tab', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Multivitamins', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Myonal', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Nasal Cannula', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Nebulizer', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Nebulizing Kit', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Needle Syringe 3 cc', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Norgesic Forte', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Omeprazole', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Paracetamol 500mg/tab', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Paracetamol Ibuprofen 325mg/200mg capsule', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('PNSS 500ml', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Pregnancy Kit', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Ranitidine 150mg', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Salbutamol 1mg/ml solution for inhalation', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Salbutamol 2mg/tab', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Salonpas', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Sinecod Forte', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Sinupret', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Strepsil Lozenges', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Tranexamic Acid 500mg/cap', 0, 10);
INSERT IGNORE INTO medicines (medicine_name, current_stock, reorder_level) VALUES ('Venoclysis IV tubing (butterfly)', 0, 10);
