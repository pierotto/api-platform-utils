<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Parser;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\QueryParameterInterface;
use ApiPlatform\State\ParameterNotFound;
use Symfony\Component\HttpFoundation\Request;

final readonly class QueryParserFactory
{
    public function __construct(
        private ContextRequestParserFactory $contextRequestParserFactory,
    ) {
    }

    /**
     * API Platform sets `filters` only in a read and only when the query is not empty, hence the
     * fallback to the request.
     *
     * @param array<array-key, mixed> $context
     */
    public function createFromContext(array $context): QueryParser
    {
        $filters = $context['filters'] ?? null;

        return \is_array($filters)
            ? new QueryParser($filters)
            : $this->createFromRequest($this->contextRequestParserFactory->createFromContext($context));
    }

    public function createFromRequest(Request $request): QueryParser
    {
        return new QueryParser($request->query->all());
    }

    /**
     * Reads the query parameters the operation declares under `parameters`, defaults included.
     * Asking for any other one throws, because it is a mistake in the code and not in the request.
     */
    public function createFromOperation(Operation $operation): QueryParser
    {
        $values = [];
        $declared = [];
        $lists = [];

        foreach ($operation->getParameters() ?? [] as $name => $parameter) {
            if (!$parameter instanceof QueryParameterInterface) {
                continue;
            }

            $key = $parameter->getKey() ?? $name;
            $declared[$key] = true;

            $type = $parameter->getSchema()['type'] ?? null;
            if (\in_array('array', (array) $type, true)) {
                $lists[$key] = true;
            }

            $value = $parameter->getValue();
            $value = $value instanceof ParameterNotFound ? null : $value;
            $values[$key] = $value;

            // `order[name]` is declared on its own, yet it is read as one key of `order`.
            if (1 === \preg_match('/^([^\[\]]+)\[([^\[\]]+)\]$/D', $key, $parts)) {
                $declared[$parts[1]] = true;
                $group = $values[$parts[1]] ?? [];
                if (null !== $value && \is_array($group)) {
                    $group[$parts[2]] = $value;
                    $values[$parts[1]] = $group;
                }
            }
        }

        return new QueryParser($values, $lists, $declared, $operation->getName());
    }
}
