<?php

declare(strict_types=1);

use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use Splitstack\Shaper\LaravelRuleSpecParser;
use Splitstack\Shaper\Shaper;

// Shaper keeps its parser, faker, and unique-value memory in static state. Reset it
// after every test so no test depends on another's leftovers or on run order.
uses()->afterEach(function (): void {
    Shaper::using(new LaravelRuleSpecParser);
    Shaper::seed(null);
})->in(__DIR__);

/** Laravel's real validator: the authority the dual-use contract is checked against. */
function validator(): ValidationFactory
{
    return new ValidationFactory(new Translator(new ArrayLoader, 'en'));
}
