<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
function e404(){
    require'../public/404.php';
    exit();
}
function dd(...$vars){
    foreach($vars as $var){
        echo '<pre>';
        print_r($var);
        echo '</pre>';
    }
}
function get_pdo():PDO{
    return  new PDO('mysql:host=localhost;dbname=todo', 'root', 'root', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
}
function h(string $value){
    return htmlentities($value);
}
function render(string $view,$parameters=[]){
    extract($parameters);
    include "../views/{$view}.php";
}