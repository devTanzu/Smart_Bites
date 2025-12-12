-- Modify review_type column to support multiple types
-- This will convert the ENUM field to a TEXT field that can store multiple values
ALTER TABLE reviews MODIFY COLUMN review_type TEXT DEFAULT 'restaurant' NOT NULL;

-- Make sure any existing reviews have proper values
UPDATE reviews SET review_type = review_type WHERE 1=1;