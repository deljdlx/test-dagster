<?php

use Pokeapi\Fetcher;

require_once __DIR__ . '/vendor/autoload.php';   


$outputPath = __DIR__ . '/../pokeapi';
$cachePath = $outputPath . '/api/v2/pokemon/details';

if(!is_dir($cachePath)) {
    mkdir($cachePath, 0777, true);
    echo __FILE__.':'.__LINE__; exit();
}


$argv = $_SERVER['argv'] ?? [];
$url = $argv[1] ?? null;
preg_match('/\/pokemon\/(\d+)\//', $url, $matches);


$id = $matches[1] ?? null;
$fetcher = new Fetcher($outputPath);
$cacheFile = $cachePath . '/' . $id . '.json';


$details = $fetcher->getPage($url, $cacheFile);

echo realpath($cacheFile);





// $files = scandir($outputPath . '/api/v2/pokemon');
// $fetcher = new Fetcher($outputPath);

// foreach ($files as $file) {
//     if (in_array($file, ['.', '..'])) {
//         continue;
//     }

//     $filePath = $outputPath . '/api/v2/pokemon/' . $file;

//     if(!is_file($filePath)) {
//         continue;
//     }

//     $list = json_decode(file_get_contents($filePath), true);

//     if(!isset($list['results']) || !is_array($list['results'])) {
//         continue;
//     }

//     foreach($list['results'] as $data) {
//         $url = $data['url'] ?? null;
//         if (!$url) {
//             continue;
//         }

//         $id = preg_match('/\/pokemon\/(\d+)\//', $url, $matches);
//         $cachePath = $outputPath . '/api/v2/pokemon/details/' . $id . '.json';

//         $details = $fetcher->getPage($url, $cachePath);
//         echo json_encode(
//             $details,
//             JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
//         ) . "\n";
//     }
// }