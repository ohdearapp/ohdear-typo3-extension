CREATE TABLE tx_ohdear_option (
    name varchar(191) DEFAULT '' NOT NULL,
    value mediumtext,
    expires_at int(11) unsigned DEFAULT NULL,

    PRIMARY KEY (name)
);
