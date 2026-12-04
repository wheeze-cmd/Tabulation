<?php require 'config.php';$eid=(int)($_GET['event_id']??0);?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Live Stage Display</title><link rel="stylesheet" href="assets/style.css?v=<?=filemtime(__DIR__.'/assets/style.css')?>"></head><body class="stage">
<header><img src="assets/logo.png?v=3" alt="DTech"><h1 id="title">Waiting for an active event&hellip;</h1></header>
<main id="screen" data-event="<?=$eid?>"></main><script src="assets/display.js?v=7"></script></body></html>
