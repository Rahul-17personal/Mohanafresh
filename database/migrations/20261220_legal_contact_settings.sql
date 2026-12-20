-- MohanaFresh legal identity and grievance contact settings.
-- Safe to run more than once. Does not change the website_settings table structure.
INSERT INTO website_settings (setting_key, setting_value, value_type, is_public) VALUES
  ('legal_entity_name', '', 'text', 1),
  ('registered_business_address', '', 'textarea', 1),
  ('grievance_officer_name', '', 'text', 1),
  ('grievance_officer_email', '', 'email', 1),
  ('grievance_officer_phone', '', 'text', 1)
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);
