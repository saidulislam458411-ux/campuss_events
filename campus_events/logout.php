<?php
require 'includes/init.php';
require_post();

$_SESSION = [];
session_regenerate_id(true);
flash('You have logged out.');
redirect('index.php');
