<?php
/**
 * ReportModel — หน้า Home ของ sec1: ที่พักคงเหลือรายโซน + รายโรงแรม ของคืนที่เลือก
 * นับเป็น "คน/คืน" เทียบ accommodation.capacity (รวม buffer)
 */
class ReportModel {

    /** @param string|null $date คืนที่จะดู (Y-m-d) · null = คืนที่มีคนพักมากที่สุด */
    public static function build(?string $date = null): array {
        $conn = sec1_db();
        $hotels = $conn->query("SELECT a.id, a.name, a.capacity, a.zone_id, z.name AS zone_name
                                FROM accommodation a INNER JOIN zone z ON z.id = a.zone_id
                                ORDER BY z.id, a.name")->fetch_all(MYSQLI_ASSOC);
        $rows = $conn->query(
            "SELECT sd.accommodation_id, sd.checkin_date, sd.realquantity_person AS people,
                    IF(s.match_status = 'lose', sd.checkout_date,
                       GREATEST(sd.checkout_date, COALESCE(lh.extend_to_date, sd.checkout_date))) AS real_end
             FROM slotdate sd
             LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
             LEFT JOIN slot s ON s.id = sd.slot_id"
        )->fetch_all(MYSQLI_ASSOC);
        $conn->close();

        // คนต่อคืน รายโรงแรม และรวมทั้งหมด
        $perHotel = []; $all = [];
        foreach ($rows as $b) {
            foreach (HousingModel::nights($b['checkin_date'], $b['real_end']) as $n) {
                $perHotel[(int)$b['accommodation_id']][$n] = ($perHotel[(int)$b['accommodation_id']][$n] ?? 0) + (int)$b['people'];
                $all[$n] = ($all[$n] ?? 0) + (int)$b['people'];
            }
        }
        ksort($all);
        $busiest = $all ? array_search(max($all), $all, true) : null;
        if ($date === null) $date = $busiest ?? date('Y-m-d');

        $Z = [];
        foreach ($hotels as $h) {
            $z = (int)$h['zone_id'];
            $Z[$z] ??= ['zone_id' => $z, 'zone_name' => $h['zone_name'], 'capacity' => 0, 'booked' => 0, 'hotels' => []];
            $booked = $perHotel[(int)$h['id']][$date] ?? 0;
            $Z[$z]['capacity'] += (int)$h['capacity'];
            $Z[$z]['booked'] += $booked;
            $Z[$z]['hotels'][] = self::calc(['id' => (int)$h['id'], 'name' => $h['name'], 'capacity' => (int)$h['capacity'], 'booked' => $booked]);
        }
        foreach ($Z as &$z) {
            $z = self::calc($z);
            usort($z['hotels'], fn($a, $b) => [$b['booked'] > 0, $a['remaining']] <=> [$a['booked'] > 0, $b['remaining']]);
        }
        unset($z);
        ksort($Z);
        return [
            'date' => $date,
            'busiest' => $busiest,
            'first' => $all ? array_key_first($all) : null,
            'last' => $all ? array_key_last($all) : null,
            'zones' => array_values($Z),
            'capacity' => array_sum(array_column($hotels, 'capacity')),
            'booked' => $all[$date] ?? 0,
            'hotel_count' => count($hotels),
        ];
    }

    private static function calc(array $x): array {
        $x['remaining'] = (int)$x['capacity'] - (int)$x['booked'];
        $x['pct'] = $x['capacity'] ? (int)round($x['booked'] * 100 / $x['capacity']) : 0;
        return $x;
    }
}
