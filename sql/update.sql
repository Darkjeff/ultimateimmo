-- ============================================================================
-- Copyright (C) 2021   	 Alexandre Spangaro		<info@open-dsi.fr>
-- 
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see <http://www.gnu.org/licenses/>.

ALTER TABLE llx_ultimateimmo_immoowner CHANGE COLUMN fk_pays country_id integer;
ALTER TABLE llx_c_ultimateimmo_juridique MODIFY COLUMN code varchar(20) NOT NULL;
ALTER TABLE llx_c_ultimateimmo_immorent_type MODIFY COLUMN code varchar(50) NOT NULL;
ALTER TABLE llx_ultimateimmo_immorenter ADD COLUMN town varchar(255) AFTER country_id;
ALTER TABLE llx_c_ultimateimmo_immoproperty_type MODIFY COLUMN code varchar(50) NOT NULL;

ALTER TABLE llx_ultimateimmo_immoproperty MODIFY COLUMN label varchar(255) NOT NULL;

ALTER TABLE llx_ultimateimmo_immorent MODIFY COLUMN date_start date;
ALTER TABLE llx_ultimateimmo_immorent MODIFY COLUMN date_end date;
ALTER TABLE llx_ultimateimmo_immorent MODIFY COLUMN date_next_rent date;
ALTER TABLE llx_ultimateimmo_immorent MODIFY COLUMN date_last_regul date;
ALTER TABLE llx_ultimateimmo_immorent ADD COLUMN date_last_regul_charge date after date_last_regul;
ALTER TABLE llx_ultimateimmo_immocost_type CHANGE COLUMN fk_user_creat fk_user_create integer NOT NULL;
ALTER TABLE llx_ultimateimmo_immocost_type ADD CONSTRAINT llx_ultimateimmo_immocost_type_fk_user_creat FOREIGN KEY (fk_user_create) REFERENCES llx_user(rowid);
ALTER TABLE llx_ultimateimmo_immocompteur ADD COLUMN compteur_type_id integer AFTER fk_immoproperty;


ALTER TABLE llx_ultimateimmo_building add date_creation datetime NOT NULL after fk_property;
ALTER TABLE llx_ultimateimmo_building add tms timestamp NOT NULL default CURRENT_TIMESTAMP on update CURRENT_TIMESTAMP after date_creation;
ALTER TABLE llx_ultimateimmo_building add fk_user_creat integer NOT NULL after tms;
ALTER TABLE llx_ultimateimmo_building add fk_user_modif integer after fk_user_creat;

ALTER TABLE llx_ultimateimmo_immocost_type add active integer after status;
ALTER TABLE llx_ultimateimmo_immocost_type add fk_user_creat integer NOT NULL integer after status;

ALTER TABLE llx_ultimateimmo_immocost CHANGE COLUMN fk_user_create fk_user_creat integer;

-- The VAT rate of a receipt is a decimal (5.5), the column was INT
ALTER TABLE llx_ultimateimmo_immoreceipt MODIFY COLUMN vat_tx double(24,8);

ALTER TABLE llx_ultimateimmo_immopayment MODIFY COLUMN tms timestamp NOT NULL default CURRENT_TIMESTAMP;
ALTER TABLE llx_ultimateimmo_immocost MODIFY COLUMN tms timestamp NOT NULL default CURRENT_TIMESTAMP;

ALTER TABLE llx_ultimateimmo_immoproperty ADD COLUMN section_cadastrale varchar(32) after country_id;
ALTER TABLE llx_ultimateimmo_immoproperty ADD COLUMN parcelle_cadastrale varchar(32) after section_cadastrale;
ALTER TABLE llx_ultimateimmo_immoproperty ADD COLUMN num_prm_edf varchar(32) after parcelle_cadastrale;
ALTER TABLE llx_ultimateimmo_immoproperty ADD COLUMN num_internet_line varchar(32) after num_prm_edf;

-- Property type labels in French, like the other dictionaries of the module
UPDATE llx_c_ultimateimmo_immoproperty_type SET label = 'Appartement' WHERE code = 'APA' AND label = 'Apartment';
UPDATE llx_c_ultimateimmo_immoproperty_type SET label = 'Maison individuelle' WHERE code = 'HOU' AND label = 'Individual house';
UPDATE llx_c_ultimateimmo_immoproperty_type SET label = 'Local commercial' WHERE code = 'LOC' AND label = 'Business premises';
UPDATE llx_c_ultimateimmo_immoproperty_type SET label = 'Boutique' WHERE code = 'SHO' AND label = 'Shop';
UPDATE llx_c_ultimateimmo_immoproperty_type SET label = 'Immeuble' WHERE code = 'BUL' AND label = 'Building';
-- 'target' used -1, which Dolibarr renders as the empty option of the select
UPDATE llx_ultimateimmo_immoproperty SET target = 3 WHERE target = -1;

-- New permissions (immobuilding, immoindice, immocost, read/write/delete):
-- on an existing installation, grant each one to every user who already
-- held the matching module root permission, so the descriptor change is
-- not breaking on reactivation. Idempotent.
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113083 FROM llx_user_rights ur
WHERE ur.fk_id = 113050 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113083);
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113084 FROM llx_user_rights ur
WHERE ur.fk_id = 113051 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113084);
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113085 FROM llx_user_rights ur
WHERE ur.fk_id = 113052 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113085);
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113086 FROM llx_user_rights ur
WHERE ur.fk_id = 113050 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113086);
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113087 FROM llx_user_rights ur
WHERE ur.fk_id = 113051 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113087);
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113088 FROM llx_user_rights ur
WHERE ur.fk_id = 113052 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113088);
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113089 FROM llx_user_rights ur
WHERE ur.fk_id = 113050 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113089);
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113090 FROM llx_user_rights ur
WHERE ur.fk_id = 113051 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113090);
INSERT INTO llx_user_rights (entity, fk_user, fk_id)
SELECT ur.entity, ur.fk_user, 113091 FROM llx_user_rights ur
WHERE ur.fk_id = 113052 AND NOT EXISTS (SELECT 1 FROM llx_user_rights x WHERE x.entity = ur.entity AND x.fk_user = ur.fk_user AND x.fk_id = 113091);
