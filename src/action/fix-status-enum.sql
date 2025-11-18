-- SQL script to fix status enum values in attendances table
-- Run this to update existing data from old status values to new ones

-- Update On Time to Hadir
UPDATE attendances SET status = 'Hadir' WHERE status = 'On Time';

-- Update Late to Terlambat  
UPDATE attendances SET status = 'Terlambat' WHERE status = 'Late';

-- Update Overtime to Lembur
UPDATE attendances SET status = 'Lembur' WHERE status = 'Overtime';

-- Update Not Checked Out to Pulang Cepat (if needed)
UPDATE attendances SET status = 'Pulang Cepat' WHERE status = 'Not Checked Out';

-- Show count of updated records
SELECT 
    status, 
    COUNT(*) as count 
FROM attendances 
GROUP BY status 
ORDER BY count DESC;