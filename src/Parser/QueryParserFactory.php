<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Parser;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\QueryParameterInterface;
use ApiPlatform\State\ParameterNotFound;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class QueryParserFactory
{
    public function __construct(
        private ContextRequestParserFactory $contextRequestParserFactory,
        private RequestStack $requestStack,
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
        return new QueryParser(QueryString::parse($request));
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
        $groups = [];

        foreach ($operation->getParameters() ?? [] as $name => $parameter) {
            if (!$parameter instanceof QueryParameterInterface) {
                continue;
            }

            $key = $parameter->getKey() ?? $name;
            $declared[$key] = true;

            if (\in_array('array', (array) ($parameter->getSchema()['type'] ?? null), true)) {
                $lists[$key] = true;
            }

            $value = $parameter->getValue();
            $value = $value instanceof ParameterNotFound ? null : $value;
            $values[$key] = $value;

            // `order[name]` is declared on its own, yet it is read as one key of `order`.
            if (1 === \preg_match('/^([^\[\]]+)\[([^\[\]]+)\]$/D', $key, $parts)) {
                $declared[$parts[1]] = true;
                if (null !== $value) {
                    $groups[$parts[1]][$parts[2]] = $value;
                }
            }
        }

        foreach ($groups as $name => $group) {
            $whole = $values[$name] ?? [];
            if (\is_array($whole)) {
                $values[$name] = $whole + $this->inTheOrderOfTheQuery($name, $group);
            }
        }

        return new QueryParser($values, $lists, $declared, $operation->getName());
    }

    /**
     * The operation keeps the order of the declaration, while the first key sent decides a sort.
     *
     * @param array<array-key, mixed> $group
     *
     * @return array<array-key, mixed>
     */
    private function inTheOrderOfTheQuery(int|string $name, array $group): array
    {
        $request = $this->requestStack->getCurrentRequest();
        $sent = null === $request ? null : QueryString::parse($request)[$name] ?? null;

        return \is_array($sent) ? \array_replace(\array_intersect_key($sent, $group), $group) : $group;
    }
}
