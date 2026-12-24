<?php
class requestFormController {

    public function home() {
        $filters = requestForm::getFilters();
        $h_country = (int)($_GET['country'] ?? 0);
        $h_sport = (int)($_GET['sport'] ?? 0);
        $h_type = $_GET['type'] ?? '';
        $history = ($h_country || $h_sport) ? requestForm::history($h_country, $h_sport, $h_type) : [];
        require("views/requestForm/home.php");
    }

    private function back(): string {
        // หลังส่ง แสดงประวัติคำร้องของทีมนั้นเลย
        return 'index.php?controller=requestForm&action=home&country=' . (int)($_POST['country_id'] ?? 0) . '&sport=' . (int)($_POST['sport_id'] ?? 0);
    }

    // ยื่นคำร้อง
    public function save() {
        [$ok, $msg] = requestForm::save($_POST);
        sec1_redirect($this->back(), $ok, $msg);
    }

    // ลบคำร้องที่ยังรออนุมัติ
    public function delete() {
        [$ok, $msg] = requestForm::delete((int)($_POST['id'] ?? 0));
        sec1_redirect($this->back() . '&type=' . urlencode($_POST['type_filter'] ?? ''), $ok, $msg);
    }

    // รายชื่อสมาชิกของทีม (JSON) — index.php เรียกก่อนพิมพ์ HTML
    public function members() {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(requestForm::getMembers((int)($_GET['country_id'] ?? 0), (int)($_GET['sport_id'] ?? 0)), JSON_UNESCAPED_UNICODE);
    }

    public function error() {
        require("views/error.php");
    }
}
?>
