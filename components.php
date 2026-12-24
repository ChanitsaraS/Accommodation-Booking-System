<?php 
function render_header($hrefarray) {
?>
<div class="w-full sticky top-5 ">
    <div class='bg-white rounded-full shadow px-5 w-full h-16 flex justify-between items-center'>
    <a href=<?php echo('../../db26_080/g12/index.php');?>>Back To Group Home</a>
    <div class='gap-6 flex flex-row items-center justify-between'>
        <?php 
        foreach($hrefarray as $item){
            // เพิ่ม '".$item['href']."' เพื่อให้ HTML แสดงผลเป็น href='/path'
            echo ("<a class='underline' href='".$item['href']."'>".$item['name']."</a>");
        }
        ?>
    </div>
</div>
</div>
<?php
}

?>