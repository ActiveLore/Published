<?php

function getpublished(): array {

    $files = [];
    foreach (scandir("published/", SCANDIR_SORT_NONE) as $file) {
        if ($file[0] === '.') {
            continue;
        }
        if(stristr($file,".jrnl")) {
        $filePath = "published/" . $file;
        if (is_file($filePath)) {
            $files[$file] = '/published/' . str_replace('.jrnl','',filemtime($filePath));
        }
        }
    }

    // Sort newest first (use asort($files) for oldest first)
    arsort($files);
    return array_keys($files);
}

function data($file,$path) {

	if(!$file || !is_string($file) || !$path) {
	 return false;
	 exit;
	}

	if(strlen($file) >= 100) {
	 return false;
	 exit;
	}

	$file = str_replace(['../','./'],['',''],$file);

	if (!preg_match('/^[:a-zA-Z0-9\-]+$/D', $file)) {
	 return false;
	 exit;
	}

	if (!preg_match('/^[:a-zA-Z0-9\-]+$/D', $path)) {
	 return false;
	 exit;
	}
	
	$filename = __DIR__ .'/' . $path . '/'. $file . '.jrnl';

	if (!is_file($filename)) {
	 return false;
	 exit;
	}

	$contents = file_get_contents($filename);

	if ($contents === false) {
	 return false;
	 exit;
	}

	// Check if we have jrnl
	if (!strstr($contents,'#jrnl')) {
	 return false;
	 exit;
	}

	// If here, all things are good and we have a "jrnl" file.

	$lines = preg_split('/\R/', $contents);
	array_shift($lines); // remove the @jrnl line

	$tags = [
	    'h1' => 'h1', 'h2' => 'h2', 'h3' => 'h3',
	    'h4' => 'h4', 'h5' => 'h5', 'h6' => 'h6',
	    'p'  => 'p',
	];

	$markup = '';

	foreach ($lines as $line) {
	    if (preg_match('/^#(\w+)\s+(.*)$/', $line, $m)) {
		$tag  = strtolower($m[1]);
		$text = inline(htmlspecialchars($m[2]));

		if (isset($tags[$tag])) {
		    $html = $tags[$tag];
		    $markup .= "<$html>$text</$html>\n";
		}
	    }
	}

	$markup = '';
	$inList = false;

	foreach ($lines as $line) {
	    if (!preg_match('/^#(\w+)\s+(.*)$/', $line, $m)) continue;

	    $tag  = strtolower($m[1]);
	    $text = htmlspecialchars($m[2]);

	    // any line that is not #l closes an open list
	    if ($tag !== 'l' && $inList) {
		$markup .= "</ul>\n";
		$inList = false;
	    }

	    // headings and paragraphs
	    if (isset($tags[$tag])) {
		$markup .= "<{$tags[$tag]}>" . inline($text) . "</{$tags[$tag]}>\n";
		continue;
	    }

	    // for #a and #i: "first | second" (spaces around | are fine here)
	    [$a, $b] = array_pad(array_map('trim', explode('|', $text, 2)), 2, '');

	    switch ($tag) {
		case 'a':
		    $markup .= '<p><a href="' . safe_url($a) . '" target="_blank">' . ($b !== '' ? $b : $a) . "</a></p>\n";
		    break;
		case 'i':
		    $markup .= '<img src="' . safe_url($a) . '" alt="' . $b . "\">\n";
		    break;
		case 'l':
		    if (!$inList) {
		        $markup .= "<ul>\n";
		        $inList = true;
		    }
		    $markup .= '<li>' . inline($text) . "</li>\n";
		    break;
		case 'b': $markup .= '<p><strong>' . $text . "</strong></p>\n"; break;
		case 'e': $markup .= '<p><em>' . $text . "</em></p>\n"; break;
		case 's': $markup .= '<p><del>' . $text . "</del></p>\n"; break;
		case 'd': $markup .= '<time datetime="' . $text . '">' . $text . "</time>\n"; break;
		case 'c': $markup .= '<code>' . $text . "</code>\n"; break;
	    }
	}

	if ($inList) $markup .= "</ul>\n";
	return $markup;
}

?>
