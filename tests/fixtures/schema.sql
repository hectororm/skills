CREATE TABLE account (
    account_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(64) NOT NULL,
    paid_total_cents INTEGER NOT NULL DEFAULT 0
);

INSERT INTO account (name, paid_total_cents) VALUES
    ('Northwind', 12000),
    ('Globex', 25000);

CREATE TABLE invoice (
    invoice_id INTEGER PRIMARY KEY AUTOINCREMENT,
    account_id INTEGER NOT NULL REFERENCES account (account_id),
    invoice_uuid CHAR(36) NOT NULL UNIQUE,
    number VARCHAR(32) NOT NULL,
    status VARCHAR(16) NOT NULL,
    total_cents INTEGER NOT NULL,
    metadata TEXT NULL,
    issued_at DATETIME NOT NULL
);

CREATE INDEX invoice_account_status ON invoice (account_id, status);

INSERT INTO invoice (account_id, invoice_uuid, number, status, total_cents, metadata, issued_at) VALUES
    (1, '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a01', 'INV-2026-0001', 'paid', 12000, '{"po":"PO-77"}', '2026-01-10 09:00:00'),
    (1, '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a02', 'INV-2026-0002', 'open', 4500, NULL, '2026-02-03 14:30:00'),
    (1, '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a03', 'INV-2026-0003', 'open', 8900, '{"po":"PO-91","note":"net 30"}', '2026-02-20 08:15:00'),
    (1, '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a04', 'INV-2026-0004', 'draft', 3000, NULL, '2026-03-01 10:00:00'),
    (2, '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a05', 'INV-2026-0005', 'paid', 25000, NULL, '2026-01-22 16:45:00'),
    (2, '0b9f1c1e-6f0a-4c7e-9a52-0c1d7a6f1a06', 'INV-2026-0006', 'void', 1000, NULL, '2026-02-11 11:20:00');

CREATE TABLE payment (
    payment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER NOT NULL REFERENCES invoice (invoice_id),
    amount_cents INTEGER NOT NULL,
    method VARCHAR(16) NOT NULL,
    received_at DATETIME NOT NULL
);

INSERT INTO payment (invoice_id, amount_cents, method, received_at) VALUES
    (1, 7000, 'card', '2026-01-15 10:00:00'),
    (1, 5000, 'transfer', '2026-01-20 16:30:00'),
    (5, 25000, 'transfer', '2026-02-01 09:10:00');

CREATE TABLE credit_note (
    credit_note_id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER NOT NULL REFERENCES invoice (invoice_id),
    credit_uuid BLOB NOT NULL,
    reason VARCHAR(16) NOT NULL,
    amount_cents INTEGER NOT NULL,
    details TEXT NULL,
    is_refunded TINYINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL
);

INSERT INTO credit_note (invoice_id, credit_uuid, reason, amount_cents, details, is_refunded, created_at) VALUES
    (1, X'B40C5C6AE2A44B5C990B5FEACDBDBE61', 'error', 2000, '{"line":2,"comment":"billed twice"}', 1, '2026-01-12 09:30:00'),
    (1, X'B40C5C6AE2A44B5C990B5FEACDBDBE62', 'goodwill', 500, NULL, 0, '2026-01-18 15:00:00'),
    (5, X'B40C5C6AE2A44B5C990B5FEACDBDBE63', 'return', 10000, '{"rma":"R-12"}', 0, '2026-02-02 11:45:00');

-- Tables below are assumed by individual examples.

ALTER TABLE invoice ADD COLUMN version INTEGER NOT NULL DEFAULT 1;

CREATE TABLE invoice_line (
    invoice_id INTEGER NOT NULL REFERENCES invoice (invoice_id),
    line_no INTEGER NOT NULL,
    label VARCHAR(64) NOT NULL,
    PRIMARY KEY (invoice_id, line_no)
);

INSERT INTO invoice_line (invoice_id, line_no, label) VALUES
    (1, 1, 'Setup'),
    (1, 2, 'Support'),
    (2, 1, 'Licence');

CREATE TABLE line_tax (
    line_tax_id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER NOT NULL,
    invoice_line_no INTEGER NOT NULL,
    rate_bps INTEGER NOT NULL,
    FOREIGN KEY (invoice_id, invoice_line_no) REFERENCES invoice_line (invoice_id, line_no)
);

INSERT INTO line_tax (invoice_id, invoice_line_no, rate_bps) VALUES
    (1, 1, 2000),
    (2, 1, 550);

CREATE TABLE comment (
    comment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id INTEGER NOT NULL,
    kind VARCHAR(16) NOT NULL,
    body TEXT NOT NULL
);

INSERT INTO comment (owner_id, kind, body) VALUES
    (1, 'invoice', 'About invoice 1'),
    (1, 'payment', 'About payment 1');

CREATE TABLE tag (
    tag_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(32) NOT NULL
);

INSERT INTO tag (name) VALUES ('urgent'), ('export');

CREATE TABLE invoice_tag (
    inv_id INTEGER NOT NULL REFERENCES invoice (invoice_id),
    t_id INTEGER NOT NULL REFERENCES tag (tag_id),
    added_at DATETIME NULL,
    PRIMARY KEY (inv_id, t_id)
);

INSERT INTO invoice_tag (inv_id, t_id) VALUES (1, 1), (1, 2), (2, 1);

CREATE TABLE document (
    document_id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference VARCHAR(32) NULL
);

CREATE TABLE appointment (
    appointment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    starts_at DATETIME NOT NULL
);

CREATE TABLE import_line (
    account_id INTEGER NOT NULL,
    external_id VARCHAR(32) NOT NULL,
    amount_cents INTEGER NOT NULL,
    note VARCHAR(64) NULL,
    UNIQUE (account_id, external_id)
);

CREATE TABLE legacy_invoice (
    id INTEGER PRIMARY KEY,
    account_id INTEGER NOT NULL,
    amount INTEGER NOT NULL
);

INSERT INTO legacy_invoice (id, account_id, amount) VALUES (901, 1, 1500), (902, 2, 700);

CREATE TABLE invoice_archive (
    invoice_id INTEGER PRIMARY KEY,
    account_id INTEGER NOT NULL,
    total_cents INTEGER NOT NULL
);
