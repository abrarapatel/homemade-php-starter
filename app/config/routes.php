<?php

return array(
  'pages' =>
    array(
      '/' => 'HomeController@index',
    ),
  'api' =>
    array(
      '/api/habits' => 'HabitController@index',
      '/api/habits' => 'HabitController@insert',
    ),
);
