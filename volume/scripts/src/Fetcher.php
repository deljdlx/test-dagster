<?php

namespace Pokeapi;


class Fetcher {

    private string $outputPath;

    public function __construct($outputPath)
    {
        $this->outputPath = $outputPath;
    }

    private function slugify(string $text) {
        $text = preg_replace('/[^\p{L}\p{Nd}]+/u', '-', $text);
        $text = trim($text, '-');
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\-]+/', '', $text);
        return $text;
    }


    public function getPage(string $url, $cachePath = null) {

        $urlData = parse_url($url);
        $path = $urlData['path'] ?? '';
        $filePath = $cachePath;

        if(!$cachePath) {
            $outputDir = $this->outputPath . $path;

            if (!is_dir($outputDir)) {
                mkdir($outputDir, 0777, true);
            }

            if(isset($urlData['query'])) {
                $slug = $urlData['query'];
            }
            else {
                $slug = 'index';
            }

            $slug = $this->slugify($slug);


            $filePath = $outputDir . '/' . $slug . '.json';
        }
       


        if (file_exists($filePath)) {
            $response = file_get_contents($filePath);
        } else {
            $response = file_get_contents($url);
            file_put_contents($filePath, json_encode(
                json_decode($response, true),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            ));
        }
        return json_decode($response, true);
    }

    public function getAllPokemon(string $startUrl, $callback = null) {
        $allPokemon = [];
        $nextUrl = $startUrl;
        while ($nextUrl) {
            $pageData = $this->getPage($nextUrl);

            if ($callback) {
                $callback($pageData);
            }

            $allPokemon = array_merge($allPokemon, $pageData['results']);
            $nextUrl = $pageData['next'];
        }
        return $allPokemon;
    }


}