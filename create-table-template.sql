-- Drop tables in correct dependency order
DROP TABLE IF EXISTS equipment_nodes;
DROP TABLE IF EXISTS line;
DROP TABLE IF EXISTS feeder;
DROP TABLE IF EXISTS incomer;
DROP TABLE IF EXISTS busbar;
DROP TABLE IF EXISTS transformer;
DROP TABLE IF EXISTS nodes;
DROP TABLE IF EXISTS substation;
DROP TABLE IF EXISTS equipment;

-- Equipment table
CREATE TABLE equipment (
    equipment_id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_type ENUM(
        'SUBSTATION',
        'TRANSFORMER',
        'BUSBAR',
        'LINE',
        'BREAKER',
        'CT',
        'PT',
        'CVT',
        'ISOLATOR',
        'EARTH_SWITCH',
        'CAPACITOR',
        'REACTOR'
    ) NOT NULL,
    equipment_name VARCHAR(100),
    voltage_level INT,
    status ENUM('IN_SERVICE','OUT_OF_SERVICE','RETIRED') DEFAULT 'IN_SERVICE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Substation table
CREATE TABLE substation (
    substation_id INT PRIMARY KEY,
    location VARCHAR(255),
    FOREIGN KEY (substation_id)
        REFERENCES equipment(equipment_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- Busbar table
CREATE TABLE bus (
    bus_id INT AUTO_INCREMENT PRIMARY KEY,
    busbar_id INT NOT NULL,
    substation_id INT NOT NULL,
    voltage_level INT NOT NULL,
    section_no INT NOT NULL,
    bus_name VARCHAR(100),
    status ENUM('ENERGIZED','DEENERGIZED') DEFAULT 'ENERGIZED',

    FOREIGN KEY (busbar_id)
        REFERENCES equipment(equipment_id)
        ON DELETE CASCADE,

    FOREIGN KEY (substation_id)
        REFERENCES substation(substation_id),

    UNIQUE (busbar_id, section_no)
)ENGINE=InnoDB;

CREATE TABLE bay (
    bay_id INT AUTO_INCREMENT PRIMARY KEY,
    substation_id INT NOT NULL,
    bay_name VARCHAR(50),
    bay_type ENUM(
        'LINE',
        'TRANSFORMER',
        'BUS_COUPLER',
        'FEEDER',
        'CAPACITOR'
        ),
        FOREIGN KEY (substation_id)
        REFERENCES substation(substation_id)
) ENGINE=InnoDB;
-- Transformer table
CREATE TABLE transformer (
    transformer_id INT PRIMARY KEY,
    substation_id INT NOT NULL,
    capacity_MVA DECIMAL(6,2),
    vector_group VARCHAR(15),
    impedance_percent DECIMAL(4,2),
    FOREIGN KEY (transformer_id)
        REFERENCES equipment(equipment_id)
        ON DELETE CASCADE,
        FOREIGN KEY (substation_id)
        REFERENCES substation(substation_id)
    ) ENGINE=InnoDB;

CREATE TABLE terminal (
    terminal_id INT AUTO_INCREMENT PRIMARY KEY,
    terminal_type ENUM(
        'BUS',
        'LINE',
        'TRANSFORMER'
    ) NOT NULL,
    ref_id INT NOT NULL,        -- bus_id / line_circuit_id / transformer_winding_id
    terminal_label VARCHAR(20)  -- HV, LV, A, B, etc.
)ENGINE=InnoDB;

CREATE TABLE transformer_winding (
    winding_id INT AUTO_INCREMENT PRIMARY KEY,
    transformer_id INT,
    voltage_level_kv INT,
    winding_type ENUM('HV','LV','TV'),
    FOREIGN KEY (transformer_id) REFERENCES transformer(transformer_id)
)ENGINE=InnoDB;
CREATE TABLE bay_equipment (
    bay_equipment_id INT AUTO_INCREMENT PRIMARY KEY,
    bay_id INT NOT NULL,
    equipment_id INT NOT NULL,
    sequence_no INT, -- for SLD drawing order
    FOREIGN KEY (bay_id)
        REFERENCES bay(bay_id),
    FOREIGN KEY (equipment_id)
        REFERENCES equipment(equipment_id),
    UNIQUE (bay_id, equipment_id)
) ENGINE=InnoDB;

CREATE TABLE bay_terminal (
    bay_id INT NOT NULL,
    terminal_id INT NOT NULL,
    role ENUM('IN','OUT'),
    PRIMARY KEY (bay_id, terminal_id),
    FOREIGN KEY (bay_id) REFERENCES bay(bay_id),
    FOREIGN KEY (terminal_id) REFERENCES terminal(terminal_id)
) ENGINE=InnoDB;
-- Line table
CREATE TABLE line (
    line_id INT PRIMARY KEY,
    length_km DECIMAL(6,2),
    status ENUM('IN_SERVICE','OUT_OF_SERVICE','RETIRED') DEFAULT 'IN_SERVICE',
    FOREIGN KEY (line_id)
        REFERENCES equipment(equipment_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE line_circuit (
    circuit_id INT AUTO_INCREMENT PRIMARY KEY,
    line_id INT NOT NULL,
    circuit_no INT NOT NULL CHECK (circuit_no BETWEEN 1 AND 6),
    FOREIGN KEY (line_id) REFERENCES line(line_id) ON DELETE CASCADE
);

-- Equipment to Terminal connections (for SLD topology)
CREATE TABLE equipment_terminal (
    equipment_terminal_id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    terminal_id INT NOT NULL,
    FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id) ON DELETE CASCADE,
    FOREIGN KEY (terminal_id) REFERENCES terminal(terminal_id) ON DELETE CASCADE,
    UNIQUE KEY unique_equipment_terminal (equipment_id, terminal_id)
) ENGINE=InnoDB;

-- Connections between terminals (the actual electrical paths)
CREATE TABLE connection (
    connection_id INT AUTO_INCREMENT PRIMARY KEY,
    from_terminal_id INT NOT NULL,
    to_terminal_id INT NOT NULL,
    -- For impedance parameters if needed later
    resistance DECIMAL(10,6),
    reactance DECIMAL(10,6),
    FOREIGN KEY (from_terminal_id) REFERENCES terminal(terminal_id) ON DELETE CASCADE,
    FOREIGN KEY (to_terminal_id) REFERENCES terminal(terminal_id) ON DELETE CASCADE,
    CHECK (from_terminal_id != to_terminal_id)
) ENGINE=InnoDB;

-- Store SLD visualization data
CREATE TABLE bay_sld_layout (
    bay_id INT PRIMARY KEY,
    start_x INT DEFAULT 0,
    start_y INT DEFAULT 0,
    width INT DEFAULT 200,
    height INT DEFAULT 300,
    orientation ENUM('HORIZONTAL', 'VERTICAL') DEFAULT 'VERTICAL',
    FOREIGN KEY (bay_id) REFERENCES bay(bay_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Store equipment positions within bay
CREATE TABLE equipment_position (
    equipment_id INT PRIMARY KEY,
    bay_id INT NOT NULL,
    position_x INT NOT NULL,  -- Relative to bay start_x
    position_y INT NOT NULL,  -- Relative to bay start_y
    rotation INT DEFAULT 0,    -- 0, 90, 180, 270 degrees
    FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id) ON DELETE CASCADE,
    FOREIGN KEY (bay_id) REFERENCES bay(bay_id) ON DELETE CASCADE
) ENGINE=InnoDB;
DELIMITER $$

CREATE TRIGGER trg_line_terminal_distinct_bay
BEFORE INSERT ON line_terminal
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM line_terminal lt
        WHERE lt.line_id = NEW.line_id
          AND lt.bay_id = NEW.bay_id
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Line cannot terminate twice on the same bay';
    END IF;
END$$

DELIMITER ;

DELIMITER $$

CREATE TRIGGER trg_bay_equipment_voltage
BEFORE INSERT ON bay_equipment
FOR EACH ROW
BEGIN
    DECLARE bay_voltage INT;
    DECLARE eq_voltage INT;

    SELECT voltage_level INTO eq_voltage
    FROM equipment
    WHERE equipment_id = NEW.equipment_id;

    SELECT b.voltage_level INTO bay_voltage
    FROM bay y
    JOIN bus b ON y.bus_id = b.bus_id
    WHERE y.bay_id = NEW.bay_id;

    IF eq_voltage IS NOT NULL AND bay_voltage <> eq_voltage THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Equipment voltage does not match bay voltage';
    END IF;
END$$

DELIMITER ;

-- Equipment
CREATE INDEX idx_equipment_type ON equipment(equipment_type);
CREATE INDEX idx_equipment_voltage ON equipment(voltage_level);

-- Bus
CREATE INDEX idx_bus_substation ON bus(substation_id);
CREATE INDEX idx_bus_voltage ON bus(voltage_level);

-- Bay
CREATE INDEX idx_bay_substation ON bay(substation_id);
CREATE INDEX idx_bay_bus ON bay(bus_id);
CREATE INDEX idx_bay_type ON bay(bay_type);

-- Bay equipment
CREATE INDEX idx_bay_equipment_bay ON bay_equipment(bay_id);
CREATE INDEX idx_bay_equipment_equipment ON bay_equipment(equipment_id);

-- Line terminal
CREATE INDEX idx_line_terminal_line ON line_terminal(line_id);
CREATE INDEX idx_line_terminal_bay ON line_terminal(bay_id);

CREATE VIEW v_sld_line AS
SELECT
    l.line_id,
    ltA.bay_id AS bay_A,
    ltA.local_line_name AS name_A,
    ltB.bay_id AS bay_B,
    ltB.local_line_name AS name_B,
    l.length_km,
    l.status
FROM line l
JOIN line_terminal ltA ON l.line_id = ltA.line_id AND ltA.side = 'A'
JOIN line_terminal ltB ON l.line_id = ltB.line_id AND ltB.side = 'B';

CREATE TABLE feeder (
    feeder_id INT PRIMARY KEY,
    bay_id INT NOT NULL,
    feeder_code VARCHAR(100) UNIQUE,
    feeder_name VARCHAR(150),
    outgoing_line_id INT, -- line leaving substation
    status ENUM('IN_SERVICE','OUT_OF_SERVICE','RETIRED') DEFAULT 'IN_SERVICE',

    FOREIGN KEY (feeder_id)
        REFERENCES equipment(equipment_id)
        ON DELETE CASCADE,

    FOREIGN KEY (bay_id)
        REFERENCES bay(bay_id)
        ON DELETE CASCADE,

    FOREIGN KEY (outgoing_line_id)
        REFERENCES line(line_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE incomer (
    incomer_id INT PRIMARY KEY,
    bay_id INT NOT NULL,
    incomer_code VARCHAR(100) UNIQUE,
    source_type ENUM('GRID','TRANSFORMER','LINE') NOT NULL,
    source_equipment_id INT,
    status ENUM('IN_SERVICE','OUT_OF_SERVICE','RETIRED') DEFAULT 'IN_SERVICE',

    FOREIGN KEY (incomer_id)
        REFERENCES equipment(equipment_id)
        ON DELETE CASCADE,

    FOREIGN KEY (bay_id)
        REFERENCES bay(bay_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
DELIMITER $$

CREATE TRIGGER trg_feeder_bay_type
BEFORE INSERT ON feeder
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM bay
        WHERE bay_id = NEW.bay_id
          AND bay_type = 'FEEDER'
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Feeder must be connected to FEEDER bay';
    END IF;
END$$

CREATE TRIGGER trg_incomer_bay_type
BEFORE INSERT ON incomer
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM bay
        WHERE bay_id = NEW.bay_id
          AND bay_type = 'INCOMER'
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Incomer must be connected to INCOMER bay';
    END IF;
END$$

DELIMITER ;
ALTER TABLE feeder
ADD CONSTRAINT uq_feeder_line UNIQUE (outgoing_line_id);

CREATE VIEW v_sld_feeder AS
SELECT
    f.feeder_id,
    f.feeder_code,
    f.feeder_name,
    b.bus_id,
    bus.voltage_level,
    l.line_id,
    l.length_km,
    f.status
FROM feeder f
JOIN bay b ON f.bay_id = b.bay_id
JOIN bus ON b.bus_id = bus.bus_id
LEFT JOIN line l ON f.outgoing_line_id = l.line_id;

CREATE VIEW v_sld_incomer AS
SELECT
    i.incomer_id,
    i.incomer_code,
    i.source_type,
    b.bus_id,
    bus.voltage_level,
    i.status
FROM incomer i
JOIN bay b ON i.bay_id = b.bay_id
JOIN bus ON b.bus_id = bus.bus_id;

CREATE TABLE bus_coupler (
    coupler_id INT PRIMARY KEY,        -- same as equipment_id
    bay_id INT NOT NULL,               -- the bay where the coupler breaker is
    bus_a_id INT NOT NULL,
    bus_b_id INT NOT NULL,
    status ENUM('IN_SERVICE','OUT_OF_SERVICE','RETIRED') DEFAULT 'IN_SERVICE',

    FOREIGN KEY (coupler_id)
        REFERENCES equipment(equipment_id)
        ON DELETE CASCADE,

    FOREIGN KEY (bay_id)
        REFERENCES bay(bay_id)
        ON DELETE CASCADE,

    FOREIGN KEY (bus_a_id)
        REFERENCES bus(bus_id)
        ON DELETE CASCADE,

    FOREIGN KEY (bus_b_id)
        REFERENCES bus(bus_id)
        ON DELETE CASCADE,

    CONSTRAINT uq_coupler_buses UNIQUE (bus_a_id, bus_b_id)
);
DELIMITER $$

CREATE TRIGGER trg_bus_coupler_validation
BEFORE INSERT ON bus_coupler
FOR EACH ROW
BEGIN
    DECLARE bay_type_check VARCHAR(20);
    DECLARE bus_a_voltage INT;
    DECLARE bus_b_voltage INT;

    -- Check bay type
    SELECT bay_type INTO bay_type_check
    FROM bay
    WHERE bay_id = NEW.bay_id;

    IF bay_type_check <> 'BUS_COUPLER' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Bus coupler must be on a BUS_COUPLER bay';
    END IF;

    -- Check bus voltages are same
    SELECT voltage_level INTO bus_a_voltage FROM bus WHERE bus_id = NEW.bus_a_id;
    SELECT voltage_level INTO bus_b_voltage FROM bus WHERE bus_id = NEW.bus_b_id;

    IF bus_a_voltage <> bus_b_voltage THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Bus coupler can only connect buses with the same voltage';
    END IF;

END$$

DELIMITER ;
CREATE VIEW v_sld_bus_coupler AS
SELECT
    bc.coupler_id,
    bc.bay_id,
    b1.bus_id AS bus_a_id,
    b2.bus_id AS bus_b_id,
    bc.status
FROM bus_coupler bc
JOIN bus b1 ON bc.bus_a_id = b1.bus_id
JOIN bus b2 ON bc.bus_b_id = b2.bus_id;

CREATE VIEW v_sld_network AS
SELECT
    'LINE' AS element_type,
    l.line_id AS element_id,
    ltA.bay_id AS from_bay,
    ltB.bay_id AS to_bay,
    l.length_km AS value,
    l.status
FROM line l
JOIN line_terminal ltA ON l.line_id = ltA.line_id AND ltA.side = 'A'
JOIN line_terminal ltB ON l.line_id = ltB.line_id AND ltB.side = 'B'

UNION ALL

SELECT
    'FEEDER' AS element_type,
    f.feeder_id AS element_id,
    f.bay_id AS from_bay,
    l.line_id AS to_line_terminal,  -- connect feeder to its outgoing line
    NULL AS value,
    f.status
FROM feeder f
LEFT JOIN line l ON f.outgoing_line_id = l.line_id

UNION ALL

SELECT
    'INCOMER' AS element_type,
    i.incomer_id AS element_id,
    i.bay_id AS from_bay,
    CASE
        WHEN i.source_type='LINE' THEN i.source_equipment_id
        ELSE NULL
    END AS to_element,
    NULL AS value,
    i.status
FROM incomer i

UNION ALL

SELECT
    'BUS_COUPLER' AS element_type,
    bc.coupler_id AS element_id,
    -- from_bay and to_bay are the bays of bus A and B
    ba.bay_id AS from_bay,
    bb.bay_id AS to_bay,
    NULL AS value,
    bc.status
FROM bus_coupler bc
JOIN bay ba ON ba.bus_id = bc.bus_a_id AND ba.bay_type='BUS_COUPLER'
JOIN bay bb ON bb.bus_id = bc.bus_b_id AND bb.bay_type='BUS_COUPLER';

CREATE VIEW v_sld_network_full AS
SELECT
    n.*,
    b_from.bus_name AS from_bus_name,
    b_from.voltage_level AS from_voltage,
    b_to.bus_name AS to_bus_name,
    b_to.voltage_level AS to_voltage
FROM v_sld_network n
LEFT JOIN bay bf ON n.from_bay = bf.bay_id
LEFT JOIN bus b_from ON bf.bus_id = b_from.bus_id
LEFT JOIN bay bt ON n.to_bay = bt.bay_id
LEFT JOIN bus b_to ON bt.bus_id = b_to.bus_id;
CREATE VIEW v_sld_network_full_filtered AS
SELECT
    'LINE' AS element_type,
    l.line_id AS element_id,
    ltA.bay_id AS from_bay,
    ltB.bay_id AS to_bay,
    l.length_km AS length,
    NULL AS capacity,
    l.status,
    bf.substation_id AS substation_id
FROM line l
JOIN line_terminal ltA ON l.line_id = ltA.line_id AND ltA.side = 'A'
JOIN line_terminal ltB ON l.line_id = ltB.line_id AND ltB.side = 'B'
JOIN bay bf ON ltA.bay_id = bf.bay_id

UNION ALL

SELECT
    'FEEDER' AS element_type,
    f.feeder_id AS element_id,
    f.bay_id AS from_bay,
    l.line_id AS to_bay,
    l.length_km AS length,
    NULL AS capacity,
    f.status,
    b.substation_id
FROM feeder f
JOIN bay b ON f.bay_id = b.bay_id
LEFT JOIN line l ON f.outgoing_line_id = l.line_id

UNION ALL

SELECT
    'INCOMER' AS element_type,
    i.incomer_id AS element_id,
    i.bay_id AS from_bay,
    CASE WHEN i.source_type='LINE' THEN i.source_equipment_id ELSE NULL END AS to_bay,
    NULL AS length,
    NULL AS capacity,
    i.status,
    b.substation_id
FROM incomer i
JOIN bay b ON i.bay_id = b.bay_id

UNION ALL

SELECT
    'BUS_COUPLER' AS element_type,
    bc.coupler_id AS element_id,
    ba.bay_id AS from_bay,
    bb.bay_id AS to_bay,
    NULL AS length,
    NULL AS capacity,
    bc.status,
    ba.substation_id
FROM bus_coupler bc
JOIN bay ba ON ba.bus_id = bc.bus_a_id AND ba.bay_type='BUS_COUPLER'
JOIN bay bb ON bb.bus_id = bc.bus_b_id AND bb.bay_type='BUS_COUPLER'

UNION ALL

SELECT
    'TRANSFORMER' AS element_type,
    t.transformer_id AS element_id,
    t.hv_bay_id AS from_bay,
    t.lv_bay_id AS to_bay,
    NULL AS length,
    t.capacity_MVA AS capacity,
    'IN_SERVICE' AS status,
    bh.substation_id
FROM transformer t
JOIN bay bh ON t.hv_bay_id = bh.bay_id;

CREATE OR REPLACE VIEW v_sld_edges AS
SELECT
    'LINE' AS element_type,
    l.line_id AS element_id,
    ltA.bay_id AS from_bay,
    ltB.bay_id AS to_bay,
    l.length_km AS length_km,
    NULL AS capacity_MVA,
    l.status AS element_status,
    bf.substation_id
FROM line l
JOIN line_terminal ltA ON l.line_id = ltA.line_id AND ltA.side='A'
JOIN line_terminal ltB ON l.line_id = ltB.line_id AND ltB.side='B'
JOIN bay bf ON ltA.bay_id = bf.bay_id

UNION ALL

SELECT
    'FEEDER' AS element_type,
    f.feeder_id AS element_id,
    f.bay_id AS from_bay,
    l.line_id AS to_bay,  -- outgoing line connection
    NULL AS length_km,
    NULL AS capacity_MVA,
    f.status AS element_status,
    b.substation_id
FROM feeder f
JOIN bay b ON f.bay_id = b.bay_id
LEFT JOIN line l ON f.outgoing_line_id = l.line_id

UNION ALL

SELECT
    'INCOMER' AS element_type,
    i.incomer_id AS element_id,
    i.bay_id AS from_bay,
    CASE WHEN i.source_type='LINE' THEN i.source_equipment_id ELSE NULL END AS to_bay,
    NULL AS length_km,
    NULL AS capacity_MVA,
    i.status AS element_status,
    b.substation_id
FROM incomer i
JOIN bay b ON i.bay_id = b.bay_id

UNION ALL

SELECT
    'BUS_COUPLER' AS element_type,
    bc.coupler_id AS element_id,
    ba.bay_id AS from_bay,
    bb.bay_id AS to_bay,
    NULL AS length_km,
    NULL AS capacity_MVA,
    bc.status AS element_status,
    ba.substation_id
FROM bus_coupler bc
JOIN bay ba ON ba.bus_id = bc.bus_a_id AND ba.bay_type='BUS_COUPLER'
JOIN bay bb ON bb.bus_id = bc.bus_b_id AND bb.bay_type='BUS_COUPLER'

UNION ALL

SELECT
    'TRANSFORMER' AS element_type,
    t.transformer_id AS element_id,
    t.hv_bay_id AS from_bay,
    t.lv_bay_id AS to_bay,
    NULL AS length_km,
    t.capacity_MVA AS capacity_MVA,
    'IN_SERVICE' AS element_status,
    bh.substation_id
FROM transformer t
JOIN bay bh ON t.hv_bay_id = bh.bay_id;

CREATE OR REPLACE VIEW v_sld_edges AS
SELECT
    'LINE' AS element_type,
    l.line_id AS element_id,
    ltA.bay_id AS from_bay,
    ltB.bay_id AS to_bay,
    l.length_km AS length_km,
    NULL AS capacity_MVA,
    l.status AS element_status,
    bf.substation_id
FROM line l
JOIN line_terminal ltA ON l.line_id = ltA.line_id AND ltA.side='A'
JOIN line_terminal ltB ON l.line_id = ltB.line_id AND ltB.side='B'
JOIN bay bf ON ltA.bay_id = bf.bay_id

UNION ALL

SELECT
    'FEEDER' AS element_type,
    f.feeder_id AS element_id,
    f.bay_id AS from_bay,
    l.line_id AS to_bay,  -- outgoing line connection
    NULL AS length_km,
    NULL AS capacity_MVA,
    f.status AS element_status,
    b.substation_id
FROM feeder f
JOIN bay b ON f.bay_id = b.bay_id
LEFT JOIN line l ON f.outgoing_line_id = l.line_id

UNION ALL

SELECT
    'INCOMER' AS element_type,
    i.incomer_id AS element_id,
    i.bay_id AS from_bay,
    CASE WHEN i.source_type='LINE' THEN i.source_equipment_id ELSE NULL END AS to_bay,
    NULL AS length_km,
    NULL AS capacity_MVA,
    i.status AS element_status,
    b.substation_id
FROM incomer i
JOIN bay b ON i.bay_id = b.bay_id

UNION ALL

SELECT
    'BUS_COUPLER' AS element_type,
    bc.coupler_id AS element_id,
    ba.bay_id AS from_bay,
    bb.bay_id AS to_bay,
    NULL AS length_km,
    NULL AS capacity_MVA,
    bc.status AS element_status,
    ba.substation_id
FROM bus_coupler bc
JOIN bay ba ON ba.bus_id = bc.bus_a_id AND ba.bay_type='BUS_COUPLER'
JOIN bay bb ON bb.bus_id = bc.bus_b_id AND bb.bay_type='BUS_COUPLER'

UNION ALL

SELECT
    'TRANSFORMER' AS element_type,
    t.transformer_id AS element_id,
    t.hv_bay_id AS from_bay,
    t.lv_bay_id AS to_bay,
    NULL AS length_km,
    t.capacity_MVA AS capacity_MVA,
    'IN_SERVICE' AS element_status,
    bh.substation_id
FROM transformer t
JOIN bay bh ON t.hv_bay_id = bh.bay_id;

WITH RECURSIVE sld_traversal AS (
    SELECT
        i.incomer_id AS start_incomer,
        i.incomer_id AS element_id,
        'INCOMER' AS element_type,
        i.bay_id AS from_bay,
        e.to_bay,
        0 AS depth,
        i.status AS element_status,
        b.substation_id
    FROM incomer i
    JOIN bay b ON i.bay_id = b.bay_id
    LEFT JOIN v_sld_edges e ON e.element_id = i.incomer_id AND e.element_type='INCOMER'
    WHERE b.substation_id = ?  -- filter by substation

    UNION ALL

    SELECT
        st.start_incomer,
        e.element_id,
        e.element_type,
        e.from_bay,
        e.to_bay,
        st.depth + 1,
        e.element_status,
        e.substation_id
    FROM sld_traversal st
    JOIN v_sld_edges e
        ON e.from_bay = st.to_bay
    WHERE st.to_bay IS NOT NULL
)
SELECT *
FROM sld_traversal
ORDER BY start_incomer, depth;WITH RECURSIVE sld_traversal AS (
    -- Anchor: all incomers in substation
    SELECT
        i.incomer_id AS start_incomer,
        i.incomer_id AS element_id,
        'INCOMER' AS element_type,
        i.bay_id AS from_bay,
        NULL AS to_bay,   -- start with NULL
        0 AS depth,
        i.status AS element_status,
        b.substation_id
    FROM incomer i
    JOIN bay b ON i.bay_id = b.bay_id
    WHERE b.substation_id = ?   -- your substation filter

    UNION ALL

    -- Recursive step: follow edges
    SELECT
        st.start_incomer,
        e.element_id,
        e.element_type,
        e.from_bay,
        e.to_bay,
        st.depth + 1,
        e.element_status,
        e.substation_id
    FROM sld_traversal st
    JOIN v_sld_edges e
        ON e.from_bay = st.from_bay  -- use previous FROM bay instead of to_bay
    WHERE e.from_bay IS NOT NULL
)
SELECT *
FROM sld_traversal
ORDER BY start_incomer, depth;