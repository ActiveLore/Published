<?php
include("core.php");
$published = getpublished();
?>
<div class="card">
<h2>Latest journals</h2>
<ul>
<?php
foreach($published as $item) {
?>
<li><a href="/journal/<?=str_replace(['.jrnl'],['/'],$item);?>"><?=ucfirst(str_replace(['/published/','-','.jrnl'],['',' ',''],$item));?></a></li>
<?php
}
?>
</ul>
</div>

