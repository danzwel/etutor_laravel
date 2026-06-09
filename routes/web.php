<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $publicPath = public_path();
    $previousDirectory = getcwd();

    chdir($publicPath);
    ob_start();

    try {
        require $publicPath . DIRECTORY_SEPARATOR . 'home-native.php';

        return response(ob_get_clean());
    } finally {
        chdir($previousDirectory);
    }
});
