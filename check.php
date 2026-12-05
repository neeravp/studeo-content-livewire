<?php

declare(strict_types=1);

use Studeo\Check\Engine\RuleSet;
use Studeo\Check\Profiles\Cap1Rules;
use Studeo\Check\Rules\Laravel\NoDtoInLivewireState;
use Studeo\Content\Support\InputData;
use Studeo\Content\Support\OutputData;

if (! class_exists(ContentLivewireCheckRules::class, false)) {
    final class ContentLivewireCheckRules
    {
        public function rules(): RuleSet
        {
            return Cap1Rules::make()->rules()->merge(
                RuleSet::of(
                    NoDtoInLivewireState::options(
                        inputBase: InputData::class,
                        outputBase: OutputData::class,
                    ),
                ),
            );
        }
    }
}

return ContentLivewireCheckRules::class;
