<?php
include(__DIR__ . "/core.php");
$published = getpublished();
?>
<div class="card">
<h2>Latest journals</h2>
<ul>
<?php
foreach($published as $item) {
	$name  = basename($item, '.jrnl');
	$label = ucfirst(str_replace([':', '-'], [' - ', ' '], $name));
?>
<li><a href="/journal/<?=htmlspecialchars($name);?>/"><?=htmlspecialchars($label);?></a></li>
<?php
}
?>
</ul>
</div>
