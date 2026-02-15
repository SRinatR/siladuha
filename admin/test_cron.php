<?php
file_put_contents(__DIR__ . "/cron_test.log", date("Y-m-d H:i:s") . " | cron ok\n", FILE_APPEND);
