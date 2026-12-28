<?php
/**
 * The GraphQL plumbing the three APIs share: loading the engine (webonyx/graphql-php),
 * building a schema from its definition, reading a request and writing the answer.
 */
declare(strict_types=1);

use GraphQL\Error\DebugFlag;
use GraphQL\Error\UserError;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Schema;
use GraphQL\Utils\BuildSchema;
use GraphQL\Validator\DocumentValidator;
use GraphQL\Validator\Rules\DisableIntrospection;

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'GraphQL\\')) {
        require '/opt/graphql-php/src/' . str_replace('\\', '/', substr($class, 8)) . '.php';
    }
});

/** A refusal the client is allowed to read. */
function refuse(string $message): never
{
    throw new UserError($message);
}

/** The schema of an API: its definition, plus how to tell which type an interface value is. */
function gql_schema(string $definition): Schema
{
    return BuildSchema::build($definition, function (array $config): array {
        if ($config['name'] === 'Node') {
            $config['resolveType'] = fn (array $value): string => $value['__typename'];
        }
        return $config;
    });
}

/**
 * Resolvers are a table: type name => field name => function. A field without a function is
 * read from the row it belongs to.
 */
function gql_resolver(array $table): callable
{
    return function (mixed $source, array $args, mixed $context, ResolveInfo $info) use ($table) {
        $resolve = $table[$info->parentType->name][$info->fieldName] ?? null;
        if ($resolve !== null) {
            return $resolve($source, $args, $context, $info);
        }
        return is_array($source) ? ($source[$info->fieldName] ?? null) : null;
    };
}

function gql_fail(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['errors' => [['message' => $message]]], JSON_UNESCAPED_SLASHES), "\n";
    exit;
}

/** The request as it was sent, for the checks that look at its text. */
function gql_raw(): string
{
    static $raw = null;
    if ($raw === null) {
        $raw = (string) file_get_contents('php://input', false, null, 0, 2 * 1024 * 1024 + 1);
        if (strlen($raw) > 2 * 1024 * 1024) {
            gql_fail(413, 'Requests are limited to 2 MB.');
        }
    }
    return $raw;
}

/**
 * Reads the operations of a request. Returns [operations, whether they came as a list].
 * POST carries JSON: one {"query": ...} or a list of them. With $get, a query may also come
 * in the address: ?query=...&variables=...&operationName=...
 */
function gql_operations(bool $get): array
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET' && $get && is_string($_GET['query'] ?? null)) {
        $variables = json_decode((string) ($_GET['variables'] ?? 'null'), true);
        return [[['query' => $_GET['query'], 'variables' => is_array($variables) ? $variables : null, 'operationName' => $_GET['operationName'] ?? null]], false];
    }
    if ($method !== 'POST') {
        gql_fail(405, 'Send a POST with a JSON body: {"query": "..."}.');
    }
    if (!str_contains(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
        gql_fail(415, 'This API reads JSON. Send Content-Type: application/json.');
    }
    $body = json_decode(gql_raw(), true);
    if (!is_array($body)) {
        gql_fail(400, 'The body is not JSON: send {"query": "..."}.');
    }
    return array_is_list($body) ? [$body, true] : [[$body], false];
}

/** Runs the operations against a schema and sends the answer: an object, or a list for a list. */
function gql_serve(Schema $schema, array $resolvers, mixed $context, array $operations, bool $list, bool $introspection = true): never
{
    $rules = DocumentValidator::defaultRules();
    if (!$introspection) {
        $rules[] = new DisableIntrospection(DisableIntrospection::ENABLED);
    }
    $answers = [];
    foreach ($operations as $operation) {
        $query = is_array($operation) ? ($operation['query'] ?? null) : null;
        if (!is_string($query) || $query === '') {
            $answers[] = ['errors' => [['message' => 'Every request needs a "query".']]];
            continue;
        }
        $variables = is_array($operation['variables'] ?? null) ? $operation['variables'] : null;
        $name      = is_string($operation['operationName'] ?? null) ? $operation['operationName'] : null;
        $answers[] = GraphQL::executeQuery($schema, $query, null, $context, $variables, $name, gql_resolver($resolvers), $rules)->toArray(DebugFlag::NONE);
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($list ? $answers : $answers[0], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
    exit;
}
