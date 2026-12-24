<?php
$team = $data['team'];
$booking = $data['booking'];
?>
<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-3xl">List of Members Staying at the Accommodation</h1>
            <p class="text-blue-100 text-sm">For teams: choose an assigned accommodation</p>
        </div>

        <div class="px-6 flex flex-col gap-3">
            <?php sec1_flash(); ?>
            <form action="index.php" method="get" class="flex flex-row flex-wrap items-center gap-3 text-sm">
                <input type="hidden" name="controller" value="teamstay">
                <input type="hidden" name="action" value="index">
                <label class="font-semibold text-gray-700">Country</label>
                <select name="country" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                    <option value="">-- Select --</option>
                    <?php foreach ($filters['countries'] as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>" <?php echo (int)$c['id'] === $country_id ? 'selected' : ''; ?>><?php echo h($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="font-semibold text-gray-700 ml-4">Sport</label>
                <select name="sport" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                    <option value="">-- Select --</option>
                    <?php foreach ($filters['sports'] as $s): ?>
                        <option value="<?php echo (int)$s['id']; ?>" <?php echo (int)$s['id'] === $sport_id ? 'selected' : ''; ?>><?php echo h($s['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($country_id && $sport_id && !$team): ?>
            <div class="mx-6 p-6 text-center bg-gray-50 rounded-xl border text-gray-500">This country has no team in this sport</div>
        <?php elseif ($team && !$data['bookings']): ?>
            <div class="mx-6 p-6 text-center bg-gray-50 rounded-xl border text-gray-500">Team <?php echo h($team['country_name'] . ' ' . $team['sport_name']); ?> has no accommodation yet (waiting for the admin to assign the team to a slot in sec2)</div>
        <?php elseif ($team): ?>
            <!-- ที่พักที่จัดให้ทีม -->
            <div class="px-6 flex flex-col gap-2">
                <div class="font-semibold text-gray-800">Accommodation assigned to the team <?php echo h($team['country_name'] . ' ' . $team['sport_name']); ?> — Select to enter names</div>
                <div class="grid grid-cols-3 gap-3">
                    <?php foreach ($data['bookings'] as $b):
                        $active = $booking && (int)$b['slot_date_id'] === (int)$booking['slot_date_id'];
                        $over = $b['roster_max'] > (int)$b['people']; ?>
                        <a href="index.php?controller=teamstay&action=index&country=<?php echo $country_id; ?>&sport=<?php echo $sport_id; ?>&sd=<?php echo (int)$b['slot_date_id']; ?>"
                           class="border rounded-xl px-4 py-3 text-sm <?php echo $active ? 'border-blue-600 bg-blue-50' : 'border-gray-200'; ?>">
                            <div class="font-semibold text-gray-800"><?php echo h($b['acc_name']); ?></div>
                            <div class="text-gray-500"><?php echo h($b['zone_name']); ?> · <?php echo h($b['category_name'] . ' ' . $b['stage_name']); ?></div>
                            <div class="text-gray-600"><?php echo h($b['checkin_date']); ?> → <?php echo h($b['real_end']); ?></div>
                            <div class="<?php echo $over ? 'text-red-600' : 'text-gray-700'; ?>">Entered <?php echo (int)$b['roster_count']; ?> · Max/night <?php echo (int)$b['roster_max']; ?> / Booked <?php echo (int)$b['people']; ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($booking): ?>
            <form action="index.php?controller=teamstay&action=save" method="post" class="px-6 flex flex-col gap-3">
                <input type="hidden" name="country" value="<?php echo $country_id; ?>">
                <input type="hidden" name="sport" value="<?php echo $sport_id; ?>">
                <input type="hidden" name="slot_date_id" value="<?php echo (int)$booking['slot_date_id']; ?>">

                <div class="flex flex-row flex-wrap items-center justify-between gap-3 bg-gray-50 border rounded-xl px-4 py-3 text-sm">
                    <div>
                        <b><?php echo h($booking['acc_name']); ?></b> · <?php echo h($booking['checkin_date']); ?> → <?php echo h($booking['real_end']); ?>
                        · Booked <b><?php echo (int)$booking['people']; ?></b> people
                        <?php if ($booking['match_status'] === 'pending' && $booking['hold_end'] > $booking['checkout_date']): ?>
                            <span class="text-gray-500">(if eliminated, check out <?php echo h($booking['checkout_date']); ?>)</span>
                        <?php endif; ?>
                    </div>
                    <span id="countText" class="font-semibold"></span>
                </div>

                <!-- ค้นหาแล้วกดเพิ่ม -->
                <div class="flex flex-col gap-2">
                    <div class="flex flex-row flex-wrap items-center gap-2 text-sm">
                        <input type="text" id="search" placeholder="Search first name, last name or passport..." autocomplete="off"
                               oninput="search()" onkeydown="if (event.key === 'Enter') event.preventDefault();"
                               class="h-10 px-3 rounded-lg bg-white border border-gray-300" style="width:320px">
                        <button type="button" onclick="addAllEligible()" class="h-10 px-3 rounded-lg bg-gray-200 cursor-pointer">Add Everyone in This Category</button>
                    </div>
                    <div id="results" class="border rounded-xl text-sm" style="display:none;max-height:260px;overflow-y:auto"></div>
                </div>

                <!-- รายชื่อผู้เข้าพักของที่พักนี้ -->
                <div class="overflow-x-auto border rounded-xl">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-200 text-gray-700 text-left">
                                <th class="p-2">Name</th><th class="p-2">Arrival Date</th><th class="p-2">Departure Date</th><th class="p-2"></th>
                            </tr>
                        </thead>
                        <tbody id="list">
                        <?php foreach ($data['members'] as $m):
                            $id = (int)$m['id'];
                            // ค่าเริ่มต้น: ขยายช่วงเดิมของคนนี้ให้ครอบการจองนี้ด้วย (ทีมพักหลายโรงแรมต่อกันได้)
                            $in = min($m['date_in'] ?? $booking['checkin_date'], $booking['checkin_date']);
                            $out = max($m['date_out'] ?? $booking['real_end'], $booking['real_end']);
                            if ($m['here']) { $in = $m['date_in'] ?? $in; $out = $m['date_out'] ?? $out; }
                            $note = $m['elsewhere'] ? 'Staying at ' . $m['elsewhere'] : (!$m['eligible'] ? 'Not competing in this category' : ''); ?>
                            <tr class="border-t member-row" id="row-<?php echo $id; ?>" style="<?php echo $m['here'] ? '' : 'display:none'; ?>"
                                data-id="<?php echo $id; ?>" data-here="<?php echo $m['here'] ? 1 : 0; ?>" data-eligible="<?php echo $m['eligible'] ? 1 : 0; ?>"
                                data-name="<?php echo h($m['fname'] . ' ' . $m['lname']); ?>" data-note="<?php echo h($note); ?>"
                                data-search="<?php echo h(strtolower($m['fname'] . ' ' . $m['lname'] . ' ' . $m['passport_id'])); ?>">
                                <td class="p-2">
                                    <input type="hidden" name="m[<?php echo $id; ?>][mode]" value="" class="mode">
                                    <?php echo h($m['fname'] . ' ' . $m['lname']); ?>
                                </td>
                                <td class="p-2"><input type="date" name="m[<?php echo $id; ?>][in]" value="<?php echo h($in); ?>" onchange="touch(<?php echo $id; ?>)" class="h-8 px-2 rounded border border-gray-300"></td>
                                <td class="p-2"><input type="date" name="m[<?php echo $id; ?>][out]" value="<?php echo h($out); ?>" onchange="touch(<?php echo $id; ?>)" class="h-8 px-2 rounded border border-gray-300"></td>
                                <td class="p-2 text-right"><button type="button" onclick="removeRow(<?php echo $id; ?>)" class="h-8 px-3 rounded-lg bg-red-100 text-red-700 text-xs cursor-pointer">Remove</button></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="emptyRow"><td colspan="4" class="p-4 text-center text-gray-400">No names yet — search and click "Add"</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end">
                    <input type="submit" value="Save List" class="bg-blue-600 px-6 py-2.5 rounded-xl text-white font-semibold cursor-pointer">
                </div>
            </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
    .member-row.search-hide { display: none; }
    .member-row.search-hit td { background: #fef9c3; }
</style>
<script>
    if (window.history.replaceState) window.history.replaceState(null, null, window.location.href);
    const BOOKED = <?php echo (int)($booking['people'] ?? 0); ?>;
    const rows = () => Array.from(document.querySelectorAll('.member-row'));
    const shown = r => r.style.display !== 'none';
    const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function refresh() {
        const n = rows().filter(shown).length;
        const el = document.getElementById('countText');
        if (el) { el.textContent = 'Staying here ' + n + ' / Booked ' + BOOKED; el.style.color = n > BOOKED ? '#dc2626' : ''; }
        const empty = document.getElementById('emptyRow');
        if (empty) empty.style.display = n ? 'none' : '';
        search();
    }
    // แก้วันของคนที่อยู่ในรายชื่อ → ต้องบันทึก
    function touch(id) { document.querySelector('#row-' + id + ' .mode').value = 'here'; }
    function addRow(id) {
        const r = document.getElementById('row-' + id);
        r.style.display = '';
        r.querySelector('.mode').value = 'here';
        refresh();
    }
    function removeRow(id) {
        const r = document.getElementById('row-' + id);
        r.style.display = 'none';
        // เดิมพักที่นี่ → บันทึกเป็น "ไม่พัก" / เพิ่งกดเพิ่ม → แค่ยกเลิก
        r.querySelector('.mode').value = r.dataset.here === '1' ? 'none' : '';
        refresh();
    }
    function addAllEligible() {
        rows().filter(r => !shown(r) && r.dataset.eligible === '1').forEach(r => addRow(r.dataset.id));
    }
    function search() {
        const box = document.getElementById('search');
        const res = document.getElementById('results');
        if (!box || !res) return;
        const q = box.value.trim().toLowerCase();
        // กรองตารางรายชื่อที่อยู่แล้ว (ซ่อนด้วย class ไม่แตะ style.display ที่ใช้นับคนพัก)
        let listed = 0;
        rows().filter(shown).forEach(r => {
            const ok = !q || r.dataset.search.includes(q);
            r.classList.toggle('search-hide', !ok);
            r.classList.toggle('search-hit', !!q && ok);
            if (q && ok) listed++;
        });
        if (!q) { res.style.display = 'none'; res.innerHTML = ''; return; }
        const hits = rows().filter(r => !shown(r) && r.dataset.search.includes(q))
                           .sort((a, b) => b.dataset.eligible - a.dataset.eligible);
        const head = listed ? '<div class="px-3 py-2 border-b bg-yellow-50 text-gray-700">Already in the list: ' + listed + ' (shown in the table below)</div>' : '';
        res.innerHTML = head + (hits.length ? hits.map(r =>
            '<div class="flex justify-between items-center px-3 py-2 border-b">' +
              '<span>' + esc(r.dataset.name) + (r.dataset.note ? ' <span class="text-xs text-gray-500">(' + esc(r.dataset.note) + ')</span>' : '') + '</span>' +
              '<button type="button" onclick="addRow(' + r.dataset.id + ')" class="h-8 px-3 rounded-lg bg-blue-600 text-white text-xs cursor-pointer">Add</button>' +
            '</div>').join('')
            : (listed ? '' : '<div class="px-3 py-2 text-gray-400">No team member matches this name or passport</div>'));
        res.style.display = '';
    }
    refresh();
</script>
