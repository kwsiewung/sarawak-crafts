-- Run on the selected SarawakMart database only after backing it up.
-- Preconditions: orders exists, inventory_state does not exist, and the
-- database already has Shipped, tracking_number and admin_notes.
-- Test on a copy first. Existing orders retain NULL (unverified inventory).
-- Do not backfill without an authoritative deduction record.
-- A future checkout must lock/update stock, create the order and its order
-- items, and set inventory_state to deducted in the same transaction.
-- If reverting the app, leave the column intact. Export state before any
-- database-level recovery so previously restored orders stay identifiable.
ALTER TABLE orders
    ADD COLUMN inventory_state ENUM('not_deducted', 'deducted', 'restored') NULL DEFAULT NULL;
