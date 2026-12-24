<?php
/**
 * CheckinModel — หน้าเช็กอินของโรงแรม (ตาราง checkinlog)
 * เก็บเฉพาะ "เหตุการณ์" ตอนมีคนเข้า/ออก ไม่ต้องอัปเดตรายชื่อทุกวัน
 * สถานะล่าสุดของคนในการจอง = แถวล่าสุดของ (member_id, slot_date_id) ถ้าไม่มี = ยังไม่มา
 */
class CheckinModel {

    public static function getHotels(): array {
        $conn = sec1_db();
        $rows = $conn->query("SELECT a.id AS acc_id, a.name AS acc_name, a.zone_id, z.name AS zone_name
                              FROM accommodation a INNER JOIN zone z ON z.id = a.zone_id ORDER BY z.id, a.name")->fetch_all(MYSQLI_ASSOC);
        $conn->close();
        return $rows;
    }

    /** วันที่มีคนเข้า/ออกที่โรงแรมนี้ (ไว้เป็นปุ่มลัดเลือกวัน) */
    public static function activeDates(int $accId): array {
        $conn = sec1_db();
        $rows = HousingModel::getBookings($conn, ['acc_id' => $accId]);
        $conn->close();
        $dates = [];
        foreach ($rows as $b) { $dates[$b['checkin_date']] = true; $dates[$b['real_end']] = true; }
        ksort($dates);
        return array_keys($dates);
    }

    /** สถานะล่าสุดของทุกคน แยกตามการจอง: [slot_date_id][member_id] => แถว log */
    private static function latestStatus(mysqli $conn, array $memberIds): array {
        $memberIds = array_values(array_unique(array_map('intval', $memberIds)));
        if (!$memberIds) return [];
        $in = implode(',', $memberIds);
        $rows = $conn->query(
            "SELECT cl.id, cl.member_id, cl.slot_date_id, cl.checkin_status, cl.log_time
             FROM checkinlog cl
             INNER JOIN (SELECT member_id, slot_date_id, MAX(id) AS mid FROM checkinlog
                         WHERE member_id IN ($in) GROUP BY member_id, slot_date_id) x ON x.mid = cl.id"
        )->fetch_all(MYSQLI_ASSOC);
        $out = [];
        foreach ($rows as $r) $out[(int)$r['slot_date_id']][(int)$r['member_id']] = $r;
        return $out;
    }

    /**
     * การจองของโรงแรมที่เกี่ยวกับวัน D (เข้า/พักอยู่/ออกวันนั้น) พร้อมรายชื่อและสถานะ
     */
    public static function day(int $accId, string $date): array {
        $conn = sec1_db();
        $bookings = array_values(array_filter(
            HousingModel::getBookings($conn, ['acc_id' => $accId]),
            fn($b) => $b['checkin_date'] <= $date && $date <= $b['real_end']
        ));
        $members = HousingModel::getMembers($conn, array_column($bookings, 'team_id'));
        $status = self::latestStatus($conn, array_keys($members));
        $conn->close();

        foreach ($bookings as &$b) {
            $sid = (int)$b['slot_date_id'];
            $list = [];
            $prev = HousingModel::addDays($date, -1);
            foreach ($members as $m) {
                $log = $status[$sid][(int)$m['id']] ?? null;
                $tonight = HousingModel::stays($m, $b, $date);       // คืนนี้นอนที่นี่
                $lastNight = HousingModel::stays($m, $b, $prev);     // เมื่อคืนนอนที่นี่
                // คนที่เคยเช็กอินการจองนี้ แสดงต่อจนกว่าจะเช็กเอาต์ (เช่น ถูกเปลี่ยนตัวออกแล้วแต่ยังอยู่)
                if (!$tonight && !$lastNight && !($log && $log['checkin_status'] === 'checkIn')) continue;

                $cur = $log['checkin_status'] ?? null;
                $leaving = !$tonight;                 // วันนี้ต้องออก
                $arriving = $tonight && !$lastNight;  // วันนี้มาถึง
                if ($m['status'] === 'swap' && $cur === 'checkIn' && $leaving) $flag = 'swap';
                elseif ($cur === 'checkIn' && $leaving) $flag = 'should_out';
                elseif ($cur === 'checkIn')       $flag = 'in';
                elseif ($cur === 'checkOut')      $flag = 'out';
                elseif ($leaving)                 $flag = 'gone';
                elseif (!$arriving)               $flag = 'late';     // ควรมาแล้วแต่ยังไม่เช็กอิน
                else                              $flag = 'expected';
                $list[] = $m + ['log' => $log, 'flag' => $flag, 'arriving' => $arriving, 'leaving' => $leaving];
            }
            $b['guests'] = $list;
            $b['count_expected'] = count(array_filter($list, fn($g) => !$g['leaving']));
        }
        unset($b);
        return $bookings;
    }

    /**
     * บันทึกเข้า/ออกหลายคนพร้อมกัน
     * - เช็กอิน: ข้ามคนที่เช็กอินการจองนี้อยู่แล้ว / ถ้ายังค้างเช็กอินที่การจองอื่น (ย้ายโรงแรม) จะเช็กเอาต์ที่เดิมให้อัตโนมัติ
     * - เช็กเอาต์: เฉพาะคนที่สถานะล่าสุดในการจองนี้เป็น checkIn
     */
    public static function record(int $slotDateId, array $memberIds, string $status): array {
        if (!in_array($status, ['checkIn', 'checkOut'], true)) return [false, 'Invalid status'];
        $memberIds = array_values(array_unique(array_filter(array_map('intval', $memberIds))));
        if (!$memberIds) return [false, 'No one selected'];

        $conn = sec1_db();
        try {
            $conn->begin_transaction();
            $rows = HousingModel::getBookings($conn, ['slot_date_id' => $slotDateId]);
            if (!$rows) throw new RuntimeException('Booking not found');
            $b = $rows[0];
            $members = HousingModel::getMembers($conn, [$b['team_id']]);

            // สถานะล่าสุดรวมทุกการจอง ของคนที่เลือก
            $in = implode(',', $memberIds);
            $latestAny = [];
            foreach ($conn->query("SELECT cl.member_id, cl.slot_date_id, cl.checkin_status FROM checkinlog cl
                                   INNER JOIN (SELECT member_id, MAX(id) AS mid FROM checkinlog WHERE member_id IN ($in) GROUP BY member_id) x
                                   ON x.mid = cl.id")->fetch_all(MYSQLI_ASSOC) as $r) {
                $latestAny[(int)$r['member_id']] = $r;
            }

            $ins = $conn->prepare("INSERT INTO checkinlog (checkin_status, member_id, slot_date_id) VALUES (?, ?, ?)");
            $done = 0; $moved = 0; $skipped = 0;
            foreach ($memberIds as $mid) {
                if (!isset($members[$mid])) throw new RuntimeException("Member #$mid is not on the team of this booking");
                $last = $latestAny[$mid] ?? null;
                $lastHere = ($last && (int)$last['slot_date_id'] === $slotDateId) ? $last['checkin_status'] : null;

                if ($status === 'checkIn') {
                    if ($last && $last['checkin_status'] === 'checkIn') {
                        if ((int)$last['slot_date_id'] === $slotDateId) { $skipped++; continue; }
                        $out = 'checkOut'; $oldSd = (int)$last['slot_date_id'];
                        $ins->bind_param('sii', $out, $mid, $oldSd);
                        $ins->execute();
                        $moved++;
                    }
                } else {
                    if ($lastHere !== 'checkIn') { $skipped++; continue; }
                }
                $ins->bind_param('sii', $status, $mid, $slotDateId);
                $ins->execute();
                $done++;
            }
            $ins->close();
            $conn->commit();
            $conn->close();

            $word = $status === 'checkIn' ? 'Checked in' : 'Checked out';
            $msg = "$word $done guests ({$b['country_name']} · {$b['acc_name']})";
            if ($moved) $msg .= " · $moved moved from another accommodation (checked out there automatically)";
            if ($skipped) $msg .= " · skipped $skipped (already in that status)";
            return [$done > 0, $msg];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }
}
