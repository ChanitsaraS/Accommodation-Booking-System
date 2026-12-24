<?php
// SlotDate: รายชื่อที่ทีมส่งมาของแต่ละการจอง + ลิงก์ไปหน้าเช็กอิน
// เตือนเฉพาะที่เป็นปัญหา: คนไม่มีที่พัก (กล่องแดง) และรายชื่อเกินจำนวนที่จอง (ป้ายแดงในการ์ด)
$keep = '<input type="hidden" name="zone" value="' . (int)$zone_id . '"><input type="hidden" name="country" value="' . (int)$country_id . '"><input type="hidden" name="acc" value="' . (int)$acc_id . '">';
?>
<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-3xl">SlotDate</h1>
        </div>

        <!-- 1. ตัวกรอง -->
        <div class="px-6 flex flex-col gap-3">
            <?php sec1_flash(); ?>
            <form action="index.php" method="get" class="flex flex-row flex-wrap items-center gap-3 text-sm">
                <input type="hidden" name="controller" value="slotdate">
                <input type="hidden" name="action" value="index">
                <label class="font-semibold text-gray-700">Zone</label>
                <select name="zone" onchange="this.form.acc.value='';this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                    <option value="0">All Zones</option>
                    <?php foreach ($zones as $z): ?>
                        <option value="<?php echo (int)$z['id']; ?>" <?php echo (int)$z['id'] === $zone_id ? 'selected' : ''; ?>><?php echo h($z['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="font-semibold text-gray-700 ml-4">Accommodation</label>
                <select name="acc" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300" style="min-width:240px">
                    <option value="0">All Accommodations</option>
                    <?php $lastZone = null; foreach ($hotels as $hh):
                        if ($lastZone !== $hh['zone']) { if ($lastZone !== null) echo '</optgroup>'; echo '<optgroup label="' . h($hh['zone']) . '">'; $lastZone = $hh['zone']; } ?>
                        <option value="<?php echo $hh['id']; ?>" <?php echo $hh['id'] === $acc_id ? 'selected' : ''; ?>><?php echo h($hh['name']); ?></option>
                    <?php endforeach; if ($lastZone !== null) echo '</optgroup>'; ?>
                </select>
                <label class="font-semibold text-gray-700 ml-4">Country</label>
                <select name="country" onchange="this.form.acc.value='';this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                    <option value="0">All Countries</option>
                    <?php foreach ($countries as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>" <?php echo (int)$c['id'] === $country_id ? 'selected' : ''; ?>><?php echo h($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <!-- 2. คนไม่มีที่พัก (ขึ้นเฉพาะตอนมีคนหลุด) -->
        <?php if ($missing): ?>
        <div class="px-6">
            <details class="border border-red-300 bg-red-50 rounded-xl" open>
                <summary class="cursor-pointer px-4 py-3 font-semibold text-red-700">No accommodation for <?php echo count($missing); ?> people — they have arrival/departure dates, but some nights are not covered by any booking</summary>
                <div class="px-4 pb-3 text-sm flex flex-col gap-1">
                    <?php foreach ($missing as $u): ?>
                        <div><b><?php echo h($u['fname'] . ' ' . $u['lname']); ?></b> · <?php echo h($u['country_name'] . ' ' . $u['sport_name']); ?> ·
                            missing <?php echo count($u['nights']); ?> nights (<?php echo h(sec1_short_date(min($u['nights']))); ?> – <?php echo h(sec1_short_date(max($u['nights']))); ?>)</div>
                    <?php endforeach; ?>
                    <div class="text-gray-600 mt-1">How to fix: the team edits the departure date on the MemberStaying page · submits a Stay Extension request · or sec2 books more nights</div>
                </div>
            </details>
        </div>
        <?php endif; ?>

        <!-- 3. การ์ดการจอง -->
        <div class="px-6 flex flex-col gap-3">
            <?php if (!$bookings): ?>
                <div class="p-8 text-center bg-gray-50 rounded-xl border text-gray-500">No bookings match this filter (bookings and team assignment are done in sec2)</div>
            <?php endif; ?>
            <?php foreach ($bookings as $b): $over = $b['state'] === 'over'; ?>
                <div class="border <?php echo $over ? 'border-red-300' : 'border-gray-200'; ?> rounded-xl">
                    <div class="flex flex-row flex-wrap items-center justify-between gap-3 px-5 py-3 bg-gray-50 rounded-t-xl">
                        <div class="flex flex-col">
                            <span class="font-semibold text-gray-800"><?php echo h($b['acc_name']); ?>
                                <span class="text-gray-500 font-normal">· <?php echo h($b['zone_name']); ?></span></span>
                            <span class="text-sm text-gray-600"><?php echo h($b['country_name']); ?> · <?php echo h($b['sport_name'] . ' ' . $b['category_name']); ?> · <?php echo h($b['stage_name']); ?>
                                · <?php echo h($b['checkin_date']); ?> → <?php echo h($b['real_end']); ?></span>
                        </div>
                        <div class="flex flex-row flex-wrap items-center gap-3 text-sm">
                            <span>Guests: <b><?php echo count($b['roster']); ?></b></span>
                            <a class="h-9 px-4 rounded-lg bg-blue-600 text-white inline-flex items-center"
                               href="index.php?controller=checkin&action=index&acc=<?php echo (int)$b['acc_id']; ?>&date=<?php echo h($b['checkin_date']); ?>">Go to Check-in →</a>
                        </div>
                    </div>

                    <!-- 4. ป้ายเตือน (เฉพาะรายชื่อเกินที่จอง) -->
                    <?php if ($over): ?>
                        <div class="flex flex-row flex-wrap items-center gap-3 px-5 py-2 bg-red-50 text-sm">
                            <span class="px-2.5 py-1 rounded-full bg-red-100 text-red-700 font-semibold">Booking Capacity Exceeded (<?php echo (int)$b['roster_max']; ?>/<?php echo (int)$b['people']; ?>)</span>
                            <form action="index.php?controller=slotdate&action=sync" method="post" onsubmit="return confirm('Update the booking capacity to <?php echo (int)$b['roster_max']; ?> guests? (The accommodation must reconfirm the room allocation.)');">
                                <?php echo $keep; ?><input type="hidden" name="slot_date_id" value="<?php echo (int)$b['slot_date_id']; ?>">
                                <input type="submit" value="Update Booking Capacity (<?php echo (int)$b['roster_max']; ?>)" class="h-8 px-3 rounded-lg bg-red-600 text-white cursor-pointer">
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if (!$b['roster']): ?>
                        <div class="px-5 py-3 text-sm text-gray-400">The team has not submitted a guest list yet.</div>
                    <?php else: ?>
                        <div class="px-5 pb-3 overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead><tr class="text-gray-500 text-left"><th class="py-2">Name</th><th>Passport</th><th>Arrival Date</th><th>Departure Date</th></tr></thead>
                                <tbody>
                                <?php foreach ($b['roster'] as $m): ?>
                                    <tr class="border-t border-gray-100">
                                        <td class="py-1"><?php echo h($m['fname'] . ' ' . $m['lname']); ?></td>
                                        <td><?php echo h($m['passport_id']); ?></td>
                                        <td><?php echo h($m['date_in']); ?></td>
                                        <td><?php echo h($m['date_out']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<script>
    if (window.history.replaceState) window.history.replaceState(null, null, window.location.href);
</script>
