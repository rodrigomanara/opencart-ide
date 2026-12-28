<?php

namespace IDE;

use Symfony\Component\Filesystem\Filesystem;

/**
 * Adds the @property tags to the docblock of the class declared in a file,
 * everything else in the file is left as it is.
 *
 * @author Rodrigo Manara <me@rodrigomanara.co.uk>
 */
class Writer {

    /**
     * @param array<string, string[]> $list registry key => class names
     * @param string                  $path file to update
     *
     * @throws \RuntimeException when the file has no class to document, it is not modified
     */
    public function __construct(array $list, string $path) {
        $content = is_file($path) ? file_get_contents($path) : false;

        if ($content === false) {
            throw new \RuntimeException(sprintf('Unable to read "%s"', $path));
        }

        $new_content = $this->update($content, $list);

        if ($new_content === null) {
            throw new \RuntimeException(sprintf('No class found in "%s"', $path));
        }

        if ($new_content !== $content) {
            (new Filesystem())->dumpFile($path, $new_content);
        }
    }

    /**
     * @param array<string, string[]> $list
     */
    private function update(string $content, array $list): ?string {
        if (!preg_match('/^[ \t]*(?:(?:abstract|final)\s+)*class\s+\w+/mi', $content, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
        $before = substr($content, 0, $match[0][1]);
        $after = ltrim(substr($content, $match[0][1]), " \t");

        [$before, $lines] = $this->splitDocblock($before);

        // Drop what a previous run added, including models which no longer exist
        $lines = array_filter($lines, static function (string $line) use ($list): bool {
            return !preg_match('/^\s*\*\s*@property\s.*\$(\w+)\s*$/', $line, $property)
                || !(isset($list[$property[1]]) || str_starts_with($property[1], 'model_'));
        });

        ksort($list);

        foreach ($list as $key => $classes) {
            $lines[] = sprintf(' * @property %s $%s', implode('|', $classes), $key);
        }

        return $before . '/**' . $eol . implode($eol, $lines) . $eol . ' */' . $eol . $after;
    }

    /**
     * Separate the docblock of the class from the code above it.
     *
     * @return array{string, string[]} the code and the lines inside the docblock
     */
    private function splitDocblock(string $before): array {
        $trimmed = rtrim($before);
        $start = strrpos($trimmed, '/**');

        if ($start === false || !str_ends_with($trimmed, '*/')) {
            return [$before, []];
        }

        $body = substr($trimmed, $start + 3, -2);

        // The last comment is not a docblock
        if (str_contains($body, '*/')) {
            return [$before, []];
        }

        $lines = array_filter(
            preg_split('/\R/', $body),
            static fn (string $line): bool => trim($line, " \t*") !== '' || trim($line) === '*'
        );

        return [substr($trimmed, 0, $start), array_values(array_map('rtrim', $lines))];
    }
}
