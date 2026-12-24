<?php
ob_start(); // ให้ redirect หลังบันทึกฟอร์มทำงานได้

$controller = $_POST["controller"] ?? ($_GET["controller"] ?? "");
$action     = $_POST["action"] ?? ($_GET["action"] ?? "");
if ($controller == "" || $action == "") {
    $controller = 'pages';
    $action = 'home';
}

// JSON สำหรับ dropdown สมาชิกในฟอร์มคำร้อง (ต้องตอบก่อนพิมพ์ HTML)
if ($controller === 'requestForm' && $action === 'members') {
    ob_end_clean();
    require("routes.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Housing Hub Sec1</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="icon" type="image/png" href="../asianGameLogo.png">
</head>


<body class="bg-gray-200 p-5">
    <?php
    require("../components.php");
    render_header([
        ['name' => 'Home',        'href' => 'index.php?controller=pages&action=home'],
        ['name' => 'RequestForm', 'href' => 'index.php?controller=requestForm&action=home'],
        ['name' => 'MemberStaying', 'href' => 'index.php?controller=teamstay&action=index'],
        ['name' => 'SlotDate',    'href' => 'index.php?controller=slotdate&action=index'],
        ['name' => 'Check-in',    'href' => 'index.php?controller=checkin&action=index'],
    ]);
    ?>
    <?php require("routes.php"); ?>
</body>

</html>
