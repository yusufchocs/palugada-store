<?php

use Illuminate\Support\Facades\File;

/*
 * The tests run on SQLite, which cannot show this fault: on XAMPP's MariaDB a
 * required TIMESTAMP column may be rewritten on every update. So the
 * migrations themselves are checked.
 */
it('never creates a required timestamp column', function () {
    $faulty = collect(File::files(database_path('migrations')))
        ->flatMap(fn (SplFileInfo $file) => collect(explode("\n", File::get($file->getPathname())))
            ->filter(fn (string $line): bool => str_contains($line, '->timestamp(')
                && ! str_contains($line, 'nullable')
                && ! str_contains($line, 'useCurrent'))
            ->map(fn (string $line): string => $file->getFilename().': '.trim($line)));

    expect($faulty->values()->all())->toBe([]);
});
