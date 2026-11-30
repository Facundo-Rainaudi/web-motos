-- 0001_add_whatsapp_contacts.sql
-- Crea la tabla de métricas de contacto por WhatsApp (rediseño 2026-11-26).
-- Un registro por click en "Hablar con el vendedor": fecha, moto y vendedor.
CREATE TABLE IF NOT EXISTS whatsapp_contacts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    bike_id      INT UNSIGNED NOT NULL,
    seller_id    INT UNSIGNED NOT NULL,
    contacted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_wc_bike (bike_id),
    KEY idx_wc_seller (seller_id),
    KEY idx_wc_contacted (contacted_at),
    CONSTRAINT fk_wc_bike   FOREIGN KEY (bike_id)   REFERENCES bikes (id) ON DELETE CASCADE,
    CONSTRAINT fk_wc_seller FOREIGN KEY (seller_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
