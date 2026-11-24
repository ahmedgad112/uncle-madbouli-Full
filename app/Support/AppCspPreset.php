<?php

namespace App\Support;

use Spatie\Csp\Directive;
use Spatie\Csp\Keyword;
use Spatie\Csp\Policy;
use Spatie\Csp\Preset;
use Spatie\Csp\Scheme;

class AppCspPreset implements Preset
{
    public function configure(Policy $policy): void
    {
        $policy
            ->add(Directive::SCRIPT, Keyword::STRICT_DYNAMIC)
            ->add(Directive::STYLE, [
                'https://cdnjs.cloudflare.com',
                'https://fonts.bunny.net',
            ])
            ->add(Directive::STYLE_ATTR, Keyword::UNSAFE_INLINE)
            ->add(Directive::FONT, [
                'https://cdnjs.cloudflare.com',
                'https://fonts.bunny.net',
                Scheme::DATA,
            ])
            ->add(Directive::IMG, [Scheme::DATA, Scheme::BLOB])
            ->add(Directive::FRAME_ANCESTORS, Keyword::SELF);
    }
}
