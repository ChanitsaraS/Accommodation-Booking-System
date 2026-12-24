<?php
/**
 * requestForm — คำร้องของทีม (เปลี่ยนตัว / เพิ่มคน / ขออยู่ต่อ)
 *
 * sec1 (แบม) ทำเฉพาะ "ยื่นคำร้อง" (ปุ่ม + ในหน้า RequestForm)
 * รายการคำร้อง + อนุมัติ + ปรับที่พัก อยู่ที่ sec4 (หน้า Admin) — ผลต่อฐานข้อมูลตอนอนุมัติ:
 *   replace_member : สร้างสมาชิกใหม่ (วันมา-กลับตามคำร้อง หรือใช้ของคนเดิม) คัดลอกประเภทที่ลงแข่ง
 *                    คนเดิม status = 'swap' และวันกลับ = วันที่คนใหม่มาถึง
 *                    ที่พักใช้เตียงเดิม (ถ้าช่วงวันทำให้คนเกิน ระบบเพิ่มจำนวนคนในการจองให้)
 *   add_member     : สร้างสมาชิกใหม่ ถ้าทีมเกิน quota ของกีฬา = จ่ายเอง (selfPay)
 *                    เพิ่มจำนวนคนในการจองของทีมที่รายชื่อเกิน (ไม่พอ → ใช้ buffer โรงแรมเดียวกัน)
 *   extend_stay    : เลื่อนวันกลับของคนนั้น และตั้งเป็นจ่ายเอง
 *                    ถ้าทีมตกรอบแล้ว → จองต่อท้ายที่โรงแรมเดิม (+1 คน)
 *                    ถ้าทีมยังแข่งอยู่ → ที่พักมาจาก slot รอบถัดไปตามปกติ
 */
class requestForm {

    public static function getFilters(): array {
        $conn = sec1_db();
        $countries = $conn->query("SELECT id, name FROM country ORDER BY name")->fetch_all(MYSQLI_ASSOC);
        $sports = $conn->query("SELECT id, name FROM sports ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        $conn->close();
        return ['countries' => $countries, 'sports' => $sports];
    }

    /** คำร้องที่ทีม (ประเทศ + กีฬา) เคยส่ง พร้อมสถานะ — กรองตามประเภทคำร้องได้ */
    public static function history(int $countryId, int $sportId, string $type = ''): array {
        $conn = sec1_db();
        $sql = "SELECT rf.id, rf.type, rf.status, rf.date_in, rf.date_out, rf.housing_note,
                       COALESCE(m.fname, rf.fname) AS member_fname, COALESCE(m.lname, rf.lname) AS member_lname,
                       rf.fname, rf.lname, c.name AS country_name, s.name AS sport_name,
                       a.name AS hotel_name, ad.name AS admin_name
                FROM requestform rf
                INNER JOIN country c ON c.id = rf.country_id
                INNER JOIN sports s ON s.id = rf.sport_id
                LEFT JOIN members m ON m.id = rf.member_id
                LEFT JOIN accommodation a ON a.id = rf.accommodation_id
                LEFT JOIN admin ad ON ad.id = rf.admin_id
                WHERE 1 = 1";
        $types = ''; $params = [];
        if ($countryId > 0) { $sql .= " AND rf.country_id = ?"; $types .= 'i'; $params[] = $countryId; }
        if ($sportId > 0)   { $sql .= " AND rf.sport_id = ?";   $types .= 'i'; $params[] = $sportId; }
        if (in_array($type, ['replace_member', 'add_member', 'extend_stay'], true)) { $sql .= " AND rf.type = ?"; $types .= 's'; $params[] = $type; }
        $sql .= " ORDER BY rf.id DESC";
        $st = $conn->prepare($sql);
        if ($types !== '') $st->bind_param($types, ...$params);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        $conn->close();
        return $rows;
    }

    /** สมาชิกของทีม (ประเทศ + กีฬา) สำหรับ dropdown ในฟอร์ม */
    public static function getMembers(int $countryId, int $sportId): array {
        $conn = sec1_db();
        $st = $conn->prepare("SELECT m.id, m.fname, m.lname, m.type, m.date_in, m.date_out
                              FROM members m INNER JOIN teams t ON t.id = m.team_id
                              WHERE t.country_id = ? AND t.sport_id = ? AND m.status <> 'swap'
                              ORDER BY m.fname, m.lname");
        $st->bind_param('ii', $countryId, $sportId);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        $conn->close();
        return $rows;
    }

    private static function findTeam(mysqli $conn, int $countryId, int $sportId): ?int {
        $st = $conn->prepare("SELECT id FROM teams WHERE country_id = ? AND sport_id = ?");
        $st->bind_param('ii', $countryId, $sportId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ? (int)$row['id'] : null;
    }

    private static function getMember(mysqli $conn, int $id, bool $lock = false): ?array {
        $st = $conn->prepare("SELECT * FROM members WHERE id = ?" . ($lock ? " FOR UPDATE" : ""));
        $st->bind_param('i', $id);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ?: null;
    }

    // ------------------------------------------------------------------
    // ยื่นคำร้อง
    // ------------------------------------------------------------------

    public static function save(array $in): array {
        $type      = $in['type'] ?? '';
        $countryId = (int)($in['country_id'] ?? 0);
        $sportId   = (int)($in['sport_id'] ?? 0);
        $memberId  = (int)($in['member_id'] ?? 0);
        $fname     = trim($in['fname'] ?? '');
        $lname     = trim($in['lname'] ?? '');
        $passport  = trim($in['passport_id'] ?? '');
        $gender    = $in['gender'] ?? '';
        $role      = $in['role'] ?? '';
        $dateIn    = sec1_date($in['date_in'] ?? '');
        $dateOut   = sec1_date($in['date_out'] ?? '');
        $newOut    = sec1_date($in['new_date_out'] ?? '');

        if (!in_array($type, ['replace_member', 'add_member', 'extend_stay'], true)) return [false, 'Select a request type'];
        if ($countryId <= 0 || $sportId <= 0) return [false, 'Select a country and sport'];

        $conn = sec1_db();
        try {
            $teamId = self::findTeam($conn, $countryId, $sportId);
            if (!$teamId) throw new RuntimeException('This country has no team in this sport');

            $member = null;
            if ($type !== 'add_member') {
                $member = $memberId ? self::getMember($conn, $memberId) : null;
                if (!$member || (int)$member['team_id'] !== $teamId) throw new RuntimeException('Select a member of this team');
                if ($member['status'] === 'swap') throw new RuntimeException('This member has already been replaced');
            }

            if ($type === 'replace_member' || $type === 'add_member') {
                if ($fname === '' || $lname === '' || $passport === '') throw new RuntimeException('Enter the new member\'s first name, last name and passport number');
                if (!in_array($gender, ['male', 'female'], true)) throw new RuntimeException('Select the new member\'s gender');
                if (($dateIn === null) !== ($dateOut === null)) throw new RuntimeException('Enter both arrival and departure dates');
                if ($dateIn && $dateOut <= $dateIn) throw new RuntimeException('Departure must be after arrival');
            }
            if ($type === 'add_member') {
                if (!in_array($role, ['athlete', 'staff', 'official'], true)) throw new RuntimeException('Select the new member\'s role');
                if (!$dateIn) throw new RuntimeException('An Add Member request needs arrival and departure dates');
            }
            if ($type === 'replace_member') {
                $role = $member['type'];
            }
            if ($type === 'extend_stay') {
                if (!$newOut) throw new RuntimeException('Enter the new departure date');
                if ($member['date_out'] !== null && $newOut <= $member['date_out']) throw new RuntimeException('The new departure date must be after the current one (' . $member['date_out'] . ')');
                $fname = $member['fname']; $lname = $member['lname']; $gender = $member['gender'];
                $passport = $member['passport_id']; $role = $member['type'];
                $dateIn = $member['date_in']; $dateOut = $newOut;
            }

            $memberParam = $member ? (int)$member['id'] : null;
            $roleParam = $role !== '' ? $role : null;
            $st = $conn->prepare(
                "INSERT INTO requestform (fname, lname, gender, type, status, date_in, date_out, country_id, sport_id, member_id, passport_id, role)
                 VALUES (?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?)"
            );
            $st->bind_param('ssssssiiiss', $fname, $lname, $gender, $type, $dateIn, $dateOut, $countryId, $sportId, $memberParam, $passport, $roleParam);
            $st->execute();
            $st->close();
            $conn->close();
            return [true, 'Request submitted — waiting for admin approval (sec4)'];
        } catch (Throwable $e) {
            $conn->close();
            return [false, $e->getMessage()];
        }
    }

    /** ลบคำร้อง — ได้เฉพาะที่แอดมินยังไม่อนุมัติ (status = pending) */
    public static function delete(int $id): array {
        if ($id <= 0) return [false, 'Request not found'];
        $conn = sec1_db();
        $st = $conn->prepare("DELETE FROM requestform WHERE id = ? AND status = 'pending'");
        $st->bind_param('i', $id);
        $st->execute();
        $n = $st->affected_rows;
        $st->close();
        $conn->close();
        return $n > 0 ? [true, "Request #$id deleted"] : [false, 'Cannot delete: this request was already approved/rejected or does not exist'];
    }
}
