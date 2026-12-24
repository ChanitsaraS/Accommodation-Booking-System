<?php
require_once("helper/util.php");

$controllers = array(
    'pages'       => ['home', 'error'],
    'requestForm' => ['home', 'save', 'delete', 'members'],
    'slotdate'    => ['index', 'sync'],
    'checkin'     => ['index', 'record'],
    'teamstay'    => ['index', 'save'],
);

// action ที่แก้ข้อมูล ต้องส่งแบบ POST
$post_only = ['save', 'delete', 'sync', 'record'];  // teamstay/save ใช้ชื่อ save เช่นกัน

function call($controller, $action)
{
    require("controllers/" . $controller . "_controller.php");
    switch ($controller) {
        case "pages":
            $controller_obj = new PagesController();
            break;
        case "requestForm":
            require_once("models/requestFormModel.php");
            $controller_obj = new requestFormController();
            break;
        case "slotdate":
            require_once("models/HousingModel.php");
            require_once("models/requestFormModel.php");
            $controller_obj = new SlotDateController();
            break;
        case "teamstay":
            require_once("models/HousingModel.php");
            require_once("models/requestFormModel.php");
            require_once("models/TeamStayModel.php");
            $controller_obj = new TeamStayController();
            break;
        case "checkin":
            require_once("models/HousingModel.php");
            require_once("models/CheckinModel.php");
            $controller_obj = new CheckinController();
            break;
    }
    $controller_obj->{$action}();
}

if (array_key_exists($controller, $controllers) && in_array($action, $controllers[$controller])) {
    if (in_array($action, $post_only) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        call('pages', 'error');
    } else {
        call($controller, $action);
    }
} else {
    call('pages', 'error');
}
?>
