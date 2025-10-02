<?php

namespace App\Sanitizer;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

class HtmlFieldSanitizer
{
    public function __construct(
        #[Autowire(service: 'html_sanitizer.app.sanitizer.safe_html')]
        private HtmlSanitizerInterface $sanitizer
    ) {}

    public function sanitize(?string $html): ?string
    {
        return $html ? $this->sanitizer->sanitize($html) : null;
    }
}
