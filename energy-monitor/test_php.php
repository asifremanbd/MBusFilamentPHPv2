<?php
echo "PHP is working: " . phpversion() . "\n";
echo "Extensions loaded:\n";
foreach (get_loaded_extensions() as $ext) {
    echo "- $ext\n";
}
?>