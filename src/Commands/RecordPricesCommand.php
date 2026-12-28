<?php

namespace DarkPixel\Omnibus\Commands;

use DarkPixel\Omnibus\HasPrices;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class RecordPricesCommand extends Command
{
    protected $signature = 'omnibus:record-prices {models* : Model classes that keep a price history}';

    protected $description = 'Save the current prices to the price history';

    public function handle(): int
    {
        $failed = 0;

        foreach ((array) $this->argument('models') as $model) {
            if (! is_a($model, HasPrices::class, true)) {
                $this->error("{$model} does not implement ".HasPrices::class.'.');

                return self::FAILURE;
            }

            /** @var HasPrices&Model $record */
            foreach ($model::query()->lazyById() as $record) {
                try {
                    $record->recordPrices();
                } catch (InvalidArgumentException $exception) {
                    $failed++;

                    $this->error(class_basename($model)." {$record->getKey()}: {$exception->getMessage()}");
                }
            }

            $this->info('Checked the prices of '.class_basename($model).'.');
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
