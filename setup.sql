-- ============================================================
-- Bus Station Management System - Database Setup
-- Generated from user-provided SQL schema
-- ============================================================

-- Create the database
CREATE DATABASE IF NOT EXISTS bus_station_db;
USE bus_station_db;

-- ============================================================
-- CORE TABLES
-- ============================================================

-- EMPLOYEE (superclass)
CREATE TABLE IF NOT EXISTS Employee (
    Emp_ID INT PRIMARY KEY,
    Phone VARCHAR(20),
    Email VARCHAR(100) UNIQUE,
    Password VARCHAR(255),
    Role VARCHAR(50),
    Name VARCHAR(100),
    National_ID VARCHAR(30),
    Age INT,
    Gender VARCHAR(10)
);

-- Employee Subclasses (Total, Disjoint)
CREATE TABLE IF NOT EXISTS Driver (
    Emp_ID INT PRIMARY KEY,
    License VARCHAR(50),
    Employee_Name VARCHAR(100),
    Phone VARCHAR(20),
    FOREIGN KEY (Emp_ID) REFERENCES Employee(Emp_ID)
);

CREATE TABLE IF NOT EXISTS Mechanic (
    Emp_ID INT PRIMARY KEY,
    Exp_Years INT,
    Specialty VARCHAR(100),
    FOREIGN KEY (Emp_ID) REFERENCES Employee(Emp_ID)
);

CREATE TABLE IF NOT EXISTS Manager (
    Emp_ID INT PRIMARY KEY,
    Dept VARCHAR(50),
    FOREIGN KEY (Emp_ID) REFERENCES Employee(Emp_ID)
);

-- BUS (superclass)
CREATE TABLE IF NOT EXISTS Bus (
    Plate_Num VARCHAR(20) PRIMARY KEY,
    Model VARCHAR(50),
    Capacity INT
);

-- Bus Subclasses (Partial, Overlapping)
CREATE TABLE IF NOT EXISTS Minibus (
    Plate_Num VARCHAR(20) PRIMARY KEY,
    Max_Pass INT,
    FOREIGN KEY (Plate_Num) REFERENCES Bus(Plate_Num)
);

CREATE TABLE IF NOT EXISTS Standard (
    Plate_Num VARCHAR(20) PRIMARY KEY,
    Route_Type VARCHAR(50),
    FOREIGN KEY (Plate_Num) REFERENCES Bus(Plate_Num)
);

CREATE TABLE IF NOT EXISTS Articulated (
    Plate_Num VARCHAR(20) PRIMARY KEY,
    Hinge_Count INT,
    FOREIGN KEY (Plate_Num) REFERENCES Bus(Plate_Num)
);

-- STATION
CREATE TABLE IF NOT EXISTS Station (
    Station_ID INT PRIMARY KEY,
    Name VARCHAR(100),
    Phone_Num VARCHAR(20),
    City VARCHAR(50),
    Street VARCHAR(100)
);

-- ROUTE
CREATE TABLE IF NOT EXISTS Route (
    Route_ID INT PRIMARY KEY,
    Distance FLOAT,
    Start_Station_ID INT,
    FOREIGN KEY (Start_Station_ID) REFERENCES Station(Station_ID)
);

-- MAINTENANCE
CREATE TABLE IF NOT EXISTS Maintenance (
    Record_ID INT PRIMARY KEY,
    Cost DECIMAL(10,2),
    Service_Type VARCHAR(50),
    Date DATE,
    Route_ID INT,
    FOREIGN KEY (Route_ID) REFERENCES Route(Route_ID)
);

-- TRIP
CREATE TABLE IF NOT EXISTS Trip (
    Trip_ID INT PRIMARY KEY,
    Date DATE,
    Dep_Time TIME,
    Arrival_Time TIME DEFAULT '00:00:00',
    Route_ID INT,
    Price DECIMAL(10,2) DEFAULT 0.00,
    Emp_ID INT DEFAULT NULL,
    FOREIGN KEY (Route_ID) REFERENCES Route(Route_ID),
    FOREIGN KEY (Emp_ID) REFERENCES Employee(Emp_ID)
);

-- PASSENGER (superclass)
CREATE TABLE IF NOT EXISTS Passenger (
    Passenger_ID INT PRIMARY KEY,
    First_Name VARCHAR(50),
    Last_Name VARCHAR(50),
    Username VARCHAR(50) UNIQUE,
    Phone VARCHAR(20),
    Email VARCHAR(100) UNIQUE,
    Password VARCHAR(255),
    Gender VARCHAR(10),
    National_ID VARCHAR(14) UNIQUE
);

-- Passenger Subclasses (Total, Disjoint)
CREATE TABLE IF NOT EXISTS Regular (
    Passenger_ID INT PRIMARY KEY,
    Loyalty_Pts INT,
    FOREIGN KEY (Passenger_ID) REFERENCES Passenger(Passenger_ID)
);

CREATE TABLE IF NOT EXISTS VIP (
    Passenger_ID INT PRIMARY KEY,
    VIP_Level VARCHAR(50),
    FOREIGN KEY (Passenger_ID) REFERENCES Passenger(Passenger_ID)
);

-- TICKET
CREATE TABLE IF NOT EXISTS Ticket (
    Ticket_ID INT PRIMARY KEY,
    Seat_Num INT,
    Trip_ID INT,
    FOREIGN KEY (Trip_ID) REFERENCES Trip(Trip_ID)
);

-- PAYMENT
CREATE TABLE IF NOT EXISTS Payment (
    Payment_ID INT PRIMARY KEY,
    Amount DECIMAL(10,2),
    Method VARCHAR(50),
    Timestamp DATETIME,
    Ticket_ID INT UNIQUE,
    FOREIGN KEY (Ticket_ID) REFERENCES Ticket(Ticket_ID)
);

-- ============================================================
-- RELATIONSHIP TABLES
-- ============================================================

-- Driver — Drives — Bus (M:N)
CREATE TABLE IF NOT EXISTS Drives (
    Emp_ID INT,
    Plate_Num VARCHAR(20),
    PRIMARY KEY (Emp_ID, Plate_Num),
    FOREIGN KEY (Emp_ID) REFERENCES Employee(Emp_ID),
    FOREIGN KEY (Plate_Num) REFERENCES Bus(Plate_Num)
);

-- Bus — Works_At — Station (M:N)
CREATE TABLE IF NOT EXISTS Works_At (
    Plate_Num VARCHAR(20),
    Station_ID INT,
    PRIMARY KEY (Plate_Num, Station_ID),
    FOREIGN KEY (Plate_Num) REFERENCES Bus(Plate_Num),
    FOREIGN KEY (Station_ID) REFERENCES Station(Station_ID)
);

-- Route — Follows — Station (M:N)
CREATE TABLE IF NOT EXISTS Follows (
    Route_ID INT,
    Station_ID INT,
    PRIMARY KEY (Route_ID, Station_ID),
    FOREIGN KEY (Route_ID) REFERENCES Route(Route_ID),
    FOREIGN KEY (Station_ID) REFERENCES Station(Station_ID)
);

-- Passenger — Purchases — Ticket (M:N)
CREATE TABLE IF NOT EXISTS Purchases (
    Passenger_ID INT,
    Ticket_ID INT,
    PRIMARY KEY (Passenger_ID, Ticket_ID),
    FOREIGN KEY (Passenger_ID) REFERENCES Passenger(Passenger_ID),
    FOREIGN KEY (Ticket_ID) REFERENCES Ticket(Ticket_ID)
);

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Stations
INSERT INTO Station VALUES (1, 'Central Station', '555-0101', 'Cairo', '15 Tahrir St');
INSERT INTO Station VALUES (2, 'North Terminal', '555-0102', 'Alexandria', '22 Corniche Rd');
INSERT INTO Station VALUES (3, 'East Hub', '555-0103', 'Luxor', '8 Nile Ave');
INSERT INTO Station VALUES (4, 'South Gate', '555-0104', 'Aswan', '3 Dam Rd');
INSERT INTO Station VALUES (5, 'West Point', '555-0105', 'Giza', '41 Pyramid St');
INSERT INTO Station VALUES (6, 'Downtown Depot', '555-0106', 'Cairo', '99 Ramses Blvd');

-- Routes
INSERT INTO Route VALUES (1, 220.5, 1);
INSERT INTO Route VALUES (2, 680.0, 1);
INSERT INTO Route VALUES (3, 130.0, 2);
INSERT INTO Route VALUES (4, 870.0, 3);
INSERT INTO Route VALUES (5, 45.0, 5);

-- Route-Station relationships (Follows)
INSERT INTO Follows VALUES (1, 1);
INSERT INTO Follows VALUES (1, 2);
INSERT INTO Follows VALUES (2, 1);
INSERT INTO Follows VALUES (2, 3);
INSERT INTO Follows VALUES (2, 4);
INSERT INTO Follows VALUES (3, 2);
INSERT INTO Follows VALUES (3, 6);
INSERT INTO Follows VALUES (4, 3);
INSERT INTO Follows VALUES (4, 4);
INSERT INTO Follows VALUES (5, 5);
INSERT INTO Follows VALUES (5, 1);

-- Buses
INSERT INTO Bus VALUES ('ABC-1234', 'Mercedes Sprinter', 18);
INSERT INTO Bus VALUES ('DEF-5678', 'Volvo 9700', 55);
INSERT INTO Bus VALUES ('GHI-9012', 'MAN Lion City', 42);
INSERT INTO Bus VALUES ('JKL-3456', 'Scania Citywide', 65);
INSERT INTO Bus VALUES ('MNO-7890', 'Toyota Coaster', 22);
INSERT INTO Bus VALUES ('PQR-1122', 'BYD K9', 38);

-- Bus subclasses
INSERT INTO Minibus VALUES ('ABC-1234', 18);
INSERT INTO Minibus VALUES ('MNO-7890', 22);
INSERT INTO Standard VALUES ('DEF-5678', 'Intercity');
INSERT INTO Standard VALUES ('GHI-9012', 'Urban');
INSERT INTO Standard VALUES ('PQR-1122', 'Suburban');
INSERT INTO Articulated VALUES ('JKL-3456', 2);

-- Bus-Station relationships (Works_At)
INSERT INTO Works_At VALUES ('ABC-1234', 1);
INSERT INTO Works_At VALUES ('DEF-5678', 1);
INSERT INTO Works_At VALUES ('DEF-5678', 2);
INSERT INTO Works_At VALUES ('GHI-9012', 2);
INSERT INTO Works_At VALUES ('JKL-3456', 3);
INSERT INTO Works_At VALUES ('MNO-7890', 5);
INSERT INTO Works_At VALUES ('PQR-1122', 6);

-- Employees (Emp_ID, Phone, Email, Password, Role, Name, National_ID, Age, Gender)
-- Password hash for 'password123' — regenerate via migrate.php for production
INSERT INTO Employee (Emp_ID, Phone, Email, Role, Name, National_ID, Age, Gender) VALUES
    (1, '555-1001', 'emp1@transithub.com', 'Driver',   'Ali Mohamed',    'EMP-NID-001', 35, 'Male'),
    (2, '555-1002', 'emp2@transithub.com', 'Driver',   'Hassan Youssef', 'EMP-NID-002', 40, 'Male'),
    (3, '555-1003', 'emp3@transithub.com', 'Mechanic', 'Karim Saeed',    'EMP-NID-003', 38, 'Male'),
    (4, '555-1004', 'emp4@transithub.com', 'Manager',  'Sara Ahmed',     'EMP-NID-004', 45, 'Female'),
    (5, '555-1005', 'emp5@transithub.com', 'Driver',   'Mahmoud Fathy',  'EMP-NID-005', 28, 'Male'),
    (6, '555-1006', 'emp6@transithub.com', 'Mechanic', 'Tamer Adel',     'EMP-NID-006', 33, 'Male');

-- Employee subclasses
INSERT INTO Driver (Emp_ID, License) VALUES (1, 'DL-A-99001');
INSERT INTO Driver (Emp_ID, License) VALUES (2, 'DL-B-88002');
INSERT INTO Driver (Emp_ID, License) VALUES (5, 'DL-C-77003');
INSERT INTO Mechanic VALUES (3, 8, 'Engine Repair');
INSERT INTO Mechanic VALUES (6, 3, 'Electrical Systems');
INSERT INTO Manager VALUES (4, 'Operations');

-- Drives relationships
INSERT INTO Drives VALUES (1, 'DEF-5678');
INSERT INTO Drives VALUES (2, 'GHI-9012');
INSERT INTO Drives VALUES (5, 'JKL-3456');
INSERT INTO Drives VALUES (1, 'ABC-1234');

-- Trips (Trip_ID, Date, Dep_Time, Arrival_Time, Route_ID, Price, Emp_ID)
INSERT INTO Trip (Trip_ID, Date, Dep_Time, Arrival_Time, Route_ID, Price) VALUES
    (1, '2026-04-23', '06:00:00', '09:30:00', 1, 150.00),
    (2, '2026-04-23', '08:30:00', '18:00:00', 2, 350.00),
    (3, '2026-04-23', '10:00:00', '12:00:00', 3, 120.00),
    (4, '2026-04-24', '07:00:00', '20:00:00', 4, 500.00),
    (5, '2026-04-24', '09:15:00', '10:00:00', 5, 50.00),
    (6, '2026-04-25', '14:00:00', '17:30:00', 1, 150.00);

-- Passengers (explicit columns to match schema with Username)
INSERT INTO Passenger (Passenger_ID, First_Name, Last_Name, Username, Phone, Email, Gender, National_ID) VALUES
    (1, 'Ahmed',   'Hassan',  'ahmed_h',    '555-2001', 'user1@example.com', 'Male',   '10001000010001'),
    (2, 'Fatma',   'Ali',     'fatma_a',    '555-2002', 'user2@example.com', 'Female', '10002000020002'),
    (3, 'Omar',    'Saeed',   'omar_s',     '555-2003', 'user3@example.com', 'Male',   '10003000030003'),
    (4, 'Nour',    'Ibrahim', 'nour_i',     '555-2004', 'user4@example.com', 'Female', '10004000040004'),
    (5, 'Youssef', 'Mahmoud', 'youssef_m',  '555-2005', 'user5@example.com', 'Male',   '10005000050005');

-- Passenger subclasses
INSERT INTO Regular VALUES (1, 120);
INSERT INTO Regular VALUES (3, 45);
INSERT INTO Regular VALUES (5, 200);
INSERT INTO VIP VALUES (2, 'Gold');
INSERT INTO VIP VALUES (4, 'Silver');

-- Tickets
INSERT INTO Ticket VALUES (1, 12, 1);
INSERT INTO Ticket VALUES (2, 5, 2);
INSERT INTO Ticket VALUES (3, 22, 3);
INSERT INTO Ticket VALUES (4, 8, 4);
INSERT INTO Ticket VALUES (5, 15, 1);

-- Purchases
INSERT INTO Purchases VALUES (1, 1);
INSERT INTO Purchases VALUES (2, 2);
INSERT INTO Purchases VALUES (3, 3);
INSERT INTO Purchases VALUES (4, 4);
INSERT INTO Purchases VALUES (5, 5);

-- Payments
INSERT INTO Payment VALUES (1, 150.00, 'Cash', '2026-04-22 10:30:00', 1);
INSERT INTO Payment VALUES (2, 350.00, 'Credit Card', '2026-04-22 11:00:00', 2);
INSERT INTO Payment VALUES (3, 120.00, 'Mobile Pay', '2026-04-22 12:15:00', 3);
INSERT INTO Payment VALUES (4, 500.00, 'Credit Card', '2026-04-22 13:00:00', 4);
INSERT INTO Payment VALUES (5, 150.00, 'Cash', '2026-04-22 14:30:00', 5);

-- Maintenance
INSERT INTO Maintenance VALUES (1, 2500.00, 'Oil Change', '2026-04-20', 1);
INSERT INTO Maintenance VALUES (2, 8000.00, 'Brake Replacement', '2026-04-18', 2);
INSERT INTO Maintenance VALUES (3, 1200.00, 'Tire Rotation', '2026-04-19', 3);
INSERT INTO Maintenance VALUES (4, 15000.00, 'Engine Overhaul', '2026-04-15', 4);
