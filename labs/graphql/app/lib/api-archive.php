<?php
/**
 * The archive's API, at /archive/graphql. Its schema is "closed": a request with the word
 * __schema anywhere in it is turned away before the engine sees it.
 */
declare(strict_types=1);

const ARCHIVE_API = <<<'GRAPHQL'
type Query {
  "The years the archive has recordings for."
  years: [Int!]!
  recordings(year: Int!): [Recording!]!
  recording(reel: String!): Recording
  "Tapes taken out of the archive, and why."
  withdrawnTapes: [Tape!]!
}

type Recording {
  reel: String!
  year: Int!
  title: String!
  minutes: Int
}

type Tape {
  label: String!
  year: Int
  reason: String!
}
GRAPHQL;

function archive_resolvers(): array
{
    return ['Query' => [
        'years'          => fn () => array_map('intval', array_column(rows('SELECT DISTINCT year FROM recordings ORDER BY year DESC'), 'year')),
        'recordings'     => fn ($root, array $args) => rows('SELECT * FROM recordings WHERE year = ? ORDER BY reel', [$args['year']]),
        'recording'      => fn ($root, array $args) => row('SELECT * FROM recordings WHERE reel = ?', [$args['reel']]),
        'withdrawnTapes' => fn () => rows('SELECT * FROM tapes ORDER BY year'),
    ]];
}

function serve_archive(): never
{
    [$operations, $list] = gql_operations(false);
    // the lock on the schema: the request is searched as text
    if (str_contains(gql_raw(), '__schema')) {
        gql_fail(403, 'Introspection is switched off on the archive.');
    }
    gql_serve(gql_schema(ARCHIVE_API), archive_resolvers(), null, $operations, $list);
}
