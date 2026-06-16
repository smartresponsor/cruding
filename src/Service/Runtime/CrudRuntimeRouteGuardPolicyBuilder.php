<?php

declare(strict_types=1);

namespace App\Cruding\Service\Runtime;

use App\Cruding\Dto\Runtime\CrudRuntimeRouteGuardPolicy;

/**
 * Builds route-level requirements from runtime scope/entity/surface token inputs.
 */
final class CrudRuntimeRouteGuardPolicyBuilder
{
    /**
     * @param list<string> $defaultReservedRootTokens
     * @param list<string> $defaultTokens
     * @param list<string> $defaultOperationTokens
     * @param list<string> $defaultResourcePathReservedTokens
     */
    public function __construct(
        private readonly CrudRuntimeTokenNormalizer $normalizer,
        private readonly array $defaultReservedRootTokens = [],
        private readonly array $defaultTokens = [],
        private readonly array $defaultOperationTokens = [],
        private readonly array $defaultResourcePathReservedTokens = [],
    ) {
    }

    /**
     * @param list<string> $configuredReservedTokens
     * @param list<string> $configuredTokens
     * @param list<string> $configuredOperationTokens
     * @param list<string> $configuredResourcePathReservedTokens
     */
    public function build(
        string $scopeRaw,
        string $entityRaw,
        string $routeTokenRaw,
        string $reservedRaw,
        array $configuredReservedTokens = [],
        array $configuredTokens = [],
        array $configuredOperationTokens = [],
        array $configuredResourcePathReservedTokens = [],
    ): CrudRuntimeRouteGuardPolicy {
        $scopeTokens = $this->normalizer->csvToTokenList($scopeRaw);
        $entityTokens = $this->normalizer->csvToTokenList($entityRaw);
        $runtimeTokens = $this->normalizer->csvToTokenList($routeTokenRaw);
        $runtimeReservedTokens = $this->normalizer->csvToTokenList($reservedRaw);

        $routeTokens = $this->mergeTokenLists($this->defaultTokens, $configuredTokens, $runtimeTokens);
        $operationTokens = $this->mergeTokenLists($this->defaultOperationTokens, $configuredOperationTokens);
        $resourcePathReservedTokens = $this->mergeTokenLists($this->defaultResourcePathReservedTokens, $configuredResourcePathReservedTokens);
        $reservedRootTokens = $this->mergeTokenLists(
            $this->defaultReservedRootTokens,
            $configuredReservedTokens,
            $runtimeReservedTokens,
            $scopeTokens,
            $this->componentLikeTokens($scopeTokens),
        );

        $reservedLookup = array_fill_keys($reservedRootTokens, true);
        $conflicts = [];
        $allowed = [];
        foreach ($entityTokens as $entityToken) {
            if (isset($reservedLookup[$entityToken])) {
                $conflicts[$entityToken] = $entityToken;
                continue;
            }

            $allowed[$entityToken] = $entityToken;
        }

        $allowedResourceTokens = array_values($allowed);
        $resourceRequirement = $this->normalizer->alternationRequirement($allowedResourceTokens);
        $routeTokenRequirement = $this->normalizer->alternationRequirement($routeTokens);
        $identitySlugRequirement = $this->identitySlugRequirement($routeTokens, $operationTokens);
        $resourcePathRequirement = $this->resourcePathRequirement($resourceRequirement, $routeTokens, $operationTokens, $resourcePathReservedTokens);

        return new CrudRuntimeRouteGuardPolicy(
            scopeTokens: $scopeTokens,
            entityTokens: $entityTokens,
            routeTokens: $routeTokens,
            reservedRootTokens: $reservedRootTokens,
            operationTokens: $operationTokens,
            resourcePathReservedTokens: $resourcePathReservedTokens,
            allowedResourceTokens: $allowedResourceTokens,
            conflictingEntityTokens: array_values($conflicts),
            resourceRequirement: $resourceRequirement,
            resourcePathRequirement: $resourcePathRequirement,
            routeTokenRequirement: $routeTokenRequirement,
            identitySlugRequirement: $identitySlugRequirement,
        );
    }

    /**
     * @param list<string> $routeTokens
     * @param list<string> $operationTokens
     * @param list<string> $resourcePathReservedTokens
     */
    private function resourcePathRequirement(
        string $resourceRequirement,
        array $routeTokens,
        array $operationTokens,
        array $resourcePathReservedTokens,
    ): string {
        $reservedTokens = $this->mergeTokenLists($routeTokens, $operationTokens, $resourcePathReservedTokens);

        if ([] === $reservedTokens) {
            return sprintf('%s(?:/[a-z0-9][a-z0-9_-]*)*', $resourceRequirement);
        }

        $reservedRequirement = $this->normalizer->alternationRequirement($reservedTokens);

        return sprintf(
            '%s(?:/(?!(?:%s)$)[a-z0-9][a-z0-9_-]*)*',
            $resourceRequirement,
            $reservedRequirement,
        );
    }

    /**
     * @param list<string> $routeTokens
     * @param list<string> $operationTokens
     */
    private function identitySlugRequirement(array $routeTokens, array $operationTokens): string
    {
        $reservedTokens = $this->mergeTokenLists($routeTokens, $operationTokens);
        if ([] === $reservedTokens) {
            return '[A-Za-z0-9][A-Za-z0-9_-]*';
        }

        $reservedRequirement = $this->normalizer->alternationRequirement($reservedTokens);

        return sprintf('(?!%s$)[A-Za-z0-9][A-Za-z0-9_-]*', $reservedRequirement);
    }

    /**
     * @param list<string> ...$tokenLists
     *
     * @return list<string>
     */
    private function mergeTokenLists(array ...$tokenLists): array
    {
        $merged = [];
        foreach ($tokenLists as $tokenList) {
            foreach ($this->normalizer->normalizeTokenList($tokenList) as $token) {
                $merged[$token] = $token;
            }
        }

        return array_values($merged);
    }

    /**
     * @param list<string> $tokens
     *
     * @return list<string>
     */
    private function componentLikeTokens(array $tokens): array
    {
        $componentTokens = [];
        foreach ($tokens as $token) {
            if (str_ends_with($token, 'ing')) {
                $componentTokens[$token] = $token;
            }
        }

        return array_values($componentTokens);
    }
}
