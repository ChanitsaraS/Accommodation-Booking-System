<?php
/**
 * TeamStayModel — หน้าให้ทีมกรอกรายชื่อผู้เข้าพัก
 * ทีมเลือกการจอง (โรงแรม + ช่วงวัน) ที่จัดไว้ให้ แล้วเลือกว่าใครพักที่นี่ วันมา-วันกลับเมื่อไร
 *   "พักที่นี่" → บันทึก date_in / date_out และปักหมุดคนนั้นไว้กับการจองนี้ (members.stay_slot_date_id)
 *   "ไม่มา"     → ล้างวันและหมุด (ไม่นับเป็นผู้เข้าพัก)
 */
class TeamStayModel {

    public static function findTeam(mysqli $conn, int $countryId, int $sportId): ?array {
        $st = $conn->prepare("SELECT t.id, c.name AS country_name, s.name AS sport_name, s.people_count_quota AS quota
                              FROM teams t INNER JOIN country c ON c.id = t.country_id INNER JOIN sports s ON s.id = t.sport_id
                              WHERE t.country_id = ? AND t.sport_id = ?");
        $st->bind_param('ii', $countryId, $sportId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ?: null;
    }

    /** ข้อมูลหน้า: ทีม, การจองทั้งหมดของทีม, การจองที่เลือก, สมาชิกพร้อมสถานะ */
    public static function load(int $countryId, int $sportId, int $slotDateId): array {
        $out = ['team' => null, 'bookings' => [], 'booking' => null, 'members' => []];
        if ($countryId <= 0 || $sportId <= 0) return $out;
        $conn = sec1_db();
        $team = self::findTeam($conn, $countryId, $sportId);
        if (!$team) { $conn->close(); return $out; }
        $out['team'] = $team;
        $bookings = HousingModel::getBookings($conn, ['team_id' => $team['id']]);
        $members = HousingModel::getMembers($conn, [$team['id']]);
        $conn->close();

        foreach ($bookings as &$b) {
            $r = HousingModel::roster($b, $members);
            $b['roster_max'] = $r['max'];
            $b['roster_count'] = count($r['confirmed']);
            if ((int)$b['slot_date_id'] === $slotDateId) $out['booking'] = $b;
        }
        unset($b);
        $out['bookings'] = $bookings;
        if (!$out['booking'] && $bookings) $out['booking'] = $bookings[0];

        if ($out['booking']) {
            $b = $out['booking'];
            $nights = HousingModel::nights($b['checkin_date'], $b['real_end']);
            foreach ($members as $m) {
                if ($m['status'] === 'swap') continue;
                $here = false;
                foreach ($nights as $n) if (HousingModel::stays($m, $b, $n)) { $here = true; break; }
                $elsewhere = null;
                if (!$here && $m['stay_slot_date_id'] && $m['pin_hotel']) $elsewhere = $m['pin_hotel'];
                $m['here'] = $here;
                $m['elsewhere'] = $elsewhere;
                $m['eligible'] = HousingModel::eligible($m, $b);
                $out['members'][] = $m;
            }
            // คนที่เป็นของประเภทนี้ขึ้นก่อน
            usort($out['members'], fn($x, $y) => [$y['here'], $y['eligible']] <=> [$x['here'], $x['eligible']]);
        }
        return $out;
    }

    /**
     * บันทึกรายชื่อ
     * @param array $rows [member_id => ['mode' => 'here'|'none'|'', 'in' => Y-m-d, 'out' => Y-m-d]]
     */
    public static function save(int $slotDateId, array $rows): array {
        $conn = sec1_db();
        try {
            $conn->begin_transaction();
            $bk = HousingModel::getBookings($conn, ['slot_date_id' => $slotDateId]);
            if (!$bk) throw new RuntimeException('Booking not found');
            $b = $bk[0];
            $members = HousingModel::getMembers($conn, [$b['team_id']]);
            $here = 0; $none = 0;
            $upd = $conn->prepare("UPDATE members SET date_in = ?, date_out = ?, stay_slot_date_id = ? WHERE id = ?");
            foreach ($rows as $mid => $row) {
                $mid = (int)$mid;
                $mode = $row['mode'] ?? '';
                if ($mode === '') continue;
                if (!isset($members[$mid])) throw new RuntimeException("Member #$mid is not on this team");
                $name = $members[$mid]['fname'] . ' ' . $members[$mid]['lname'];
                if ($mode === 'here') {
                    $in = sec1_date($row['in'] ?? '');
                    $out = sec1_date($row['out'] ?? '');
                    if (!$in || !$out) throw new RuntimeException("$name: enter arrival and departure dates");
                    if ($out <= $in) throw new RuntimeException("$name: departure must be after arrival");
                    if ($in >= $b['real_end'] || $out <= $b['checkin_date']) throw new RuntimeException("$name: dates do not overlap this booking ({$b['checkin_date']} to {$b['real_end']})");
                    $pin = $slotDateId;
                    $upd->bind_param('ssii', $in, $out, $pin, $mid);
                    $here++;
                } elseif ($mode === 'none') {
                    $null = null;
                    $upd->bind_param('ssii', $null, $null, $null, $mid);
                    $none++;
                } else continue;
                $upd->execute();
            }
            $upd->close();

            // เทียบกับจำนวนที่จองไว้
            $r = HousingModel::roster($b, HousingModel::getMembers($conn, [$b['team_id']]));
            $conn->commit();
            $conn->close();
            $msg = "List saved: $here staying at {$b['acc_name']}" . ($none ? " · $none not staying" : '')
                 . "\nMax guests per night {$r['max']} / Booked {$b['people']}";
            if ($r['max'] > (int)$b['people']) {
                $msg .= "\nExceeds the booking by " . ($r['max'] - (int)$b['people']) . ' — submit an Add Member request, or update the booking capacity on the SlotDate page';
                return [false, $msg];
            }
            return [true, $msg];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }
}
