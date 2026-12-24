<?php
$r = $report;
$pctClass = fn($p) => $p >= 90 ? 'text-red-700 font-bold' : ($p >= 70 ? 'text-amber-700 font-semibold' : 'text-green-700');
?>
<div class="flex flex-col items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">
        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-3xl">Remaining Accommodation</h1>
            <p class="text-blue-100 text-sm"></p>
        </div>

        <div class="px-6 flex flex-row flex-wrap items-center justify-between gap-3 text-sm">
            <form action="index.php" method="get" class="flex flex-row flex-wrap items-center gap-2">
                <input type="hidden" name="controller" value="pages">
                <input type="hidden" name="action" value="home">
                <label class="font-semibold text-gray-700">Night</label>
                <input type="date" name="date" value="<?php echo h($r['date']); ?>" onchange="this.form.submit()"
                       <?php if ($r['first']): ?>min="<?php echo h($r['first']); ?>" max="<?php echo h($r['last']); ?>"<?php endif; ?>
                       class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                <?php if ($r['busiest'] && $r['busiest'] !== $r['date']): ?>
                    <a href="index.php?controller=pages&action=home&date=<?php echo h($r['busiest']); ?>" class="h-10 px-3 rounded-lg bg-gray-200 inline-flex items-center">Busiest Night (<?php echo h(sec1_short_date($r['busiest'])); ?>)</a>
                <?php endif; ?>
                <label class="font-semibold text-gray-700 ml-4">Search Accommodation</label>
                <input type="text" id="hotelSearch" placeholder="Type accommodation name..." autocomplete="off" oninput="searchHotel()"
                       onkeydown="if (event.key === 'Enter') event.preventDefault();"
                       class="h-10 px-3 rounded-lg bg-white border border-gray-300" style="width:220px">
            </form>
            <div class="flex flex-row gap-2">
                <button type="button" onclick="toggleAll(true)" class="h-9 px-3 rounded-lg bg-gray-200 cursor-pointer">Show All</button>
                <button type="button" onclick="toggleAll(false)" class="h-9 px-3 rounded-lg bg-gray-200 cursor-pointer">Hide All</button>
            </div>
        </div>

        <div class="px-6">
            <div class="overflow-x-auto border rounded-xl">
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-200 text-gray-700 text-left">
                        <th class="p-2">Zone / Accommodation</th><th class="p-2 text-center">Capacity/Night</th>
                        <th class="p-2 text-center">Booked (people)</th><th class="p-2 text-center">Remaining</th><th class="p-2 text-center">Used</th>
                    </tr></thead>
                    <?php foreach ($r['zones'] as $z): $zid = (int)$z['zone_id']; ?>
                        <tbody class="zone-head" id="head-<?php echo $zid; ?>">
                        <tr class="border-t bg-blue-50 cursor-pointer" onclick="toggleZone(<?php echo $zid; ?>)">
                            <td class="p-2 font-semibold">
                                <span id="arrow-<?php echo $zid; ?>" style="display:inline-block;width:1em">▸</span>
                                <?php echo h($z['zone_name']); ?> <span class="text-gray-500 font-normal">(<?php echo count($z['hotels']); ?> accommodations)</span>
                            </td>
                            <td class="p-2 text-center"><?php echo number_format($z['capacity']); ?></td>
                            <td class="p-2 text-center"><?php echo number_format($z['booked']); ?></td>
                            <td class="p-2 text-center font-bold"><?php echo number_format($z['remaining']); ?></td>
                            <td class="p-2 text-center <?php echo $pctClass($z['pct']); ?>"><?php echo $z['pct']; ?>%</td>
                        </tr>
                        </tbody>
                        <tbody id="zone-<?php echo $zid; ?>" style="display:none">
                        <?php foreach ($z['hotels'] as $hh): ?>
                            <tr class="border-t hotel-row" data-name="<?php echo h(strtolower($hh['name'])); ?>">
                                <td class="p-2" style="padding-left:2.5rem"><?php echo h($hh['name']); ?></td>
                                <td class="p-2 text-center"><?php echo number_format($hh['capacity']); ?></td>
                                <td class="p-2 text-center"><?php echo number_format($hh['booked']); ?></td>
                                <td class="p-2 text-center font-semibold"><?php echo number_format($hh['remaining']); ?></td>
                                <td class="p-2 text-center <?php echo $pctClass($hh['pct']); ?>"><?php echo $hh['pct']; ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    <?php endforeach; ?>
                </table>
            </div>
            <p id="noHotel" class="text-sm text-gray-500 mt-2" style="display:none">No accommodation matches your search</p>
        </div>
    </div>
</div>
<script>
    function toggleZone(id, show) {
        const body = document.getElementById('zone-' + id);
        if (show === undefined) show = body.style.display === 'none';
        body.style.display = show ? '' : 'none';
        document.getElementById('arrow-' + id).textContent = show ? '▾' : '▸';
    }
    function toggleAll(show) {
        document.getElementById('hotelSearch').value = '';
        searchHotel();
        document.querySelectorAll('tbody[id^="zone-"]').forEach(b => toggleZone(b.id.slice(5), show));
    }
    // ค้นหาโรงแรม: กางเฉพาะโซนที่มีโรงแรมตรงคำค้น และซ่อนแถวที่ไม่ตรง
    function searchHotel() {
        const q = document.getElementById('hotelSearch').value.trim().toLowerCase();
        let any = false;
        document.querySelectorAll('tbody[id^="zone-"]').forEach(body => {
            const id = body.id.slice(5);
            let hit = 0;
            body.querySelectorAll('.hotel-row').forEach(tr => {
                const ok = !q || tr.dataset.name.includes(q);
                tr.style.display = ok ? '' : 'none';
                if (ok) hit++;
            });
            document.getElementById('head-' + id).style.display = (!q || hit) ? '' : 'none';
            if (q) toggleZone(id, hit > 0);
            if (hit) any = true;
        });
        document.getElementById('noHotel').style.display = (q && !any) ? '' : 'none';
        if (!q) document.querySelectorAll('tbody[id^="zone-"]').forEach(b => toggleZone(b.id.slice(5), false));
    }
</script>
