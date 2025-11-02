<?php

use Pokeapi\Fetcher;

require_once __DIR__ . '/vendor/autoload.php';   


// dump($argv);
// exit();


$outputPath = __DIR__ . '/../pokeapi';


$startUrl = 'https://pokeapi.co/api/v2/pokemon';

$fetcher = new Fetcher($outputPath);
$fetcher->getAllPokemon($startUrl, (function($pageData) {
    foreach($pageData['results'] as $pokemon) {
        echo $pokemon['url'] . "\n";
    }
}));


