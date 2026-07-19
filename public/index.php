<?php
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use Bramus\Router\Router;

$router = new Router();


$router->get('/login', '\App\Controllers\Auth\LoginController@create');
$router->post('/login', '\App\Controllers\Auth\LoginController@store');
$router->post('/logout', '\App\Controllers\Auth\LoginController@destroy');
$router->get('/register', '\App\Controllers\Auth\RegisterController@create');
$router->post('/register', '\App\Controllers\Auth\RegisterController@store');


$router->get('/', '\App\Controllers\HomeController@index');
$router->get('/home', '\App\Controllers\HomeController@index');


$router->post('/shorten', '\App\Controllers\ShortUrlsController@store');
$router->post('/update-url', '\App\Controllers\ShortUrlsController@update');
$router->post('/delete-url', '\App\Controllers\ShortUrlsController@delete');

$router->post('/update-tag', '\App\Controllers\TagsController@update');
$router->post('/delete-tag', '\App\Controllers\TagsController@delete');


$router->get('/{slug}', '\App\Controllers\ShortUrlsController@redirect');


$router->set404('\App\Controllers\Controller@sendNotFound');

$router->run();
