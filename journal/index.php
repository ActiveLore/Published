<?php
include(__DIR__ . "/../core.php");

$entry = isset($_GET['entry']) && is_string($_GET['entry']) ? $_GET['entry'] : '';
$html  = data($entry, "published");

if ($html === false) {
	http_response_code(404);
	$html = "<p>Journal entry not found.</p>\n";
}
?>
<article id="journal">
<?=$html;?>
</article>
