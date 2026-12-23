<?php

namespace App\Horaro\Service;

use App\Horaro\Library\MarkdownInterface;
use App\Horaro\Library\Transformer\Schedule\BaseTransformer;
use App\Horaro\Library\Transformer\Schedule\CsvTransformer;
use App\Horaro\Library\Transformer\Schedule\ICalTransformer;
use App\Horaro\Library\Transformer\Schedule\JsonpTransformer;
use App\Horaro\Library\Transformer\Schedule\JsonTransformer;
use App\Horaro\Library\Transformer\Schedule\XmlTransformer;
use Symfony\Component\HttpFoundation\RequestStack;

class ScheduleTransformerService
{
    /**
     * @var BaseTransformer[]
     */
    private readonly array $transformers;

    public function __construct(
        private readonly ObscurityCodecService $obscurityCodecService,
        private readonly RequestStack $requestStack,
        private readonly MarkdownInterface $markdown,
    )
    {
        $this->transformers = [
            'json' => JsonTransformer::class,
            'jsonp' => JsonpTransformer::class,
            'csv' => CsvTransformer::class,
            'ical' => ICalTransformer::class,
            'xml' => XmlTransformer::class,
        ];
    }

    public function getTransformer(string $format): BaseTransformer
    {
        if (!array_key_exists($format, $this->transformers)) {
            throw new \InvalidArgumentException('Unknown transformer for '.$format);
        }

        return new $this->transformers[$format]($this->obscurityCodecService, $this->requestStack, $this->markdown);
    }
}
