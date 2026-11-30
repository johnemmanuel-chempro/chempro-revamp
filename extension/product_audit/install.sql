-- Product edit audit.
-- Writes daily files under the OpenCart logs folder. No audit table.
-- Prefix matches config.php DB_PREFIX (oc_). Safe to run more than once.
-- Does not alter product, cart, checkout, or session tables.

INSERT INTO `oc_event` (`code`, `description`, `trigger`, `action`, `status`, `sort_order`)
SELECT 'product_audit', 'Snapshot product fields before an edit', 'admin/model/catalog/product.editProduct/before', 'extension/product_audit/event/product.before', 1, 99
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `oc_event` WHERE `code` = 'product_audit' AND `trigger` = 'admin/model/catalog/product.editProduct/before'
);

INSERT INTO `oc_event` (`code`, `description`, `trigger`, `action`, `status`, `sort_order`)
SELECT 'product_audit', 'Snapshot product fields before an edit', 'admin/model/catalog/product/editProduct/before', 'extension/product_audit/event/product.before', 1, 99
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `oc_event` WHERE `code` = 'product_audit' AND `trigger` = 'admin/model/catalog/product/editProduct/before'
);

INSERT INTO `oc_event` (`code`, `description`, `trigger`, `action`, `status`, `sort_order`)
SELECT 'product_audit', 'Write the product field delta after an edit', 'admin/model/catalog/product.editProduct/after', 'extension/product_audit/event/product.after', 1, 0
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `oc_event` WHERE `code` = 'product_audit' AND `trigger` = 'admin/model/catalog/product.editProduct/after'
);

INSERT INTO `oc_event` (`code`, `description`, `trigger`, `action`, `status`, `sort_order`)
SELECT 'product_audit', 'Write the product field delta after an edit', 'admin/model/catalog/product/editProduct/after', 'extension/product_audit/event/product.after', 1, 0
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `oc_event` WHERE `code` = 'product_audit' AND `trigger` = 'admin/model/catalog/product/editProduct/after'
);

INSERT INTO `oc_extension` (`extension`, `type`, `code`)
SELECT 'product_audit', 'module', 'product_audit'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `oc_extension` WHERE `type` = 'module' AND `code` = 'product_audit'
);

INSERT INTO `oc_cron` (`code`, `description`, `cycle`, `action`, `status`, `date_added`, `date_modified`)
SELECT 'product_audit_purge', 'Delete product audit logs older than the retention window', 'day', 'extension/product_audit/cron/purge', 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `oc_cron` WHERE `code` = 'product_audit_purge'
);
