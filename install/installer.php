<?php
// Keep the legacy URL pointed at the single installation flow.
header('Location: ../installer.php', true, 303);
exit;
