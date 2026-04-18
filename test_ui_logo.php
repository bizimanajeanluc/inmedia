<?php
/**
 * SocialWave UI Test – Verify Logo Alignment
 */
require_once __DIR__ . '/includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logo Alignment Test</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        .test-panel { position: fixed; bottom: 20px; left: 20px; right: 20px; background: #fff; border: 2px solid var(--primary); padding: 20px; border-radius: 12px; z-index: 9999; box-shadow: var(--shadow-lg); font-family: sans-serif; }
        .status { font-weight: bold; padding: 4px 8px; border-radius: 4px; }
        .status.pass { background: #e8f5e9; color: #2e7d32; }
        .status.fail { background: #ffebee; color: #c62828; }
    </style>
</head>
<body class="logged-in">
    <nav class="navbar">
        <div class="nav-inner">
            <a href="#" class="nav-logo" id="test-logo">
                <span class="nav-logo-text">SocialWave</span>
            </a>
        </div>
    </nav>

    <div class="test-panel">
        <h3>UI Verification: Logo Alignment</h3>
        <p>This test checks if the logo is correctly positioned at the start (left) of the navigation container.</p>
        <div id="result">Checking...</div>
    </div>

    <script>
        window.onload = function() {
            const logo = document.getElementById('test-logo');
            const inner = document.querySelector('.nav-inner');
            const logoRect = logo.getBoundingClientRect();
            const innerRect = inner.getBoundingClientRect();

            const isLeft = offset < 15; // Pass if pinned within 15px of the container start

            const svgFill = window.getComputedStyle(logo.querySelector('circle')).fill;
            const colorsMatch = svgFill.includes('rgb(108, 99, 255)') || svgFill.includes('url'); // Check for original gradient or primary color if gradient fails

            document.getElementById('result').innerHTML = isLeft 
                ? (colorsMatch ? '<span class="status pass">PASS: Logo is left-aligned and color is correct. (Offset: ' + Math.round(offset) + 'px)</span>' : '<span class="status fail">FAIL: Logo is left-aligned but color is incorrect. (Offset: ' + Math.round(offset) + 'px)</span>')
                : '<span class="status fail">FAIL: Logo is NOT left-aligned. (Offset: ' + Math.round(offset) + 'px) - It might be centered.</span>';
        };
    </script>
</body>
</html>