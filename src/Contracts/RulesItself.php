<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Contracts;

interface RulesItself
{
    /**
     * @return array<string,array<string>|string>
     */
    public function rules(): array;
}
