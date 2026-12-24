<div class="flex flex-col gap-3 items-center justify-center">
    <div class="w-full max-w-4xl"><?php sec1_flash(); ?></div>

    <div class="flex flex-col w-full max-w-4xl rounded-2xl bg-white items-center justify-center">
        <div class="w-full text-white h-20 bg-blue-600 px-5 rounded-t-2xl flex flex-row items-center justify-between gap-4">

            <div class="flex flex-row items-center gap-3">
                <h1 class="text font-bold text-3xl whitespace-nowrap">RequestForm</h1>

                <button type="button" onclick="openSupportModal()"
                    class="w-8 h-8 rounded-full bg-green-500 hover:bg-green-600 text-white flex items-center justify-center font-bold text-2xl shadow-md cursor-pointer transition shrink-0">
                    +
                </button>
            </div>

            <!--RequestForm -->
            <div id="requestModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-3xl shadow-2xl w-full max-w-[360px] overflow-hidden flex flex-col">

                    <div class="p-6 flex flex-col gap-3">
                        <h2 class="text-3xl font-extrabold text-center text-black mb-1 tracking-wide">RequestForm</h2>

                        <form id="requestModalForm" action="index.php?controller=requestForm&action=save" method="POST" class="flex flex-col gap-3">

                    
                            <div class="w-full">
                                <select name="type" id="modalTypeSelect" onchange="updateModalFields()" required class="w-full border border-gray-300 rounded-xl p-3 text-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                                    <option value="replace_member" selected>switch_member</option>
                                    <option value="add_member">add_member</option>
                                    <option value="extend_stay">stay_extension</option>
                                </select>
                            </div>

                        
                            <div class="grid grid-cols-2 gap-3">
                                <!-- ประเทศ: พิมพ์ค้นหา (แสดงเฉพาะประเทศที่ตรงกับที่พิมพ์) -->
                                <div style="position:relative">
                                    <input type="hidden" name="country_id" id="modalCountry">
                                    <input type="text" id="modalCountryText" placeholder="Type country name..." autocomplete="off"
                                           class="w-full border border-gray-300 rounded-xl p-3 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                                    <div id="modalCountryList" class="bg-white border border-gray-300 rounded-xl text-sm shadow-md"
                                         style="display:none;position:absolute;left:0;right:0;top:100%;margin-top:4px;z-index:60;max-height:220px;overflow-y:auto;color:#1f2937"></div>
                                </div>

                                <select name="sport_id" id="modalSport" onchange="loadMembers()" required class="w-full border border-gray-300 rounded-xl p-3 text-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                                    <option value="">select sport</option>
                                    <?php if (!empty($filters['sports'])): ?>
                                        <?php foreach ($filters['sports'] as $s): ?>
                                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>

                    

                            <!-- [replace_member / extend_stay] เลือก member เดิม -->
                            <div id="fieldSwitchMember" class="w-full">
                                <select name="member_id" id="memberSelect" class="w-full border border-gray-300 rounded-xl p-3 text-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                                    <option value="">select member</option>
                                </select>
                            </div>

                            <!-- [add_member] Date-in & Date-out (replace_member: วันที่คนใหม่มา-กลับ ไม่กรอก = ใช้ของคนเดิม) -->
                            <div id="fieldAddDates" class="grid grid-cols-2 gap-3 hidden">
                                <input type="text" onfocus="(this.type='date')" onblur="if(!this.value)this.type='text'" name="date_in" placeholder="Date-in" class="w-full border border-gray-300 rounded-xl p-3 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                                <input type="text" onfocus="(this.type='date')" onblur="if(!this.value)this.type='text'" name="date_out" placeholder="Date-out" class="w-full border border-gray-300 rounded-xl p-3 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            </div>

                            <!-- [extend_stay] new Date-out -->
                            <div id="fieldExtendNewDate" class="w-full hidden">
                                <input type="text" onfocus="(this.type='date')" onblur="if(!this.value)this.type='text'" name="new_date_out" placeholder="new Date-out" class="w-full border border-gray-300 rounded-xl p-3 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            </div>

                            <hr class="my-1 border-gray-200">

                            <!-- 4. ข้อมูลส่วนตัว (ของคนใหม่) -->
                            <div id="fieldPerson" class="flex flex-col gap-3">
                            <div class="grid grid-cols-2 gap-3">
                                <input type="text" name="fname" placeholder="Firstname" class="w-full border border-gray-300 rounded-xl p-3 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                                <input type="text" name="lname" placeholder="Lastname" class="w-full border border-gray-300 rounded-xl p-3 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            </div>

                            <div class="w-full">
                                <input type="text" name="passport_id" placeholder="Passport ID" class="w-full border border-gray-300 rounded-xl p-3 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            </div>
                            </div>

                    
                            <div id="fieldGender" class="w-full">
                                <select name="gender" class="w-full border border-gray-300 rounded-xl p-3 text-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                                    <option value="">select gender</option>
                                    <option value="male">male</option>
                                    <option value="female">female</option>
                                </select>
                            </div>

                            <!-- 5. Role / ประเภท (เฉพาะ add_member) -->
                            <div id="fieldAddRoles" class="w-full hidden">
                                <div id="roleGrid" class="grid grid-cols-1 gap-3">
                                    <select name="role" id="modalRoleSelect" onchange="updateModalFields()" class="w-full border border-gray-300 rounded-xl p-3 text-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                                        <option value="">select role</option>
                                        <option value="staff">Staff</option>
                                        <option value="official">Official</option>
                                        <option value="athlete">Athlete</option>
                                    </select>
                                    <select name="member_type" id="modalTypeCategorySelect" class="w-full border border-gray-300 rounded-xl p-3 text-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm hidden">
                                        <option value="">Select type</option>
                                        <option value="regular">Regular</option>
                                        <option value="special">Special</option>
                                    </select>
                                </div>
                            </div>

                        </form>
                    </div>

                    <div class="bg-gray-100 px-8 py-4 flex items-center justify-end gap-6 border-t border-gray-100">
                        <button type="button" onclick="closeSupportModal()" class="text-gray-800 font-medium text-lg hover:underline cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" form="requestModalForm" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-8 py-2.5 rounded-xl shadow-md transition cursor-pointer text-lg">
                            sent
                        </button>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>


<div class="w-full max-w-4xl mx-auto p-6 bg-white rounded-b-2xl flex flex-col gap-4">
    <!-- ตัวกรอง: ทีม (ประเทศ + กีฬา) เคยส่งคำร้องอะไรบ้าง ได้อนุมัติหรือยัง -->
    <form action="index.php" method="get" class="flex flex-row flex-wrap items-center gap-3 text-sm">
        <input type="hidden" name="controller" value="requestForm">
        <input type="hidden" name="action" value="home">
        <span class="font-semibold text-gray-700">Requests submitted by the team:</span>
        <div style="position:relative">
            <input type="hidden" name="country" id="histCountry" value="<?= $h_country ?: '' ?>">
            <input type="text" id="histCountryText" placeholder="Type country name..." autocomplete="off"
                   value="<?php foreach ($filters['countries'] as $c) if ((int)$c['id'] === $h_country) echo htmlspecialchars($c['name']); ?>"
                   class="h-10 px-3 rounded-lg bg-white border border-gray-300" style="width:200px">
            <div id="histCountryList" class="bg-white border border-gray-300 rounded-lg text-sm shadow-md"
                 style="display:none;position:absolute;left:0;top:100%;margin-top:4px;z-index:40;width:240px;max-height:220px;overflow-y:auto;color:#1f2937"></div>
        </div>
        <select name="sport" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
            <option value="">All Sports</option>
            <?php foreach ($filters['sports'] as $sp): ?>
                <option value="<?= (int)$sp['id'] ?>" <?= (int)$sp['id'] === $h_sport ? 'selected' : '' ?>><?= htmlspecialchars($sp['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
            <option value="">All Request Types</option>
            <option value="replace_member" <?= $h_type === 'replace_member' ? 'selected' : '' ?>>switch_member</option>
            <option value="add_member" <?= $h_type === 'add_member' ? 'selected' : '' ?>>add_member</option>
            <option value="extend_stay" <?= $h_type === 'extend_stay' ? 'selected' : '' ?>>stay_extension</option>
        </select>
    </form>

    <?php if (!$h_country && !$h_sport): ?>
        <p class="text-gray-400 text-sm">Select a country and/or sport to see submitted requests and their approval status</p>
    <?php elseif (!$history): ?>
        <p class="text-gray-400 text-sm">No requests yet</p>
    <?php else:
        $tl = ['replace_member' => 'Switch Member', 'add_member' => 'Add Member', 'extend_stay' => 'Stay Extension'];
        // สถานะคำร้อง 3 แบบ: pending / approved / rejected
        $st = [
            'pending'  => ['Pending',  'bg-yellow-100 text-yellow-800 border-yellow-300'],
            'approved' => ['Approved', 'bg-green-100 text-green-800 border-green-300'],
            'rejected' => ['Rejected', 'bg-red-100 text-red-700 border-red-300'],
        ];
        $cnt = array_fill_keys(array_keys($st), 0);
        foreach ($history as $r) $cnt[$r['status'] ?? 'pending'] = ($cnt[$r['status'] ?? 'pending'] ?? 0) + 1; ?>
        <div class="flex flex-row flex-wrap items-center gap-2 text-sm">
            <span class="text-gray-600">Total <?= count($history) ?> requests · Click to filter:</span>
            <button type="button" onclick="filterStatus('')" data-chip="" class="status-chip h-8 px-3 rounded-full border bg-gray-800 text-white cursor-pointer">All</button>
            <?php foreach ($st as $k => [$label, $cls]): ?>
                <button type="button" onclick="filterStatus('<?= $k ?>')" data-chip="<?= $k ?>" class="status-chip h-8 px-3 rounded-full border <?= $cls ?> cursor-pointer"><?= $label ?> (<?= $cnt[$k] ?>)</button>
            <?php endforeach; ?>
        </div>
        <div class="overflow-x-auto border rounded-xl">
            <table class="w-full text-sm">
                <thead><tr class="bg-gray-200 text-gray-700 text-left">
                    <th class="p-2">#</th><th class="p-2">Team</th><th class="p-2">Request</th><th class="p-2">Member</th>
                    <th class="p-2">Arrival</th><th class="p-2">Departure</th><th class="p-2">Status</th><th class="p-2">Result (Accommodation)</th><th class="p-2"></th>
                </tr></thead>
                <tbody>
                <?php foreach ($history as $r): ?>
                    <tr class="border-t align-top req-row" data-status="<?= htmlspecialchars($r['status'] ?? 'pending') ?>">
                        <td class="p-2 text-gray-400"><?= (int)$r['id'] ?></td>
                        <td class="p-2"><?= htmlspecialchars($r['country_name'] . ' · ' . $r['sport_name']) ?></td>
                        <td class="p-2"><?= $tl[$r['type']] ?? htmlspecialchars((string)$r['type']) ?></td>
                        <td class="p-2">
                            <?php if ($r['type'] === 'replace_member'): ?>
                                <span class="line-through text-gray-400"><?= htmlspecialchars($r['member_fname'] . ' ' . $r['member_lname']) ?></span> → <?= htmlspecialchars($r['fname'] . ' ' . $r['lname']) ?>
                            <?php else: ?>
                                <?= htmlspecialchars($r['member_fname'] . ' ' . $r['member_lname']) ?>
                            <?php endif; ?>
                        </td>
                        <td class="p-2 whitespace-nowrap"><?= htmlspecialchars($r['date_in'] ?? '-') ?></td>
                        <td class="p-2 whitespace-nowrap"><?= htmlspecialchars($r['date_out'] ?? '-') ?></td>
                        <td class="p-2 whitespace-nowrap">
                            <?php [$label, $cls] = $st[$r['status'] ?? 'pending'] ?? $st['pending']; ?>
                            <span class="<?= $cls ?> border rounded-full px-3 py-0.5 text-xs font-semibold"><?= $label ?></span>
                            <?php if ($r['status'] !== 'pending' && !empty($r['admin_name'])): ?><div class="text-xs text-gray-400">by <?= htmlspecialchars($r['admin_name']) ?></div><?php endif; ?>
                        </td>
                        <td class="p-2 text-xs text-gray-600">
                            <?php if ($r['hotel_name']): ?><div class="font-semibold text-gray-800"><?= htmlspecialchars($r['hotel_name']) ?></div><?php endif; ?>
                            <?= nl2br(htmlspecialchars($r['housing_note'] ?? '')) ?>
                        </td>
                        <td class="p-2">
                            <?php if ($r['status'] === 'pending'): ?>
                                <form action="index.php?controller=requestForm&action=delete" method="post"
                                      onsubmit="return confirm('Delete request #<?= (int)$r['id'] ?>? (Not yet approved, so it can be deleted.)');">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="country_id" value="<?= (int)$h_country ?>">
                                    <input type="hidden" name="sport_id" value="<?= (int)$h_sport ?>">
                                    <input type="hidden" name="type_filter" value="<?= htmlspecialchars($h_type) ?>">
                                    <button type="submit" class="h-8 px-3 rounded-lg bg-red-100 text-red-700 text-xs cursor-pointer">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
function openSupportModal() {
    document.getElementById('requestModal').classList.remove('hidden');
    updateModalFields();
}

function closeSupportModal() {
    document.getElementById('requestModal').classList.add('hidden');
}

function updateModalFields() {
    const type = document.getElementById('modalTypeSelect').value;
    const role = document.getElementById('modalRoleSelect').value;

    // ซ่อนช่องพิเศษทั้งหมดก่อน
    document.getElementById('fieldSwitchMember').classList.add('hidden');
    document.getElementById('fieldAddDates').classList.add('hidden');
    document.getElementById('fieldExtendNewDate').classList.add('hidden');
    document.getElementById('fieldAddRoles').classList.add('hidden');
    document.getElementById('modalTypeCategorySelect').classList.add('hidden');

    // ขออยู่ต่อ ไม่ต้องกรอก gender / ชื่อ / พาสปอร์ต (ใช้ของสมาชิกที่เลือก)
    document.getElementById('fieldGender').classList.toggle('hidden', type === 'extend_stay');
    document.getElementById('fieldPerson').classList.toggle('hidden', type === 'extend_stay');

    const roleGrid = document.getElementById('roleGrid');
    roleGrid.className = 'grid grid-cols-1 gap-3';

    if (type === 'replace_member') {
        document.getElementById('fieldSwitchMember').classList.remove('hidden');
        document.getElementById('fieldAddDates').classList.remove('hidden');
    } else if (type === 'add_member') {
        document.getElementById('fieldAddDates').classList.remove('hidden');
        document.getElementById('fieldAddRoles').classList.remove('hidden');

        if (role === 'athlete') {
            roleGrid.className = 'grid grid-cols-2 gap-3';
            document.getElementById('modalTypeCategorySelect').classList.remove('hidden');
        }
    } else if (type === 'extend_stay') {
        document.getElementById('fieldSwitchMember').classList.remove('hidden');
        document.getElementById('fieldExtendNewDate').classList.remove('hidden');
    }
}

// โหลดรายชื่อ member ตามประเทศ+กีฬา (ต้องมี action=members ใน controller)
async function loadMembers() {
    const country = document.getElementById('modalCountry').value;
    const sport   = document.getElementById('modalSport').value;
    const sel     = document.getElementById('memberSelect');

    sel.length = 1; // เหลือแค่ option "select member"
    if (!country || !sport) return;

    try {
        const res = await fetch('index.php?controller=requestForm&action=members&country_id='
                                + encodeURIComponent(country) + '&sport_id=' + encodeURIComponent(sport));
        const list = await res.json();
        list.forEach(m => sel.add(new Option(m.fname + ' ' + m.lname + (m.date_out ? ' (leaves ' + m.date_out + ')' : ''), m.id)));
    } catch (e) {
        console.error('loadMembers failed', e);
    }
}

// ช่องพิมพ์ค้นหาประเทศ: พิมพ์แล้วขึ้นเฉพาะประเทศที่ตรง (สูงสุด 8) กดเลือกแล้วใส่ id ลงช่องซ่อน
const COUNTRIES = <?= json_encode(array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name']], $filters['countries']), JSON_UNESCAPED_UNICODE) ?>;
function countryPicker(textId, hiddenId, listId, onPick) {
    const text = document.getElementById(textId), hidden = document.getElementById(hiddenId), list = document.getElementById(listId);
    const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    function show() {
        const q = text.value.trim().toLowerCase();
        if (!q) { list.style.display = 'none'; return; }
        const hits = COUNTRIES.filter(c => c.name.toLowerCase().includes(q))
                              .sort((a, b) => a.name.toLowerCase().indexOf(q) - b.name.toLowerCase().indexOf(q)).slice(0, 8);
        list.innerHTML = hits.length
            ? hits.map(c => '<div data-id="' + c.id + '" style="padding:8px 12px;cursor:pointer" onmouseover="this.style.background=\'#eff6ff\'" onmouseout="this.style.background=\'\'">' + esc(c.name) + '</div>').join('')
            : '<div style="padding:8px 12px;color:#9ca3af">Country not found</div>';
        list.style.display = '';
    }
    text.addEventListener('input', () => { hidden.value = ''; show(); if (!text.value.trim() && onPick) onPick(null); });
    text.addEventListener('focus', show);
    text.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); const first = list.querySelector('[data-id]'); if (first) first.dispatchEvent(new MouseEvent('mousedown')); }
        if (e.key === 'Escape') list.style.display = 'none';
    });
    text.addEventListener('blur', () => setTimeout(() => {
        list.style.display = 'none';
        if (!hidden.value) { const exact = COUNTRIES.find(c => c.name.toLowerCase() === text.value.trim().toLowerCase()); if (exact) pick(exact); }
    }, 150));
    list.addEventListener('mousedown', e => {
        const el = e.target.closest('[data-id]');
        if (!el) return;
        e.preventDefault();
        pick(COUNTRIES.find(c => c.id === +el.dataset.id));
    });
    function pick(c) { hidden.value = c.id; text.value = c.name; list.style.display = 'none'; if (onPick) onPick(c); }
}
countryPicker('modalCountryText', 'modalCountry', 'modalCountryList', () => loadMembers());
// กรองตารางคำร้องตามสถานะ (ฝั่งหน้าเว็บ ไม่โหลดใหม่)
function filterStatus(k) {
    document.querySelectorAll('.req-row').forEach(tr => tr.style.display = (!k || tr.dataset.status === k) ? '' : 'none');
    document.querySelectorAll('.status-chip').forEach(b => {
        const on = b.dataset.chip === k;
        b.style.outline = on ? '2px solid #1f2937' : '';
        b.style.outlineOffset = on ? '1px' : '';
    });
}
countryPicker('histCountryText', 'histCountry', 'histCountryList', c => {
    const f = document.getElementById('histCountry').form;
    if (c || document.getElementById('histCountry').dataset.had) f.submit();
});
document.getElementById('histCountry').dataset.had = document.getElementById('histCountry').value ? '1' : '';
// ส่งคำร้องต้องเลือกประเทศจากรายการ
document.getElementById('modalCountry').form.addEventListener('submit', e => {
    if (!document.getElementById('modalCountry').value) { e.preventDefault(); alert('Type and select a country from the list first'); document.getElementById('modalCountryText').focus(); }
});

// ปิดป๊อปอัปเมื่อคลิกนอกกล่อง
window.onclick = function (event) {
    const modal = document.getElementById('requestModal');
    if (event.target === modal) {
        closeSupportModal();
    }
}
</script>