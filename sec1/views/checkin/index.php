<?php
$flag_label = [
    'expected'   => ['Awaiting check-in', 'bg-gray-100 text-gray-700'],
    'late'       => ['Should have arrived, not checked in', 'bg-amber-100 text-amber-800'],
    'in'         => ['Checked in', 'bg-green-100 text-green-800'],
    'should_out' => ['Departure day, not checked out', 'bg-red-100 text-red-700'],
    'out'        => ['Checked out', 'bg-blue-100 text-blue-800'],
    'gone'       => ['Left (never checked in)', 'bg-gray-100 text-gray-500'],
    'swap'       => ['Replaced — please check out', 'bg-red-100 text-red-700'],
];
$hidden = function ($b) use ($acc_id, $date) {
    return '<input type="hidden" name="acc" value="' . (int)$acc_id . '"><input type="hidden" name="date" value="' . h($date) . '">'
         . '<input type="hidden" name="slot_date_id" value="' . (int)$b['slot_date_id'] . '">';
};
?>
<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-3xl">Check-in</h1>
            <p class="text-blue-100 text-sm">For Accommodations</p>
        </div>

        <div class="px-6 flex flex-col gap-3">
            <?php sec1_flash(); ?>
            <form action="index.php" method="get" class="flex flex-row flex-wrap items-center gap-3 text-sm">
                <input type="hidden" name="controller" value="checkin">
                <input type="hidden" name="action" value="index">
                <label class="font-semibold text-gray-700">Accommodation</label>
                <select name="acc" onchange="this.form.date.value='';this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300" style="min-width:280px">
                    <option value="">-- Select Accommodation --</option>
                    <?php $lastZone = null; foreach ($hotels as $a):
                        if ($lastZone !== $a['zone_id']) { if ($lastZone !== null) echo '</optgroup>'; echo '<optgroup label="' . h($a['zone_name']) . '">'; $lastZone = $a['zone_id']; } ?>
                        <option value="<?php echo (int)$a['acc_id']; ?>" <?php echo (int)$a['acc_id'] === $acc_id ? 'selected' : ''; ?>><?php echo h($a['acc_name']); ?></option>
                    <?php endforeach; if ($lastZone !== null) echo '</optgroup>'; ?>
                </select>
                <label class="font-semibold text-gray-700 ml-4">Date</label>
                <input type="date" name="date" value="<?php echo h($date); ?>" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
            </form>
            <?php if ($dates): ?>
                <div class="flex flex-row flex-wrap gap-2 text-xs">
                    <span class="text-gray-500 py-1">Check-in / Check-out Dates:</span>
                    <?php foreach ($dates as $d): ?>
                        <a href="index.php?controller=checkin&action=index&acc=<?php echo (int)$acc_id; ?>&date=<?php echo h($d); ?>"
                           class="px-2 py-1 rounded-lg border <?php echo $d === $date ? 'bg-blue-600 text-white border-blue-600' : 'border-gray-300 text-gray-700'; ?>"><?php echo h(sec1_short_date($d)); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$hotel): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">Select an accommodation to see its guests</div>
        <?php elseif (!$bookings): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">No team is arriving, staying or leaving at this accommodation on <?php echo h($date); ?></div>
        <?php endif; ?>

        <div class="px-6 flex flex-col gap-4">
        <?php foreach ($bookings as $b):
            $arriving = $b['checkin_date'] === $date;
            $leaving = $b['real_end'] === $date;
            $toIn = array_filter($b['guests'], fn($g) => in_array($g['flag'], ['expected', 'late'], true));
            $isIn = array_filter($b['guests'], fn($g) => ($g['log']['checkin_status'] ?? '') === 'checkIn');
        ?>
            <div class="border border-gray-200 rounded-xl">
                <div class="flex flex-row flex-wrap items-center justify-between gap-3 px-5 py-3 bg-gray-50 rounded-t-xl">
                    <div class="flex flex-col">
                        <span class="font-semibold text-gray-800 text-lg"><?php echo h($b['country_name']); ?> · <?php echo h($b['sport_name'] . ' ' . $b['category_name']); ?></span>
                        <span class="text-sm text-gray-500">Stay <?php echo h($b['checkin_date']); ?> → <?php echo h($b['real_end']); ?> · Booked <?php echo (int)$b['people']; ?> people
                            <?php if ($b['match_status'] === 'pending' && $b['hold_end'] > $b['checkout_date']): ?> · if eliminated, check out <?php echo h($b['checkout_date']); ?><?php endif; ?>
                        </span>
                    </div>
                    <div class="flex flex-row flex-wrap items-center gap-2 text-sm">
                        <?php if ($arriving): ?><span class="bg-green-100 text-green-800 px-2.5 py-1 rounded-full">Arriving today</span><?php endif; ?>
                        <?php if ($leaving): ?><span class="bg-red-100 text-red-700 px-2.5 py-1 rounded-full">Leaving today</span><?php endif; ?>
                        <span class="px-2.5 py-1 rounded-full bg-white border">In house <b><?php echo count($isIn); ?></b> / Expected <?php echo (int)$b['count_expected']; ?></span>
                    </div>
                </div>

                <?php if (!$b['guests']): ?>
                    <div class="px-5 py-4 text-sm text-gray-500">No guests with confirmed travel dates yet (the team must enter arrival and departure dates on the MemberStaying page first)</div>
                <?php else: ?>
                <form action="index.php?controller=checkin&action=record" method="post" class="px-5 py-3 flex flex-col gap-3">
                    <?php echo $hidden($b); ?>
                    <div class="flex flex-row flex-wrap items-center gap-2 text-sm">
                        <?php if ($toIn): ?>
                            <button type="submit" name="status" value="checkIn" onclick="checkGroup(this.form, 'in')" class="h-9 px-4 rounded-lg bg-green-500 text-white font-semibold cursor-pointer">✓ Check In All (<?php echo count($toIn); ?>)</button>
                        <?php endif; ?>
                        <?php if ($isIn): ?>
                            <button type="submit" name="status" value="checkOut" onclick="checkGroup(this.form, 'out')" class="h-9 px-4 rounded-lg bg-red-500 text-white font-semibold cursor-pointer" >Check Out All (<?php echo count($isIn); ?>)</button>
                        <?php endif; ?>
                        <span class="text-gray-400">Or tick some guests, then click:</span>
                        <button type="submit" name="status" value="checkIn" class="h-9 px-3 rounded-lg border border-green-500 text-green-700 cursor-pointer">Check In Selected</button>
                        <button type="submit" name="status" value="checkOut" class="h-9 px-3 rounded-lg border border-red-500 text-red-600 cursor-pointer">Check Out Selected</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="text-gray-500 text-left"><th class="py-1 w-8"></th><th>Name</th><th>Role</th><th>Passport</th><th>Arrival → Departure</th><th>Status</th><th>Last Update</th></tr></thead>
                            <tbody>
                            <?php foreach ($b['guests'] as $g):
                                [$f_text, $f_cls] = $flag_label[$g['flag']];
                                $grp = in_array($g['flag'], ['expected', 'late'], true) ? 'in' : (($g['log']['checkin_status'] ?? '') === 'checkIn' ? 'out' : ''); ?>
                                <tr class="border-t border-gray-100">
                                    <td class="py-1"><input type="checkbox" name="member_ids[]" value="<?php echo (int)$g['id']; ?>" data-group="<?php echo $grp; ?>"></td>
                                    <td><?php echo h($g['fname'] . ' ' . $g['lname']); ?>
                                        <?php if ($g['arriving']): ?><span class="text-green-600 text-xs">Arrives today</span><?php endif; ?></td>
                                    <td><?php echo h($g['type']); ?></td>
                                    <td><?php echo h($g['passport_id']); ?></td>
                                    <td class="whitespace-nowrap"><?php echo h(sec1_short_date($g['date_in'])); ?> → <?php echo h(sec1_short_date($g['date_out'])); ?></td>
                                    <td><span class="px-2 py-0.5 rounded-full text-xs <?php echo $f_cls; ?>"><?php echo $f_text; ?></span></td>
                                    <td class="text-gray-400 text-xs whitespace-nowrap"><?php echo $g['log'] ? h($g['log']['checkin_status'] . ' ' . substr($g['log']['log_time'], 0, 16)) : '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>

    </div>
</div>

<script>
    if (window.history.replaceState) window.history.replaceState(null, null, window.location.href);
    // ปุ่ม "ทั้งทีม": ติ๊กเฉพาะคนในกลุ่มนั้นก่อนส่ง
    function checkGroup(form, group) {
        form.querySelectorAll('input[name="member_ids[]"]').forEach(cb => { cb.checked = cb.getAttribute('data-group') === group; });
    }
</script>
