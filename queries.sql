ALTER TABLE orbis_credit_cases ADD FOREIGN KEY ( post_id ) REFERENCES wp_posts ( ID ) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE orbis_credit_cases ADD FOREIGN KEY ( contact_id ) REFERENCES orbis_persons ( id ) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- Migrate `company_id` (Orbis Companies) to `customer_id` (Orbis Contacts).
-- @link https://github.com/pronamic/orbis.pronamic.nl/issues/145
ALTER TABLE orbis_credit_cases ADD COLUMN customer_id BIGINT(20) UNSIGNED DEFAULT NULL AFTER company_id;

UPDATE
	orbis_credit_cases AS credit_case
		INNER JOIN
	wp_orbis_organizations AS organization
			ON organization.id = credit_case.company_id
SET
	credit_case.customer_id = organization.contact_id
;

-- Check: should return no rows.
SELECT id, company_id FROM orbis_credit_cases WHERE customer_id IS NULL;

ALTER TABLE orbis_credit_cases ADD CONSTRAINT orbis_credit_cases_customer_id FOREIGN KEY ( customer_id ) REFERENCES wp_orbis_contacts ( id ) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE orbis_credit_cases DROP FOREIGN KEY orbis_credit_cases_ibfk_2;
