<?php
require 'includes/conexao.php';
session_destroy();
header('Location: index.php'); exit;
?>