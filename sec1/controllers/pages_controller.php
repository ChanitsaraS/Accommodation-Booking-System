<?php
class PagesController {
    public function home() {
        require_once("models/HousingModel.php");
        require_once("models/ReportModel.php");
        $report = ReportModel::build(sec1_date($_GET['date'] ?? ''));
        require("views/home.php");
    }
    public function error() {
        require("views/error.php");
    }
}
?>
