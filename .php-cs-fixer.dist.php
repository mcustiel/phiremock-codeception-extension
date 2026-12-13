<?php

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
    ])
    ->setFinder(
        PhpCsFixer\Finder::create()
            ->exclude(['_data', '_generated', '_output'])
            ->in(__DIR__ . '/src')
            ->in(__DIR__ . '/tests')
    );
