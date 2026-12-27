<?php
require __DIR__ . '/../app/bootstrap.php';

logout_user();
session_start();                     // a fresh session, only to carry the message
flash('You are logged out.', 'info');
redirect('/index.php');
