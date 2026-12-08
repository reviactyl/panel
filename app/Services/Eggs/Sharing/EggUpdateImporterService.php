<?php

namespace App\Services\Eggs\Sharing;

use App\Exceptions\Service\InvalidFileUploadException;
use App\Models\Egg;
use App\Models\EggVariable;
use App\Services\Eggs\EggImageService;
use App\Services\Eggs\EggParserService;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class EggUpdateImporterService
{
    /**
     * EggUpdateImporterService constructor.
     */
    public function __construct(protected ConnectionInterface $connection, protected EggParserService $parser, protected EggImageService $images) {}

    /**
     * Update an existing Egg using an uploaded JSON file.
     *
     * @throws InvalidFileUploadException|\Throwable
     */
    public function handle(Egg $egg, UploadedFile $file): Egg
    {
        $parsed = $this->parser->handle($file);

        return $this->connection->transaction(function () use ($egg, $parsed) {
            $image = $parsed['image'] ?? null;
            $embeddedImage = is_string($image) && str_starts_with($image, 'data:');
            $egg = $this->parser->fillFromParsed($egg, $parsed);
            if (is_string($image) && $image !== '' && ! $embeddedImage) {
                $egg->image = $image;
            }
            $egg->save();
            if ($embeddedImage) {
                $this->images->restore($egg, $image);
            } elseif ($egg->wasChanged('image')) {
                $this->connection->table('egg_images')->where('egg_id', $egg->id)->delete();
            }

            // Update existing variables or create new ones.
            foreach ($parsed['variables'] ?? [] as $variable) {
                EggVariable::unguarded(function () use ($egg, $variable) {
                    $egg->variables()->updateOrCreate([
                        'env_variable' => $variable['env_variable'],
                    ], Collection::make($variable)->except('egg_id', 'env_variable')->toArray());
                });
            }

            $imported = array_map(fn ($value) => $value['env_variable'], $parsed['variables'] ?? []);

            $egg->variables()->whereNotIn('env_variable', $imported)->delete();

            return $egg->refresh();
        });
    }
}
