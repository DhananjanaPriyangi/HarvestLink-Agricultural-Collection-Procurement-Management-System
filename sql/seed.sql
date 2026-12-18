-- Demo data. Every demo account uses the password: Leaf@1234
-- Moisture defaults are PLACEHOLDERS: confirm real values with the client (see docs).
USE harvestlink;

INSERT INTO users (id,name,username,password_hash,role,phone) VALUES
(1,'Amara Silva','accountant1','$2y$10$4bNYmA6.YFQMHctQgpTKq.Q4oHBowllbu8KB81Tm1U21ZoAGohWgq','accountant','0771000001'),
(2,'Kasun Perera','agent1','$2y$10$4bNYmA6.YFQMHctQgpTKq.Q4oHBowllbu8KB81Tm1U21ZoAGohWgq','agent','0771000002'),
(3,'Nadeesha Perera','farmer1','$2y$10$4bNYmA6.YFQMHctQgpTKq.Q4oHBowllbu8KB81Tm1U21ZoAGohWgq','farmer','0771000003'),
(4,'Sunil Jayasuriya','farmer2','$2y$10$4bNYmA6.YFQMHctQgpTKq.Q4oHBowllbu8KB81Tm1U21ZoAGohWgq','farmer','0771000004'),
(5,'Amali Fernando','farmer3','$2y$10$4bNYmA6.YFQMHctQgpTKq.Q4oHBowllbu8KB81Tm1U21ZoAGohWgq','farmer','0771000005');

INSERT INTO routes (id,name,zone_code,agent_id,status) VALUES
(1,'Galle North','ZONE-1',2,'collecting'),
(2,'Galle South','ZONE-2',NULL,'not_started'),
(3,'Ratnapura Hills','ZONE-3',NULL,'not_started');

INSERT INTO farmers (id,user_id,route_id,farmer_code,nic,phone,address,bank_name,bank_account) VALUES
(1,3,1,'HL-1042','199012345678','0771000003','12 Temple Rd, Galle','Bank of Ceylon','1234567890'),
(2,4,1,'HL-1043','198523456789','0771000004','5 Lake Rd, Galle','People''s Bank','2345678901'),
(3,5,3,'HL-1044','199234567890','0771000005','8 Hill St, Ratnapura','Sampath Bank','3456789012');

INSERT INTO products (id,name,category,moisture_fresh,moisture_dried) VALUES
(1,'Tea','tea',10.00,3.00),
(2,'Cinnamon','spice',12.00,8.00),
(3,'Cardamom','spice',10.00,8.00),
(4,'Cloves','spice',10.00,8.00),
(5,'Butterfly Pea','herbal_flower',80.00,10.00),
(6,'Hibiscus','herbal_flower',80.00,10.00),
(7,'Jasmine','fragrant_flower',0.00,0.00);

-- Sample rates (illustrative, not market prices). rate_date is fixed so the demo works whenever you import it.
INSERT INTO daily_rates (product_id,rate_date,rate_per_kg,set_by) VALUES
(1,'2026-01-01',120.00,1),
(2,'2026-01-01',850.00,1),
(3,'2026-01-01',2400.00,1),
(4,'2026-01-01',1650.00,1),
(5,'2026-01-01',650.00,1),
(6,'2026-01-01',420.00,1),
(7,'2026-01-01',900.00,1);

-- Sample batches. net_kg / payout_amount follow: net = gross - tare - (gross x moisture%) - coarse
INSERT INTO collections (farmer_id,agent_id,product_id,collected_on,crop_condition,gross_kg,tare_kg,moisture_pct,coarse_kg,net_kg,rate_used,payout_amount) VALUES
(1,2,1,'2026-12-10','fresh',25.50,1.50,10.00,0.50,20.95,120.00,2514.00),
(1,2,2,'2026-12-08','dried',13.00,0.50,8.00,0.00,11.46,850.00,9741.00),
(1,2,1,'2026-12-04','fresh',35.00,1.50,10.00,1.00,29.00,120.00,3480.00),
(2,2,2,'2026-12-09','dried',10.00,0.20,8.00,0.10,8.90,850.00,7565.00),
(2,2,3,'2026-12-05','dried',5.00,0.20,8.00,0.00,4.40,2400.00,10560.00),
(3,2,6,'2026-12-06','dried',4.00,0.10,10.00,0.00,3.50,420.00,1470.00);

INSERT INTO advances (farmer_id,type,amount,given_on,notes,recorded_by) VALUES
(1,'fertilizer',8000.00,'2026-12-02','Urea 4 bags',1),
(2,'cash',5000.00,'2026-12-03','Festival advance',1),
(3,'fertilizer',3500.00,'2026-12-01','NPK 2 bags',1);
