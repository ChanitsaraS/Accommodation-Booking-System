<?php
// หน้าให้ทีมกรอกรายชื่อผู้เข้าพัก: เลือกการจอง (โรงแรม) แล้วเลือกว่าใครพัก วันมา-กลับเมื่อไร
class TeamStayController {

    public function index() {
        $filters = requestForm::getFilters();
        $country_id = (int)($_GET['country'] ?? 0);
        $sport_id = (int)($_GET['sport'] ?? 0);
        $data = TeamStayModel::load($country_id, $sport_id, (int)($_GET['sd'] ?? 0));
        require("views/teamstay/index.php");
    }

    public function save() {
        $sd = (int)($_POST['slot_date_id'] ?? 0);
        [$ok, $msg] = TeamStayModel::save($sd, (array)($_POST['m'] ?? []));
        $q = http_build_query(['controller' => 'teamstay', 'action' => 'index',
            'country' => (int)($_POST['country'] ?? 0), 'sport' => (int)($_POST['sport'] ?? 0), 'sd' => $sd]);
        sec1_redirect('index.php?' . $q, $ok, $msg);
    }
}
?>
