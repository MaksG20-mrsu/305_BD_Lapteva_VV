-- База данных СТО для 8-й лабораторной

DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS schedule;
DROP TABLE IF EXISTS master_services;
DROP TABLE IF EXISTS masters;
DROP TABLE IF EXISTS services;

-- 1. Мастера СТО
CREATE TABLE masters (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    phone TEXT
);

-- 2. Услуги
CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    price REAL NOT NULL CHECK(price >= 0),
    duration_minutes INTEGER NOT NULL CHECK(duration_minutes > 0)
);

-- 3. Связь мастер-услуга (какие услуги может делать мастер)
CREATE TABLE master_services (
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (master_id, service_id),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- 4. График работы мастеров
CREATE TABLE schedule (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    work_date TEXT NOT NULL,
    time_start TEXT NOT NULL,
    time_end TEXT NOT NULL,
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE
);

-- 5. Записи клиентов
CREATE TABLE appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    client_name TEXT NOT NULL,
    client_phone TEXT,
    appointment_datetime TEXT NOT NULL,
    created_at TEXT DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- Начальные данные: 3 мастера
INSERT INTO masters (name, phone) VALUES ('Иванов Иван', '+79001112233');
INSERT INTO masters (name, phone) VALUES ('Петров Петр', '+79002223344');
INSERT INTO masters (name, phone) VALUES ('Сидоров Сидор', '+79003334455');

-- Начальные данные: 5 услуг
INSERT INTO services (name, price, duration_minutes) VALUES ('Замена масла', 1500.00, 30);
INSERT INTO services (name, price, duration_minutes) VALUES ('Замена тормозных колодок', 3000.00, 60);
INSERT INTO services (name, price, duration_minutes) VALUES ('Диагностика двигателя', 2000.00, 45);
INSERT INTO services (name, price, duration_minutes) VALUES ('Шиномонтаж', 2500.00, 40);
INSERT INTO services (name, price, duration_minutes) VALUES ('Замена свечей зажигания', 1200.00, 30);

-- Привязка услуг к мастерам
-- Иванов: замена масла, тормозные колодки, свечи
INSERT INTO master_services (master_id, service_id) VALUES (1, 1);
INSERT INTO master_services (master_id, service_id) VALUES (1, 2);
INSERT INTO master_services (master_id, service_id) VALUES (1, 5);

-- Петров: диагностика, шиномонтаж
INSERT INTO master_services (master_id, service_id) VALUES (2, 3);
INSERT INTO master_services (master_id, service_id) VALUES (2, 4);

-- Сидоров: все услуги
INSERT INTO master_services (master_id, service_id) VALUES (3, 1);
INSERT INTO master_services (master_id, service_id) VALUES (3, 2);
INSERT INTO master_services (master_id, service_id) VALUES (3, 3);
INSERT INTO master_services (master_id, service_id) VALUES (3, 4);
INSERT INTO master_services (master_id, service_id) VALUES (3, 5);