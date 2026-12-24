<?php
// หน้าเช็กอินของโรงแรม: เช็กอินทั้งทีมครั้งแรก แล้วบันทึกเฉพาะตอนมีคนเข้า/ออกเพิ่ม (checkinlog)
class CheckinController {

    public function index() {
        $hotels = CheckinModel::getHotels();
        $acc_id = (int)($_GET['acc'] ?? 0);
        $hotel = null;
        foreach ($hotels as $h) if ((int)$h['acc_id'] === $acc_id) $hotel = $h;
        $dates = $hotel ? CheckinModel::activeDates($acc_id) : [];
        $date = sec1_date($_GET['date'] ?? '') ?? ($dates[0] ?? date('Y-m-d'));
        $bookings = $hotel ? CheckinModel::day($acc_id, $date) : [];
        require("views/checkin/index.php");
    }

    public function record() {
        $status = ($_POST['status'] ?? '') === 'checkOut' ? 'checkOut' : 'checkIn';
        [$ok, $msg] = CheckinModel::record((int)($_POST['slot_date_id'] ?? 0), (array)($_POST['member_ids'] ?? []), $status);
        $q = http_build_query(['controller' => 'checkin', 'action' => 'index', 'acc' => (int)($_POST['acc'] ?? 0), 'date' => $_POST['date'] ?? '']);
        sec1_redirect('index.php?' . $q, $ok, $msg);
    }
}
?>
