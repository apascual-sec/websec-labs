-- One database account per feature of the site, each limited to what that feature needs.
-- A flaw in one page can only reach the data behind that page.
CREATE OR REPLACE USER 'tw_core'@'localhost'       IDENTIFIED BY '@@PW:tw_core@@';
CREATE OR REPLACE USER 'tw_staff'@'localhost'      IDENTIFIED BY '@@PW:tw_staff@@'      WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_search'@'localhost'     IDENTIFIED BY '@@PW:tw_search@@'     WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_stock'@'localhost'      IDENTIFIED BY '@@PW:tw_stock@@'      WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_members'@'localhost'    IDENTIFIED BY '@@PW:tw_members@@'    WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_members_w'@'localhost'  IDENTIFIED BY '@@PW:tw_members_w@@';
CREATE OR REPLACE USER 'tw_analytics'@'localhost'  IDENTIFIED BY '@@PW:tw_analytics@@'  WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_catalog'@'localhost'    IDENTIFIED BY '@@PW:tw_catalog@@'    WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_accounts'@'localhost'   IDENTIFIED BY '@@PW:tw_accounts@@'   WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_insider'@'localhost'    IDENTIFIED BY '@@PW:tw_insider@@';
CREATE OR REPLACE USER 'tw_shipping'@'localhost'   IDENTIFIED BY '@@PW:tw_shipping@@'   WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_orders'@'localhost'     IDENTIFIED BY '@@PW:tw_orders@@'     WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_traffic'@'localhost'    IDENTIFIED BY '@@PW:tw_traffic@@'    WITH MAX_STATEMENT_TIME 10;
CREATE OR REPLACE USER 'tw_traffic_gc'@'localhost' IDENTIFIED BY '@@PW:tw_traffic_gc@@';

GRANT SELECT ON shop_core.*      TO 'tw_core'@'localhost';
GRANT SELECT ON shop_staff.*     TO 'tw_staff'@'localhost';
GRANT SELECT ON shop_search.*    TO 'tw_search'@'localhost';
GRANT SELECT ON shop_stock.*     TO 'tw_stock'@'localhost';
GRANT SELECT ON shop_members.*   TO 'tw_members'@'localhost';
GRANT INSERT ON shop_members.members TO 'tw_members_w'@'localhost';
GRANT SELECT ON shop_analytics.* TO 'tw_analytics'@'localhost';
GRANT SELECT ON shop_catalog.*   TO 'tw_catalog'@'localhost';
GRANT SELECT, INSERT ON shop_accounts.customers TO 'tw_accounts'@'localhost';
GRANT SELECT ON shop_accounts.insider_drops     TO 'tw_insider'@'localhost';
GRANT SELECT ON shop_shipping.*  TO 'tw_shipping'@'localhost';
GRANT SELECT ON shop_orders.*    TO 'tw_orders'@'localhost';
GRANT SELECT ON shop_traffic.*   TO 'tw_traffic'@'localhost';
GRANT INSERT ON shop_traffic.pageviews TO 'tw_traffic'@'localhost';
GRANT SELECT, DELETE ON shop_traffic.pageviews TO 'tw_traffic_gc'@'localhost';
FLUSH PRIVILEGES;
