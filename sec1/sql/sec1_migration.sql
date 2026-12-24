-- =====================================================================
-- sec1 migration (รันหลัง sec2_migration.sql และ sec2_migration_2.sql)
-- รันซ้ำได้ (IF NOT EXISTS) — ถ้าเคยรันชุดก่อนไปแล้วก็ไม่ error
-- =====================================================================

-- 1) เวลาของแต่ละเหตุการณ์เช็กอิน/เช็กเอาต์ (หน้า Check-in)
ALTER TABLE `checkinlog`
  ADD COLUMN IF NOT EXISTS `log_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- 2) ฟอร์มยื่นคำร้อง
--    member_id ว่างได้ (คำร้องเพิ่มคน ยังไม่มีสมาชิกในระบบ)
--    passport_id / role ของคนใหม่
ALTER TABLE `requestform`
  MODIFY `member_id` int(11) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `passport_id` varchar(50) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `role` enum('athlete','staff','official') NULL DEFAULT NULL;

-- 3) โรงแรมที่แอดมินเลือกตอนอนุมัติ (หน้า RequestForm แสดงในประวัติคำร้อง)
ALTER TABLE `requestform`
  ADD COLUMN IF NOT EXISTS `accommodation_id` int(11) NULL DEFAULT NULL;
