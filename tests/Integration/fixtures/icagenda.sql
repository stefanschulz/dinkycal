-- A minimal stand-in for iCagenda's tables: only the columns the migration reads. Loaded by run.sh.
CREATE TABLE `#__icagenda_category` (
    id INT PRIMARY KEY, title VARCHAR(255) NOT NULL, alias VARCHAR(255) NOT NULL, `desc` TEXT, state INT NOT NULL, ordering INT NOT NULL
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE `#__icagenda_events` (
    id INT PRIMARY KEY, title VARCHAR(255) NOT NULL, catid INT NOT NULL, dates TEXT, startdate DATETIME, enddate DATETIME, period TEXT,
    displaytime INT NOT NULL, state INT NOT NULL, image VARCHAR(255), place VARCHAR(255), address VARCHAR(255), lat FLOAT, lng FLOAT,
    website VARCHAR(255), shortdesc TEXT, `desc` TEXT, params TEXT, created DATETIME, created_by INT, modified DATETIME, modified_by INT,
    alias VARCHAR(255), ordering INT NOT NULL DEFAULT 0
) DEFAULT CHARSET=utf8mb4;

INSERT INTO `#__icagenda_category` VALUES (1, 'IC Konzerte', 'ic-konzerte', '', 1, 1);

INSERT INTO `#__icagenda_events` (id, title, alias, catid, dates, startdate, enddate, period, displaytime, state, image, place, address, lat, lng,
    website, shortdesc, `desc`, params, created, created_by, modified, modified_by) VALUES
    (1, 'IC Abend eins', 'ic-abend-eins', 1, '', '2027-03-01 19:00:00', '2027-03-01 22:00:00', '', 1, 1, '', 'IC Halle', 'IC Weg 1', 0, 0, '', '', '', '', '2026-01-01 00:00:00', 0, '2026-01-01 00:00:00', 0),
    (2, 'IC Abend zwei', 'ic-abend-zwei', 1, '', '2027-03-02 19:00:00', '2027-03-02 22:00:00', '', 1, 1, '', 'IC Halle', 'IC Weg 1', 0, 0, '', '', '', '', '2026-01-01 00:00:00', 0, '2026-01-01 00:00:00', 0);

-- For RedirectShadowTest: old events 900001 and 900003 live on as DinkyCal event 900002, while unrelated DinkyCal events happen
-- to carry their ids and aliases - 900001 published (it answers the old URL itself), 900003 unpublished (it does not).
-- The two old rows have no date, so the migration itself skips them.
INSERT INTO `#__icagenda_events` (id, title, alias, catid, displaytime, state, place, address, lat, lng) VALUES
    (900001, 'IC Verdeckt', 'ic-verdeckt', 0, 0, 1, '', '', 0, 0),
    (900003, 'IC Versteckt', 'ic-versteckt', 0, 0, 1, '', '', 0, 0);

INSERT INTO `#__dinkycal_events` (id, title, alias, date_from, date_to, description, published) VALUES
    (900001, 'Fremder Termin', 'ic-verdeckt', '2001-01-01', '2001-01-01', '', 1),
    (900002, 'Nachfolger', 'nachfolger', '2001-01-01', '2001-01-01', '', 1),
    (900003, 'Fremder versteckter Termin', 'ic-versteckt', '2001-01-01', '2001-01-01', '', 0);

INSERT INTO `#__dinkycal_migration_map` (source, source_type, source_key, target_id) VALUES
    ('icagenda', 'event', '900001:2001-01-01', 900002),
    ('icagenda', 'event', '900003:2001-01-01', 900002);
