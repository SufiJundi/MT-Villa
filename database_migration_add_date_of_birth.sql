-- Run this once for an existing MT-Villa database that still has only the age column.
-- The old age column is kept because an age value cannot be accurately converted to a date of birth.
ALTER TABLE users ADD COLUMN DOB DATE NULL AFTER phone_number;
