# PHP quality coverage

Audit baseline: `274b1091deae7148c13a961414a8b74eaa288253` (issue #34).

## Source selection

- Plugin entrypoint and `includes/`: PHP syntax and shared RAN PHPCS rules.
- Authored PHP block templates in `blocks/`: PHP syntax and the same PHPCS/PHPCBF rules.
- `index.asset.php` build metadata: PHP syntax; generated metadata is verified by the build gate.
- Runtime copies in `build/blocks/`: PHP syntax and required generated-file parity with source.
- PHP development tools and tests: PHP syntax and shared RAN PHPCS/PHPCBF rules.
- `vendor/`, `node_modules/`, `.git/`: excluded from first-party syntax/standards selection.

PHPCS and ESLint start from the whole repository and leave out generated and vendor code, so a new
source file is checked without a configuration change. PHPCS also checks the text domain, the
`ran_ecwid` and `RAN\EcwidShopTeaser` prefixes, and unused function parameters.

The block render template delegates to `EcwidProductGrid::render()`, which
escapes dynamic values while constructing complete HTML. Its single output
line has a justified escaping suppression; escaping checks remain enabled
elsewhere in the template and throughout the renderer.

## Commands and test environments

`composer check` runs `lint:syntax`, `standards`, `test` and `analyze`. The `test` regression suite needs
Python 3 (already used by the package's observer contract tests), PHP and the
locked Composer tools. It runs the real syntax helper on disposable copies,
including malformed PHP, shell-sensitive filenames, dependency exclusions and
an unreadable source directory. The permission test is skipped under root,
which bypasses directory permissions. It also proves the block template is
selected by PHPCS, escaping remains enforced outside the justified output
line, and two PHPCBF passes leave the selected clean source byte-identical.
The repository source is never mutated by these tests.

Both existing PHPUnit files extend `WP_UnitTestCase`; their bootstrap loads
the WordPress test library, plugin and database environment. They remain under
`composer test:integration` in the required WordPress 6.5/PHP 8.0 and
WordPress 7.2/PHP 8.5 matrix. They are not ordinary database-free tests.
CI records the resolved PHP, Composer and WP-CLI versions and checks the fresh
WordPress version before installing the same tested ZIP. The two paired targets
do not establish every intermediate PHP version or cross-combination.

PHPCS and PHPCBF use the same configuration. There is no PHP-CS-Fixer
dependency, configuration or caller to retire. Frontend Prettier, ESLint and
Stylelint have distinct responsibilities. Generated block/POT checks, archive
verification, fresh-ZIP activation and Plugin Check remain required CI gates.

CI runs Plugin Check on the release ZIP through the shared
[Plugin Check workflow](https://github.com/RocketsAreNostalgic/.github/blob/main/docs/quality/QUALITY_WORKFLOWS.md#plugin-check),
and fails on errors and warnings. That includes a readme whose Stable tag or
License header WordPress can't read. Release Please markers use colon-containing
HTML comments so WordPress keeps parsing the following Stable tag and License
headers; the generic updater still recognizes the same marker strings.

## Static analysis

Blocking PHPStan level 5 targets PHP 8.0 with a 512 MB ceiling. Direct roots cover
the plugin entrypoint, includes, source block PHP, tools and tests. Generated
copies in `build/` aren't analyzed. WordPress 6.5 stubs are symbols,
not installed execution; bootstrap values model runtime paths and time constants.
The render template documents the attributes injected by WordPress's render-file
context; source and generated copies retain identical executable behavior.

`treatPhpDocTypesAsCertain: false` preserves defensive validation of values from
WordPress, external APIs and native functions rather than treating annotations as
runtime guarantees. In particular, the release-path guard is retained unchanged.
No error baseline, ignored diagnostic, production type cast or runtime API change
is introduced. The optional Ecwid bridge retains its actual guarded discovery;
this floor is not certification against every version of the third-party plugin.

Tests are analyzed at the same level, and still run in the required installed
WordPress integration. Analyzer support is development-only and
outside the archive allowlist. Existing generated/ZIP/install/Plugin Check proof
remains required. Fifteen individual wrong-return negative controls failed in the
configured analysis and were restored; the deterministic archive check passes.

The native Quality job also compares PHP files in the finished release ZIP with
direct PHPStan paths. Generated PHP in `build/` must be byte-identical to an analyzed
source file; `*.asset.php` build metadata is left to the syntax and generated-file gates. A disposable ZIP adds an uncovered root PHP file to prove
that packaging changes cannot silently ship PHP outside analysis. Imported or
excluded PHPStan paths fail closed for review; this check does not alter the
archive or the repository's PHPStan level.

## Standards acceptance

PHPCS and PHPCBF now also select all maintained PHP tools and tests. Standalone
CLI files narrowly exempt WordPress filesystem/process-host rules because
they do not load WordPress; test bootstrap permits only its pre-host stderr write and the constant name
WordPress's test library reads.
The former global camelCase property waiver is removed. Only the Ecwid response
fields `inStock` and `defaultDisplayedPriceFormatted` retain line-scoped exceptions;
these external field names are not RAN-owned PHP naming choices.

The regression suite proves actual configuration selection in runtime, tooling
and tests, rejecting newly introduced camelCase property access outside those two
lines. It retains syntax failure controls, render escaping enforcement and two
byte-stable config-driven fixer passes. PHP-CS-Fixer is absent. Integration-only
PHPUnit remains required in the native WordPress matrix; no ordinary isolated
unit suite is hidden behind that classification. Final CI/review and exact main
acceptance are tracked in #34.
