<?php

namespace App\Horaro\Library;

interface MarkdownInterface
{
    function cleanHtml(string $dirtyHtml): string;
    function convert(string $markdown): string;
    function convertInline(string $markdown): string;
}
