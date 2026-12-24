<?php
// ตัวช่วยที่ทุกหน้าใน sec1 ใช้ร่วมกัน

if (!function_exists('h')) {
    function h($v): string {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

/** เปิดการเชื่อมต่อฐานข้อมูล (ใช้ไฟล์ connection ของกลุ่ม) */
function sec1_db(): mysqli {
    require("../connection_connect.php");
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');
    return $conn;
}

/** กลับไปหน้าเดิมพร้อมข้อความแจ้งผล */
function sec1_redirect(string $url, bool $ok, string $msg): void {
    $url .= (str_contains($url, '?') ? '&' : '?') . 'ok=' . ($ok ? 1 : 0) . '&msg=' . urlencode($msg);
    if (!headers_sent()) {
        header("Location: " . $url);
    } else {
        echo "<script>window.location.href=" . json_encode($url) . ";</script>";
    }
    exit;
}

/** แสดงกล่องข้อความแจ้งผล (อ่านจาก ?ok=&msg=) */
function sec1_flash(): void {
    $msg = $_GET['msg'] ?? '';
    if ($msg === '') return;
    $ok = ($_GET['ok'] ?? '0') === '1';
    $cls = $ok ? 'bg-green-100 text-green-800 border-green-300' : 'bg-red-100 text-red-800 border-red-300';
    echo '<div class="w-full px-4 py-3 rounded-xl border font-medium ' . $cls . '">' . nl2br(h($msg)) . '</div>';
}

/** ตรวจรูปแบบวันที่ Y-m-d คืนค่า null ถ้าไม่ถูก */
function sec1_date($v): ?string {
    $v = trim((string)$v);
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : null;
}

/** บวก/ลบวัน */
function sec1_add_days(string $date, int $days): string {
    return (new DateTimeImmutable($date))->modify(($days >= 0 ? '+' : '') . $days . ' day')->format('Y-m-d');
}

/** รายการคืน [from, toExclusive) */
function sec1_nights(string $from, string $toExclusive): array {
    $out = [];
    try {
        $d = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($toExclusive);
    } catch (Exception $e) {
        return [];
    }
    $guard = 0;
    while ($d < $end && $guard++ < 400) {
        $out[] = $d->format('Y-m-d');
        $d = $d->modify('+1 day');
    }
    return $out;
}

/** วันสิ้นสุดการล็อก = ค่าที่มากกว่าระหว่าง checkout กับ extend_to_date */
function sec1_hold_end(array $row): string {
    $out = (string)$row['checkout_date'];
    $ext = $row['extend_to_date'] ?? null;
    return ($ext !== null && $ext !== '' && (string)$ext > $out) ? (string)$ext : $out;
}

/** แสดงวันที่สั้น ๆ เช่น 15 ก.ย. */
function sec1_short_date($d): string {
    if (!$d) return '-';
    $m = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $t = strtotime($d);
    return (int)date('j', $t) . ' ' . $m[(int)date('n', $t)];
}
