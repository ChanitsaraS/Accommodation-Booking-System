<?php
// หน้า SlotDate: รายชื่อผู้เข้าพักที่ทีมส่งมา แยกตามการจอง + เตือนคนไม่มีที่พัก / รายชื่อเกินที่จอง
class SlotDateController {

    public function index() {
        $zone_id    = (int)($_GET['zone'] ?? 0);
        $country_id = (int)($_GET['country'] ?? 0);
        $acc_id     = (int)($_GET['acc'] ?? 0);
        $zones      = SlotDateController::zones();
        $countries  = requestForm::getFilters()['countries'];
        $bookings   = HousingModel::overview(['zone_id' => $zone_id, 'country_id' => $country_id]);
        // ตัวเลือกที่พัก = โรงแรมที่มีการจองตามตัวกรองโซน/ประเทศ
        $hotels = [];
        foreach ($bookings as $b) $hotels[(int)$b['acc_id']] = ['id' => (int)$b['acc_id'], 'name' => $b['acc_name'], 'zone' => $b['zone_name'], 'zone_id' => (int)$b['zone_id']];
        usort($hotels, fn($x, $y) => [$x['zone_id'], $x['name']] <=> [$y['zone_id'], $y['name']]);
        if ($acc_id) $bookings = array_values(array_filter($bookings, fn($b) => (int)$b['acc_id'] === $acc_id));
        $missing = array_values(array_filter(HousingModel::uncovered(['country_id' => $country_id]), fn($u) => $u['kind'] === 'missing'));
        require("views/slotdate/index.php");
    }

    private static function zones(): array {
        $conn = sec1_db();
        $rows = $conn->query("SELECT id, name FROM zone ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        $conn->close();
        return $rows;
    }

    private function back(): string {
        return 'index.php?' . http_build_query(array_filter([
            'controller' => 'slotdate', 'action' => 'index',
            'zone' => (int)($_POST['zone'] ?? 0), 'country' => (int)($_POST['country'] ?? 0),
            'acc' => (int)($_POST['acc'] ?? 0),
        ]));
    }

    public function sync() {
        [$ok, $msg] = HousingModel::syncBooking((int)($_POST['slot_date_id'] ?? 0));
        sec1_redirect($this->back(), $ok, $msg);
    }
}
?>
