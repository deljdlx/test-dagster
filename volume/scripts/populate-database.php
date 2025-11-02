<?php

require_once __DIR__ . '/vendor/autoload.php';   

$baseDir = realpath(__DIR__ . '/..');           // /opt/dagster/app
$dataDir = $baseDir . '/data';                  // /opt/dagster/app/data
$dbFile  = $dataDir . '/pokemon_silver.db';

$argv = $_SERVER['argv'] ?? [];
$file = $argv[1] ?? null;

$json = file_get_contents($file);
$data = json_decode($json, true);


$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);


$name = $data['name'] ?? null;
$height = $data['height'] ?? null;
$weight = $data['weight'] ?? null;
$pokemon_number = $data['id'] ?? null;

$query = $pdo->prepare("
    INSERT INTO pokemons (
        name,
        height,
        weight,
        pokemon_number
    ) VALUES (
        :name,
        :height,
        :weight,
        :pokemon_number
    )
");

$query->execute([
    ':name' => $name,
    ':height' => $height,
    ':weight' => $weight,
    ':pokemon_number' => $pokemon_number
]);

echo realpath($file);