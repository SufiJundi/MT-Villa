-- Run this once only when the existing users table already has BOD.
ALTER TABLE users CHANGE BOD DOB DATE NULL;
