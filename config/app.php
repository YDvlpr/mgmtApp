<?php
// config/app.php

// Phase → bootstrap colour mapping
$phaseColours = [
    'design'      => 'primary',
    'development' => 'warning',
    'testing'     => 'info',
    'deployment'  => 'secondary',
    'complete'    => 'success',
];

/**
 * Get the Bootstrap colour for a given phase.
 *
 * @param string $phase
 * @return string
 */
function getPhaseColour(string $phase): string
{
    // normalise to lowercase
    $phase = strtolower(trim($phase));

    // use the global mapping
    global $phaseColours;

    return $phaseColours[$phase] ?? 'secondary';
}
