<?php

function fetchUrlContent(string $url = null): string
{
    // Only for example
    if (empty($url)) {
        $url = 'http://localhost/tareaEspecial/ventana.html';
    }

    $curl_handle = curl_init($url);
    $curl_options = [
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER => ['Accept-Language: es-ES,es;q=0.9,en;q=0.8'],
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_RETURNTRANSFER => true,
    ];

    curl_setopt_array($curl_handle, $curl_options);
    $result = curl_exec($curl_handle);
    $httpCode = curl_getinfo($curl_handle, CURLINFO_HTTP_CODE);
    $error = curl_error($curl_handle);
    unset($curl_handle);

    if ($result === false) {
        throw new RuntimeException("cURL error: {$error}");
    }

    if ($httpCode >= 400) {
        throw new RuntimeException("HTTP error code {$httpCode} when trying to access {$url}");
    }

    // Not used from php >= v8.0
    // curl_close($curl_handle);

    return $result;
}

function downloadFile(string $source_url, string $destiny_file): void
{
    $dir = dirname($destiny_file);
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        throw new RuntimeException("Error: Could not create directory: {$dir}");
    }

    $file = fopen($destiny_file, "wb");
    if ($file === false) {
        throw new RuntimeException("Error: The file could not be created or opened in: {$destiny_file}");
    }

    $curl_handle = curl_init($source_url);
    $curl_options = [
        CURLOPT_FILE => $file,
        CURLOPT_HEADER => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
    ];

    curl_setopt_array($curl_handle, $curl_options);
    $result = curl_exec($curl_handle);
    $httpCode = curl_getinfo($curl_handle, CURLINFO_HTTP_CODE);
    $error = curl_error($curl_handle);

    if ($result === false) {
        throw new RuntimeException("cURL error: {$error}");
    }

    if ($httpCode >= 400) {
        throw new RuntimeException("HTTP error code {$httpCode} when trying to access {$source_url} : {$error}");
    }

    // Not used from php >= v8.0
    // curl_close($curl_handle);

    unset($curl_handle);
    fclose($file);

    /*
    if ($failed && file_exists($destiny_file)) {
        unlink($destiny_file);
    }
    */
}

function dd(...$vars): void
{
    echo '<pre style="background: #1e1e1e; color: #00ff00; padding: 15px; border-radius: 5px; font-family: monospace;">';
    foreach ($vars as $var) {
        var_dump($var);
        echo "\n---\n";
    }
    echo '</pre>';
    die();
}

function main()
{
    ini_set('max_execution_time', 300);

    $base_url = 'http://localhost:8081/tareaEspecial/';
    $fetch_content = fetchUrlContent($base_url . 'ventana.html');

    // Titles
    preg_match_all('(<strong id="titulo">(.*)</strong>)siU', $fetch_content, $preg_titles);
    // Descriptions
    preg_match_all('(<td id="descripcion">(.*)</td>)siU', $fetch_content, $preg_descriptions);
    // Images
    preg_match_all('(<img src="(.*)" width="(.*)" height="(.*)" />)siU', $fetch_content, $preg_images);

    $total = count($preg_titles[1]);
    $folder = "uploads/";

    for ($i = 0; $i < $total; $i++) {
        $title = "Este es el título {$i}: {$preg_titles[1][$i]}<br>";
        $description = "Esta es la descripción {$i}: {$preg_descriptions[1][$i]}<br>";

        $image_url = $base_url . $preg_images[1][$i];

        $check_image = explode("/", $preg_images[1][$i]);
        $destiny_image = $folder . basename($preg_images[1][$i]);
        $image = "La ubicación de la imagen {$i} es: {$image_url}<br><br>";
        //dd($image_url, $destiny_image);
        downloadFile($image_url, $destiny_image);
        echo "{$title} -- {$description} -- {$image}";
    }
}

main();
