CREATE TABLE tx_typo3crmintegration_domain_model_lead (
    email varchar(255) DEFAULT '' NOT NULL,
    email_hash char(64) DEFAULT '' NOT NULL,
    first_name varchar(255) DEFAULT '' NOT NULL,
    last_name varchar(255) DEFAULT '' NOT NULL,
    company varchar(255) DEFAULT '' NOT NULL,
    phone varchar(64) DEFAULT '' NOT NULL,
    source varchar(128) DEFAULT '' NOT NULL,
    consent tinyint(1) unsigned DEFAULT 0 NOT NULL,
    consent_at int(11) unsigned DEFAULT 0 NOT NULL,
    status varchar(32) DEFAULT 'pending' NOT NULL,
    crm_id varchar(128) DEFAULT '' NOT NULL,
    attempts int(11) unsigned DEFAULT 0 NOT NULL,
    last_error varchar(500) DEFAULT '' NOT NULL,
    last_synced_at int(11) unsigned DEFAULT 0 NOT NULL,
    KEY email_hash (email_hash),
    KEY status_consent (status, consent)
);
