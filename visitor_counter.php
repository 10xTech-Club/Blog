<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
$storageDirectory = __DIR__ . '/storage';
$storageFile = $storageDirectory . '/visitor-count.json';
if (!is_dir($storageDirectory)) mkdir($storageDirectory, 0750, true);
$handle = fopen($storageFile, 'c+');
if (!$handle) { echo json_encode(['success' => false]); exit; }
flock($handle, LOCK_EX);
$contents = stream_get_contents($handle);
$state = json_decode($contents ?: '', true);
if (!is_array($state)) $state = ['count' => 0];
$state['count'] = (int) ($state['count'] ?? 0) + 1;
ftruncate($handle, 0); rewind($handle); fwrite($handle, json_encode($state)); fflush($handle); flock($handle, LOCK_UN); fclose($handle);
echo json_encode(['success' => true, 'count' => (int) $state['count']]);
