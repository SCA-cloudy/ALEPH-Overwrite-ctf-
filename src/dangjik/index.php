<?php
require __DIR__ . '/lib.php';
header('Location: ' . (me() ? '/board.php' : '/login.php'));
