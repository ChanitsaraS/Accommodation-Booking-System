<?php
class HousingModel {

    const REAL_END_SQL = "IF(s.match_status = 'lose', sd.checkout_date,
                             GREATEST(sd.checkout_date, COALESCE(lh.extend_to_date, sd.checkout_date)))";
    const HOLD_END_SQL = "GREATEST(sd.checkout_date, COALESCE(lh.extend_to_date, sd.checkout_date))";


    public static function db(): mysqli {
        require("../connection_connect.php");
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn->set_charset('utf8mb4');
        return $conn;
    }
    public static function nights(?string $from, ?string $toEx): array {
        if (!$from || !$toEx) return [];
        $out = [];
        $d = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($toEx);
        $guard = 0;
        while ($d < $end && $guard++ < 400) { $out[] = $d->format('Y-m-d'); $d = $d->modify('+1 day'); }
        return $out;
    }

    public static function addDays(string $date, int $n): string {
        return (new DateTimeImmutable($date))->modify(($n >= 0 ? '+' : '') . $n . ' day')->format('Y-m-d');
    }

 
    public static function categoryGender(string $name): ?string {
        $n = strtolower($name);
        if (str_contains($n, 'mixed')) return null;
        if (str_contains($n, 'female')) return 'female';
        if (str_contains($n, 'male')) return 'male';
        return null;
    }

    
    public static function eligible(array $m, array $b): bool {
        if ((int)$m['team_id'] !== (int)$b['team_id']) return false;
        if (($m['type'] ?? 'athlete') !== 'athlete') return true;
        if (!empty($m['categories'])) return in_array((int)$b['category_id'], $m['categories'], true);
        $g = self::categoryGender((string)$b['category_name']);
        return $g === null || $g === $m['gender'];
    }

    public static function stays(array $m, array $b, string $night): bool {
        if (!self::presentOn($m, $night)) return false;
        $pin = (int)($m['stay_slot_date_id'] ?? 0);
        if ($pin && !empty($m['pin_in']) && $m['pin_in'] <= $night && $night < $m['pin_end']) {
            return $pin === (int)$b['slot_date_id'];
        }
        if (!empty($b['addon'])) return false;
        return self::eligible($m, $b) && $b['checkin_date'] <= $night && $night < $b['real_end'];
    }

    public static function presentOn(array $m, string $night): bool {
        return $m['date_in'] !== null && $m['date_out'] !== null && $m['date_in'] <= $night && $night < $m['date_out'];
    }


    private static function bookingSelect(): string {
        return "SELECT sd.id AS slot_date_id, sd.checkin_date, sd.checkout_date,
                       sd.realquantity_person AS people, sd.realquantity_room AS rooms,
                       lh.extend_to_date, a.id AS acc_id, a.name AS acc_name, a.capacity, a.zone_id, z.name AS zone_name,
                       s.id AS slot_id, s.seat_no, s.match_status, s.team_id,
                       st.name AS stage_name, st.sport_category_id AS category_id, sc.name AS category_name,
                       sp.id AS sport_id, sp.name AS sport_name, c.id AS country_id, c.name AS country_name,
                       EXISTS(SELECT 1 FROM slotdate o WHERE o.slot_id = sd.slot_id AND o.id <> sd.id
                                AND (o.realquantity_person > sd.realquantity_person
                                     OR (o.realquantity_person = sd.realquantity_person AND o.id < sd.id))) AS addon,
                       " . self::REAL_END_SQL . " AS real_end,
                       " . self::HOLD_END_SQL . " AS hold_end
                FROM slotdate sd
                INNER JOIN accommodation a ON a.id = sd.accommodation_id
                INNER JOIN zone z ON z.id = a.zone_id
                LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
                INNER JOIN slot s ON s.id = sd.slot_id
                INNER JOIN teams t ON t.id = s.team_id
                INNER JOIN country c ON c.id = t.country_id
                INNER JOIN stages st ON st.id = s.stage_id
                INNER JOIN sportcategory sc ON sc.id = st.sport_category_id
                INNER JOIN sports sp ON sp.id = sc.sport_id";
    }

    public static function getBookings(mysqli $conn, array $f = []): array {
        $where = []; $types = ''; $params = [];
        foreach (['zone_id' => 'a.zone_id', 'acc_id' => 'a.id', 'team_id' => 's.team_id', 'country_id' => 'c.id', 'slot_date_id' => 'sd.id'] as $k => $col) {
            if (!empty($f[$k])) { $where[] = "$col = ?"; $types .= 'i'; $params[] = (int)$f[$k]; }
        }
        $sql = self::bookingSelect() . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY sd.checkin_date, a.name, c.name, sd.id";
        $st = $conn->prepare($sql);
        if ($types !== '') $st->bind_param($types, ...$params);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        return $rows;
    }

    public static function getMembers(mysqli $conn, array $teamIds): array {
        $teamIds = array_values(array_unique(array_filter(array_map('intval', $teamIds))));
        if (!$teamIds) return [];
        $in = implode(',', $teamIds);
        $members = [];
        $res = $conn->query("SELECT m.id, m.passport_id, m.type, m.payment_status, m.fname, m.lname, m.status, m.team_id, m.gender,
                                    m.date_in, m.date_out, m.stay_slot_date_id,
                                    p.checkin_date AS pin_in, pa.name AS pin_hotel,
                                    IF(ps.match_status = 'lose', p.checkout_date,
                                       GREATEST(p.checkout_date, COALESCE(pl.extend_to_date, p.checkout_date))) AS pin_end
                             FROM members m
                             LEFT JOIN slotdate p ON p.id = m.stay_slot_date_id
                             LEFT JOIN lockhotel pl ON pl.slot_date_id = p.id
                             LEFT JOIN slot ps ON ps.id = p.slot_id
                             LEFT JOIN accommodation pa ON pa.id = p.accommodation_id
                             WHERE m.team_id IN ($in) ORDER BY m.type, m.fname, m.lname");
        foreach ($res->fetch_all(MYSQLI_ASSOC) as $m) {
            $m['categories'] = [];
            $members[(int)$m['id']] = $m;
        }
        if ($members) {
            $ids = implode(',', array_keys($members));
            $res = $conn->query("SELECT member_id, sport_category_id FROM competitionat WHERE member_id IN ($ids)");
            foreach ($res->fetch_all(MYSQLI_ASSOC) as $r) {
                $members[(int)$r['member_id']]['categories'][] = (int)$r['sport_category_id'];
            }
        }
        return $members;
    }

    public static function roster(array $b, array $members): array {
        $nights = self::nights($b['checkin_date'], $b['real_end']);
        $confirmed = []; $unconfirmed = []; $count = array_fill_keys($nights, 0);
        foreach ($members as $m) {
            if ($m['date_in'] === null || $m['date_out'] === null) {
                if (empty($b['addon']) && self::eligible($m, $b) && ($m['status'] ?? '') !== 'swap') $unconfirmed[] = $m;
                continue;
            }
            $here = false;
            foreach ($nights as $n) if (self::stays($m, $b, $n)) { $count[$n]++; $here = true; }
            if ($here) $confirmed[] = $m;
        }
        $max = $count ? max($count) : 0;
        $maxDate = $max ? array_search($max, $count, true) : null;
        return ['confirmed' => $confirmed, 'unconfirmed' => $unconfirmed, 'max' => $max, 'max_date' => $maxDate];
    }
    public static function minFree(mysqli $conn, int $accId, string $from, string $toEx, ?int $exclude = null): array {
        $st = $conn->prepare("SELECT capacity FROM accommodation WHERE id = ? FOR UPDATE");
        $st->bind_param('i', $accId);
        $st->execute();
        $cap = (int)($st->get_result()->fetch_assoc()['capacity'] ?? 0);
        $st->close();

        $st = $conn->prepare(
            "SELECT sd.id, sd.checkin_date, " . self::HOLD_END_SQL . " AS hold_end, sd.realquantity_person AS people
             FROM slotdate sd LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
             WHERE sd.accommodation_id = ? AND sd.checkin_date < ? AND " . self::HOLD_END_SQL . " > ?"
        );
        $st->bind_param('iss', $accId, $toEx, $from);
        $st->execute();
        $used = [];
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            if ($exclude !== null && (int)$r['id'] === $exclude) continue;
            foreach (self::nights($r['checkin_date'], $r['hold_end']) as $n) $used[$n] = ($used[$n] ?? 0) + (int)$r['people'];
        }
        $st->close();
        $worst = $cap; $date = null;
        foreach (self::nights($from, $toEx) as $n) {
            $free = $cap - ($used[$n] ?? 0);
            if ($date === null || $free < $worst) { $worst = $free; $date = $n; }
        }
        return [$worst, $date, $cap];
    }

    public static function setPeople(mysqli $conn, array $b, int $newPeople): string {
        $old = (int)$b['people'];
        if ($newPeople === $old) return 'The booking already matches the guest list';
        if ($newPeople < 1) throw new RuntimeException('Number of people must be greater than 0');

        $note = '';
        if ($newPeople > $old) {
            $need = $newPeople - $old;
            [$free, $date] = self::minFree($conn, (int)$b['acc_id'], $b['checkin_date'], $b['hold_end'], (int)$b['slot_date_id']);
            $free -= $old; 
            if ($need > $free) {
                $short = $need - max(0, $free);
                $st = $conn->prepare(
                    "SELECT sd.id, sd.realquantity_person AS people FROM slotdate sd
                     INNER JOIN lockhotel lh ON lh.slot_date_id = sd.id
                     WHERE sd.accommodation_id = ? AND sd.slot_id IS NULL AND lh.ismanlock = 1
                       AND sd.checkin_date <= ? AND " . self::HOLD_END_SQL . " >= ? AND sd.realquantity_person >= ?
                     ORDER BY sd.realquantity_person DESC LIMIT 1 FOR UPDATE"
                );
                $st->bind_param('issi', $b['acc_id'], $b['checkin_date'], $b['hold_end'], $short);
                $st->execute();
                $buf = $st->get_result()->fetch_assoc();
                $st->close();
                if (!$buf) {
                    throw new RuntimeException(sprintf('%s on the night of %s does not have enough space (short by %d) and has no buffer — book more on the Advance Booking page (sec2)', $b['acc_name'], $date, $short));
                }
                $left = (int)$buf['people'] - $short;
                if ($left > 0) {
                    $st = $conn->prepare("UPDATE slotdate SET realquantity_person = ?, realquantity_room = 0 WHERE id = ?");
                    $st->bind_param('ii', $left, $buf['id']);
                    $st->execute(); $st->close();
                    $st = $conn->prepare("UPDATE lockhotel SET quantity_person = ?, quantity_room = 0 WHERE slot_date_id = ?");
                    $st->bind_param('ii', $left, $buf['id']);
                    $st->execute(); $st->close();
                } else {
                    $st = $conn->prepare("DELETE FROM lockhotel WHERE slot_date_id = ?");
                    $st->bind_param('i', $buf['id']); $st->execute(); $st->close();
                    $st = $conn->prepare("DELETE FROM slotdate WHERE id = ?");
                    $st->bind_param('i', $buf['id']); $st->execute(); $st->close();
                }
                $note = " (used $short from this accommodation's buffer)";
            }
        }

        $st = $conn->prepare("UPDATE slotdate SET realquantity_person = ?, realquantity_room = 0 WHERE id = ?");
        $st->bind_param('ii', $newPeople, $b['slot_date_id']);
        $st->execute(); $st->close();
        $st = $conn->prepare("UPDATE lockhotel SET quantity_person = ?, quantity_room = 0 WHERE slot_date_id = ?");
        $st->bind_param('ii', $newPeople, $b['slot_date_id']);
        $st->execute(); $st->close();

        return sprintf('%s: %d → %d people%s (waiting for the accommodation to reconfirm rooms)', $b['acc_name'], $old, $newPeople, $note);
    }

    /**หน้า SlotDate */

    /** การจองทั้งหมด + รายชื่อ + สถานะ */
    public static function overview(array $filters): array {
        $conn = self::db();
        $bookings = self::getBookings($conn, $filters);
        $members = self::getMembers($conn, array_column($bookings, 'team_id'));
        $conn->close();
        foreach ($bookings as &$b) {
            $r = self::roster($b, $members);
            $b['roster'] = $r['confirmed'];
            $b['unconfirmed'] = count($r['unconfirmed']);
            $b['roster_max'] = $r['max'];
            $b['roster_max_date'] = $r['max_date'];
            if ($r['max'] === 0) $b['state'] = 'empty';
            elseif ($r['max'] > (int)$b['people']) $b['state'] = 'over';
            elseif ($r['max'] < (int)$b['people']) $b['state'] = 'under';
            else $b['state'] = 'ok';
        }
        unset($b);
        return $bookings;
    }


    public static function uncovered(array $filters): array {
        $conn = self::db();
        $bookings = self::getBookings($conn, array_intersect_key($filters, ['country_id' => 1, 'team_id' => 1]));
        $teamIds = array_unique(array_column($bookings, 'team_id'));
        $members = self::getMembers($conn, $teamIds);
        $conn->close();

        $byTeam = [];
        foreach ($bookings as $b) $byTeam[(int)$b['team_id']][] = $b;

        $out = [];
        foreach ($members as $m) {
            if ($m['status'] === 'swap' || $m['date_in'] === null || $m['date_out'] === null) continue;
            $mine = array_filter($byTeam[(int)$m['team_id']] ?? [], fn($b) => self::eligible($m, $b));
            if (!$mine) continue; 
            $alive = false;
            foreach ($mine as $b) if ($b['match_status'] !== 'lose') $alive = true;
            $missing = [];
            foreach (self::nights($m['date_in'], $m['date_out']) as $n) {
                $covered = false;
                foreach ($byTeam[(int)$m['team_id']] as $b) if (self::stays($m, $b, $n)) { $covered = true; break; }
                if (!$covered) $missing[] = $n;
            }
            if (!$missing) continue;
            $last = max(array_column($mine, 'real_end'));
            $kind = ($alive && min($missing) >= $last) ? 'waiting' : 'missing';
            $out[] = $m + ['nights' => $missing, 'kind' => $kind, 'country_name' => reset($mine)['country_name'], 'sport_name' => reset($mine)['sport_name']];
        }
        return $out;
    }

    public static function syncBooking(int $slotDateId): array {
        $conn = self::db();
        try {
            $conn->begin_transaction();
            $rows = self::getBookings($conn, ['slot_date_id' => $slotDateId]);
            if (!$rows) throw new RuntimeException('Booking not found');
            $b = $rows[0];
            $r = self::roster($b, self::getMembers($conn, [$b['team_id']]));
            if ($r['max'] === 0) throw new RuntimeException('No guests with confirmed travel dates in this booking period yet');
            $msg = self::setPeople($conn, $b, $r['max']);
            $conn->commit();
            $conn->close();
            return [true, $msg];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }
    public static function fillTeamDates(int $slotDateId): array {
        $conn = self::db();
        try {
            $rows = self::getBookings($conn, ['slot_date_id' => $slotDateId]);
            if (!$rows) throw new RuntimeException('Booking not found');
            $b = $rows[0];
            $all = self::getBookings($conn, ['team_id' => $b['team_id']]);
            $same = array_filter($all, fn($x) => (int)$x['category_id'] === (int)$b['category_id']);
            $in = min(array_column($same, 'checkin_date'));
            $out = max(array_column($same, 'real_end'));
            $n = 0;
            $st = $conn->prepare("UPDATE members SET date_in = ?, date_out = ? WHERE id = ? AND date_in IS NULL AND date_out IS NULL");
            foreach (self::getMembers($conn, [$b['team_id']]) as $m) {
                if (!self::eligible($m, $b) || $m['date_in'] !== null) continue;
                $st->bind_param('ssi', $in, $out, $m['id']);
                $st->execute();
                $n += $st->affected_rows;
            }
            $st->close();
            $conn->close();
            return [true, "Set arrival $in and departure $out for $n people"];
        } catch (Throwable $e) {
            $conn->close();
            return [false, $e->getMessage()];
        }
    }

    public static function growTeamBookings(mysqli $conn, int $teamId): array {
        $notes = [];
        $bookings = self::getBookings($conn, ['team_id' => $teamId]);
        $members = self::getMembers($conn, [$teamId]);
        foreach ($bookings as $b) {
            $r = self::roster($b, $members);
            if ($r['max'] > (int)$b['people']) $notes[] = self::setPeople($conn, $b, $r['max']);
        }
        return $notes;
    }

    public static function lastBase(mysqli $conn, array $member): ?array {
        $bookings = array_values(array_filter(self::getBookings($conn, ['team_id' => $member['team_id']]), fn($b) => empty($b['addon']) && self::eligible($member, $b)));
        if (!$bookings) return null;
        $base = [];
        foreach ($bookings as $b) {
            $sid = (int)$b['slot_id'];
            if (!isset($base[$sid]) || $b['checkin_date'] < $base[$sid]['checkin_date']) $base[$sid] = $b;
        }
        usort($base, fn($x, $y) => strcmp($x['checkin_date'], $y['checkin_date']));
        return end($base);
    }
    private static function findExtension(mysqli $conn, int $slotId, int $accId, string $start, bool $lock = false): ?array {
        $st = $conn->prepare("SELECT id, checkout_date, realquantity_person AS people FROM slotdate
                              WHERE slot_id = ? AND accommodation_id = ? AND checkin_date = ?" . ($lock ? " FOR UPDATE" : ""));
        $st->bind_param('iis', $slotId, $accId, $start);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ?: null;
    }
    private static function baseFor(mysqli $conn, array $m, string $from): ?array {
        $base = [];
        foreach (self::getBookings($conn, ['team_id' => $m['team_id']]) as $b) {
            if (!empty($b['addon']) || !self::eligible($m, $b)) continue;
            $sid = (int)$b['slot_id'];
            if (!isset($base[$sid]) || $b['checkin_date'] < $base[$sid]['checkin_date']) $base[$sid] = $b;
        }
        if (!$base) return null;
        usort($base, fn($x, $y) => strcmp($x['checkin_date'], $y['checkin_date']));
        $pick = null;
        foreach ($base as $b) {
            if ($b['checkin_date'] <= $from && $from < $b['real_end']) return $b;
            if ($b['checkin_date'] <= $from) $pick = $b;
        }
        return $pick ?? $base[0];
    }
    public static function missingTail(mysqli $conn, array $m): ?array {
        if (empty($m['date_in']) || empty($m['date_out'])) return null;
        $bookings = self::getBookings($conn, ['team_id' => $m['team_id']]);
        $nights = self::nights($m['date_in'], $m['date_out']);
        $start = null;
        for ($i = count($nights) - 1; $i >= 0; $i--) {
            $covered = false;
            foreach ($bookings as $b) if (self::stays($m, $b, $nights[$i])) { $covered = true; break; }
            if ($covered) break;
            $start = $nights[$i];
        }
        return $start ? [$start, $m['date_out']] : null;
    }
    public static function houseMember(mysqli $conn, array $m, int $accId, string $in, string $out, int $selfPay): string {
        if ($out <= $in) return 'Invalid date range; nothing was booked';
        $st = $conn->prepare("SELECT a.name, a.zone_id, z.name AS zone_name FROM accommodation a INNER JOIN zone z ON z.id = a.zone_id WHERE a.id = ?");
        $st->bind_param('i', $accId);
        $st->execute();
        $acc = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$acc) throw new RuntimeException('Select the accommodation for this person');
        $base = self::baseFor($conn, $m, $in);
        if (!$base) {
            $st = $conn->prepare("SELECT s.id AS slot_id, sc.name AS category_name, st.sport_category_id AS category_id
                                  FROM slot s INNER JOIN stages st ON st.id = s.stage_id INNER JOIN sportcategory sc ON sc.id = st.sport_category_id
                                  WHERE s.team_id = ? ORDER BY st.start_date, s.id");
            $st->bind_param('i', $m['team_id']);
            $st->execute();
            $slots = $st->get_result()->fetch_all(MYSQLI_ASSOC);
            $st->close();
            foreach ($slots as $sl) if (self::eligible($m, $sl + ['team_id' => $m['team_id']])) { $base = $sl; break; }
            $base ??= $slots[0] ?? null;
            if (!$base) throw new RuntimeException('This team has not been assigned to any slot — assign it in sec2 (Manage Slot Teams) before approving');
            $base += ['acc_id' => 0, 'acc_name' => '-'];
        }
        $slotId = (int)$base['slot_id'];
        $pay = $selfPay ? ' (self-pay)' : '';

        $ext = self::findExtension($conn, $slotId, $accId, $in, true);
        if ($ext) {
            $newOut = max($ext['checkout_date'], $out);
            $people = (int)$ext['people'] + 1;
            [$free, $date] = self::minFree($conn, $accId, $in, $newOut, (int)$ext['id']);
            if ($free < $people) throw new RuntimeException("{$acc['name']} has only $free free on the night of $date (needs $people) — choose another accommodation");
            $st = $conn->prepare("UPDATE slotdate SET checkout_date = ?, realquantity_person = ?, realquantity_room = 0 WHERE id = ?");
            $st->bind_param('sii', $newOut, $people, $ext['id']); $st->execute(); $st->close();
            $st = $conn->prepare("UPDATE lockhotel SET extend_to_date = ?, quantity_person = ?, quantity_room = 0 WHERE slot_date_id = ?");
            $st->bind_param('sii', $newOut, $people, $ext['id']); $st->execute(); $st->close();
            self::pin($conn, (int)$m['id'], (int)$ext['id']);
            return sprintf('Staying at %s from %s to %s (merged with the existing booking, now %d people)%s — the accommodation must reconfirm rooms', $acc['name'], $in, $newOut, $people, $pay);
        }
        [$free, $date] = self::minFree($conn, $accId, $in, $out);
        if ($free < 1) throw new RuntimeException("{$acc['name']} is full on the night of $date — choose another accommodation");
        $sid = self::insertStay($conn, $accId, $slotId, $in, $out, 1, $selfPay);
        self::pin($conn, (int)$m['id'], $sid);
        $where = ((int)$base['acc_id'] === $accId || (int)$base['acc_id'] === 0) ? '' : ' (team is staying at ' . $base['acc_name'] . ')';
        return sprintf('Booked 1 person at %s from %s to %s%s%s — waiting for room confirmation', $acc['name'], $in, $out, $pay, $where);
    }


    public static function extendAfterElimination(mysqli $conn, array $member, string $until, int $targetAccId = 0): string {
        $m = self::getMembers($conn, [(int)$member['team_id']])[(int)$member['id']] ?? $member;
        $m['date_out'] = $until;
        if (empty($m['date_in'])) {
            $base = self::lastBase($conn, $m);
            if (!$base) {
                if ($targetAccId <= 0) throw new RuntimeException('Select the accommodation for this extended stay');
                $from = (!empty($member['date_out']) && $member['date_out'] < $until) ? $member['date_out'] : self::addDays($until, -1);
                return self::houseMember($conn, $m, $targetAccId, $from, $until, 1);
            }
            $m['date_in'] = $base['checkin_date'];
            $st = $conn->prepare("UPDATE members SET date_in = ? WHERE id = ?");
            $st->bind_param('si', $m['date_in'], $m['id']); $st->execute(); $st->close();
        }
        $tail = self::missingTail($conn, $m);
        if (!$tail) return 'The extra nights are already covered by the team\'s bookings; no new booking needed';
        if ($targetAccId <= 0) throw new RuntimeException('Select the accommodation for this extended stay');
        return self::houseMember($conn, $m, $targetAccId, $tail[0], $tail[1], 1);
    }

    public static function pin(mysqli $conn, int $memberId, ?int $slotDateId): void {
        $st = $conn->prepare("UPDATE members SET stay_slot_date_id = ? WHERE id = ?");
        $st->bind_param('ii', $slotDateId, $memberId);
        $st->execute(); $st->close();
    }

    public static function insertStay(mysqli $conn, int $accId, int $slotId, string $in, string $out, int $people, int $selfPay): int {
        $st = $conn->prepare("INSERT INTO slotdate (accommodation_id, checkin_date, checkout_date, realquantity_person, realquantity_room, slot_id, self_pay) VALUES (?, ?, ?, ?, 0, ?, ?)");
        $st->bind_param('issiii', $accId, $in, $out, $people, $slotId, $selfPay);
        $st->execute(); $id = $conn->insert_id; $st->close();
        $st = $conn->prepare("INSERT INTO lockhotel (ismanlock, extend_to_date, quantity_room, quantity_person, accommodation_id, slot_date_id, slot_id) VALUES (0, ?, 0, ?, ?, ?, ?)");
        $st->bind_param('siiii', $out, $people, $accId, $id, $slotId);
        $st->execute(); $st->close();
        return $id;
    }

    public static function arrivalBooking(mysqli $conn, array $m): ?array {
        $first = null;
        foreach (self::getBookings($conn, ['team_id' => $m['team_id']]) as $b) {
            if (!empty($b['addon']) || !self::eligible($m, $b)) continue;
            if ($b['checkin_date'] <= $m['date_in'] && $m['date_in'] < $b['real_end']) return $b;
            if ($b['checkin_date'] > $m['date_in'] && $b['checkin_date'] < $m['date_out'] && ($first === null || $b['checkin_date'] < $first['checkin_date'])) $first = $b;
        }
        return $first;
    }

    public static function placeMember(mysqli $conn, array $m, int $accId): array {
        if ($accId <= 0) throw new RuntimeException('Select the accommodation for the new member');
        $selfPay = ($m['payment_status'] ?? 'quota') === 'selfPay' ? 1 : 0;
        $arr = self::arrivalBooking($conn, $m);
        if ($arr && $accId === (int)$arr['acc_id']) {
            $notes = ['Staying at ' . $arr['acc_name'] . ' with the team'];
            $grown = self::growTeamBookings($conn, (int)$m['team_id']);
            $notes = array_merge($notes, $grown ?: ['The team\'s booking still has free beds; no increase needed']);
            $fresh = self::getMembers($conn, [(int)$m['team_id']])[(int)$m['id']] ?? $m;
            $tail = self::missingTail($conn, $fresh);
            if ($tail) {
                $mine = array_filter(self::getBookings($conn, ['team_id' => $m['team_id']]), fn($b) => self::eligible($fresh, $b));
                $alive = (bool)array_filter($mine, fn($b) => $b['match_status'] !== 'lose');
                $lastEnd = $mine ? max(array_column($mine, 'real_end')) : null;
                if ($alive && $lastEnd !== null && $tail[0] >= $lastEnd) $notes[] = "From the night of {$tail[0]}, waiting for the team's next-round booking";
                else $notes[] = self::houseMember($conn, $fresh, $accId, $tail[0], $tail[1], $selfPay);
            }
            return $notes;
        }
        $notes = [self::houseMember($conn, $m, $accId, $m['date_in'], $m['date_out'], $selfPay)];
        return array_merge($notes, self::growTeamBookings($conn, (int)$m['team_id']));
    }

    private static function hotelOptions(mysqli $conn, string $start, string $end, array $cur, int $slotId, int $extraAtCurrent = 0): array {
        $out = [];
        $hotels = $conn->query("SELECT a.id, a.name, a.capacity, a.zone_id, z.name AS zone_name FROM accommodation a INNER JOIN zone z ON z.id = a.zone_id")->fetch_all(MYSQLI_ASSOC);
        foreach ($hotels as $h) {
            $isCur = (int)$h['id'] === (int)$cur['acc_id'];
            [$free, $date] = self::minFree($conn, (int)$h['id'], $start, $end);
            $ext = self::findExtension($conn, $slotId, (int)$h['id'], $start);
            $out[] = [
                'id' => (int)$h['id'], 'name' => $h['name'], 'zone' => $h['zone_name'],
                'free' => (int)$free + ($isCur ? $extraAtCurrent : 0), 'capacity' => (int)$h['capacity'], 'tight' => $date,
                'same_zone' => (int)$h['zone_id'] === (int)$cur['zone_id'],
                'current' => $isCur,
                'team_here' => (!$isCur && $ext) ? (int)$ext['people'] : 0,
            ];
        }
        usort($out, fn($x, $y) => [$y['current'], $y['same_zone'], $y['free']] <=> [$x['current'], $x['same_zone'], $x['free']]);
        return $out;
    }

    public static function preview(mysqli $conn, array $rf): array {
        $out = ['lines' => [], 'need_hotel' => false, 'hotels' => [], 'default_hotel' => 0, 'need' => 0];
        $st = $conn->prepare("SELECT t.id, s.people_count_quota AS quota,
                                     (SELECT COUNT(*) FROM members m WHERE m.team_id = t.id AND m.status <> 'swap') AS size,
                                     (SELECT COUNT(*) FROM members m WHERE m.team_id = t.id AND m.status <> 'swap' AND m.date_in IS NOT NULL) AS confirmed
                              FROM teams t INNER JOIN sports s ON s.id = t.sport_id WHERE t.country_id = ? AND t.sport_id = ?");
        $st->bind_param('ii', $rf['country_id'], $rf['sport_id']);
        $st->execute();
        $team = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$team) { $out['lines'][] = 'No team found for this country in this sport'; return $out; }
        $out['lines'][] = sprintf('Team has %d members (quota %d) · %d with confirmed travel dates', $team['size'], $team['quota'], $team['confirmed']);

        $members = self::getMembers($conn, [$team['id']]);
        $bookings = self::getBookings($conn, ['team_id' => $team['id']]);

        if ($rf['type'] === 'extend_stay') {
            $m = $members[(int)$rf['member_id']] ?? null;
            if (!$m) { $out['lines'][] = 'Member not found'; return $out; }
            $last = self::lastBase($conn, $m);
            if (!$last) {
                $out['lines'][] = 'The team has no booking in this category yet — choose an accommodation to book separately for this person';
                $out['need_hotel'] = true; $out['need'] = 1;
                $from = (!empty($m['date_out']) && $m['date_out'] < $rf['date_out']) ? $m['date_out'] : self::addDays($rf['date_out'], -1);
                $out['hotels'] = self::hotelOptions($conn, $from, $rf['date_out'], ['acc_id' => 0, 'zone_id' => 0], 0);
                return $out;
            }
            $out['lines'][] = sprintf('Currently staying at %s (%s) until %s · %s',
                $last['acc_name'], $last['zone_name'], $last['real_end'],
                $last['match_status'] === 'lose' ? 'eliminated' : ($last['match_status'] === 'win' ? 'won, waiting for next round' : 'still competing'));
            $hyp = $m;
            $hyp['date_out'] = $rf['date_out'];
            if (empty($hyp['date_in'])) $hyp['date_in'] = $last['checkin_date'];
            $tail = self::missingTail($conn, $hyp);
            if (!$tail) { $out['lines'][] = 'The extra nights are already covered by the team\'s bookings; no new booking needed (approval only changes the departure date)'; $out['no_booking_needed'] = true; return $out; }
            [$start, $end] = $tail;
            $staying = 0;
            foreach ($members as $x) {
                if ((int)$x['id'] !== (int)$m['id'] && self::eligible($x, $last) && $x['date_out'] !== null && $x['date_out'] > $start) $staying++;
            }
            $out['lines'][] = sprintf('Needs accommodation %s → %s (%d nights, self-pay) · %d team members already extended',
                $start, $end, count(self::nights($start, $end)), $staying);
            if ($last['match_status'] !== 'lose') $out['lines'][] = 'The team is still competing: if it advances, this person stays at the selected accommodation for these nights instead of the team booking';
            $out['need_hotel'] = true;
            $out['need'] = 1;
            $out['default_hotel'] = (int)$last['acc_id'];
            $out['hotels'] = self::hotelOptions($conn, $start, $end, $last, (int)$last['slot_id']);
            return $out;
        }

        if ($rf['type'] === 'add_member' || $rf['type'] === 'replace_member') {
            $old = $rf['member_id'] ? ($members[(int)$rf['member_id']] ?? null) : null;
            $new = [
                'id' => 0, 'team_id' => $team['id'], 'status' => 'active', 'gender' => $rf['gender'],
                'type' => $rf['type'] === 'add_member' ? ($rf['role'] ?: 'athlete') : ($old['type'] ?? 'athlete'),
                'categories' => $old['categories'] ?? [],
                'date_in' => $rf['date_in'] ?? ($old['date_in'] ?? null), 'date_out' => $rf['date_out'] ?? ($old['date_out'] ?? null),
            ];
            if ($old) {
                $out['lines'][] = sprintf('Replace %s %s → %s %s · the old member leaves when the new one arrives, using the same bed', $old['fname'], $old['lname'], $rf['fname'], $rf['lname']);
                if ($old['date_in'] !== null && $new['date_in'] !== null) $members[(int)$old['id']]['date_out'] = max($old['date_in'], min($old['date_out'] ?? $new['date_in'], $new['date_in']));
            } elseif ($rf['type'] === 'add_member' && (int)$team['size'] >= (int)$team['quota']) {
                $out['lines'][] = 'The team is at its quota, so this person will be self-pay';
            }
            if ($new['date_in'] === null) { $out['lines'][] = 'The new member has no travel dates yet — accommodation is not affected'; return $out; }
            $members[0] = $new;
            $touched = 0;
            foreach ($bookings as $b) {
                if (!self::eligible($new, $b) || !($new['date_in'] < $b['real_end'] && $new['date_out'] > $b['checkin_date'])) continue;
                $touched++;
                $r = self::roster($b, $members);
                [$free] = self::minFree($conn, (int)$b['acc_id'], $b['checkin_date'], $b['hold_end'], (int)$b['slot_date_id']);
                $free -= (int)$b['people'];
                $need = max(0, $r['max'] - (int)$b['people']);
                $out['lines'][] = sprintf('%s %s→%s: booked %d, max guests %d → %s',
                    $b['acc_name'], $b['checkin_date'], $b['real_end'], $b['people'], $r['max'],
                    $need === 0 ? 'enough beds' : ("needs $need more · $free free at the accommodation" . ($need > $free ? ' (not enough; needs this accommodation\'s buffer)' : '')));
            }
            if (!$touched && $rf['type'] === 'replace_member') $out['lines'][] = 'The new member\'s dates do not overlap any team booking';

            if ($rf['type'] === 'add_member') {
                $arr = self::arrivalBooking($conn, $new);
                unset($members[0]);
                $out['need'] = 1;
                if ($arr) {
                    $r = self::roster($arr, $members);
                    $spare = max(0, (int)$arr['people'] - $r['max']);
                    [$free] = self::minFree($conn, (int)$arr['acc_id'], $arr['checkin_date'], $arr['hold_end'], (int)$arr['slot_date_id']);
                    $hotelFree = max(0, (int)$free - (int)$arr['people']);
                    $out['need_hotel'] = true;
                    $out['default_hotel'] = (int)$arr['acc_id'];
                    $out['hotels'] = self::hotelOptions($conn, $new['date_in'], $new['date_out'], $arr, (int)$arr['slot_id'], 0);
                    foreach ($out['hotels'] as &$h) if ($h['current']) { $h['free'] = $spare + $hotelFree; $h['tight'] = null; }
                    unset($h);
                    $out['lines'][] = sprintf('Team accommodation %s: %d booked beds free · %d more available · choosing another accommodation books separately %s → %s',
                        $arr['acc_name'], $spare, $hotelFree, $new['date_in'], $new['date_out']);
                } else {
                    $base = self::lastBase($conn, $new);
                    if (!$base) {
                        $out['lines'][] = 'The team has no booking in this category yet — choose an accommodation to book separately for this person';
                        $out['need_hotel'] = true;
                        $out['hotels'] = self::hotelOptions($conn, $new['date_in'], $new['date_out'], ['acc_id' => 0, 'zone_id' => 0], 0);
                        return $out;
                    }
                    $out['need_hotel'] = true;
                    $out['default_hotel'] = (int)$base['acc_id'];
                    $out['hotels'] = self::hotelOptions($conn, $new['date_in'], $new['date_out'], $base, (int)$base['slot_id'], 0);
                    $out['lines'][] = sprintf('No team booking covers %s → %s — choose an accommodation to book separately for this person', $new['date_in'], $new['date_out']);
                }
            }
        }
        return $out;
    }
}
