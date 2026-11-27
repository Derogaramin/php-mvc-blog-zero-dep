<?php

declare(strict_types=1);

/**
 * اسکریپت تولید APP_KEY — برای production
 *
 * اجرا: php scripts/generate-key.php
 *
 * @package App\Scripts
 */

echo "Generated APP_KEY (32 bytes hex):\n";
echo bin2hex(random_bytes(32)) . "\n";
echo "\nCopy this value to your .env file as APP_KEY.\n";
echo "Do NOT commit the .env file with this key.\n";
