-- Add guru_additional column to existing program_reports table
USE school_management;

ALTER TABLE program_reports 
ADD COLUMN guru_additional TEXT AFTER guru6;
