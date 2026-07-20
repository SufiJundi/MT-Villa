-- Run this once only when the existing users table already has date_of_birth.
ALTER TABLE users CHANGE date_of_birth BOD DATE NULL;
