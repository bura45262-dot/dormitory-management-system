<?php
// Serve default SVG avatar
header('Content-Type: image/svg+xml');
readfile(__DIR__ . '/../../assets/images/default.svg');
