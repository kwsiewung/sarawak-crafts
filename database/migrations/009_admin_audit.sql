-- Apply once to an existing 008 database before deploying the new admin pages.
-- Keep the original five values in order so existing log entries keep their meaning.
ALTER TABLE audit_logs MODIFY COLUMN action_type ENUM(
        'PRICE_CHANGE',
        'STOCK_CHANGE',
        'ORDER_STATUS_CHANGE',
        'PRODUCT_CREATE',
        'PRODUCT_UPDATE',
        'PRODUCT_DELETE',
        'PUBLICATION_CHANGE',
        'IMAGE_CHANGE',
        'IMAGE_DELETE',
        'CATEGORY_CREATE',
        'CATEGORY_UPDATE',
        'CATEGORY_DELETE',
        'MEMBER_STATUS_CHANGE',
        'ORDER_DETAILS_CHANGE'
    ) NOT NULL;
